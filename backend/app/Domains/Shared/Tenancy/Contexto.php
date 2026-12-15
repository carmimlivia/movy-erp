<?php

namespace App\Domains\Shared\Tenancy;

use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Define cliente (tenant) e usuário da transação atual.
 *
 * O Row Level Security do banco lê esses valores: mesmo que a aplicação erre um filtro,
 * o PostgreSQL não devolve nem aceita linhas de outro cliente.
 */
final class Contexto
{
    /** Roda $fn numa transação já com cliente e usuário definidos. */
    public static function comTenant(string $tenantId, ?string $usuarioId, Closure $fn): mixed
    {
        return DB::transaction(function () use ($tenantId, $usuarioId, $fn) {
            self::definir($tenantId, $usuarioId);

            return $fn();
        });
    }

    /** Define o contexto dentro de uma transação já aberta (vale até o COMMIT/ROLLBACK). */
    public static function definir(string $tenantId, ?string $usuarioId): void
    {
        DB::select("SELECT set_config('app.tenant_id', ?, true), set_config('app.usuario_id', ?, true)", [$tenantId, $usuarioId ?? '']);
    }

    /** Valor efetivo de um parâmetro do cliente (o que ele mudou ou o padrão do sistema). */
    public static function param(string $chave): ?string
    {
        return DB::selectOne('SELECT movy.param(?) AS v', [$chave])?->v;
    }
}
