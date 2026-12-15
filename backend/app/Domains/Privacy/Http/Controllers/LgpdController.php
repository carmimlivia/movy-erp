<?php

namespace App\Domains\Privacy\Http\Controllers;

use App\Domains\Audit\Auditor;
use App\Domains\Shared\Http\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Direitos do titular (LGPD, art. 18). */
class LgpdController extends Controller
{
    /** Cópia dos dados do titular (art. 18, II). */
    public function titular(string $id): JsonResponse
    {
        validator(['id' => $id], ['id' => 'uuid'])->validate();
        $p = DB::selectOne('SELECT nome, tipo, documento, uf, email, telefone, criado_em, anonimizado_em FROM movy.pessoa WHERE id = ?', [$id]);
        if (! $p) {
            return $this->erro('Não encontrado.', 404);
        }
        $cons = DB::select('SELECT finalidade, concedido, quando FROM movy.lgpd_consentimento WHERE pessoa_id = ? ORDER BY quando', [$id]);
        $notas = DB::selectOne('SELECT count(*)::int AS n FROM movy.nota_fiscal WHERE pessoa_id = ?', [$id])->n;
        DB::insert("INSERT INTO movy.lgpd_solicitacao (tenant_id, pessoa_id, tipo, atendida_em, atendida_por) VALUES (movy.tenant_atual(), ?, 'acesso', now(), movy.usuario_atual())", [$id]);
        Auditor::registrar('lgpd', ['tipo' => 'acesso', 'pessoa' => $id]);

        return response()->json(['dados' => $p, 'consentimentos' => $cons, 'notas_fiscais' => $notas, 'observacao' => 'Notas fiscais são guardadas pelo prazo legal.']);
    }

    public function consentimento(Request $request, string $id): JsonResponse
    {
        validator(['id' => $id], ['id' => 'uuid'])->validate();
        $b = $request->validate(['finalidade' => ['required', 'in:marketing'], 'concedido' => ['required', 'boolean'], 'canal' => ['nullable', 'string', 'max:40']]);
        DB::insert(
            'INSERT INTO movy.lgpd_consentimento (tenant_id, pessoa_id, finalidade, concedido, canal, registrado_por) VALUES (movy.tenant_atual(), ?, ?, ?, ?, movy.usuario_atual())',
            [$id, $b['finalidade'], $b['concedido'] ? 'true' : 'false', $b['canal'] ?? null]
        );
        if (! $b['concedido']) {
            DB::insert("INSERT INTO movy.lgpd_solicitacao (tenant_id, pessoa_id, tipo, atendida_em, atendida_por) VALUES (movy.tenant_atual(), ?, 'revogacao', now(), movy.usuario_atual())", [$id]);
        }

        return response()->json(['ok' => true]);
    }

    public function anonimizar(string $id): JsonResponse
    {
        validator(['id' => $id], ['id' => 'uuid'])->validate();
        DB::select('SELECT movy.lgpd_anonimizar(?)', [$id]);
        Auditor::registrar('lgpd', ['tipo' => 'anonimizacao', 'pessoa' => $id]);

        return response()->json(['ok' => true]);
    }
}
