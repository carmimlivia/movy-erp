<?php

namespace Tests;

use App\Domains\Shared\Security\DuasEtapas;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PragmaRX\Google2FA\Google2FA;

/**
 * Os testes rodam contra um PostgreSQL de verdade (o isolamento entre clientes depende dele).
 * Na primeira vez, o banco de teste é recriado do zero com dois clientes fictícios.
 */
abstract class TestCase extends BaseTestCase
{
    public const T_A = '00000000-0000-0000-0000-00000000d001';

    public const T_B = '00000000-0000-0000-0000-00000000d002';

    public const SENHA = 'Teste@Movy2026';

    public static string $mfa = '';

    private static bool $pronto = false;

    protected function setUp(): void
    {
        parent::setUp();
        if (! self::$pronto) {
            $this->recriarBanco();
            self::$pronto = true;
        }
    }

    private function recriarBanco(): void
    {
        $base = config('database.connections.pgsql.database');
        $app = config('database.connections.pgsql.username');
        $senhaApp = config('database.connections.pgsql.password');
        $m = config('database.connections.migrador');

        DB::purge('pgsql');
        DB::purge('migrador');
        config(['database.connections.migrador_admin' => ['database' => 'postgres'] + $m]);
        $adm = DB::connection('migrador_admin');
        $adm->statement('DROP DATABASE IF EXISTS '.$base.' WITH (FORCE)');
        $adm->statement('CREATE DATABASE '.$base);
        if (! $adm->selectOne('SELECT 1 AS ok FROM pg_roles WHERE rolname = ?', [$app])) {
            $adm->statement('CREATE ROLE '.$app.' LOGIN NOSUPERUSER NOBYPASSRLS');
        }
        $adm->statement('ALTER ROLE '.$app.' PASSWORD '.$adm->getPdo()->quote($senhaApp));
        DB::purge('migrador_admin');

        Artisan::call('migrate', ['--database' => 'migrador', '--force' => true]);

        $db = DB::connection('migrador');
        $db->transaction(function () use ($db) {
            $db->select("SELECT set_config('app.tenant_id', ?, true)", [self::T_B]);
            $db->insert("INSERT INTO movy.tenant (id, nome, slug) VALUES (?, 'Outro Cliente', 'outro')", [self::T_B]);
            $db->insert("INSERT INTO movy.perfil (id, tenant_id, nome) VALUES ('00000000-0000-0000-0000-0000000000b1', ?, 'Administrador')", [self::T_B]);
            $db->insert("INSERT INTO movy.perfil_permissao (tenant_id, perfil_id, permissao) SELECT ?, '00000000-0000-0000-0000-0000000000b1', chave FROM movy.permissao", [self::T_B]);
        });

        self::$mfa = (new Google2FA)->generateSecretKey(32);
        Artisan::call('movy:usuario', ['cliente' => 'exemplo', 'email' => 'admin@exemplo.test', 'nome' => 'Admin A', '--senha' => self::SENHA]);
        Artisan::call('movy:usuario', ['cliente' => 'exemplo', 'email' => 'vendas@exemplo.test', 'nome' => 'Vendas A', '--perfil' => 'Vendas', '--senha' => self::SENHA]);
        Artisan::call('movy:usuario', ['cliente' => 'outro', 'email' => 'admin@outro.test', 'nome' => 'Admin B', '--senha' => self::SENHA]);
        // segredo conhecido pelo teste para o administrador A
        $db->transaction(function () use ($db) {
            $db->select("SELECT set_config('app.tenant_id', ?, true)", [self::T_A]);
            $db->update("UPDATE movy.usuario SET mfa_ativo = true, mfa_segredo_cifrado = ? WHERE email = 'admin@exemplo.test'",
                [DuasEtapas::cifrar(self::$mfa)]);
        });
        DB::purge('migrador');
    }

    protected function entrar(string $email, string $empresa = 'exemplo', string $senha = self::SENHA): TestResponse
    {
        return $this->postJson('/api/auth/login', ['empresa' => $empresa, 'email' => $email, 'senha' => $senha]);
    }

    /** Faz login (com duas etapas se preciso) e devolve o token do cookie. */
    protected function token(string $email, string $empresa = 'exemplo'): string
    {
        $r = $this->entrar($email, $empresa)->assertOk();
        if ($r->json('etapa') === 'mfa') {
            $r = $this->postJson('/api/auth/mfa', ['desafio' => $r->json('desafio'), 'codigo' => (new Google2FA)->getCurrentOtp(self::$mfa)])->assertOk();
        }

        return $r->getCookie('movy_sessao', false)->getValue();
    }

    protected function como(string $token): static
    {
        $this->flushHeaders();
        $this->defaultCookies = [];
        $this->unencryptedCookies = [];

        return $this->withCredentials()->withUnencryptedCookie('movy_sessao', $token);
    }
}
