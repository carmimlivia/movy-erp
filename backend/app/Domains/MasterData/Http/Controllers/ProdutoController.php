<?php

namespace App\Domains\MasterData\Http\Controllers;

use App\Domains\MasterData\Support\Gtin;
use App\Domains\Shared\Http\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Ficha do produto com os dados fiscais que a venda e a NF-e usam. */
class ProdutoController extends Controller
{
    private const REGRAS = [
        'codigo' => ['required', 'string', 'min:1', 'max:30'],
        'descricao' => ['required', 'string', 'min:3', 'max:120'],
        'tipo' => ['required', 'in:Revenda,Produzido,Insumo,Uso e consumo,Serviço'],
        'unidade' => ['required', 'string', 'max:6'],
        'gtin' => ['nullable', 'string', 'max:14'],
        'ncm' => ['nullable', 'regex:/^\d{8}$/'],
        'cest' => ['nullable', 'regex:/^\d{7}$/'],
        'custo' => ['nullable', 'numeric', 'min:0'],
        'preco_venda' => ['nullable', 'numeric', 'min:0'],
        'origem' => ['nullable', 'regex:/^[0-8]$/'],
        'cst_icms' => ['nullable', 'string', 'max:3'],
        'csosn' => ['nullable', 'string', 'max:3'],
        'icms_aliquota' => ['nullable', 'numeric', 'min:0', 'max:40'],
        'pis_cofins_cst' => ['nullable', 'string', 'max:2'],
        'pis_aliquota' => ['nullable', 'numeric', 'min:0'],
        'cofins_aliquota' => ['nullable', 'numeric', 'min:0'],
        'cst_ibs_cbs' => ['nullable', 'regex:/^\d{3}$/'],
        'cclass_trib' => ['nullable', 'regex:/^\d{6}$/'],
        'estoque_min' => ['nullable', 'numeric', 'min:0'],
        'ativo' => ['boolean'],
    ];

    private const PADRAO = ['gtin' => 'SEM GTIN', 'custo' => 0, 'preco_venda' => 0, 'origem' => '0', 'pis_aliquota' => 0, 'cofins_aliquota' => 0, 'estoque_min' => 0, 'ativo' => true];

    public function index(): JsonResponse
    {
        $rows = DB::select(
            'SELECT p.id, p.codigo, p.descricao, p.tipo, p.unidade, p.gtin, p.ncm, p.custo, p.preco_venda, p.ativo,
                    array_to_json(movy.produto_pendencias(p, (SELECT crt FROM movy.empresa ORDER BY criado_em LIMIT 1))) AS pendencias,
                    coalesce((SELECT sum(saldo) FROM movy.estoque_saldo s WHERE s.produto_id = p.id), 0) AS estoque
               FROM movy.produto p ORDER BY p.descricao LIMIT 1000'
        );
        foreach ($rows as $r) {
            $r->pendencias = json_decode($r->pendencias ?? '[]') ?? [];
            $r->apto = $r->pendencias === [];
        }

        return response()->json($rows);
    }

    public function store(Request $request): JsonResponse
    {
        $b = $this->dados($request);
        if ($b instanceof JsonResponse) {
            return $b;
        }
        $cols = array_keys($b);
        $r = DB::selectOne(
            'INSERT INTO movy.produto (tenant_id, '.implode(', ', $cols).') VALUES (movy.tenant_atual(), '.implode(', ', array_fill(0, count($cols), '?')).') RETURNING id',
            array_values($b)
        );

        return response()->json(['id' => $r->id], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        validator(['id' => $id], ['id' => 'uuid'])->validate();
        $b = $this->dados($request);
        if ($b instanceof JsonResponse) {
            return $b;
        }
        $sets = implode(', ', array_map(fn ($c) => "$c = ?", array_keys($b)));
        $n = DB::update("UPDATE movy.produto SET $sets WHERE id = ?", [...array_values($b), $id]);

        return $n ? response()->json(['ok' => true]) : $this->erro('Não encontrado.', 404);
    }

    /** @return array<string, mixed>|JsonResponse só as colunas da lista REGRAS (nunca nomes vindos do usuário) */
    private function dados(Request $request): array|JsonResponse
    {
        $v = $request->validate(self::REGRAS);
        $b = [];
        foreach (array_keys(self::REGRAS) as $c) {
            $x = $v[$c] ?? self::PADRAO[$c] ?? null;
            $b[$c] = is_bool($x) ? ($x ? 'true' : 'false') : (is_string($x) ? trim($x) : $x);
        }
        if (! Gtin::valido((string) $b['gtin'])) {
            return $this->erro('GTIN com dígito verificador inválido.');
        }

        return $b;
    }
}
