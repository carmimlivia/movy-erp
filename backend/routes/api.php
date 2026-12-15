<?php

use App\Domains\Audit\Http\Controllers\AuditoriaController;
use App\Domains\Companies\Http\Controllers\ParametroController;
use App\Domains\Fiscal\Http\Controllers\AliquotaUfController;
use App\Domains\Identity\Http\Controllers\AuthController;
use App\Domains\Identity\Http\Controllers\PerfilController;
use App\Domains\Identity\Http\Controllers\UsuarioController;
use App\Domains\MasterData\Http\Controllers\ExportacaoController;
use App\Domains\MasterData\Http\Controllers\PessoaController;
use App\Domains\MasterData\Http\Controllers\ProdutoController;
use App\Domains\Privacy\Http\Controllers\LgpdController;
use App\Domains\Shared\Http\Middleware\AutenticarSessao;
use Illuminate\Support\Facades\Route;

Route::get('/saude', fn () => ['ok' => true]);

// Identidade e acesso. O login controla as próprias transações: não pode rodar dentro da
// transação de uma sessão antiga do navegador (senão um erro de senha desfaria o contador de tentativas).
Route::middleware('throttle:login')->withoutMiddleware(AutenticarSessao::class)->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/mfa', [AuthController::class, 'mfa']);
});
Route::middleware('exige')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/auth/senha', [AuthController::class, 'trocarSenha']);
    Route::post('/auth/mfa/iniciar', [AuthController::class, 'mfaIniciar']);
    Route::post('/auth/mfa/confirmar', [AuthController::class, 'mfaConfirmar']);
});

// Configurações
Route::middleware('exige:modulo.configuracoes')->group(function () {
    Route::get('/parametros', [ParametroController::class, 'index']);
    Route::put('/parametros/{chave}', [ParametroController::class, 'update']);
    Route::get('/perfis', [PerfilController::class, 'index']);
    Route::get('/permissoes', [PerfilController::class, 'permissoes']);
    Route::put('/perfis/{id}/permissoes', [PerfilController::class, 'salvarPermissoes']);
    Route::get('/usuarios', [UsuarioController::class, 'index']);
    Route::post('/usuarios', [UsuarioController::class, 'store']);
    Route::post('/usuarios/{id}/desbloquear', [UsuarioController::class, 'desbloquear']);
    Route::get('/auditoria', [AuditoriaController::class, 'index']);
});

// Cadastros
Route::middleware('exige:modulo.cadastros')->group(function () {
    Route::get('/pessoas', [PessoaController::class, 'index']);
    Route::post('/pessoas', [PessoaController::class, 'store']);
    Route::put('/pessoas/{id}', [PessoaController::class, 'update']);
    Route::delete('/pessoas/{id}', [PessoaController::class, 'destroy'])->middleware('exige:acao.excluir');
    Route::get('/produtos', [ProdutoController::class, 'index']);
    Route::post('/produtos', [ProdutoController::class, 'store']);
    Route::put('/produtos/{id}', [ProdutoController::class, 'update']);
    Route::get('/fiscal/uf-aliquotas', [AliquotaUfController::class, 'index']);
    Route::post('/lgpd/consentimento/{id}', [LgpdController::class, 'consentimento']);
});
Route::get('/exportar/{recurso}', ExportacaoController::class)->middleware('exige:acao.exportar');

// LGPD
Route::get('/lgpd/titular/{id}', [LgpdController::class, 'titular'])->middleware('exige:modulo.configuracoes,acao.dados_pessoais');
Route::post('/lgpd/anonimizar/{id}', [LgpdController::class, 'anonimizar'])->middleware('exige:modulo.configuracoes,acao.excluir');
