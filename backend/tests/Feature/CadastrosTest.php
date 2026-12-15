<?php

namespace Tests\Feature;

use Tests\TestCase;

class CadastrosTest extends TestCase
{
    public function test_parametro_do_cliente_valida_tipo_e_volta_ao_padrao(): void
    {
        $a = $this->token('admin@exemplo.test');
        $this->como($a)->putJson('/api/parametros/estoque_negativo', ['valor' => 'talvez'])->assertStatus(422);
        $this->como($a)->putJson('/api/parametros/estoque_negativo', ['valor' => 'true'])->assertOk()->assertJson(['personalizado' => true]);
        $p = collect($this->como($a)->getJson('/api/parametros')->json())->firstWhere('chave', 'estoque_negativo');
        $this->assertSame('true', $p['valor']);
        $this->como($a)->putJson('/api/parametros/estoque_negativo', ['valor' => $p['padrao']])->assertOk()->assertJson(['personalizado' => false]);

        // o outro cliente continua com o padrão
        $b = $this->token('admin@outro.test', 'outro');
        $this->como($a)->putJson('/api/parametros/estoque_negativo', ['valor' => 'true'])->assertOk();
        $pb = collect($this->como($b)->getJson('/api/parametros')->json())->firstWhere('chave', 'estoque_negativo');
        $this->assertFalse($pb['personalizado']);
    }

    public function test_produto_confere_gtin_e_mostra_pendencias_fiscais(): void
    {
        $a = $this->token('admin@exemplo.test');
        $base = ['codigo' => 'P1', 'descricao' => 'Colchão de teste', 'tipo' => 'Produzido', 'unidade' => 'UN'];
        $this->como($a)->postJson('/api/produtos', $base + ['gtin' => '7891234567890'])->assertStatus(422);
        $this->como($a)->postJson('/api/produtos', $base + ['gtin' => '7891000315507'])->assertCreated();
        $p = collect($this->como($a)->getJson('/api/produtos')->json())->firstWhere('codigo', 'P1');
        $this->assertFalse($p['apto']);
        $this->assertNotEmpty($p['pendencias']);
        $this->como($a)->postJson('/api/produtos', $base + ['gtin' => 'SEM GTIN'])->assertStatus(409);   // código repetido
    }

    public function test_aliquotas_por_uf_tem_as_27_ufs_com_base_legal(): void
    {
        $r = $this->como($this->token('admin@exemplo.test'))->getJson('/api/fiscal/uf-aliquotas')->assertOk()->json();
        $this->assertCount(27, $r);
        $ma = collect($r)->firstWhere('uf', 'MA');
        $this->assertEquals(23, $ma['interna']);
        $this->assertStringContainsString('12.426', $ma['base_legal']);
    }

    public function test_exportacao_csv_fica_na_auditoria(): void
    {
        $a = $this->token('admin@exemplo.test');
        $r = $this->como($a)->get('/api/exportar/produtos')->assertOk();
        $this->assertStringStartsWith("\u{FEFF}codigo;descricao", $r->getContent());
        $acoes = collect($this->como($a)->getJson('/api/auditoria?limite=20')->json())->pluck('acao');
        $this->assertContains('exportacao', $acoes);
    }
}
