<?php

namespace App\Domains\Shared\Http;

use App\Domains\Shared\Tenancy\Sessao;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    protected function sessao(Request $request): Sessao
    {
        return $request->attributes->get('sessao');
    }

    /** Erro de negócio com mensagem para o usuário. */
    protected function erro(string $mensagem, int $status = 422, array $extra = []): JsonResponse
    {
        return response()->json(['erro' => $mensagem] + $extra, $status);
    }
}
