<?php

namespace App\Domains\Fiscal\Http\Controllers;

use App\Domains\Shared\Http\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** Alíquotas de ICMS vigentes por UF: catálogo com base legal + ajuste do cliente. */
class AliquotaUfController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(DB::select(
            'SELECT u.sigla AS uf, coalesce(t.interna, a.interna) AS interna, coalesce(t.fcp, a.fcp) AS fcp, t.interestadual,
                    a.base_legal, a.vigencia_ini, (t.uf IS NOT NULL) AS alterada
               FROM movy.uf u
               JOIN LATERAL (SELECT * FROM movy.icms_aliquota_uf x
                              WHERE x.uf = u.sigla AND x.vigencia_ini <= current_date AND (x.vigencia_fim IS NULL OR x.vigencia_fim >= current_date)
                              ORDER BY x.vigencia_ini DESC LIMIT 1) a ON true
               LEFT JOIN movy.tenant_icms_uf t ON t.uf = u.sigla
              ORDER BY u.sigla'
        ));
    }
}
