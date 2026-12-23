<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

final class EnsureUserIsActive
{
    /**
     * Fica no grupo web para valer também nas chamadas do Livewire: a sessão
     * aberta de quem foi desativado cai na requisição seguinte.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || $user->active) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Log::channel('daily')->info('[INFO] sessão encerrada de usuário desativado', ['user_id' => $user->id]);

        // O aviso vai no endereço: o fetch do Livewire consumiria uma mensagem em flash antes do navegador.
        return to_route('login', ['desativado' => 1]);
    }
}
