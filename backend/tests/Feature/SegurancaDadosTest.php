<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SegurancaDadosTest extends TestCase
{
    public function test_cliente_nao_ve_nem_altera_dados_de_outro_cliente(): void
    {
        $a = $this->token('admin@exemplo.test');
        $id = $this->como($a)->postJson('/api/pessoas', ['tipo' => 'J', 'nome' => 'Cliente Só do A', 'documento' => '11222333000181'])->assertCreated()->json('id');

        $b = $this->token('admin@outro.test', 'outro');
        $nomes = collect($this->como($b)->getJson('/api/pessoas')->assertOk()->json())->pluck('nome');
        $this->assertNotContains('Cliente Só do A', $nomes);
        $this->como($b)->putJson("/api/pessoas/$id", ['tipo' => 'J', 'nome' => 'Invadido'])->assertStatus(404);
        $this->como($b)->getJson("/api/lgpd/titular/$id")->assertStatus(404);
    }

    public function test_banco_sem_cliente_definido_nao_devolve_linhas(): void
    {
        $this->assertSame(0, DB::selectOne('SELECT count(*)::int AS n FROM movy.pessoa')->n);
        $this->assertSame(0, DB::selectOne('SELECT count(*)::int AS n FROM movy.usuario')->n);
    }

    public function test_auditoria_nao_pode_ser_apagada_pela_aplicacao(): void
    {
        $this->expectException(QueryException::class);
        DB::transaction(function () {
            DB::select("SELECT set_config('app.tenant_id', ?, true)", [self::T_A]);
            DB::delete('DELETE FROM movy.auditoria');
        });
    }

    public function test_perfil_vendas_nao_entra_em_configuracoes_e_ve_dados_pessoais_mascarados(): void
    {
        $a = $this->token('admin@exemplo.test');
        $this->como($a)->postJson('/api/pessoas', ['tipo' => 'F', 'nome' => 'Maria Fictícia', 'documento' => '12345678909', 'email' => 'maria@exemplo.test', 'telefone' => '(92) 99999-0000'])->assertCreated();

        $v = $this->token('vendas@exemplo.test');
        $this->como($v)->getJson('/api/parametros')->assertStatus(403);
        $this->como($v)->getJson('/api/exportar/produtos')->assertStatus(403);
        $maria = collect($this->como($v)->getJson('/api/pessoas?busca=Maria')->assertOk()->json())->firstWhere('nome', 'Maria Fictícia');
        $this->assertStringContainsString('*', $maria['documento']);
        $this->assertSame('m***@exemplo.test', $maria['email']);

        $adm = collect($this->como($a)->getJson('/api/pessoas?busca=Maria')->json())->firstWhere('nome', 'Maria Fictícia');
        $this->assertSame('12345678909', $adm['documento']);
    }

    public function test_nao_pode_tirar_configuracoes_do_proprio_perfil(): void
    {
        $a = $this->token('admin@exemplo.test');
        $this->como($a)->putJson('/api/perfis/00000000-0000-0000-0000-0000000000a1/permissoes', ['permissoes' => ['modulo.cadastros']])->assertStatus(422);
    }

    public function test_lgpd_copia_e_anonimizacao(): void
    {
        $a = $this->token('admin@exemplo.test');
        $id = $this->como($a)->postJson('/api/pessoas', ['tipo' => 'F', 'nome' => 'Titular Teste', 'documento' => '98765432100', 'email' => 'titular@exemplo.test'])->json('id');
        $this->como($a)->postJson("/api/lgpd/consentimento/$id", ['finalidade' => 'marketing', 'concedido' => true])->assertOk();
        $this->como($a)->getJson("/api/lgpd/titular/$id")->assertOk()->assertJsonPath('dados.nome', 'Titular Teste')->assertJsonCount(1, 'consentimentos');
        $this->como($a)->postJson("/api/lgpd/anonimizar/$id")->assertOk();
        $d = $this->como($a)->getJson("/api/lgpd/titular/$id")->json('dados');
        $this->assertNotSame('Titular Teste', $d['nome']);
        $this->assertNull($d['email']);
        $this->assertNotNull($d['anonimizado_em']);
    }
}
