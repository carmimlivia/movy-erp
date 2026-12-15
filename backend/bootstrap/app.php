<?php

use App\Domains\Shared\Http\Middleware\AutenticarSessao;
use App\Domains\Shared\Http\Middleware\CabecalhosSeguranca;
use App\Domains\Shared\Http\Middleware\ExigePermissao;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [CabecalhosSeguranca::class], append: [AutenticarSessao::class, 'throttle:api']);
        $middleware->alias(['exige' => ExigePermissao::class]);
        $middleware->trustProxies(at: env('MOVY_PROXIES_CONFIAVEIS', '127.0.0.1'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        // Nunca registrar senha, token ou código de duas etapas nos logs.
        $exceptions->dontFlash(['senha', 'atual', 'nova', 'codigo', 'desafio']);

        $exceptions->render(function (ValidationException $e, Request $request) {
            $detalhes = [];
            foreach ($e->errors() as $campo => $msgs) {
                $detalhes[] = ['campo' => $campo, 'msg' => $msgs[0]];
            }

            return response()->json(['erro' => 'Dados inválidos.', 'detalhes' => $detalhes], 400);
        });

        // Erros do banco viram mensagens de negócio; detalhes técnicos não saem para o usuário.
        $exceptions->render(function (QueryException $e, Request $request) {
            $estado = $e->errorInfo[0] ?? (string) $e->getCode();
            $msg = trim(preg_replace('/^ERROR:\s+/', '', strtok((string) ($e->errorInfo[2] ?? ''), "\n")));

            return match ($estado) {
                '23505' => response()->json(['erro' => 'Registro duplicado.'], 409),
                '23503' => response()->json(['erro' => 'Registro ligado a outro que não existe ou está em uso.'], 409),
                '23514', '23502', 'P0001' => response()->json(['erro' => $msg ?: 'Dados recusados pelo banco.'], 422),
                '42501' => response()->json(['erro' => 'Operação não permitida.'], 403),
                '22P02' => response()->json(['erro' => 'Dados inválidos.'], 400),
                default => null,
            };
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') || config('app.debug')) {
                return null;
            }
            $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;

            return response()->json(['erro' => $status === 404 ? 'Não encontrado.' : ($status < 500 ? 'Requisição recusada.' : 'Erro interno.')], $status);
        });
    })->create();
