<?php

namespace App\Domains\MasterData\Http\Controllers;

use App\Domains\Audit\Auditor;
use App\Domains\Shared\Http\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/** Exportação CSV (separador ";", abre direto no Excel). Exige permissão e fica na auditoria. */
class ExportacaoController extends Controller
{
    private const CONSULTAS = [
        'produtos' => 'SELECT codigo, descricao, tipo, unidade, gtin, ncm, custo, preco_venda, cst_icms, pis_cofins_cst, cclass_trib FROM movy.produto ORDER BY codigo',
        'pessoas' => 'SELECT nome, tipo, documento, uf, email, telefone FROM movy.pessoa WHERE anonimizado_em IS NULL ORDER BY nome',
    ];

    public function __invoke(Request $request, string $recurso): Response
    {
        if (! isset(self::CONSULTAS[$recurso])) {
            return $this->erro('Exportação inexistente.', 404);
        }
        if ($recurso === 'pessoas' && ! $this->sessao($request)->pode('acao.dados_pessoais')) {
            return $this->erro('Exportar pessoas exige permissão de dados pessoais.', 403);
        }
        $rows = DB::select(self::CONSULTAS[$recurso]);
        Auditor::registrar('exportacao', ['recurso' => $recurso, 'linhas' => count($rows)]);

        $cel = function ($v): string {
            $t = $v === null ? '' : (is_bool($v) ? ($v ? 'sim' : 'não') : (string) $v);
            if (preg_match('/^[=+\-@\t\r]/', $t)) {
                $t = "'".$t;   // evita fórmula maliciosa ao abrir no Excel
            }

            return preg_match('/[;"\n\r]/', $t) ? '"'.str_replace('"', '""', $t).'"' : $t;
        };
        preg_match('/SELECT (.*?) FROM/', self::CONSULTAS[$recurso], $m);
        $cab = array_map('trim', explode(',', $m[1]));
        $linhas = [implode(';', $cab)];
        foreach ($rows as $r) {
            $linhas[] = implode(';', array_map(fn ($c) => $cel($r->$c), $cab));
        }

        return response("\u{FEFF}".implode("\r\n", $linhas), 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"movy-{$recurso}.csv\"",
        ]);
    }
}
