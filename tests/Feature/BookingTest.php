<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\ReserveTime;
use App\Actions\SlotTaken;
use App\Livewire\Clients\Schedule;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Procedures;
use App\Models\Professional;
use App\Models\TimeOff;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesBusiness;
use Tests\TestCase;

final class BookingTest extends TestCase
{
    use CreatesBusiness, RefreshDatabase;

    private const array ANA = ['name' => 'Ana Lima', 'phone' => '(92) 90000-0001', 'email' => 'Familia@Example.com'];

    private const string DATE = '2027-01-11';

    private Procedures $procedure;

    private Professional $professional;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2027-01-08 12:00', 'UTC'));
        tenancy()->initialize($this->createBusiness('a'));
        $this->procedure = $this->createProcedure();
        $this->professional = $this->createProfessional($this->procedure);
    }

    protected function tearDown(): void
    {
        tenancy()->end();

        parent::tearDown();
    }

    public function test_customer_books_step_by_step(): void
    {
        $page = Livewire::test(Schedule::class)
            ->assertSee('Corte')
            ->set('procedureId', $this->procedure->id)
            ->assertSee('Que dia?')
            ->assertDontSee('Com quem?')
            ->set('date', self::DATE)
            ->assertSee('09:30')
            ->set('time', '09:30')
            ->set(self::ANA)
            ->call('confirm')
            ->assertHasNoErrors()
            ->assertSee('Horário reservado')
            ->assertSee('09:30')
            ->assertSee('America/Sao_Paulo');

        $booking = Booking::query()->sole();
        $this->assertSame($page->get('bookingId'), $booking->id);
        $this->assertSame('2027-01-11 12:30:00', $booking->starts_at->format('Y-m-d H:i:s'));
        $this->assertSame('familia@example.com', $booking->customer_email);
        $this->assertSame('Corte', $booking->procedure_name);
        $this->assertSame('50.00', $booking->price);
        $this->assertDatabaseCount('booking_slots', 6);

        Livewire::test(Schedule::class)
            ->set('procedureId', $this->procedure->id)
            ->set('date', self::DATE)
            ->assertSee('09:00')
            ->assertDontSee('09:30');
    }

    public function test_same_email_with_another_name_keeps_each_booking_and_the_customer_record(): void
    {
        $this->reserve('09:00');
        $this->reserve('10:00', ['name' => 'Rui Lima', 'phone' => '(92) 90000-0002', 'email' => 'familia@example.com']);

        $customer = Customer::query()->sole();
        $this->assertSame(['Ana Lima', '(92) 90000-0001'], [$customer->name, $customer->phone]);
        $this->assertSame(
            [['Ana Lima', '(92) 90000-0001'], ['Rui Lima', '(92) 90000-0002']],
            Booking::query()->orderBy('starts_at')->get()
                ->map(fn (Booking $booking): array => [$booking->customer_name, $booking->customer_phone])->all(),
        );
    }

    public function test_misaligned_start_is_refused_without_writing(): void
    {
        $this->assertRefused(fn () => $this->reserve('09:03'));
        $this->assertRefused(fn () => $this->block('09:03', '09:33'));
        $this->assertRefused(fn () => $this->block('09:00', '09:33'));

        $this->assertDatabaseCount('booking_slots', 0);
        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_changed_work_hours_do_not_allow_overlap_with_an_older_booking(): void
    {
        $this->professional->workHours()->update(['starts' => '09:05']);
        $this->reserve('09:05');

        $this->professional->workHours()->update(['starts' => '09:00']);

        $this->assertRefused(fn () => $this->reserve('09:30'), SlotTaken::class);
        $this->assertDatabaseCount('bookings', 1);
    }

    #[DataProvider('forgedStarts')]
    public function test_forged_start_is_refused(string $start): void
    {
        $this->assertRefused(fn () => $this->reserveAt(CarbonImmutable::parse($start, 'America/Sao_Paulo')));
        $this->assertDatabaseCount('bookings', 0);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function forgedStarts(): array
    {
        return [
            'off the grid' => ['2027-01-11 09:10'],
            'in the past' => ['2027-01-07 09:00'],
            'inside the minimum notice' => ['2027-01-08 09:30'],
            'outside work hours' => ['2027-01-11 08:30'],
            'duration does not fit' => ['2027-01-11 18:00'],
            'after the booking window' => ['2027-06-01 09:00'],
        ];
    }

    public function test_time_off_inactive_and_unrelated_choices_are_refused(): void
    {
        $unrelated = $this->createProcedure('Barba');
        $this->assertRefused(fn () => app(ReserveTime::class)->booking($this->professional, $unrelated, $this->at('09:00'), self::ANA));

        $this->procedure->update(['active' => false]);
        $this->assertRefused(fn () => $this->reserve('09:00'));
        $this->procedure->update(['active' => true]);

        $this->professional->update(['active' => false]);
        $this->assertRefused(fn () => $this->reserve('09:00'));
        $this->professional->update(['active' => true]);

        TimeOff::query()->create(['starts_on' => self::DATE, 'ends_on' => self::DATE]);
        $this->assertRefused(fn () => $this->reserve('09:00'));

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_block_and_booking_dispute_the_same_time(): void
    {
        $this->assertSame(Booking::KIND_BLOCK, $this->block('09:15', '10:15')->kind);

        foreach (['09:00', '09:30', '10:00'] as $time) {
            $this->assertRefused(fn () => $this->reserve($time), SlotTaken::class);
        }

        $this->reserve('10:30');
        $this->assertRefused(fn () => $this->block('10:45', '11:00'), SlotTaken::class);
        $this->assertRefused(fn () => $this->block('12:00', '12:00'));
        $this->assertRefused(fn () => app(ReserveTime::class)->block($this->professional, $this->at('20:00'), $this->at('20:00')->addHours(5)));
        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_the_primary_key_is_the_last_barrier(): void
    {
        $booking = $this->reserve('09:00');

        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('booking_slots')->insert([
            'tenant_id' => tenant('id'),
            'professional_id' => $this->professional->id,
            'slot_at' => $booking->starts_at,
            'booking_id' => $booking->id,
        ]);
    }

    public function test_two_professionals_and_two_businesses_accept_the_same_time(): void
    {
        $this->createProfessional($this->procedure, 'Caio');

        $book = fn () => Livewire::test(Schedule::class)
            ->set('procedureId', $this->procedure->id)
            ->assertSee('Com quem?')
            ->set('professionalId', Schedule::NO_PREFERENCE)
            ->set('date', self::DATE)
            ->set('time', '09:00')
            ->set(self::ANA)
            ->call('confirm');

        $book()->assertHasNoErrors();
        $book()->assertHasNoErrors();
        $book()->assertHasErrors('time')->assertSee('acabou de ser reservado')->assertSee('09:30');
        $this->assertCount(2, Booking::query()->pluck('professional_id')->unique());

        $this->createBusiness('b')->run(function (): void {
            $procedure = $this->createProcedure();
            app(ReserveTime::class)->booking($this->createProfessional($procedure), $procedure, $this->at('09:00'), self::ANA);
            $this->assertSame(1, Booking::query()->count());
        });
        $this->assertDatabaseCount('customers', 2);
    }

    public function test_a_chosen_professional_who_leaves_is_never_replaced_in_silence(): void
    {
        $other = $this->createProfessional($this->procedure, 'Caio');

        $leaves = [
            'deactivated' => fn () => $this->professional->update(['active' => false]),
            'sem o procedimento' => fn () => $this->professional->procedures()->detach($this->procedure),
        ];

        foreach ($leaves as $leave) {
            $page = $this->fillPage($this->professional->id)->assertSee('Seus dados');
            $leave();

            $page->call('confirm')
                ->assertHasErrors('time')
                ->assertSee('O profissional escolhido não está mais disponível')
                ->assertSee('Com quem?')
                ->assertSee('Caio');
            $this->assertDatabaseCount('bookings', 0);

            $this->professional->update(['active' => true]);
            $this->professional->procedures()->syncWithoutDetaching($this->procedure);
        }

        $this->professional->update(['active' => false]);
        $page->set('professionalId', $other->id)
            ->assertDontSee('não está mais disponível')
            ->set('time', '09:00')
            ->call('confirm')
            ->assertHasNoErrors();
        $this->assertSame($other->id, Booking::query()->sole()->professional_id);
    }

    public function test_the_only_professional_is_not_replaced_after_being_shown(): void
    {
        $page = $this->fillPage()->assertSee('Seus dados')->assertSee($this->professional->name);

        $this->createProfessional($this->procedure, 'Caio');
        $this->professional->update(['active' => false]);

        $page->call('confirm')->assertHasErrors('time')->assertSee('Com quem?');
        $this->assertDatabaseCount('bookings', 0);

        $page->call('back')->assertSee('O que você quer fazer?');
    }

    public function test_back_skips_the_professional_step_only_when_there_is_no_choice(): void
    {
        Livewire::test(Schedule::class)
            ->set('procedureId', $this->procedure->id)
            ->assertSee('Que dia?')
            ->call('back')
            ->assertSee('O que você quer fazer?');

        $this->createProfessional($this->procedure, 'Caio');

        $this->fillPage($this->professional->id)
            ->call('back')->assertSee('Que horas?')
            ->call('back')->assertSee('Que dia?')
            ->call('back')->assertSee('Com quem?')
            ->call('back')->assertSee('O que você quer fazer?');
    }

    public function test_page_refuses_bad_input_and_ids_of_another_business(): void
    {
        $foreign = $this->createBusiness('b')->run(function (): Procedures {
            $procedure = $this->createProcedure('Segredo');
            $this->createProfessional($procedure);

            return $procedure;
        });

        Livewire::test(Schedule::class)
            ->assertDontSee('Segredo')
            ->set('procedureId', $foreign->id)
            ->set(['date' => self::DATE, 'time' => '09:00', ...self::ANA])
            ->assertDontSee('Segredo')
            ->call('confirm')
            ->assertHasErrors('time');

        Livewire::test(Schedule::class)
            ->set('procedureId', $this->procedure->id)
            ->set('date', '../../etc')
            ->assertSee('Que dia?')
            ->set(['date' => self::DATE, 'time' => '09:00', 'name' => ' ', 'phone' => 'abc', 'email' => 'x'])
            ->call('confirm')
            ->assertHasErrors(['name', 'phone', 'email']);
        $this->assertDatabaseCount('bookings', 0);

        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(Schedule::class)->set('bookingId', 'other');
    }

    public function test_unknown_subdomain_goes_back_to_the_central_domain_with_the_port(): void
    {
        tenancy()->end();

        $this->get('http://missing.localhost:8000/c/agendar')->assertRedirect('http://localhost:8000');
        $this->get('http://localhost:8000/')->assertOk();
    }

    public function test_demo_exists_only_in_a_local_install(): void
    {
        tenancy()->end();
        $this->seed(DatabaseSeeder::class);
        $this->assertDatabaseCount('users', 0);

        $this->app->detectEnvironment(fn (): string => 'local');
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);
        $this->assertDatabaseCount('users', 2);

        $this->get('http://studio-demo.localhost:8000/')->assertOk()->assertSee('Studio Demo');
        tenancy()->end();
        $this->get('http://studio-demo.localhost:8000/c/agendar')->assertOk()->assertSee('Coloração')->assertDontSee('Troca de óleo');
    }

    /**
     * @return Testable<Schedule>
     */
    private function fillPage(?int $professionalId = null): Testable
    {
        $page = Livewire::test(Schedule::class)->set('procedureId', $this->procedure->id);
        if (! is_null($professionalId)) {
            $page->set('professionalId', $professionalId);
        }

        return $page->set('date', self::DATE)->set('time', '09:00')->set(self::ANA);
    }

    /**
     * @param  array{name: string, phone: string, email: string}  $customer
     */
    private function reserve(string $time, array $customer = self::ANA): Booking
    {
        return $this->reserveAt($this->at($time), $customer);
    }

    /**
     * @param  array{name: string, phone: string, email: string}  $customer
     */
    private function reserveAt(CarbonImmutable $startsAt, array $customer = self::ANA): Booking
    {
        return app(ReserveTime::class)->booking($this->professional, $this->procedure, $startsAt, $customer);
    }

    private function block(string $starts, string $ends): Booking
    {
        return app(ReserveTime::class)->block($this->professional, $this->at($starts), $this->at($ends));
    }

    private function at(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse(self::DATE.' '.$time, 'America/Sao_Paulo');
    }

    /**
     * @param  class-string<DomainException>  $expected
     */
    private function assertRefused(callable $write, string $expected = DomainException::class): void
    {
        try {
            $write();
        } catch (DomainException $exception) {
            $this->assertInstanceOf($expected, $exception);

            return;
        }

        $this->fail('The request should have been refused.');
    }
}
