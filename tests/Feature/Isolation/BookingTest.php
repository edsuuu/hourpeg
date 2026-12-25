<?php

declare(strict_types=1);

namespace Tests\Feature\Isolation;

use App\Actions\CancelBooking;
use App\Actions\RescheduleBooking;
use App\Actions\ReserveTime;
use App\Livewire\Clients\ManageBooking;
use App\Livewire\Clients\Schedule;
use App\Models\Booking;
use App\Models\Tenant;
use DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Support\CreatesBooking;
use Tests\TestCase;

/**
 * Componentes públicos: Schedule e ManageBooking.
 */
final class BookingTest extends TestCase
{
    use CreatesBooking, RefreshDatabase;

    private Booking $booking;

    private Tenant $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->openBusiness();
        $this->booking = $this->book('09:00');
        $this->other = $this->createBusinessWithOwner('b');
    }

    protected function tearDown(): void
    {
        tenancy()->end();

        parent::tearDown();
    }

    public function test_the_link_opens_only_with_its_token_and_on_its_business(): void
    {
        $url = $this->booking->manageUrl();
        $path = parse_url($url, PHP_URL_PATH);
        tenancy()->end();

        $this->assertStringStartsWith('http://a.localhost:8000/r/'.$this->booking->id.'/', $url);
        $this->get($url)->assertOk()->assertSee('Ana Lima');

        foreach ([
            str_replace('//a.', '//b.', $url),
            mb_substr($url, 0, -1).(str_ends_with($url, '0') ? '1' : '0'),
            'http://a.localhost:8000/r/'.'01arz3ndektsv4rrffq69g5fav'.'/'.basename($path),
        ] as $forged) {
            tenancy()->end();
            $this->get($forged)->assertNotFound()->assertDontSee('Ana Lima');
        }
    }

    public function test_a_block_has_no_link(): void
    {
        $block = app(ReserveTime::class)->block($this->professional, $this->at('14:00'), $this->at('15:00'));

        Livewire::test(ManageBooking::class, ['booking' => $block->id, 'token' => $block->manageToken()])->assertStatus(404);
    }

    public function test_a_page_of_one_business_replayed_on_another_changes_nothing(): void
    {
        $cancel = $this->manage($this->booking);
        $reschedule = $this->manage($this->booking)->set(['date' => self::DATE, 'time' => '14:00']);
        tenancy()->initialize($this->other);

        $cancel->call('cancel')->assertStatus(404);
        $reschedule->call('reschedule')->assertStatus(404);

        tenancy()->initialize($this->tenant);
        $this->assertSame(Booking::STATUS_CONFIRMED, $this->booking->refresh()->status);
        $this->assertHolds($this->booking, '09:00');
    }

    public function test_the_actions_do_not_reach_a_booking_of_another_business(): void
    {
        $startsAt = $this->at('14:00');
        tenancy()->initialize($this->other);

        foreach ([
            fn () => app(CancelBooking::class)->cancel($this->booking, Booking::BY_BUSINESS),
            fn () => app(RescheduleBooking::class)->reschedule($this->booking, $startsAt, Booking::BY_BUSINESS),
        ] as $write) {
            try {
                $write();
                $this->fail('The booking belongs to another business.');
            } catch (ModelNotFoundException|DomainException) {
            }
        }

        tenancy()->initialize($this->tenant);
        $this->assertHolds($this->booking, '09:00');
    }

    public function test_the_receipt_cannot_be_pointed_at_another_booking(): void
    {
        tenancy()->initialize($this->other);

        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(Schedule::class)->set('bookingId', $this->booking->id);
    }
}
