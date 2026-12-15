<?php

namespace App\Domains\Shared\Http\Middleware;

use App\Domains\Shared\Security\Token;
use App\Domains\Shared\Tenancy\Contexto;
use App\Domains\Shared\Tenancy\Sessao;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lê o cookie de sessão. Com sessão válida, a requisição inteira roda numa transação
 * com o cliente e o usuário definidos no banco (Row Level Security).
 * Resposta de erro (4xx/5xx) desfaz tudo o que a requisição gravou.
 */
class AutenticarSessao
{
    public const COOKIE = 'movy_sessao';

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->cookie(self::COOKIE);
        if (! is_string($token) || strlen($token) < 20 || strlen($token) > 100) {
            return $next($request);
        }

        $s = DB::selectOne("SELECT * FROM movy.sessao_validar(decode(?, 'hex'))", [Token::hash($token)]);
        if (! $s) {
            return $next($request);
        }

        DB::beginTransaction();
        try {
            Contexto::definir($s->tenant_id, $s->usuario_id);
            $u = DB::selectOne(
                'SELECT u.nome, u.email, u.ativo, p.id AS perfil_id, p.nome AS perfil,
                        coalesce(json_agg(pp.permissao ORDER BY pp.permissao) FILTER (WHERE pp.permissao IS NOT NULL), \'[]\') AS perms
                   FROM movy.usuario u JOIN movy.perfil p ON p.id = u.perfil_id
                   LEFT JOIN movy.perfil_permissao pp ON pp.perfil_id = p.id
                  WHERE u.id = ? GROUP BY u.id, p.id',
                [$s->usuario_id]
            );
            if ($u && $u->ativo) {
                $request->attributes->set('sessao', new Sessao(
                    $s->sessao_id, $s->tenant_id, $s->usuario_id, $u->nome, $u->email, $u->perfil, $u->perfil_id,
                    json_decode($u->perms, true),
                ));
            }
            $response = $next($request);
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $response->getStatusCode() < 400 ? DB::commit() : DB::rollBack();

        return $response;
    }
}
