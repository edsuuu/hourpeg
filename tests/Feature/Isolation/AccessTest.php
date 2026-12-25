<?php

declare(strict_types=1);

namespace Tests\Feature\Isolation;

use App\Models\User;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Tests\Support\HttpServerTestCase;

/**
 * Servidor de verdade, com o cookie de sessão de um negócio apresentado no subdomínio do outro.
 */
final class AccessTest extends HttpServerTestCase
{
    private const array PAGES = ['dashboard', 'negocio', 'usuarios', 'produtos', 'procedimentos', 'perfil', 'profissionais', 'folgas', 'bloqueios', 'regras'];

    private CookieJar $cookies;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->createOwner($this->createBusiness('a'));
        $this->createBusiness('b');
        $this->startServer();
        $this->cookies = new CookieJar;
    }

    public function test_the_session_of_one_business_is_refused_in_the_other(): void
    {
        $this->assertStringContainsString('/login', $this->visitor('a', $this->cookies)->get('/dashboard')->header('Location'));
        $this->login();

        foreach (self::PAGES as $page) {
            $this->assertSame(200, $this->visitor('a', $this->cookies)->get("/{$page}")->status(), "a: {$page}");
            $this->assertSame(403, $this->visitor('b', $this->cookies)->get("/{$page}")->status(), "b: {$page}");
        }
        $this->assertSame(403, $this->central()->get('/dashboard')->status());

        $page = $this->visitor('a', $this->cookies)->get('/perfil');
        [$uri, $body] = $this->livewireUpdate($page, 'profile.edit-profile', ['name' => 'Invasora'], 'saveProfile');
        $this->assertSame(403, $this->visitor('b', $this->cookies)->withHeaders(['X-Livewire' => '1'])->post($uri, $body)->status());
        $this->assertNotSame('Invasora', $this->owner->refresh()->name);

        [$uri, $body] = $this->livewireUpdate($page, 'profile.edit-profile', ['name' => 'Ana Souza'], 'saveProfile');
        $this->assertSame(200, $this->visitor('a', $this->cookies)->withHeaders(['X-Livewire' => '1'])->post($uri, $body)->status());
        $this->assertSame('Ana Souza', $this->owner->refresh()->name);
    }

    public function test_the_owner_logs_out_in_the_subdomain(): void
    {
        $this->login();
        $page = $this->visitor('a', $this->cookies)->get('/dashboard');
        preg_match('/name="csrf-token" content="([^"]+)"/', $page->body(), $token);

        $this->assertSame(302, $this->visitor('a', $this->cookies)->asForm()->post('/logout', ['_token' => $token[1]])->status());
        $this->assertSame(302, $this->visitor('a', $this->cookies)->get('/dashboard')->status());
    }

    public function test_the_reset_link_is_created_after_the_answer(): void
    {
        [$uri, $body] = $this->livewireUpdate($this->central()->get('/esqueci-senha'), 'auth.forgot-password', ['email' => $this->owner->email], 'send');
        $this->assertSame(200, $this->central()->withHeaders(['X-Livewire' => '1'])->post($uri, $body)->status());

        $deadline = microtime(true) + 5;
        while (DB::table('password_reset_tokens')->doesntExist() && microtime(true) < $deadline) {
            usleep(50_000);
        }
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $this->owner->email]);
    }

    /**
     * Do formulário do domínio central até o painel, seguindo a chave de uso único.
     */
    private function login(): Response
    {
        [$uri, $body] = $this->livewireUpdate($this->central()->get('/login'), 'auth.form-login', ['email' => $this->owner->email, 'password' => 'password'], 'login');
        $response = $this->central()->withHeaders(['X-Livewire' => '1'])->post($uri, $body);
        $entry = (string) $response->json('components.0.effects.redirect');
        $this->assertStringStartsWith("http://a.localhost:{$this->port}/", $entry);

        $response = $this->visitor('a', $this->cookies)->get(substr($entry, strlen("http://a.localhost:{$this->port}")));
        $this->assertSame(302, $response->status());

        return $response;
    }

    private function central(): PendingRequest
    {
        return $this->visitor('a', $this->cookies)->replaceHeaders(['Host' => "localhost:{$this->port}"]);
    }
}
