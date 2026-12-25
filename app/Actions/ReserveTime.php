<?php

declare(strict_types=1);

namespace App\Actions;

use App\Domain\Scheduling\Rules;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Procedures;
use App\Models\Professional;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class ReserveTime
{
    private const int TRANSACTION_ATTEMPTS = 3;

    public function __construct(private readonly SendBookingNotices $notices) {}

    /**
     * @param  array{name: string, phone: string, email: string}  $customer
     *
     * @throws SlotTaken
     * @throws DomainException
     */
    public function booking(Professional $professional, Procedures $procedure, CarbonImmutable $startsAt, array $customer): Booking
    {
        $booking = DB::transaction(function () use ($professional, $procedure, $startsAt, $customer): Booking {
            $professional = $this->lock($professional);

            $procedure = $professional->procedures()->where('active', true)->find($procedure->id);
            if (is_null($procedure)) {
                throw new DomainException('Esse procedimento não está mais disponível com este profissional.');
            }

            $endsAt = $startsAt->addMinutes($procedure->duration_minutes);
            $this->ensureAligned($startsAt, $endsAt);
            $this->ensureNotTaken($professional, $startsAt, $endsAt);
            $this->ensureOffered($professional, $startsAt, $procedure->duration_minutes);

            $email = mb_strtolower(mb_trim($customer['email']));
            $record = Customer::query()->firstOrCreate(
                ['email' => $email],
                ['name' => $customer['name'], 'phone' => $customer['phone']],
            );

            return $this->store([
                'kind' => Booking::KIND_BOOKING,
                'professional_id' => $professional->id,
                'procedure_id' => $procedure->id,
                'customer_id' => $record->id,
                'starts_at' => $startsAt->utc(),
                'ends_at' => $endsAt->utc(),
                'procedure_name' => $procedure->name,
                'price' => $procedure->price,
                'customer_name' => $customer['name'],
                'customer_phone' => $customer['phone'],
                'customer_email' => $email,
            ]);
        }, self::TRANSACTION_ATTEMPTS);

        $this->notices->confirmed($booking);

        return $booking;
    }

    /**
     * Troca os intervalos de uma reserva, mantendo a duração. Só dentro da transação de quem chama,
     * com o profissional travado: a recusa desfaz tudo e o horário antigo fica como estava.
     *
     * @throws SlotTaken
     * @throws DomainException
     */
    public function move(Booking $booking, Professional $professional, CarbonImmutable $startsAt): void
    {
        $durationMinutes = (int) $booking->starts_at->diffInMinutes($booking->ends_at);
        $endsAt = $startsAt->addMinutes($durationMinutes);

        DB::table('booking_slots')->where('booking_id', $booking->id)->delete();
        $this->ensureAligned($startsAt, $endsAt);
        $this->ensureNotTaken($professional, $startsAt, $endsAt);
        $this->ensureOffered($professional, $startsAt, $durationMinutes);

        $booking->update(['starts_at' => $startsAt->utc(), 'ends_at' => $endsAt->utc(), 'reminded_at' => null]);
        $this->occupy($booking);
    }

    /**
     * "Sem preferência": tenta do profissional menos ocupado no dia para o mais ocupado.
     *
     * @param  Collection<int, Professional>  $professionals
     * @param  array{name: string, phone: string, email: string}  $customer
     *
     * @throws SlotTaken
     * @throws DomainException
     */
    public function bookingWithAnyone(Collection $professionals, Procedures $procedure, CarbonImmutable $startsAt, array $customer): Booking
    {
        $day = $startsAt->setTimezone(tenant()->rules()->timezone)->startOfDay();
        $busyTicks = DB::table('booking_slots')
            ->whereIn('professional_id', $professionals->modelKeys())
            ->where('slot_at', '>=', $day->utc())
            ->where('slot_at', '<', $day->addDay()->utc())
            ->groupBy('professional_id')
            ->selectRaw('professional_id, count(*) as total')
            ->pluck('total', 'professional_id');

        $refusal = new DomainException('Nenhum profissional disponível para este procedimento.');
        foreach ($professionals->sortBy(fn (Professional $professional): int => (int) $busyTicks->get($professional->id, 0)) as $professional) {
            try {
                return $this->booking($professional, $procedure, $startsAt, $customer);
            } catch (DomainException $exception) {
                Log::channel('daily')->info('[INFO] professional without the requested time, trying the next one', [
                    'professional_id' => $professional->id,
                    'reason' => $exception::class,
                ]);
                $refusal = $refusal instanceof SlotTaken ? $refusal : $exception;
            }
        }

        throw $refusal;
    }

    /**
     * @throws SlotTaken
     * @throws DomainException
     */
    public function block(Professional $professional, CarbonImmutable $startsAt, CarbonImmutable $endsAt, ?string $note = null): Booking
    {
        return DB::transaction(function () use ($professional, $startsAt, $endsAt, $note): Booking {
            $professional = $this->lock($professional);
            $this->ensureAligned($startsAt, $endsAt);

            $timezone = tenant()->rules()->timezone;
            if ($endsAt <= $startsAt || ! $startsAt->setTimezone($timezone)->isSameDay($endsAt->setTimezone($timezone)->subSecond())) {
                throw new DomainException('O bloqueio precisa terminar depois do início e no mesmo dia.');
            }

            $this->ensureNotTaken($professional, $startsAt, $endsAt);

            return $this->store([
                'kind' => Booking::KIND_BLOCK,
                'professional_id' => $professional->id,
                'starts_at' => $startsAt->utc(),
                'ends_at' => $endsAt->utc(),
                'note' => $note,
            ]);
        }, self::TRANSACTION_ATTEMPTS);
    }

    /**
     * @throws DomainException
     */
    private function lock(Professional $professional): Professional
    {
        $locked = Professional::query()->where('active', true)->lockForUpdate()->find($professional->id);
        if (is_null($locked)) {
            throw new DomainException('Esse profissional não está mais disponível.');
        }

        return $locked;
    }

    /**
     * A chave de booking_slots só impede sobreposição se todos caírem na mesma grade de 5 minutos.
     *
     * @throws DomainException
     */
    private function ensureAligned(CarbonImmutable $startsAt, CarbonImmutable $endsAt): void
    {
        if (! Rules::isAligned($startsAt) || ! Rules::isAligned($endsAt)) {
            throw new DomainException('O horário precisa começar e terminar em múltiplo de 5 minutos.');
        }
    }

    /**
     * @throws SlotTaken
     */
    private function ensureNotTaken(Professional $professional, CarbonImmutable $startsAt, CarbonImmutable $endsAt): void
    {
        $isTaken = DB::table('booking_slots')
            ->where('professional_id', $professional->id)
            ->whereIn('slot_at', Rules::ticks($startsAt, $endsAt))
            ->exists();

        if ($isTaken) {
            throw new SlotTaken;
        }
    }

    /**
     * @throws DomainException
     */
    private function ensureOffered(Professional $professional, CarbonImmutable $startsAt, int $durationMinutes): void
    {
        $localStart = $startsAt->setTimezone(tenant()->rules()->timezone);
        $date = $localStart->toDateString();
        $offered = $professional->availability($date, $date)
            ->slots($date, $durationMinutes, CarbonImmutable::now())[$localStart->format('H:i')] ?? null;

        if (is_null($offered) || ! $offered->equalTo($startsAt)) {
            throw new DomainException('Esse horário não está disponível. Escolha outro.');
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     *
     * @throws SlotTaken
     */
    private function store(array $attributes): Booking
    {
        $booking = Booking::query()->create(['status' => Booking::STATUS_CONFIRMED, ...$attributes]);
        $this->occupy($booking);

        return $booking;
    }

    /**
     * Só a chave de booking_slots vira SlotTaken: outra violação é defeito e precisa aparecer.
     *
     * @throws SlotTaken
     */
    private function occupy(Booking $booking): void
    {
        $slots = [];
        foreach (Rules::ticks($booking->starts_at, $booking->ends_at) as $tick) {
            $slots[] = [
                'tenant_id' => $booking->tenant_id,
                'professional_id' => $booking->professional_id,
                'slot_at' => $tick,
                'booking_id' => $booking->id,
            ];
        }

        try {
            DB::table('booking_slots')->insert($slots);
        } catch (UniqueConstraintViolationException $exception) {
            throw new SlotTaken($exception);
        }
    }
}
