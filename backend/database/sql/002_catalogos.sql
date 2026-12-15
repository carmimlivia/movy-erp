-- MOVY · catálogos globais iniciais. No sistema real, NCM, CEST, CFOP e cClassTrib
-- são importados das tabelas oficiais (Receita Federal / Portal da NF-e).
SET search_path = movy, public;

INSERT INTO uf (sigla, nome, codigo_ibge, regiao) VALUES
('RO','Rondônia',11,'N'),('AC','Acre',12,'N'),('AM','Amazonas',13,'N'),('RR','Roraima',14,'N'),('PA','Pará',15,'N'),('AP','Amapá',16,'N'),('TO','Tocantins',17,'N'),
('MA','Maranhão',21,'NE'),('PI','Piauí',22,'NE'),('CE','Ceará',23,'NE'),('RN','Rio Grande do Norte',24,'NE'),('PB','Paraíba',25,'NE'),('PE','Pernambuco',26,'NE'),('AL','Alagoas',27,'NE'),('SE','Sergipe',28,'NE'),('BA','Bahia',29,'NE'),
('MG','Minas Gerais',31,'SE'),('ES','Espírito Santo',32,'SE'),('RJ','Rio de Janeiro',33,'SE'),('SP','São Paulo',35,'SE'),
('PR','Paraná',41,'S'),('SC','Santa Catarina',42,'S'),('RS','Rio Grande do Sul',43,'S'),
('MS','Mato Grosso do Sul',50,'CO'),('MT','Mato Grosso',51,'CO'),('GO','Goiás',52,'CO'),('DF','Distrito Federal',53,'CO');

-- Alíquotas internas 2026. Só MA e AL já conferidas na lei estadual; as demais precisam de conferência na SEFAZ.
INSERT INTO icms_aliquota_uf (uf, interna, fcp, vigencia_ini, base_legal, conferido_em) VALUES
('MA',23,0,'2025-02-23','Lei estadual 12.426/2024','2026-12-13'),
('AL',20.5,0,'2026-04-01','Lei estadual 9.776/2025','2026-12-13'),
('AC',19,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),('AM',20,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),('AP',18,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),
('BA',20.5,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),('CE',20,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),('DF',20,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),
('ES',17,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),('GO',19,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),('MG',18,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),
('MS',17,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),('MT',17,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),('PA',19,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),
('PB',20,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),('PE',20.5,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),('PI',22.5,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),
('PR',19.5,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),('RJ',20,2,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),('RN',20,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),
('RO',19.5,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),('RR',20,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),('RS',17,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),
('SC',17,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),('SE',19,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),('SP',18,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL),
('TO',20,0,'2026-01-01','A CONFERIR NA LEI ESTADUAL',NULL);

INSERT INTO ibs_cbs_aliquota VALUES (2026, 0.9, 0.1, 'LC 214/2025: ano de teste');

INSERT INTO cfop VALUES
('5101','Venda de produção do estabelecimento','Saída'),('5102','Venda de mercadoria adquirida ou recebida de terceiros','Saída'),
('5405','Venda de mercadoria com ST, contribuinte substituído','Saída'),('6101','Venda de produção do estabelecimento','Saída'),
('6102','Venda de mercadoria adquirida ou recebida de terceiros','Saída'),('1102','Compra para comercialização','Entrada');
INSERT INTO cst (imposto, codigo, descricao) VALUES
('ICMS','00','Tributada integralmente'),('ICMS','10','Tributada com cobrança de ICMS por ST'),('ICMS','20','Com redução de base de cálculo'),
('ICMS','40','Isenta'),('ICMS','41','Não tributada'),('ICMS','60','ICMS cobrado anteriormente por ST'),('ICMS','90','Outras'),
('CSOSN','101','Tributada com permissão de crédito'),('CSOSN','102','Tributada sem permissão de crédito'),('CSOSN','500','ICMS cobrado anteriormente por ST'),('CSOSN','900','Outros'),
('PIS/COFINS','01','Operação tributável com alíquota básica'),('PIS/COFINS','04','Monofásica, revenda a alíquota zero'),('PIS/COFINS','06','Alíquota zero'),('PIS/COFINS','07','Isenta'),('PIS/COFINS','49','Outras operações de saída'),('PIS/COFINS','99','Outras operações'),
('IPI','50','Saída tributada'),('IPI','53','Saída não tributada'),('IPI','99','Outras saídas'),
('IBS/CBS','000','Tributação integral');
INSERT INTO cclass_trib VALUES ('000001','000','Tributação integral', NULL, NULL);
INSERT INTO ncm (codigo, descricao) VALUES ('32141020','Massas e indutos para acabamento'),('73089010','Perfis e estruturas de ferro ou aço'),('68091100','Chapas de gesso revestidas de papel'),('94033000','Móveis de madeira para escritório'),('73181400','Parafusos auto-roscantes');

INSERT INTO parametro_definicao (chave, grupo, rotulo, tipo, opcoes, padrao, ajuda) VALUES
('casas_preco','Geral','Casas decimais no preço','lista','{2,3,4}','2',NULL),
('modulo_producao','Geral','Módulo de produção e chão de fábrica','booleano',NULL,'true',NULL),
('estoque_negativo','Estoque','Permitir vender sem estoque','booleano',NULL,'false','Se false, o banco recusa saída que deixe saldo negativo'),
('ambiente_nfe','Faturamento','Ambiente da NF-e','lista','{homologacao,producao}','homologacao',NULL),
('exige_cclass','Faturamento','Exigir cClassTrib no produto','booleano',NULL,'true','Obrigatório no regime normal desde 03/08/2026'),
('prazo_receber','Financeiro','Prazo padrão do contas a receber (dias)','inteiro',NULL,'30',NULL),
('sessao_minutos','Segurança','Encerrar sessão sem uso após (minutos)','inteiro',NULL,'30',NULL),
('tentativas_login','Segurança','Bloquear após tentativas erradas','inteiro',NULL,'5',NULL),
('senha_min','Segurança','Tamanho mínimo da senha','inteiro',NULL,'10',NULL),
('mfa_admin','Segurança','Duas etapas obrigatória para administradores','booleano',NULL,'true',NULL),
('retencao_anos','LGPD','Anonimizar cadastros inativos após (anos)','inteiro',NULL,'5',NULL),
('mascarar_listas','LGPD','Mascarar dados pessoais nas listas','booleano',NULL,'true',NULL);

INSERT INTO permissao VALUES
('modulo.cadastros','Módulo Cadastros'),('modulo.estoque','Módulo Estoque'),('modulo.vendas','Módulo Vendas'),('modulo.faturamento','Módulo Faturamento'),
('modulo.financeiro','Módulo Financeiro'),('modulo.configuracoes','Módulo Configurações'),
('acao.dados_pessoais','Ver dados pessoais completos'),('acao.excluir','Excluir registros'),('acao.exportar','Exportar dados');
