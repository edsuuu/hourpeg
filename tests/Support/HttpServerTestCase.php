<?php

declare(strict_types=1);

namespace Tests\Support;

use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * Sobe o servidor do PHP com 8 workers numa porta livre de 4720 a 4729 e um banco só desta execução.
 * Com DB_CONNECTION=mysql usa o banco configurado, que é apagado e recriado.
 *
 * Não usa `php artisan serve`: em APP_ENV=testing ele não trata sinais e, ao morrer, deixa os workers.
 */
abstract class HttpServerTestCase extends TestCase
{
    use CreatesBusiness;

    private const array PORTS = [4720, 4721, 4722, 4723, 4724, 4725, 4726, 4727, 4728, 4729];

    private const int BOOT_SECONDS = 20;

    protected int $port = 0;

    protected ?Process $server = null;

    /** @var list<int> */
    private array $workers = [];

    private ?string $databaseFile = null;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') === 'sqlite') {
            $this->databaseFile = storage_path('framework/testing/http-'.Str::ulid().'.sqlite');
            touch($this->databaseFile);
            config(['database.connections.sqlite.database' => $this->databaseFile]);
            DB::purge();
        }

        Artisan::call('migrate:fresh', ['--force' => true]);
    }

    protected function tearDown(): void
    {
        $this->stopServer();

        if (is_null($this->databaseFile)) {
            Artisan::call('migrate:fresh', ['--force' => true]);
            RefreshDatabaseState::$migrated = false;
        } else {
            DB::purge();
            foreach (['', '-wal', '-shm'] as $suffix) {
                if (file_exists($this->databaseFile.$suffix)) {
                    unlink($this->databaseFile.$suffix);
                }
            }
        }

        parent::tearDown();
    }

    /**
     * @param  array<string, string>  $environment
     */
    protected function startServer(array $environment = []): void
    {
        if (! file_exists(public_path('build/manifest.json'))) {
            throw new RuntimeException('public/build is missing. Run "composer setup" or "npm run build" first.');
        }

        register_shutdown_function($this->stopServer(...));
        pcntl_async_signals(true);
        pcntl_signal(SIGTERM, fn () => exit(143));

        foreach (self::PORTS as $port) {
            $socket = @stream_socket_server("tcp://127.0.0.1:{$port}");
            if ($socket === false) {
                continue;
            }
            fclose($socket);

            $this->port = $port;
            $this->server = new Process(
                [PHP_BINARY, '-S', "127.0.0.1:{$port}", base_path('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')],
                public_path(),
                [
                    'APP_ENV' => 'testing',
                    'APP_URL' => "http://localhost:{$port}",
                    'CACHE_STORE' => 'database',
                    'SESSION_DRIVER' => 'database',
                    'PHP_CLI_SERVER_WORKERS' => '8',
                    ...(is_null($this->databaseFile) ? [] : ['DB_DATABASE' => $this->databaseFile]),
                    ...$environment,
                ],
            );
            $this->server->setTimeout(null)->disableOutput()->start();

            if ($this->isServerUp()) {
                // Anotados já: se o processo principal cair, o sistema não diz mais de quem eles eram.
                $this->workers = $this->childrenOfServer();

                return;
            }
            $this->stopServer();
        }

        throw new RuntimeException('No free port between 4720 and 4729 for the test server.');
    }

    /**
     * @param  PendingRequest|null  $request  requisição de um Http::pool(), quando houver
     */
    protected function visitor(string $slug, CookieJar $cookies, ?PendingRequest $request = null): PendingRequest
    {
        return ($request ?? Http::createPendingRequest())
            ->baseUrl("http://127.0.0.1:{$this->port}")
            ->withHeaders(['Host' => "{$slug}.localhost:{$this->port}"])
            ->withOptions(['cookies' => $cookies])
            ->withoutRedirecting()
            ->timeout(60);
    }

    /**
     * O pedido que o navegador faria a partir da página aberta.
     *
     * @param  array<string, mixed>  $updates
     * @return array{string, array<string, mixed>} caminho e corpo
     */
    protected function livewireUpdate(Response $page, string $component, array $updates, string $method): array
    {
        preg_match('/data-update-uri="([^"]+)"/', $page->body(), $uri);
        preg_match('/name="csrf-token" content="([^"]+)"/', $page->body(), $token);
        preg_match_all('/wire:snapshot="([^"]+)"/', $page->body(), $found);

        foreach ($found[1] as $encoded) {
            $snapshot = html_entity_decode($encoded, ENT_QUOTES);
            if (json_decode($snapshot, true, 512, JSON_THROW_ON_ERROR)['memo']['name'] !== $component) {
                continue;
            }

            return [parse_url($uri[1], PHP_URL_PATH), [
                '_token' => $token[1],
                'components' => [[
                    'snapshot' => $snapshot,
                    'updates' => (object) $updates,
                    'calls' => [['path' => '', 'method' => $method, 'params' => []]],
                ]],
            ]];
        }

        throw new RuntimeException("The page does not have the component {$component}: HTTP {$page->status()}.");
    }

    protected function stopServer(): void
    {
        foreach ([...$this->workers, ...$this->childrenOfServer()] as $worker) {
            posix_kill($worker, SIGTERM);
        }
        $this->workers = [];

        $this->server?->stop();
        $this->server = null;
    }

    /**
     * @return list<int>
     */
    private function childrenOfServer(): array
    {
        $pid = $this->server?->getPid();
        if (is_null($pid)) {
            return [];
        }

        $search = new Process(['pgrep', '-P', (string) $pid]);
        $search->run();

        return array_map(intval(...), array_values(array_filter(explode("\n", $search->getOutput()))));
    }

    private function isServerUp(): bool
    {
        $deadline = microtime(true) + self::BOOT_SECONDS;
        while ($this->server->isRunning() && microtime(true) < $deadline) {
            try {
                if (Http::timeout(5)->get("http://127.0.0.1:{$this->port}/up")->successful()) {
                    return $this->server->isRunning();
                }
            } catch (ConnectionException) {
                usleep(100_000);
            }
        }

        return false;
    }
}
