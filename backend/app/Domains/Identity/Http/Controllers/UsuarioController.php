<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Audit\Auditor;
use App\Domains\Shared\Http\Controller;
use App\Domains\Shared\Security\Senha;
use App\Domains\Shared\Tenancy\Contexto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UsuarioController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(DB::select(
            'SELECT u.id, u.nome, u.email, p.nome AS perfil, u.ativo, u.mfa_ativo, u.ultimo_acesso,
                    (u.bloqueado_ate IS NOT NULL AND u.bloqueado_ate > now()) AS bloqueado
               FROM movy.usuario u JOIN movy.perfil p ON p.id = u.perfil_id ORDER BY u.nome'
        ));
    }

    public function store(Request $request): JsonResponse
    {
        $b = $request->validate([
            'nome' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:200'],
            'perfilId' => ['required', 'uuid'],
            'senha' => ['required', 'string', 'max:200'],
        ]);
        if ($fraca = Senha::fraca($b['senha'], (int) Contexto::param('senha_min'))) {
            return $this->erro($fraca);
        }
        $r = DB::selectOne(
            'INSERT INTO movy.usuario (tenant_id, nome, email, perfil_id, senha_hash) VALUES (movy.tenant_atual(), ?, ?, ?, ?) RETURNING id',
            [$b['nome'], $b['email'], $b['perfilId'], Senha::hash($b['senha'])]
        );

        return response()->json(['id' => $r->id], 201);
    }

    public function desbloquear(Request $request, string $id): JsonResponse
    {
        validator(['id' => $id], ['id' => 'uuid'])->validate();
        DB::update('UPDATE movy.usuario SET tentativas_falhas = 0, bloqueado_ate = NULL WHERE id = ?', [$id]);
        Auditor::registrar('desbloqueio', ['usuario' => $id]);

        return response()->json(['ok' => true]);
    }
}
