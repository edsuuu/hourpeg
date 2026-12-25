<?php

declare(strict_types=1);

namespace App\Livewire\Agenda;

use App\Models\Booking;
use Carbon\CarbonImmutable;
use Closure;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Throwable;

trait InteractsWithAgenda
{
    /** 'HH:MM' em múltiplo de 5 minutos, a grade de booking_slots. */
    private const string ALIGNED_TIME = 'regex:/^([01]\d|2[0-3]):[0-5][05]$/';

    #[Locked]
    public string $notice = '';

    /** O painel lateral de criar e editar da tela. */
    #[Locked]
    public bool $formOpen = false;

    /**
     * Só o dono, no subdomínio dele. Roda a cada pedido, também se a tela for montada fora da rota.
     */
    public function bootInteractsWithAgenda(): void
    {
        abort_unless(! is_null(tenant()) && auth()->user()?->tenant_id === tenant('id'), 403);
    }

    public function openForm(): void
    {
        $this->resetErrorBag();
        $this->notice = '';
        $this->formOpen = true;
    }

    public function closeForm(): void
    {
        $this->resetErrorBag();
        $this->formOpen = false;
    }

    /**
     * O aviso de antes sai, e a tela leva a pessoa ao campo que validate() recusou. O nome do parâmetro é o que o Livewire passa.
     */
    public function exceptionInteractsWithAgenda(Throwable $e): void
    {
        if ($e instanceof ValidationException) {
            $this->notice = '';
            $this->dispatch('feedback');
        }
    }

    /**
     * A recusa de negócio (DomainException) aparece na tela; qualquer outra falha vai para o log.
     */
    private function write(string $notice, Closure $write): bool
    {
        $this->notice = '';
        $this->resetErrorBag();
        $this->dispatch('feedback');

        try {
            $write();
        } catch (DomainException $exception) {
            Log::channel('daily')->info('[INFO] agenda write refused', [
                'tenant_id' => tenant('id'),
                'component' => self::class,
                'reason' => $exception->getMessage(),
            ]);
            $this->addError('form', $exception->getMessage());

            return false;
        } catch (Throwable $exception) {
            Log::channel('daily')->error('[ERROR] failed to write to the agenda', [
                'tenant_id' => tenant('id'),
                'component' => self::class,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);
            $this->addError('form', 'Não foi possível salvar agora. Tente de novo.');

            return false;
        }

        Log::channel('daily')->info('[INFO] agenda changed', [
            'tenant_id' => tenant('id'),
            'user_id' => auth()->id(),
            'component' => self::class,
            'action' => $notice,
        ]);
        $this->notice = $notice;

        return true;
    }

    /**
     * Reservas ou bloqueios confirmados que ainda não terminaram.
     */
    private function upcoming(string $kind): Builder
    {
        return Booking::query()
            ->with('professional')
            ->where('kind', $kind)
            ->where('status', Booking::STATUS_CONFIRMED)
            ->where('ends_at', '>', CarbonImmutable::now()->utc())
            ->orderBy('starts_at');
    }
}
