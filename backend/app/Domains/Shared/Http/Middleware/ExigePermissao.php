<?php

namespace App\Domains\Shared\Http\Middleware;

use App\Domains\Shared\Tenancy\Sessao;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Uso nas rotas: ->middleware('exige') só exige login; 'exige:modulo.cadastros,acao.excluir' exige permissões. */
class ExigePermissao
{
    public function handle(Request $request, Closure $next, string ...$permissoes): Response
    {
        $s = $request->attributes->get('sessao');
        if (! $s instanceof Sessao) {
            return response()->json(['erro' => 'Faça login.'], 401);
        }
        $falta = array_values(array_diff($permissoes, $s->permissoes));
        if ($falta) {
            return response()->json(['erro' => 'Seu perfil não tem permissão para isso.', 'falta' => $falta], 403);
        }

        return $next($request);
    }
}
