<?php

namespace App\Domains\Companies\Http\Controllers;

use App\Domains\Audit\Auditor;
use App\Domains\Shared\Http\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Parâmetros do sistema. A definição (o que existe e o padrão) é igual para todos os clientes;
 * cada cliente guarda só o que mudou.
 */
class ParametroController extends Controller
{
    public function index(): JsonResponse
    {
        $rows = DB::select(
            'SELECT d.chave, d.grupo, d.rotulo, d.tipo, array_to_json(d.opcoes) AS opcoes, d.padrao, d.ajuda,
                    coalesce(tp.valor, d.padrao) AS valor, tp.valor IS NOT NULL AS personalizado
               FROM movy.parametro_definicao d LEFT JOIN movy.tenant_parametro tp ON tp.chave = d.chave
              ORDER BY d.grupo, d.rotulo'
        );
        foreach ($rows as $r) {
            $r->opcoes = json_decode($r->opcoes ?? 'null');
        }

        return response()->json($rows);
    }

    public function update(Request $request, string $chave): JsonResponse
    {
        $valor = (string) $request->validate(['valor' => ['present', 'nullable', 'string', 'max:200']])['valor'];
        $d = DB::selectOne('SELECT chave, rotulo, tipo, array_to_json(opcoes) AS opcoes, padrao FROM movy.parametro_definicao WHERE chave = ?', [mb_substr($chave, 0, 60)]);
        if (! $d) {
            return $this->erro('Parâmetro inexistente.', 404);
        }
        $ok = match ($d->tipo) {
            'booleano' => in_array($valor, ['true', 'false'], true),
            'inteiro' => (bool) preg_match('/^\d{1,6}$/', $valor),
            'decimal' => (bool) preg_match('/^\d+(\.\d+)?$/', $valor),
            'lista' => in_array($valor, json_decode($d->opcoes ?? '[]', true), true),
            default => true,
        };
        if (! $ok) {
            return $this->erro("Valor inválido para {$d->rotulo}.");
        }
        if ($valor === $d->padrao) {
            DB::delete('DELETE FROM movy.tenant_parametro WHERE chave = ?', [$d->chave]);
        } else {
            DB::insert(
                'INSERT INTO movy.tenant_parametro (tenant_id, chave, valor, alterado_por) VALUES (movy.tenant_atual(), ?, ?, movy.usuario_atual())
                 ON CONFLICT (tenant_id, chave) DO UPDATE SET valor = EXCLUDED.valor, alterado_por = EXCLUDED.alterado_por, alterado_em = now()',
                [$d->chave, $valor]
            );
        }
        Auditor::registrar('parametro', ['chave' => $d->chave, 'valor' => $valor]);

        return response()->json(['chave' => $d->chave, 'valor' => $valor, 'personalizado' => $valor !== $d->padrao]);
    }
}
