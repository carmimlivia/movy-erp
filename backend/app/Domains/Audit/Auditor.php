<?php

namespace App\Domains\Audit;

use Illuminate\Support\Facades\DB;

/**
 * Registro de auditoria. A tabela é imutável no banco (gatilho + REVOKE):
 * nem a aplicação consegue alterar ou apagar o que foi gravado.
 */
final class Auditor
{
    /** @param array<string, mixed> $detalhe Nunca passe senha, token ou dado pessoal aqui. */
    public static function registrar(string $acao, array $detalhe = [], ?string $ip = null): void
    {
        DB::insert(
            'INSERT INTO movy.auditoria (tenant_id, usuario_id, acao, detalhe, ip) VALUES (movy.tenant_atual(), movy.usuario_atual(), ?, ?::jsonb, ?::inet)',
            [$acao, json_encode($detalhe ?: new \stdClass, JSON_UNESCAPED_UNICODE), $ip ?? request()?->ip()]
        );
    }
}
