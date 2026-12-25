<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\BookingCancelled;
use App\Mail\BookingConfirmed;
use App\Mail\BookingReminder;
use App\Mail\BookingRescheduled;
use App\Mail\BusinessBookingCancelled;
use App\Mail\BusinessBookingCreated;
use App\Mail\BusinessBookingRescheduled;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesBooking;
use Tests\TestCase;

/**
 * O nome do produto vem só de APP_NAME: trocado aqui, aparece em toda tela e e-mail.
 */
final class ProductNameTest extends TestCase
{
    use CreatesBooking;
    use RefreshDatabase;

    private const string NAME = 'Zyxelim 4821';

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.name' => self::NAME]);
    }

    public function test_central_and_access_screens_show_the_product_name(): void
    {
        foreach (['/', '/login', '/cadastro', '/esqueci-senha', '/resetar-senha/abc'] as $path) {
            $this->assertNamed("http://localhost{$path}", ['title', 'header', 'footer']);
        }

        $this->actingAs($this->createAdmin());
        foreach (['/dashboard', '/tenants', '/usuarios', '/perfil'] as $path) {
            $this->assertNamed("http://localhost{$path}", ['title', 'header', 'footer']);
        }
    }

    public function test_panel_screens_show_the_product_name(): void
    {
        $this->openBusiness();
        $booking = $this->book('10:00');
        $this->actingAs($this->createOwner($this->tenant));

        $paths = ['dashboard', 'agenda', "agenda/{$booking->id}", 'clientes', 'profissionais', "profissionais/{$this->professional->id}/expediente",
            'folgas', 'bloqueios', 'regras', 'procedimentos', 'produtos', 'usuarios', 'perfil'];
        foreach ($paths as $path) {
            $this->assertNamed("http://a.localhost/{$path}", ['title', 'header', 'footer']);
        }
    }

    /** O topo das páginas do negócio é do negócio: nelas o produto assina o título e o rodapé. */
    public function test_public_business_pages_show_the_product_name(): void
    {
        $this->openBusiness();
        $booking = $this->book('10:00');
        $manage = $booking->manageUrl();
        tenancy()->end();

        foreach (['http://a.localhost/', 'http://a.localhost/c/agendar', $manage] as $url) {
            $this->assertNamed($url, ['title', 'footer']);
        }
    }

    public function test_every_email_shows_the_product_name(): void
    {
        $this->openBusiness();
        $booking = $this->book('10:00');

        $mails = [BookingConfirmed::class, BookingRescheduled::class, BookingCancelled::class, BookingReminder::class,
            BusinessBookingCreated::class, BusinessBookingRescheduled::class, BusinessBookingCancelled::class];
        foreach ($mails as $mail) {
            $html = (new $mail($booking))->render();

            $this->assertStringContainsString(self::NAME, $this->section($html, 'title'), $mail);
            $this->assertStringContainsString('Feito com '.self::NAME, $html, $mail);
        }

        $reset = (string) (new ResetPassword('abc'))->toMail($this->createOwner($this->tenant))->render();
        $this->assertGreaterThanOrEqual(2, mb_substr_count($reset, self::NAME), 'password email: header and footer');
    }

    /**
     * @param  list<string>  $sections
     */
    private function assertNamed(string $url, array $sections): void
    {
        $html = $this->get($url)->assertOk()->getContent();

        foreach ($sections as $section) {
            $this->assertStringContainsString(self::NAME, $this->section($html, $section), "{$url}: {$section}");
        }
    }

    /** O primeiro título e cabeçalho do documento, e o último rodapé. */
    private function section(string $html, string $tag): string
    {
        preg_match_all("/<{$tag}\b[^>]*>(.*?)<\/{$tag}>/s", $html, $matches);

        if (empty($matches[1])) {
            return '';
        }

        return $tag === 'footer' ? end($matches[1]) : $matches[1][0];
    }
}
