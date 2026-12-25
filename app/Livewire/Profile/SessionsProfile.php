<?php

declare(strict_types=1);

namespace App\Livewire\Profile;

use App\Livewire\Concerns\InteractsWithTenant;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

final class SessionsProfile extends Component
{
    use InteractsWithTenant;

    /** A ordem importa: o iPhone também diz "Mac OS X", e o Chrome também diz "Safari". */
    private const array PLATFORMS = ['iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows', 'Mac OS X' => 'macOS', 'Linux' => 'Linux'];

    private const array BROWSERS = ['Edg' => 'Edge', 'OPR/' => 'Opera', 'Firefox' => 'Firefox', 'FxiOS' => 'Firefox', 'Chrome' => 'Chrome', 'CriOS' => 'Chrome', 'Safari' => 'Safari'];

    /**
     * @param  array<string, string>  $names
     */
    private function firstMatch(string $userAgent, array $names): string
    {
        foreach ($names as $needle => $name) {
            if (str_contains($userAgent, $needle)) {
                return $name;
            }
        }

        return 'Desconhecido';
    }

    public function render(): View
    {
        $sessions = [];
        foreach (DB::table('sessions')->where('user_id', auth()->id())->orderByDesc('last_activity')->get() as $session) {
            $userAgent = (string) $session->user_agent;
            $sessions[] = [
                'device' => $this->firstMatch($userAgent, self::PLATFORMS).', '.$this->firstMatch($userAgent, self::BROWSERS),
                'ip_address' => $session->ip_address,
                'is_current' => $session->id === session()->getId(),
                'last_active' => Carbon::createFromTimestamp($session->last_activity)->diffForHumans(),
            ];
        }

        return view('livewire.profile.sessions-profile', ['sessions' => $sessions]);
    }
}
