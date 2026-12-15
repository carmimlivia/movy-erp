<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Audit\Auditor;
use App\Domains\Shared\Http\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PerfilController extends Controller
{
    public function index(): JsonResponse
    {
        $rows = DB::select(
            "SELECT p.id, p.nome, coalesce(json_agg(pp.permissao ORDER BY pp.permissao) FILTER (WHERE pp.permissao IS NOT NULL), '[]') AS permissoes
               FROM movy.perfil p LEFT JOIN movy.perfil_permissao pp ON pp.perfil_id = p.id GROUP BY p.id ORDER BY p.nome"
        );

        return response()->json(array_map(fn ($r) => ['id' => $r->id, 'nome' => $r->nome, 'permissoes' => json_decode($r->permissoes)], $rows));
    }

    /** Lista de permissões existentes (para montar a matriz de perfis). */
    public function permissoes(): JsonResponse
    {
        return response()->json(DB::select('SELECT * FROM movy.permissao ORDER BY chave'));
    }

    public function salvarPermissoes(Request $request, string $id): JsonResponse
    {
        validator(['id' => $id], ['id' => 'uuid'])->validate();
        $b = $request->validate(['permissoes' => ['present', 'array', 'max:50'], 'permissoes.*' => ['string', 'max:60']]);
        $permissoes = array_values(array_unique($b['permissoes']));
        if ($this->sessao($request)->perfilId === $id && ! in_array('modulo.configuracoes', $permissoes, true)) {
            return $this->erro('Você não pode tirar o acesso às configurações do seu próprio perfil.');
        }
        if (! DB::selectOne('SELECT 1 AS ok FROM movy.perfil WHERE id = ?', [$id])) {
            return $this->erro('Perfil não encontrado.', 404);
        }
        DB::delete('DELETE FROM movy.perfil_permissao WHERE perfil_id = ?', [$id]);
        foreach ($permissoes as $p) {
            DB::insert('INSERT INTO movy.perfil_permissao (tenant_id, perfil_id, permissao) VALUES (movy.tenant_atual(), ?, ?)', [$id, $p]);
        }
        Auditor::registrar('permissao', ['perfil' => $id, 'permissoes' => $permissoes]);

        return response()->json(['ok' => true]);
    }
}
