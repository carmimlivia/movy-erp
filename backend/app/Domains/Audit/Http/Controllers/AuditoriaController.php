<?php

namespace App\Domains\Audit\Http\Controllers;

use App\Domains\Shared\Http\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditoriaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $limite = (int) ($request->validate(['limite' => ['nullable', 'integer', 'min:1', 'max:1000']])['limite'] ?? 200);
        $rows = DB::select(
            "SELECT a.quando, coalesce(u.nome, '—') AS usuario, a.acao, a.tabela, array_to_json(a.campos) AS campos, a.detalhe
               FROM movy.auditoria a LEFT JOIN movy.usuario u ON u.id = a.usuario_id ORDER BY a.id DESC LIMIT ?",
            [$limite]
        );
        foreach ($rows as $r) {
            $r->campos = json_decode($r->campos ?? 'null');
            $r->detalhe = json_decode($r->detalhe ?? 'null');
        }

        return response()->json($rows);
    }
}
