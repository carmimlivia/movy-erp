<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Audit\Auditor;
use App\Domains\Shared\Http\Controller;
use App\Domains\Shared\Http\Middleware\AutenticarSessao;
use App\Domains\Shared\Security\DuasEtapas;
use App\Domains\Shared\Security\Senha;
use App\Domains\Shared\Security\Token;
use App\Domains\Shared\Tenancy\Contexto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Cookie;

class AuthController extends Controller
{
    private const NEGADO = 'Empresa, e-mail ou senha incorretos.';

    private const BLOQUEADO = 'Usuário bloqueado por tentativas erradas. Peça ao administrador para desbloquear.';

    public function login(Request $request): JsonResponse
    {
        $b = $request->validate([
            'empresa' => ['required', 'string', 'min:3', 'max:40'],
            'email' => ['required', 'email', 'max:200'],
            'senha' => ['required', 'string', 'max:200'],
        ]);
        $u = DB::selectOne('SELECT * FROM movy.login_buscar(?, ?)', [mb_strtolower($b['empresa']), $b['email']]);
        if (! $u) {
            Senha::conferenciaFicticia($b['senha']);   // mesmo tempo de resposta

            return $this->erro(self::NEGADO, 401);
        }
        $ctx = fn (\Closure $fn) => Contexto::comTenant($u->tenant_id, $u->usuario_id, $fn);

        if (! $u->ativo) {
            $ctx(fn () => Auditor::registrar('login_falhou', ['motivo' => 'usuario_inativo']));

            return $this->erro(self::NEGADO, 401);
        }
        if ($u->bloqueado_ate && ($u->bloqueado_ate === 'infinity' || strtotime($u->bloqueado_ate) > time())) {
            $ctx(fn () => Auditor::registrar('login_bloqueado'));

            return $this->erro(self::BLOQUEADO, 423);
        }
        if (! Senha::confere($b['senha'], $u->senha_hash)) {
            $bloqueou = $ctx(function () use ($u) {
                $limite = (int) Contexto::param('tentativas_login');
                $x = DB::selectOne(
                    "UPDATE movy.usuario SET tentativas_falhas = tentativas_falhas + 1,
                            bloqueado_ate = CASE WHEN tentativas_falhas + 1 >= ? THEN 'infinity'::timestamptz ELSE bloqueado_ate END
                      WHERE id = ? RETURNING tentativas_falhas",
                    [$limite, $u->usuario_id]
                );
                Auditor::registrar('login_falhou', ['motivo' => 'senha', 'tentativa' => $x->tentativas_falhas]);

                return $x->tentativas_falhas >= $limite;
            });

            return $bloqueou ? $this->erro(self::BLOQUEADO, 423) : $this->erro(self::NEGADO, 401);
        }

        $t = Token::novo();
        if ($u->mfa_ativo) {
            $ctx(fn () => DB::insert(
                "INSERT INTO movy.sessao (tenant_id, usuario_id, token_hash, expira_em, ip, user_agent, mfa_pendente)
                 VALUES (?, ?, decode(?, 'hex'), now() + interval '5 minutes', ?::inet, ?, true)",
                [$u->tenant_id, $u->usuario_id, $t['hash'], $request->ip(), $this->agente($request)]
            ));

            return response()->json(['etapa' => 'mfa', 'desafio' => $t['token']]);
        }

        $this->abrirSessao($request, $u->tenant_id, $u->usuario_id, $t['hash'], 'senha');

        return response()->json(['etapa' => 'ok'])->withCookie($this->cookie($t['token']));
    }

    public function mfa(Request $request): JsonResponse
    {
        $b = $request->validate([
            'desafio' => ['required', 'string', 'min:20', 'max:100'],
            'codigo' => ['required', 'string', 'regex:/^\d{6}$/'],
        ]);
        $s = DB::selectOne("SELECT * FROM movy.sessao_mfa_buscar(decode(?, 'hex'))", [Token::hash($b['desafio'])]);
        if (! $s) {
            return $this->erro('Código expirado. Entre de novo.', 401);
        }
        $ok = Contexto::comTenant($s->tenant_id, $s->usuario_id, function () use ($s, $b) {
            $seg = DB::selectOne('SELECT mfa_segredo_cifrado AS s FROM movy.usuario WHERE id = ?', [$s->usuario_id])->s;
            if (! DuasEtapas::confere($seg, $b['codigo'])) {
                Auditor::registrar('login_falhou', ['motivo' => 'codigo_mfa']);

                return false;
            }
            DB::update('UPDATE movy.sessao SET revogada_em = now() WHERE id = ?', [$s->sessao_id]);   // o desafio não vira sessão

            return true;
        });
        if (! $ok) {
            return $this->erro('Código inválido.', 401);
        }
        $t = Token::novo();
        $this->abrirSessao($request, $s->tenant_id, $s->usuario_id, $t['hash'], 'duas_etapas');

        return response()->json(['etapa' => 'ok'])->withCookie($this->cookie($t['token']));
    }

    public function logout(Request $request): JsonResponse
    {
        DB::update('UPDATE movy.sessao SET revogada_em = now() WHERE id = ?', [$this->sessao($request)->sessaoId]);
        Auditor::registrar('logout');

        return response()->json(['ok' => true])->withoutCookie(AutenticarSessao::COOKIE, '/');
    }

    public function me(Request $request): JsonResponse
    {
        $s = $this->sessao($request);

        return response()->json(['nome' => $s->nome, 'email' => $s->email, 'perfil' => $s->perfil, 'permissoes' => $s->permissoes]);
    }

    public function trocarSenha(Request $request): JsonResponse
    {
        $b = $request->validate(['atual' => ['required', 'string', 'max:200'], 'nova' => ['required', 'string', 'max:200']]);
        $s = $this->sessao($request);
        $hash = DB::selectOne('SELECT senha_hash AS h FROM movy.usuario WHERE id = ?', [$s->usuarioId])->h;
        if (! Senha::confere($b['atual'], $hash)) {
            return $this->erro('Senha atual incorreta.', 401);
        }
        if ($fraca = Senha::fraca($b['nova'], (int) Contexto::param('senha_min'))) {
            return $this->erro($fraca);
        }
        DB::update('UPDATE movy.usuario SET senha_hash = ?, senha_trocada_em = now() WHERE id = ?', [Senha::hash($b['nova']), $s->usuarioId]);
        DB::update('UPDATE movy.sessao SET revogada_em = now() WHERE usuario_id = ? AND id <> ? AND revogada_em IS NULL', [$s->usuarioId, $s->sessaoId]);
        Auditor::registrar('senha_trocada');

        return response()->json(['ok' => true]);
    }

    /** Ativar duas etapas: 1) gera o segredo (QR code no app autenticador)... */
    public function mfaIniciar(Request $request): JsonResponse
    {
        $s = $this->sessao($request);
        $segredo = DuasEtapas::novoSegredo();
        DB::update('UPDATE movy.usuario SET mfa_segredo_cifrado = ?, mfa_ativo = false WHERE id = ?', [DuasEtapas::cifrar($segredo), $s->usuarioId]);

        return response()->json(['otpauth' => DuasEtapas::uri($s->email, $segredo)]);
    }

    /** ...2) confirma com o primeiro código gerado pelo app. */
    public function mfaConfirmar(Request $request): JsonResponse
    {
        $b = $request->validate(['codigo' => ['required', 'string', 'regex:/^\d{6}$/']]);
        $s = $this->sessao($request);
        $seg = DB::selectOne('SELECT mfa_segredo_cifrado AS s FROM movy.usuario WHERE id = ?', [$s->usuarioId])->s;
        if (! DuasEtapas::confere($seg, $b['codigo'])) {
            return $this->erro('Código inválido.');
        }
        DB::update('UPDATE movy.usuario SET mfa_ativo = true WHERE id = ?', [$s->usuarioId]);
        Auditor::registrar('mfa_ativado');

        return response()->json(['ok' => true]);
    }

    private function abrirSessao(Request $request, string $tenantId, string $usuarioId, string $hash, string $metodo): void
    {
        Contexto::comTenant($tenantId, $usuarioId, function () use ($request, $tenantId, $usuarioId, $hash, $metodo) {
            DB::insert(
                "INSERT INTO movy.sessao (tenant_id, usuario_id, token_hash, expira_em, ip, user_agent)
                 VALUES (?, ?, decode(?, 'hex'), now() + make_interval(hours => ?), ?::inet, ?)",
                [$tenantId, $usuarioId, $hash, (int) config('movy.sessao_horas_max'), $request->ip(), $this->agente($request)]
            );
            DB::update('UPDATE movy.usuario SET tentativas_falhas = 0, ultimo_acesso = now() WHERE id = ?', [$usuarioId]);
            Auditor::registrar('login', ['metodo' => $metodo]);
        });
    }

    private function cookie(string $token): Cookie
    {
        return cookie(AutenticarSessao::COOKIE, $token, (int) config('movy.sessao_horas_max') * 60, '/', null,
            (bool) config('movy.cookie_seguro'), true, false, 'strict');
    }

    private function agente(Request $request): ?string
    {
        return mb_substr((string) $request->userAgent(), 0, 300) ?: null;
    }
}
