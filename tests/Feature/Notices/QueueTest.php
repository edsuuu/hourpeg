<?php

declare(strict_types=1);

namespace Tests\Feature\Notices;

use App\Actions\CancelBooking;
use App\Actions\RemindBookings;
use App\Actions\RescheduleBooking;
use App\Actions\ReserveTime;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Mime\Email;
use Tests\Support\CreatesBooking;
use Tests\TestCase;

final class QueueTest extends TestCase
{
    use CreatesBooking, RefreshDatabase;

    public function test_queue_work_sends_each_mail_with_its_own_business_and_the_queue_holds_no_token(): void
    {
        config(['queue.default' => 'database']);
        $this->openBusiness();
        $first = $this->book('09:00');
        $links = ['Negócio a' => $first->manageUrl()];
        $tokens = [$first->manageToken()];

        $other = $this->createBusinessWithOwner('b');
        $other->run(function () use (&$links, &$tokens): void {
            $procedure = $this->createProcedure();
            $booking = app(ReserveTime::class)->booking($this->createProfessional($procedure), $procedure, $this->at('09:00'), self::ANA);
            $links['Negócio b'] = $booking->manageUrl();
            $tokens[] = $booking->manageToken();
        });
        tenancy()->end();

        $this->travelTo($first->starts_at->subHours(3));
        app(RemindBookings::class)->remind();

        $payloads = DB::table('jobs')->pluck('payload');
        $this->assertCount(6, $payloads);
        foreach ($payloads as $payload) {
            $this->assertArrayHasKey('tenant_id', json_decode($payload, true, 512, JSON_THROW_ON_ERROR));
            foreach ($tokens as $token) {
                $this->assertStringNotContainsString($token, $payload);
            }
        }

        Artisan::call('queue:work', ['--stop-when-empty' => true, '--sleep' => 0]);

        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
        $this->assertNull(tenant());

        $sent = app('mail.manager')->mailer()->getSymfonyTransport()->messages()
            ->map(fn ($message): Email => $message->getOriginalMessage());
        $this->assertCount(6, $sent);

        foreach ($links as $business => $link) {
            $toCustomer = $sent->filter(fn (Email $mail): bool => str_contains($mail->getSubject(), $business)
                && $mail->getTo()[0]->getAddress() === self::ANA['email']);
            $this->assertCount(2, $toCustomer);
            foreach ($toCustomer as $mail) {
                $this->assertStringContainsString($link, $mail->getHtmlBody());
            }
        }
    }

    public function test_a_late_worker_does_not_remind_of_what_no_longer_holds(): void
    {
        config(['queue.default' => 'database']);
        $this->openBusiness();
        $cancelled = $this->book('09:00');
        $moved = $this->book('10:00');
        $started = $this->book('11:00');
        DB::table('jobs')->delete();

        $this->travelTo($cancelled->starts_at->subHours(3));
        $this->assertSame(3, app(RemindBookings::class)->remind());
        app(CancelBooking::class)->cancel($cancelled, Booking::BY_BUSINESS);
        app(RescheduleBooking::class)->reschedule($moved, $this->at('16:00', '2027-01-12'), Booking::BY_BUSINESS);
        $this->travelTo($started->starts_at);
        tenancy()->end();

        Artisan::call('queue:work', ['--stop-when-empty' => true, '--sleep' => 0]);

        $this->assertDatabaseCount('failed_jobs', 0);
        $subjects = app('mail.manager')->mailer()->getSymfonyTransport()->messages()
            ->map(fn ($message): string => $message->getOriginalMessage()->getSubject());
        $this->assertCount(4, $subjects);
        $this->assertEmpty($subjects->filter(fn (string $subject): bool => str_contains($subject, 'Lembrete')));
    }
}
