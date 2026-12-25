<?php

declare(strict_types=1);

namespace App\Livewire\Clients;

use App\Domain\Scheduling\Availability;
use App\Domain\Scheduling\Ruler;
use App\Models\Professional;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;

/**
 * O que agendar e remarcar têm em comum: os dias e horários oferecidos e o limite de tentativas.
 */
trait InteractsWithBooking
{
    private const string TOO_MANY_ATTEMPTS = 'Muitas tentativas seguidas. Espere um minuto e tente de novo.';

    #[Locked]
    public ?string $lostTime = null;

    public function updated(): void
    {
        $this->resetErrorBag('time');
        $this->lostTime = null;
    }

    /**
     * Conta a tentativa e diz se passou do limite. Reservar e remarcar mandam e-mail para o
     * endereço digitado; sem limite a página vira envio de spam.
     */
    private function exceededAttempts(): bool
    {
        return RateLimiter::hit('booking:'.tenant('id').':'.request()->ip(), 60) > (int) config('booking.rate_limit');
    }

    /**
     * O calendário de cada mês que tem algum dia livre. ponytail: calcula a janela inteira a cada
     * visita à etapa; se uma janela de um ano com muitos profissionais pesar, paginar por mês.
     *
     * @param  Collection<int, Professional>  $professionals
     * @return list<array{name: string, blanks: int, days: list<array{date: string, number: int, label: string, isFree: bool}>}>
     */
    private function months(int $durationMinutes, Collection $professionals, ?string $ignoringBookingId = null): array
    {
        $rules = tenant()->rules();
        $now = CarbonImmutable::now();
        $today = $now->setTimezone($rules->timezone);
        $until = $today->addDays($rules->maxAdvanceDays)->toDateString();

        $availabilities = [];
        foreach ($professionals as $professional) {
            $availabilities[] = $professional->availability($today->toDateString(), $until, $ignoringBookingId);
        }

        $months = [];
        for ($day = $today; $day->toDateString() <= $until; $day = $day->addDay()) {
            $date = $day->toDateString();
            $isFree = array_any($availabilities, fn (Availability $availability): bool => ! empty($availability->slots($date, $durationMinutes, $now)));

            $months[$day->format('Y-m')] ??= ['name' => $day->isoFormat('MMMM [de] YYYY'), 'blanks' => $day->dayOfWeek, 'days' => []];
            $months[$day->format('Y-m')]['days'][] = [
                'date' => $date,
                'number' => $day->day,
                'label' => $day->isoFormat('dddd, D [de] MMMM'),
                'isFree' => $isFree,
            ];
        }

        return array_values(array_filter($months, fn (array $month): bool => in_array(true, array_column($month['days'], 'isFree'), true)));
    }

    /**
     * @param  Collection<int, Professional>  $professionals
     * @return list<string>
     */
    private function times(string $date, int $durationMinutes, Collection $professionals, ?string $ignoringBookingId = null): array
    {
        $times = [];
        foreach ($professionals as $professional) {
            $times += $professional->availability($date, $date, $ignoringBookingId)
                ->slots($date, $durationMinutes, CarbonImmutable::now());
        }
        ksort($times);

        return array_keys($times);
    }

    /**
     * A régua do dia. Início sem horário e sem reserva é 'unavailable': cedo demais ou curto para o
     * serviço. Com mais de um profissional, só é ocupado o que está ocupado para todos.
     *
     * @param  Collection<int, Professional>  $professionals
     * @param  list<string>  $times
     * @return list<array{hour: string, cells: list<array{time: string, state: string, column: int, span: int}>}>
     */
    private function ruler(string $date, array $times, Collection $professionals, ?string $currentTime = null, ?string $ignoringBookingId = null): array
    {
        $states = [];
        foreach ($professionals as $professional) {
            foreach ($professional->availability($date, $date, $ignoringBookingId)->grid($date) as $time => $isBusy) {
                $states[$time] = $isBusy && ($states[$time] ?? Ruler::BUSY) === Ruler::BUSY ? Ruler::BUSY : Ruler::UNAVAILABLE;
            }
        }

        $states = array_replace($states, array_fill_keys($times, Ruler::FREE));
        if (! is_null($currentTime)) {
            $states[$currentTime] = Ruler::CURRENT;
        }

        return Ruler::rows($states, tenant()->rules()->slotInterval);
    }
}
