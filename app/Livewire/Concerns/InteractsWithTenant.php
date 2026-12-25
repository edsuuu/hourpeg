<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use Closure;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Para tela de quem está logado: negócio no subdomínio dele, administração no domínio central.
 */
trait InteractsWithTenant
{
    /**
     * Roda a cada pedido, inclusive quando o componente é montado pelo painel lateral.
     */
    public function bootInteractsWithTenant(): void
    {
        abort_unless(auth()->check() && auth()->user()->tenant_id === tenant('id'), 403);
    }

    /**
     * A falha vai para o log e a tela mostra o aviso em 'form'.
     */
    private function persisted(Closure $write): bool
    {
        try {
            $write();
            $this->dispatch('saved');

            return true;
        } catch (Throwable $exception) {
            Log::channel('daily')->error('[ERROR] failed to save from the panel', [
                'component' => static::class,
                'tenant_id' => tenant('id'),
                'user_id' => auth()->id(),
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);
            $this->addError('form', 'Não foi possível salvar agora. Tente de novo.');

            return false;
        }
    }
}
