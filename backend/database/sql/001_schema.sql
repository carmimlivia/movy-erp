-- =====================================================================
-- MOVY · Banco de dados (PostgreSQL 16)
-- Um único banco e uma única estrutura para todos os clientes (multi-tenant).
-- Cada linha de dado de cliente leva tenant_id e é isolada por Row Level Security.
-- O que muda de um cliente para outro fica em PARÂMETROS (tenant_parametro),
-- nunca em tabelas ou colunas diferentes.
-- Versão 0.1 · 15/12/2026 · proposta para revisão
-- =====================================================================

CREATE EXTENSION IF NOT EXISTS pgcrypto;   -- gen_random_uuid() e criptografia
CREATE EXTENSION IF NOT EXISTS citext;     -- e-mail sem diferenciar maiúsculas

CREATE SCHEMA IF NOT EXISTS movy;
SET search_path = movy, public;

-- ---------------------------------------------------------------------
-- 0. Papéis. A aplicação conecta como movy_app (não é dona das tabelas,
--    então o RLS vale sempre). Migrações rodam como movy_owner.
-- ---------------------------------------------------------------------
DO $$ BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'movy_owner') THEN CREATE ROLE movy_owner NOLOGIN; END IF;
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'movy_app')   THEN CREATE ROLE movy_app   NOLOGIN; END IF;
END $$;

-- Cliente atual da sessão: a aplicação faz SET LOCAL app.tenant_id = '<uuid>' em cada transação.
CREATE OR REPLACE FUNCTION movy.tenant_atual() RETURNS uuid
LANGUAGE sql STABLE AS $$ SELECT nullif(current_setting('app.tenant_id', true), '')::uuid $$;

CREATE OR REPLACE FUNCTION movy.usuario_atual() RETURNS uuid
LANGUAGE sql STABLE AS $$ SELECT nullif(current_setting('app.usuario_id', true), '')::uuid $$;

CREATE OR REPLACE FUNCTION movy.tg_atualizado_em() RETURNS trigger
LANGUAGE plpgsql AS $$ BEGIN NEW.atualizado_em := now(); RETURN NEW; END $$;

-- =====================================================================
-- 1. CATÁLOGOS GLOBAIS (iguais para todos; carregados de fontes oficiais)
-- =====================================================================
CREATE TABLE movy.uf (
  sigla        char(2) PRIMARY KEY,
  nome         text NOT NULL,
  codigo_ibge  smallint NOT NULL UNIQUE,
  regiao       text NOT NULL CHECK (regiao IN ('N','NE','CO','SE','S'))
);

-- Alíquota interna de ICMS por UF com vigência (lei estadual). Histórico nunca é apagado.
CREATE TABLE movy.icms_aliquota_uf (
  id           bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  uf           char(2) NOT NULL REFERENCES movy.uf,
  interna      numeric(5,2) NOT NULL CHECK (interna BETWEEN 0 AND 40),
  fcp          numeric(5,2) NOT NULL DEFAULT 0 CHECK (fcp BETWEEN 0 AND 10),
  vigencia_ini date NOT NULL,
  vigencia_fim date,
  base_legal   text NOT NULL,              -- ex.: 'Lei estadual 12.426/2024'
  fonte_url    text,
  conferido_em date,
  CHECK (vigencia_fim IS NULL OR vigencia_fim >= vigencia_ini),
  UNIQUE (uf, vigencia_ini)
);

CREATE TABLE movy.cfop  (codigo char(4) PRIMARY KEY, descricao text NOT NULL, tipo text NOT NULL CHECK (tipo IN ('Entrada','Saída')));
CREATE TABLE movy.cst   (imposto text NOT NULL CHECK (imposto IN ('ICMS','CSOSN','IPI','PIS/COFINS','IBS/CBS')), codigo varchar(3) NOT NULL, descricao text NOT NULL, PRIMARY KEY (imposto, codigo));
CREATE TABLE movy.ncm   (codigo char(8) PRIMARY KEY, descricao text NOT NULL, vigencia_ini date, vigencia_fim date);
CREATE TABLE movy.cest  (codigo char(7) PRIMARY KEY, descricao text NOT NULL, ncm char(8));
CREATE TABLE movy.cclass_trib (codigo char(6) PRIMARY KEY, cst_ibs_cbs char(3) NOT NULL, descricao text NOT NULL, vigencia_ini date, vigencia_fim date);

-- Alíquotas de IBS/CBS por ano (LC 214/2025). 2026 = teste.
CREATE TABLE movy.ibs_cbs_aliquota (
  ano          smallint PRIMARY KEY,
  cbs          numeric(5,2) NOT NULL,
  ibs          numeric(5,2) NOT NULL,
  base_legal   text NOT NULL
);

-- Definição dos parâmetros: a lista é a mesma para todos; o valor padrão também.
CREATE TABLE movy.parametro_definicao (
  chave        text PRIMARY KEY,
  grupo        text NOT NULL,
  rotulo       text NOT NULL,
  tipo         text NOT NULL CHECK (tipo IN ('texto','inteiro','decimal','booleano','lista')),
  opcoes       text[],                      -- para tipo 'lista'
  padrao       text NOT NULL,
  ajuda        text
);

-- =====================================================================
-- 2. CLIENTE (TENANT), PARÂMETROS E EMPRESAS
-- =====================================================================
CREATE TABLE movy.tenant (
  id           uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  nome         text NOT NULL,
  plano        text NOT NULL DEFAULT 'padrao',
  ativo        boolean NOT NULL DEFAULT true,
  criado_em    timestamptz NOT NULL DEFAULT now()
);

-- Só o que o cliente mudou. Ausente = vale o padrão da definição.
CREATE TABLE movy.tenant_parametro (
  tenant_id    uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE,
  chave        text NOT NULL REFERENCES movy.parametro_definicao,
  valor        text NOT NULL,
  alterado_por uuid,
  alterado_em  timestamptz NOT NULL DEFAULT now(),
  PRIMARY KEY (tenant_id, chave)
);

-- Valor efetivo de um parâmetro para o cliente da sessão.
CREATE OR REPLACE FUNCTION movy.param(p_chave text) RETURNS text
LANGUAGE sql STABLE AS $$
  SELECT coalesce(
    (SELECT tp.valor FROM movy.tenant_parametro tp WHERE tp.tenant_id = movy.tenant_atual() AND tp.chave = p_chave),
    (SELECT d.padrao FROM movy.parametro_definicao d WHERE d.chave = p_chave))
$$;

-- Ajuste da alíquota de ICMS por cliente (ex.: interestadual diferente). Ausente = catálogo.
CREATE TABLE movy.tenant_icms_uf (
  tenant_id    uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE,
  uf           char(2) NOT NULL REFERENCES movy.uf,
  interna      numeric(5,2),
  fcp          numeric(5,2),
  interestadual numeric(5,2),
  motivo       text NOT NULL,
  PRIMARY KEY (tenant_id, uf)
);

CREATE TABLE movy.empresa (                 -- filiais / emitentes do cliente
  id           uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  tenant_id    uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE,
  razao_social text NOT NULL,
  fantasia     text,
  cnpj         char(14) NOT NULL,
  ie           text,
  uf           char(2) NOT NULL REFERENCES movy.uf,
  municipio_ibge integer,
  crt          smallint NOT NULL CHECK (crt IN (1,2,3,4)),
  certificado_ref text,                     -- referência ao cofre de segredos, nunca o arquivo
  certificado_validade date,
  criado_em    timestamptz NOT NULL DEFAULT now(),
  atualizado_em timestamptz NOT NULL DEFAULT now(),
  UNIQUE (tenant_id, cnpj)
);

CREATE TABLE movy.serie_documento (
  tenant_id    uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE,
  empresa_id   uuid NOT NULL REFERENCES movy.empresa ON DELETE CASCADE,
  modelo       char(2) NOT NULL CHECK (modelo IN ('55','65')),
  serie        smallint NOT NULL,
  proximo      integer NOT NULL CHECK (proximo > 0),
  padrao       boolean NOT NULL DEFAULT false,
  PRIMARY KEY (empresa_id, modelo, serie)
);

-- =====================================================================
-- 3. SEGURANÇA: usuários, perfis, permissões, sessões, auditoria
-- =====================================================================
CREATE TABLE movy.perfil (
  id           uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  tenant_id    uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE,
  nome         text NOT NULL,
  UNIQUE (tenant_id, nome)
);

-- Permissão = módulo ou ação. Lista fechada, igual para todos.
CREATE TABLE movy.permissao (
  chave        text PRIMARY KEY,              -- 'modulo.financeiro', 'acao.exportar', 'acao.dados_pessoais'
  descricao    text NOT NULL
);

CREATE TABLE movy.perfil_permissao (
  tenant_id    uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE,
  perfil_id    uuid NOT NULL REFERENCES movy.perfil ON DELETE CASCADE,
  permissao    text NOT NULL REFERENCES movy.permissao,
  PRIMARY KEY (perfil_id, permissao)
);

CREATE TABLE movy.usuario (
  id           uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  tenant_id    uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE,
  nome         text NOT NULL,
  email        citext NOT NULL,
  senha_hash   text NOT NULL,                 -- Argon2id gerado na aplicação; senha nunca é gravada
  mfa_segredo_cifrado bytea,                  -- TOTP cifrado com chave fora do banco
  mfa_ativo    boolean NOT NULL DEFAULT false,
  perfil_id    uuid NOT NULL REFERENCES movy.perfil,
  ativo        boolean NOT NULL DEFAULT true,
  tentativas_falhas smallint NOT NULL DEFAULT 0,
  bloqueado_ate timestamptz,
  senha_trocada_em timestamptz NOT NULL DEFAULT now(),
  ultimo_acesso timestamptz,
  criado_em    timestamptz NOT NULL DEFAULT now(),
  atualizado_em timestamptz NOT NULL DEFAULT now(),
  UNIQUE (tenant_id, email),
  CHECK (senha_hash LIKE '$argon2id$%')
);

CREATE TABLE movy.sessao (
  id           uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  tenant_id    uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE,
  usuario_id   uuid NOT NULL REFERENCES movy.usuario ON DELETE CASCADE,
  token_hash   bytea NOT NULL UNIQUE,         -- só o hash do token
  criada_em    timestamptz NOT NULL DEFAULT now(),
  ultimo_uso   timestamptz NOT NULL DEFAULT now(),
  expira_em    timestamptz NOT NULL,
  ip           inet,
  user_agent   text,
  revogada_em  timestamptz
);

-- Auditoria: só inserção. Ninguém (nem a aplicação) altera ou apaga.
CREATE TABLE movy.auditoria (
  id           bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id    uuid NOT NULL,
  usuario_id   uuid,
  quando       timestamptz NOT NULL DEFAULT now(),
  acao         text NOT NULL,                 -- 'login', 'login_falhou', 'inclusao', 'alteracao', 'exclusao', 'exportacao', 'lgpd'
  tabela       text,
  registro_id  text,
  campos       text[],                        -- nomes dos campos alterados (sem os valores pessoais)
  detalhe      jsonb,
  ip           inet
);
CREATE INDEX ON movy.auditoria (tenant_id, quando DESC);

CREATE OR REPLACE FUNCTION movy.tg_auditoria_imutavel() RETURNS trigger
LANGUAGE plpgsql AS $$ BEGIN RAISE EXCEPTION 'auditoria não pode ser alterada nem apagada'; END $$;
CREATE TRIGGER auditoria_imutavel BEFORE UPDATE OR DELETE ON movy.auditoria
  FOR EACH ROW EXECUTE FUNCTION movy.tg_auditoria_imutavel();

-- Gatilho genérico: grava quem mudou o quê, guardando só os NOMES dos campos.
CREATE OR REPLACE FUNCTION movy.tg_auditar() RETURNS trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path = movy, public AS $$
DECLARE v_campos text[]; v_id text; v_tenant uuid;
BEGIN
  IF TG_OP = 'UPDATE' THEN
    SELECT array_agg(n.key ORDER BY n.key) INTO v_campos
      FROM jsonb_each(to_jsonb(NEW)) n JOIN jsonb_each(to_jsonb(OLD)) o USING (key)
     WHERE n.value IS DISTINCT FROM o.value AND n.key NOT IN ('atualizado_em','ultimo_acesso','tentativas_falhas');
    IF v_campos IS NULL THEN RETURN NEW; END IF;
  END IF;
  v_id     := coalesce(to_jsonb(NEW)->>'id', to_jsonb(OLD)->>'id');
  v_tenant := coalesce((to_jsonb(NEW)->>'tenant_id')::uuid, (to_jsonb(OLD)->>'tenant_id')::uuid);
  INSERT INTO movy.auditoria (tenant_id, usuario_id, acao, tabela, registro_id, campos)
  VALUES (v_tenant, movy.usuario_atual(),
          CASE TG_OP WHEN 'INSERT' THEN 'inclusao' WHEN 'UPDATE' THEN 'alteracao' ELSE 'exclusao' END,
          TG_TABLE_NAME, v_id, v_campos);
  RETURN coalesce(NEW, OLD);
END $$;

-- =====================================================================
-- 4. LGPD
-- =====================================================================
CREATE TABLE movy.lgpd_config (
  tenant_id    uuid PRIMARY KEY REFERENCES movy.tenant ON DELETE CASCADE,
  encarregado_nome  text NOT NULL,
  encarregado_email citext NOT NULL,
  politica_url text
);

-- =====================================================================
-- 5. CADASTROS
-- =====================================================================
CREATE TABLE movy.pessoa (                  -- clientes, fornecedores, transportadores
  id           uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  tenant_id    uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE,
  eh_cliente   boolean NOT NULL DEFAULT false,
  eh_fornecedor boolean NOT NULL DEFAULT false,
  eh_transportador boolean NOT NULL DEFAULT false,
  tipo         char(1) NOT NULL CHECK (tipo IN ('F','J')),
  nome         text NOT NULL,
  fantasia     text,
  documento    text,                          -- CPF/CNPJ (dado pessoal quando PF)
  ie           text,
  contribuinte_icms boolean NOT NULL DEFAULT false,
  revenda      boolean NOT NULL DEFAULT false,
  uf           char(2) REFERENCES movy.uf,
  municipio_ibge integer,
  email        citext,                        -- dado pessoal
  telefone     text,                          -- dado pessoal
  limite_credito numeric(14,2) NOT NULL DEFAULT 0,
  ativo        boolean NOT NULL DEFAULT true,
  anonimizado_em timestamptz,                 -- LGPD art. 18: preenchido quando o titular pede eliminação
  criado_em    timestamptz NOT NULL DEFAULT now(),
  atualizado_em timestamptz NOT NULL DEFAULT now(),
  CHECK (eh_cliente OR eh_fornecedor OR eh_transportador)
);
CREATE UNIQUE INDEX pessoa_doc_unico ON movy.pessoa (tenant_id, documento) WHERE documento IS NOT NULL AND anonimizado_em IS NULL;

CREATE TABLE movy.lgpd_consentimento (
  id           bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id    uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE,
  pessoa_id    uuid NOT NULL REFERENCES movy.pessoa ON DELETE CASCADE,
  finalidade   text NOT NULL,                 -- 'marketing'
  concedido    boolean NOT NULL,
  quando       timestamptz NOT NULL DEFAULT now(),
  canal        text,
  registrado_por uuid
);

CREATE TABLE movy.lgpd_solicitacao (
  id           bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id    uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE,
  pessoa_id    uuid REFERENCES movy.pessoa ON DELETE SET NULL,
  tipo         text NOT NULL CHECK (tipo IN ('confirmacao','acesso','correcao','anonimizacao','portabilidade','eliminacao','revogacao')),
  recebida_em  timestamptz NOT NULL DEFAULT now(),
  prazo        date NOT NULL DEFAULT (current_date + 15),
  atendida_em  timestamptz,
  atendida_por uuid,
  observacao   text
);

-- Anonimiza um titular sem apagar notas fiscais (guarda legal).
CREATE OR REPLACE FUNCTION movy.lgpd_anonimizar(p_pessoa uuid) RETURNS void
LANGUAGE plpgsql AS $$
BEGIN
  UPDATE movy.pessoa
     SET nome = 'Titular anonimizado ' || left(id::text, 8),
         fantasia = NULL, email = NULL, telefone = NULL,
         documento = CASE WHEN tipo = 'F' THEN NULL ELSE documento END,
         anonimizado_em = now(), ativo = false
   WHERE id = p_pessoa AND tenant_id = movy.tenant_atual();
  INSERT INTO movy.lgpd_solicitacao (tenant_id, pessoa_id, tipo, atendida_em, atendida_por)
  VALUES (movy.tenant_atual(), p_pessoa, 'anonimizacao', now(), movy.usuario_atual());
END $$;

CREATE TABLE movy.grupo_produto (id uuid PRIMARY KEY DEFAULT gen_random_uuid(), tenant_id uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE, nome text NOT NULL, pai_id uuid REFERENCES movy.grupo_produto, comissao numeric(5,2), UNIQUE (tenant_id, nome));
CREATE TABLE movy.marca (id uuid PRIMARY KEY DEFAULT gen_random_uuid(), tenant_id uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE, nome text NOT NULL, UNIQUE (tenant_id, nome));
CREATE TABLE movy.unidade (tenant_id uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE, sigla varchar(6) NOT NULL, descricao text, fracionavel boolean NOT NULL DEFAULT false, PRIMARY KEY (tenant_id, sigla));

CREATE TABLE movy.produto (
  id           uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  tenant_id    uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE,
  codigo       text NOT NULL,
  descricao    text NOT NULL CHECK (length(trim(descricao)) >= 3),
  tipo         text NOT NULL CHECK (tipo IN ('Revenda','Produzido','Insumo','Uso e consumo','Serviço')),
  unidade      varchar(6) NOT NULL,
  gtin         varchar(14) NOT NULL DEFAULT 'SEM GTIN',
  grupo_id     uuid REFERENCES movy.grupo_produto,
  marca_id     uuid REFERENCES movy.marca,
  fornecedor_id uuid REFERENCES movy.pessoa,
  ncm          char(8) REFERENCES movy.ncm,
  cest         char(7),
  estoque_min  numeric(14,3) NOT NULL DEFAULT 0,
  estoque_max  numeric(14,3) NOT NULL DEFAULT 0,
  multiplo_venda numeric(14,3) NOT NULL DEFAULT 1 CHECK (multiplo_venda > 0),
  fracionado   boolean NOT NULL DEFAULT false,
  -- preço
  custo        numeric(14,4) NOT NULL DEFAULT 0,
  despesas_pct numeric(5,2) NOT NULL DEFAULT 0,
  impostos_venda_pct numeric(5,2) NOT NULL DEFAULT 0,
  lucro_pct    numeric(5,2) NOT NULL DEFAULT 0,
  preco_venda  numeric(14,4) NOT NULL DEFAULT 0,
  atacado_qtd  numeric(14,3),
  atacado_desc_pct numeric(5,2),
  -- tributação (padrão do produto; regra_fiscal sobrepõe)
  origem       char(1) NOT NULL DEFAULT '0' CHECK (origem IN ('0','1','2','3','4','5','6','7','8')),
  cst_icms     varchar(3),
  csosn        varchar(3),
  icms_aliquota numeric(5,2),                 -- NULL = tabela de UF
  icms_reducao_pct numeric(5,2) NOT NULL DEFAULT 0,
  mva_pct      numeric(6,2) NOT NULL DEFAULT 0,
  cbenef       varchar(10),
  ipi_cst      varchar(2),
  ipi_aliquota numeric(5,2) NOT NULL DEFAULT 0,
  ipi_enquadramento varchar(3) NOT NULL DEFAULT '999',
  pis_cofins_cst varchar(2),
  pis_aliquota numeric(6,4) NOT NULL DEFAULT 0,
  cofins_aliquota numeric(6,4) NOT NULL DEFAULT 0,
  cst_ibs_cbs  char(3),
  cclass_trib  char(6) REFERENCES movy.cclass_trib,
  imposto_seletivo_pct numeric(5,2) NOT NULL DEFAULT 0,
  unidade_tributavel varchar(6),
  fator_tributavel numeric(14,6) NOT NULL DEFAULT 1,
  ativo        boolean NOT NULL DEFAULT true,
  criado_em    timestamptz NOT NULL DEFAULT now(),
  atualizado_em timestamptz NOT NULL DEFAULT now(),
  UNIQUE (tenant_id, codigo)
);

CREATE TABLE movy.produto_codigo_barras (
  tenant_id    uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE,
  codigo       varchar(14) NOT NULL,
  produto_id   uuid NOT NULL REFERENCES movy.produto ON DELETE CASCADE,
  embalagem    text NOT NULL,
  quantidade   numeric(14,3) NOT NULL DEFAULT 1 CHECK (quantidade > 0),
  PRIMARY KEY (tenant_id, codigo)            -- um código não pode estar em dois produtos
);

-- Produto apto para faturar: mesmas regras do protótipo, valendo o parâmetro do cliente.
CREATE OR REPLACE FUNCTION movy.produto_pendencias(p movy.produto, p_crt smallint) RETURNS text[]
LANGUAGE sql STABLE AS $$
  SELECT array_remove(ARRAY[
    CASE WHEN NOT p.ativo THEN 'inativo' END,
    CASE WHEN p.ncm IS NULL THEN 'ncm' END,
    CASE WHEN p.preco_venda <= 0 THEN 'preco_venda' END,
    CASE WHEN p_crt = 3 AND p.cst_icms IS NULL THEN 'cst_icms' END,
    CASE WHEN p_crt <> 3 AND p.csosn IS NULL THEN 'csosn' END,
    CASE WHEN p.pis_cofins_cst IS NULL THEN 'pis_cofins_cst' END,
    CASE WHEN p_crt = 3 AND movy.param('exige_cclass') = 'true' AND p.cclass_trib IS NULL THEN 'cclass_trib' END
  ], NULL)
$$;

CREATE TABLE movy.regra_fiscal (
  id           uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  tenant_id    uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE,
  empresa_id   uuid REFERENCES movy.empresa ON DELETE CASCADE,
  produto_id   uuid REFERENCES movy.produto ON DELETE CASCADE,
  pessoa_id    uuid REFERENCES movy.pessoa ON DELETE CASCADE,
  ncm          char(8),
  uf_destino   char(2) REFERENCES movy.uf,
  destinatario char(1) NOT NULL DEFAULT 'T' CHECK (destinatario IN ('C','N','T')),
  cfop         char(4) REFERENCES movy.cfop,
  cst_icms     varchar(3),
  icms_aliquota numeric(5,2),
  icms_reducao_pct numeric(5,2),
  mva_pct      numeric(6,2),
  pis_cofins_cst varchar(2),
  pis_aliquota numeric(6,4),
  cofins_aliquota numeric(6,4),
  cclass_trib  char(6) REFERENCES movy.cclass_trib,
  cbenef       varchar(10),
  -- especificidade: produto 16, cliente 8, ncm 4, uf 2, destinatário 1 (vence a maior)
  peso         smallint GENERATED ALWAYS AS (
                 (CASE WHEN produto_id IS NOT NULL THEN 16 ELSE 0 END) + (CASE WHEN pessoa_id IS NOT NULL THEN 8 ELSE 0 END) +
                 (CASE WHEN ncm IS NOT NULL THEN 4 ELSE 0 END) + (CASE WHEN uf_destino IS NOT NULL THEN 2 ELSE 0 END) +
                 (CASE WHEN destinatario <> 'T' THEN 1 ELSE 0 END)) STORED,
  ativo        boolean NOT NULL DEFAULT true
);

CREATE TABLE movy.conta_financeira (id uuid PRIMARY KEY DEFAULT gen_random_uuid(), tenant_id uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE, nome text NOT NULL, tipo text NOT NULL CHECK (tipo IN ('Banco','Caixa')), saldo_inicial numeric(14,2) NOT NULL DEFAULT 0);
CREATE TABLE movy.forma_pagamento (id uuid PRIMARY KEY DEFAULT gen_random_uuid(), tenant_id uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE, descricao text NOT NULL, tpag char(2) NOT NULL);
CREATE TABLE movy.condicao_pagamento (id uuid PRIMARY KEY DEFAULT gen_random_uuid(), tenant_id uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE, descricao text NOT NULL, dias smallint[] NOT NULL DEFAULT '{0}');
CREATE TABLE movy.plano_conta (id uuid PRIMARY KEY DEFAULT gen_random_uuid(), tenant_id uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE, codigo text NOT NULL, descricao text NOT NULL, natureza text NOT NULL CHECK (natureza IN ('Receita','Despesa')), UNIQUE (tenant_id, codigo));

-- =====================================================================
-- 6. ESTOQUE: o saldo é SEMPRE a soma dos movimentos (sem campo solto que diverge)
-- =====================================================================
CREATE TABLE movy.movimento_estoque (
  id           bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id    uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE,
  empresa_id   uuid NOT NULL REFERENCES movy.empresa,
  produto_id   uuid NOT NULL REFERENCES movy.produto,
  quando       timestamptz NOT NULL DEFAULT now(),
  tipo         text NOT NULL CHECK (tipo IN ('implantacao','compra','venda','ajuste','producao_entrada','producao_consumo','devolucao','transferencia')),
  quantidade   numeric(14,3) NOT NULL CHECK (quantidade <> 0),   -- + entra, − sai
  custo_unit   numeric(14,4),
  documento    text,
  motivo       text,
  usuario_id   uuid,
  CHECK (tipo <> 'ajuste' OR motivo IS NOT NULL)
);
CREATE INDEX ON movy.movimento_estoque (tenant_id, produto_id, quando);

CREATE VIEW movy.estoque_saldo WITH (security_invoker = true) AS
  SELECT tenant_id, empresa_id, produto_id, sum(quantidade) AS saldo
    FROM movy.movimento_estoque GROUP BY tenant_id, empresa_id, produto_id;

-- Bloqueia saldo negativo quando o parâmetro do cliente não permite.
CREATE OR REPLACE FUNCTION movy.tg_estoque_negativo() RETURNS trigger
LANGUAGE plpgsql AS $$
DECLARE v_saldo numeric;
BEGIN
  IF NEW.quantidade < 0 AND movy.param('estoque_negativo') <> 'true' THEN
    SELECT coalesce(sum(quantidade), 0) INTO v_saldo FROM movy.movimento_estoque
     WHERE tenant_id = NEW.tenant_id AND empresa_id = NEW.empresa_id AND produto_id = NEW.produto_id;
    IF v_saldo + NEW.quantidade < 0 THEN
      RAISE EXCEPTION 'estoque insuficiente: saldo %, saída %', v_saldo, -NEW.quantidade USING ERRCODE = 'check_violation';
    END IF;
  END IF;
  RETURN NEW;
END $$;
CREATE TRIGGER estoque_negativo BEFORE INSERT ON movy.movimento_estoque FOR EACH ROW EXECUTE FUNCTION movy.tg_estoque_negativo();

-- =====================================================================
-- 7. FATURAMENTO E FINANCEIRO
-- =====================================================================
CREATE TABLE movy.nota_fiscal (
  id           uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  tenant_id    uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE,
  empresa_id   uuid NOT NULL REFERENCES movy.empresa,
  pessoa_id    uuid REFERENCES movy.pessoa,
  modelo       char(2) NOT NULL CHECK (modelo IN ('55','65')),
  serie        smallint NOT NULL,
  numero       integer NOT NULL,
  ambiente     text NOT NULL CHECK (ambiente IN ('homologacao','producao')),
  status       text NOT NULL DEFAULT 'rascunho' CHECK (status IN ('rascunho','enviada','autorizada','rejeitada','cancelada','denegada')),
  chave_acesso char(44) UNIQUE,
  protocolo    text,
  emitida_em   timestamptz,
  total_produtos numeric(14,2) NOT NULL DEFAULT 0,
  total_icms   numeric(14,2) NOT NULL DEFAULT 0,
  total_icms_st numeric(14,2) NOT NULL DEFAULT 0,
  total_ipi    numeric(14,2) NOT NULL DEFAULT 0,
  total_pis    numeric(14,2) NOT NULL DEFAULT 0,
  total_cofins numeric(14,2) NOT NULL DEFAULT 0,
  total_cbs    numeric(14,2) NOT NULL DEFAULT 0,
  total_ibs    numeric(14,2) NOT NULL DEFAULT 0,
  total_difal  numeric(14,2) NOT NULL DEFAULT 0,
  total_nota   numeric(14,2) NOT NULL DEFAULT 0,
  xml_ref      text,                          -- arquivo guardado em armazenamento seguro (guarda legal)
  criado_em    timestamptz NOT NULL DEFAULT now(),
  UNIQUE (empresa_id, modelo, serie, numero, ambiente)
);

CREATE TABLE movy.nota_item (
  id           bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id    uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE,
  nota_id      uuid NOT NULL REFERENCES movy.nota_fiscal ON DELETE CASCADE,
  produto_id   uuid NOT NULL REFERENCES movy.produto,
  regra_fiscal_id uuid REFERENCES movy.regra_fiscal,
  quantidade   numeric(14,3) NOT NULL CHECK (quantidade > 0),
  valor_unit   numeric(14,4) NOT NULL,
  valor_total  numeric(14,2) NOT NULL,
  cfop         char(4) NOT NULL,
  ncm          char(8) NOT NULL,
  cst_icms     varchar(3), icms_base numeric(14,2), icms_aliquota numeric(5,2), icms_valor numeric(14,2),
  icms_st_valor numeric(14,2), difal_valor numeric(14,2),
  ipi_valor    numeric(14,2), pis_valor numeric(14,2), cofins_valor numeric(14,2),
  cst_ibs_cbs  char(3), cclass_trib char(6), cbs_valor numeric(14,2), ibs_valor numeric(14,2)
);

CREATE TABLE movy.titulo (
  id           uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  tenant_id    uuid NOT NULL REFERENCES movy.tenant ON DELETE CASCADE,
  tipo         char(1) NOT NULL CHECK (tipo IN ('R','P')),  -- receber / pagar
  pessoa_id    uuid REFERENCES movy.pessoa,
  nota_id      uuid REFERENCES movy.nota_fiscal,
  plano_conta_id uuid REFERENCES movy.plano_conta,
  descricao    text NOT NULL,
  vencimento   date NOT NULL,
  valor        numeric(14,2) NOT NULL CHECK (valor > 0),
  pago_em      date,
  valor_pago   numeric(14,2),
  conta_id     uuid REFERENCES movy.conta_financeira,
  criado_em    timestamptz NOT NULL DEFAULT now()
);

-- =====================================================================
-- 8. ISOLAMENTO POR CLIENTE (RLS) + gatilhos em todas as tabelas com tenant_id
-- =====================================================================
DO $$
DECLARE t text;
BEGIN
  FOR t IN SELECT c.relname FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
            JOIN pg_attribute a ON a.attrelid = c.oid AND a.attname = 'tenant_id'
           WHERE n.nspname = 'movy' AND c.relkind = 'r'
  LOOP
    EXECUTE format('ALTER TABLE movy.%I ENABLE ROW LEVEL SECURITY', t);
    EXECUTE format('ALTER TABLE movy.%I FORCE ROW LEVEL SECURITY', t);
    EXECUTE format('CREATE POLICY isolamento ON movy.%I USING (tenant_id = movy.tenant_atual()) WITH CHECK (tenant_id = movy.tenant_atual())', t);
    EXECUTE format('CREATE INDEX IF NOT EXISTS %I ON movy.%I (tenant_id)', t || '_tenant_idx', t);
    IF t NOT IN ('auditoria','movimento_estoque','sessao','nota_item','lgpd_consentimento','lgpd_solicitacao') THEN
      EXECUTE format('CREATE TRIGGER auditar AFTER INSERT OR UPDATE OR DELETE ON movy.%I FOR EACH ROW EXECUTE FUNCTION movy.tg_auditar()', t);
    END IF;
  END LOOP;
  FOR t IN SELECT table_name FROM information_schema.columns WHERE table_schema = 'movy' AND column_name = 'atualizado_em'
  LOOP
    EXECUTE format('CREATE TRIGGER atualizado_em BEFORE UPDATE ON movy.%I FOR EACH ROW EXECUTE FUNCTION movy.tg_atualizado_em()', t);
  END LOOP;
END $$;
-- A tabela tenant em si: cada cliente só enxerga a própria linha.
ALTER TABLE movy.tenant ENABLE ROW LEVEL SECURITY;
ALTER TABLE movy.tenant FORCE ROW LEVEL SECURITY;
CREATE POLICY isolamento ON movy.tenant USING (id = movy.tenant_atual());

-- Permissões da aplicação
GRANT USAGE ON SCHEMA movy TO movy_app;
GRANT SELECT ON movy.uf, movy.icms_aliquota_uf, movy.cfop, movy.cst, movy.ncm, movy.cest, movy.cclass_trib, movy.ibs_cbs_aliquota, movy.parametro_definicao, movy.permissao TO movy_app;
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA movy TO movy_app;
REVOKE INSERT, UPDATE, DELETE ON movy.uf, movy.icms_aliquota_uf, movy.cfop, movy.cst, movy.ncm, movy.cest, movy.cclass_trib, movy.ibs_cbs_aliquota, movy.parametro_definicao, movy.permissao FROM movy_app;
REVOKE UPDATE, DELETE ON movy.auditoria FROM movy_app;
GRANT USAGE ON ALL SEQUENCES IN SCHEMA movy TO movy_app;
GRANT EXECUTE ON ALL FUNCTIONS IN SCHEMA movy TO movy_app;
