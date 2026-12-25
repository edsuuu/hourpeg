<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class CepFinderService
{
    private const int TIMEOUT_SECONDS = 3;

    /**
     * Tenta cada serviço de config('services.cep.urls'). Nulo quando nenhum respondeu com o endereço.
     *
     * @return array{street: string, neighborhood: string, city: string, uf: string}|null
     */
    public function find(string $cep): ?array
    {
        $digits = (string) preg_replace('/\D/', '', $cep);
        if (strlen($digits) !== 8) {
            return null;
        }

        foreach (config('services.cep.urls') as $url) {
            try {
                $response = Http::timeout(self::TIMEOUT_SECONDS)->get(sprintf($url, $digits));
            } catch (ConnectionException $exception) {
                Log::channel('daily')->warning('[WARN] CEP lookup is down', [
                    'host' => parse_url($url, PHP_URL_HOST),
                    'message' => $exception->getMessage(),
                ]);

                continue;
            }

            $city = $response->json('localidade') ?? $response->json('city');
            if (! $response->successful() || blank($city)) {
                continue;
            }

            return [
                'street' => (string) ($response->json('logradouro') ?? $response->json('street')),
                'neighborhood' => (string) ($response->json('bairro') ?? $response->json('neighborhood')),
                'city' => (string) $city,
                'uf' => (string) ($response->json('uf') ?? $response->json('state')),
            ];
        }

        return null;
    }
}
