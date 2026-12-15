<?php

namespace Tests\Feature;

use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class LoginTest extends TestCase
{
    public function test_empresa_ou_senha_errada_dao_a_mesma_mensagem(): void
    {
        $a = $this->entrar('vendas@exemplo.test', 'naoexiste')->assertStatus(401);
        $b = $this->entrar('vendas@exemplo.test', 'exemplo', 'Errada@12345')->assertStatus(401);
        $this->assertSame($a->json('erro'), $b->json('erro'));
    }

    public function test_cookie_de_sessao_e_httponly_e_samesite_strict(): void
    {
        $c = $this->entrar('vendas@exemplo.test')->assertOk()->getCookie('movy_sessao', false);
        $this->assertTrue($c->isHttpOnly());
        $this->assertSame('strict', $c->getSameSite());
    }

    public function test_administrador_precisa_do_codigo_de_duas_etapas(): void
    {
        $r = $this->entrar('admin@exemplo.test')->assertOk()->assertJson(['etapa' => 'mfa']);
        $this->assertNull($r->getCookie('movy_sessao', false));
        $this->postJson('/api/auth/mfa', ['desafio' => $r->json('desafio'), 'codigo' => '000000'])->assertStatus(401);
        $ok = $this->postJson('/api/auth/mfa', ['desafio' => $r->json('desafio'), 'codigo' => (new Google2FA)->getCurrentOtp(self::$mfa)]);
        $ok->assertOk();
        $this->como($ok->getCookie('movy_sessao', false)->getValue())->getJson('/api/me')->assertOk()->assertJson(['perfil' => 'Administrador']);
    }

    public function test_sem_login_nao_acessa_nada(): void
    {
        $this->getJson('/api/me')->assertStatus(401);
        $this->como('token-inventado-com-mais-de-vinte-caracteres')->getJson('/api/produtos')->assertStatus(401);
    }

    public function test_bloqueia_apos_tentativas_erradas_e_administrador_desbloqueia(): void
    {
        $adm = $this->token('admin@exemplo.test');
        $this->como($adm)->postJson('/api/usuarios', ['nome' => 'Temp', 'email' => 'temp@exemplo.test', 'perfilId' => '00000000-0000-0000-0000-0000000000a2', 'senha' => self::SENHA])->assertCreated();
        $this->como($adm)->putJson('/api/parametros/tentativas_login', ['valor' => '3'])->assertOk();
        $this->entrar('temp@exemplo.test', 'exemplo', 'Errada@12345')->assertStatus(401);
        $this->entrar('temp@exemplo.test', 'exemplo', 'Errada@12345')->assertStatus(401);
        $this->entrar('temp@exemplo.test', 'exemplo', 'Errada@12345')->assertStatus(423);
        $this->entrar('temp@exemplo.test')->assertStatus(423);   // nem com a senha certa

        $id = collect($this->como($adm)->getJson('/api/usuarios')->json())->firstWhere('email', 'temp@exemplo.test')['id'];
        $this->como($adm)->postJson("/api/usuarios/$id/desbloquear")->assertOk();
        $this->entrar('temp@exemplo.test')->assertOk();
        $this->como($adm)->putJson('/api/parametros/tentativas_login', ['valor' => '5'])->assertOk();
    }

    public function test_trocar_senha_exige_senha_forte_e_derruba_outras_sessoes(): void
    {
        $this->como($this->token('admin@exemplo.test'))->postJson('/api/usuarios', ['nome' => 'Troca', 'email' => 'troca@exemplo.test', 'perfilId' => '00000000-0000-0000-0000-0000000000a2', 'senha' => self::SENHA])->assertCreated();
        $s1 = $this->token('troca@exemplo.test');
        $s2 = $this->token('troca@exemplo.test');
        $this->como($s1)->postJson('/api/auth/senha', ['atual' => self::SENHA, 'nova' => 'fraca'])->assertStatus(422);
        $this->como($s1)->postJson('/api/auth/senha', ['atual' => self::SENHA, 'nova' => 'Nova@Senha2026'])->assertOk();
        $this->como($s2)->getJson('/api/me')->assertStatus(401);
        $this->como($s1)->getJson('/api/me')->assertOk();
    }

    public function test_logout_revoga_a_sessao(): void
    {
        $t = $this->token('vendas@exemplo.test');
        $this->como($t)->postJson('/api/auth/logout')->assertOk();
        $this->como($t)->getJson('/api/me')->assertStatus(401);
    }
}
