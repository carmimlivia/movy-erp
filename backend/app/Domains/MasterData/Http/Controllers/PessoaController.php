<?php

namespace App\Domains\MasterData\Http\Controllers;

use App\Domains\Shared\Http\Controller;
use App\Domains\Shared\Security\Mascara;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Clientes, fornecedores e transportadores (uma pessoa pode ter mais de um papel). */
class PessoaController extends Controller
{
    private const CAMPOS = ['tipo', 'nome', 'fantasia', 'documento', 'ie', 'eh_cliente', 'eh_fornecedor', 'eh_transportador', 'contribuinte_icms', 'revenda', 'uf', 'email', 'telefone'];

    public function index(Request $request): JsonResponse
    {
        $busca = (string) ($request->validate(['busca' => ['nullable', 'string', 'max:100']])['busca'] ?? '');
        $rows = DB::select(
            "SELECT id, tipo, nome, documento, uf, contribuinte_icms, revenda, email, telefone, eh_cliente, eh_fornecedor, ativo, anonimizado_em
               FROM movy.pessoa WHERE (? = '' OR nome ILIKE '%' || ? || '%' OR documento LIKE ? || '%') ORDER BY nome LIMIT 500",
            [$busca, $busca, $busca]
        );
        if (! $this->sessao($request)->pode('acao.dados_pessoais')) {
            foreach ($rows as $r) {
                $r->documento = $r->tipo === 'F' ? Mascara::aplicar($r->documento) : $r->documento;
                $r->email = Mascara::aplicar($r->email);
                $r->telefone = Mascara::aplicar($r->telefone);
            }
        }

        return response()->json($rows);
    }

    public function store(Request $request): JsonResponse
    {
        $b = $this->dados($request);
        $r = DB::selectOne(
            'INSERT INTO movy.pessoa (tenant_id, '.implode(', ', self::CAMPOS).') VALUES (movy.tenant_atual(), '.implode(', ', array_fill(0, count(self::CAMPOS), '?')).') RETURNING id',
            $b
        );

        return response()->json(['id' => $r->id], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        validator(['id' => $id], ['id' => 'uuid'])->validate();
        $b = $this->dados($request);
        $sets = implode(', ', array_map(fn ($c) => "$c = ?", self::CAMPOS));
        $n = DB::update("UPDATE movy.pessoa SET $sets WHERE id = ? AND anonimizado_em IS NULL", [...$b, $id]);

        return $n ? response()->json(['ok' => true]) : $this->erro('Não encontrado.', 404);
    }

    public function destroy(string $id): JsonResponse
    {
        validator(['id' => $id], ['id' => 'uuid'])->validate();
        if (DB::selectOne('SELECT 1 AS ok FROM movy.nota_fiscal WHERE pessoa_id = ? LIMIT 1', [$id])) {
            return $this->erro('Pessoa com nota fiscal não pode ser excluída. Use a anonimização da LGPD se o titular pedir.', 409);
        }

        return DB::delete('DELETE FROM movy.pessoa WHERE id = ?', [$id]) ? response()->json(['ok' => true]) : $this->erro('Não encontrado.', 404);
    }

    /** @return list<mixed> valores na ordem de CAMPOS */
    private function dados(Request $request): array
    {
        $b = $request->validate([
            'tipo' => ['required', 'in:F,J'],
            'nome' => ['required', 'string', 'min:2', 'max:200'],
            'fantasia' => ['nullable', 'string', 'max:200'],
            'documento' => ['nullable', 'string', 'max:20'],
            'ie' => ['nullable', 'string', 'max:20'],
            'eh_cliente' => ['boolean'],
            'eh_fornecedor' => ['boolean'],
            'eh_transportador' => ['boolean'],
            'contribuinte_icms' => ['boolean'],
            'revenda' => ['boolean'],
            'uf' => ['nullable', 'string', 'size:2'],
            'email' => ['nullable', 'email', 'max:200'],
            'telefone' => ['nullable', 'string', 'max:30'],
        ]);
        $padrao = ['eh_cliente' => true, 'eh_fornecedor' => false, 'eh_transportador' => false, 'contribuinte_icms' => false, 'revenda' => false];
        $b['nome'] = trim($b['nome']);

        return array_map(function ($c) use ($b, $padrao) {
            $v = $b[$c] ?? $padrao[$c] ?? null;

            return is_bool($v) ? ($v ? 'true' : 'false') : $v;
        }, self::CAMPOS);
    }
}
