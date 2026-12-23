<?php

declare(strict_types=1);

namespace App\Concerns;

use Closure;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

trait RunsActions
{
    /**
     * Chama uma action a partir da tela. Recusa de regra vira aviso com a mensagem
     * da exceção; erro de validação segue para o campo; recusa de permissão segue
     * como 403; o resto vai para o log.
     *
     * @param  Closure(): void  $action
     *
     * @throws ValidationException
     * @throws AuthorizationException
     */
    private function runAction(Closure $action): bool
    {
        try {
            $action();

            return true;
        } catch (ValidationException|AuthorizationException $exception) {
            throw $exception;
        } catch (DomainException $domainException) {
            Log::channel('daily')->info('[INFO] ação recusada', [
                'message' => $domainException->getMessage(),
                'user_id' => Auth::id(),
            ]);

            $this->dispatch('toast', variant: 'danger', text: $domainException->getMessage());
        } catch (Throwable $throwable) {
            Log::channel('daily')->error('[ERRO] falha ao executar ação da tela', [
                'exception' => $throwable,
                'component' => self::class,
                'user_id' => Auth::id(),
            ]);

            $this->dispatch('toast', variant: 'danger', text: str_contains($throwable->getMessage(), 'database is locked')
                ? 'Sistema ocupado. Nada foi gravado, tente de novo.'
                : 'Não deu certo. Nada foi gravado, tente de novo.');
        }

        return false;
    }
}
