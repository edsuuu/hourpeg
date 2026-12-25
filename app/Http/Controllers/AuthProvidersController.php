<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Livewire\Actions\Logout;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

final class AuthProvidersController extends Controller
{
    private const int ENTRY_SECONDS = 60;

    /**
     * Endereço por onde a pessoa já autenticada entra. A sessão vale por host, então quem é de um
     * negócio leva um token de uso único para o subdomínio dele.
     */
    public static function enter(User $user, bool $remember = false): string
    {
        if (is_null($user->tenant_id)) {
            Auth::login($user, $remember);

            return route('dashboard');
        }

        $token = encrypt([
            'user_id' => $user->id,
            'tenant_id' => $user->tenant_id,
            'remember' => $remember,
            'password' => Auth::hashPasswordForCookie($user->password),
            'nonce' => Str::random(40),
            'expires' => now()->addSeconds(self::ENTRY_SECONDS)->getTimestamp(),
        ]);
        $domain = $user->tenant->domain->domain.'.'.config('app.base_domain');

        return tenant_route($domain, 'auth-redirect', ['token' => $token]);
    }

    public function authTenant(string $token): RedirectResponse
    {
        try {
            $entry = decrypt($token);
        } catch (DecryptException) {
            return $this->refuseEntry('unreadable token');
        }

        if ($entry['tenant_id'] !== tenant('id') || now()->getTimestamp() >= $entry['expires']) {
            return $this->refuseEntry('token expired or from another business');
        }

        $user = User::query()->where('tenant_id', tenant('id'))->find($entry['user_id']);
        if (is_null($user) || ! hash_equals(Auth::hashPasswordForCookie($user->password), $entry['password'])) {
            return $this->refuseEntry('password changed after the token or user outside the business');
        }

        if (! Cache::add("entry:{$entry['nonce']}", true, self::ENTRY_SECONDS * 2)) {
            return $this->refuseEntry('token already used');
        }

        Auth::login($user, $entry['remember']);

        return redirect()->route('dashboard_tenant');
    }

    public function googleAuth(): SymfonyRedirectResponse
    {
        abort_if(blank(config('services.google.client_id')), 404);

        return Socialite::driver('google')->redirect();
    }

    public function googleCallback(): RedirectResponse
    {
        abort_if(blank(config('services.google.client_id')), 404);

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            Log::channel('daily')->warning('[WARN] Google callback refused', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return $this->refuseGoogle('Não foi possível entrar com o Google. Tente de novo.');
        }

        if (($googleUser->getRaw()['email_verified'] ?? false) !== true) {
            return $this->refuseGoogle('O Google ainda não verificou esse e-mail.');
        }

        $user = User::query()->where('google_id', $googleUser->getId())->first()
            ?? User::query()->where('email', mb_strtolower((string) $googleUser->getEmail()))->whereNull('google_id')->first();
        if (is_null($user)) {
            return $this->refuseGoogle('Não existe conta com esse e-mail do Google.');
        }

        if (is_null($user->google_id)) {
            $this->linkGoogle($user, (string) $googleUser->getId());
        }

        return redirect(self::enter($user, true));
    }

    public function logout(Logout $logout): RedirectResponse
    {
        $logout();

        return redirect()->route('login');
    }

    /**
     * O cadastro não confirma o e-mail: a senha pode ser de quem cadastrou o endereço de outra pessoa.
     * Trocá-la derruba também as sessões abertas, pelo middleware AuthenticateSession.
     */
    private function linkGoogle(User $user, string $googleId): void
    {
        $data = ['google_id' => $googleId];
        if (is_null($user->email_verified_at)) {
            $data += [
                'email_verified_at' => now(),
                'password' => Str::random(60),
                'remember_token' => Str::random(60),
            ];
        }

        $user->forceFill($data)->save();
    }

    private function refuseEntry(string $reason): RedirectResponse
    {
        Log::channel('daily')->info('[INFO] entry refused', ['tenant_id' => tenant('id'), 'reason' => $reason]);

        return redirect()->route('login');
    }

    private function refuseGoogle(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['google' => $message]);
    }
}
