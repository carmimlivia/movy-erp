-- Cliente de demonstração (dados fictícios). Não rodar em produção.
SET search_path = movy, public;
SELECT set_config('app.tenant_id', '00000000-0000-0000-0000-00000000d001', true);
INSERT INTO tenant (id, nome, slug) VALUES ('00000000-0000-0000-0000-00000000d001', 'Indústria Exemplo Ltda', 'exemplo');
INSERT INTO empresa (id, tenant_id, razao_social, cnpj, uf, crt) VALUES ('00000000-0000-0000-0000-00000000e001', '00000000-0000-0000-0000-00000000d001', 'Indústria Exemplo Ltda', '00000000000191', 'AM', 3);
INSERT INTO perfil (id, tenant_id, nome) VALUES
 ('00000000-0000-0000-0000-0000000000a1', '00000000-0000-0000-0000-00000000d001', 'Administrador'),
 ('00000000-0000-0000-0000-0000000000a2', '00000000-0000-0000-0000-00000000d001', 'Vendas');
INSERT INTO perfil_permissao (tenant_id, perfil_id, permissao)
 SELECT '00000000-0000-0000-0000-00000000d001', '00000000-0000-0000-0000-0000000000a1', chave FROM permissao;
INSERT INTO perfil_permissao (tenant_id, perfil_id, permissao) VALUES
 ('00000000-0000-0000-0000-00000000d001', '00000000-0000-0000-0000-0000000000a2', 'modulo.cadastros'),
 ('00000000-0000-0000-0000-00000000d001', '00000000-0000-0000-0000-0000000000a2', 'modulo.vendas'),
 ('00000000-0000-0000-0000-00000000d001', '00000000-0000-0000-0000-0000000000a2', 'modulo.faturamento');
