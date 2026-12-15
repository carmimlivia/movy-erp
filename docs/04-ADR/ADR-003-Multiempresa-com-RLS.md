# ADR-003 — Multiempresa desde o início, com isolamento no banco (Row Level Security)

> **Status:** Proposto
> **Data:** 15/12/2026
> **Decisão:** O Movy nasce multiempresa (SaaS de prateleira). O isolamento entre empresas clientes é garantido pelo PostgreSQL, não só pelo código.

---

## 1. Contexto

O Movy será vendido como ERP de prateleira para pequenas e médias empresas, incluindo indústria e chão de fábrica. Todas as empresas clientes usam a mesma estrutura de banco e recebem parâmetros próprios conforme a necessidade.

A Arquitetura (seção 49) previa multi-tenancy "posteriormente", sem impedir sua adoção. Adiar teria custo alto: cada tabela, consulta e teste teria de ser revisado depois, e um único filtro esquecido exporia dados de outra empresa.

## 2. Decisão

1. Toda tabela com dado de cliente tem `tenant_id`.
2. Row Level Security **forçado** em todas essas tabelas, com a política `tenant_id = tenant_atual()`.
3. Cada requisição autenticada roda numa transação que define `app.tenant_id` e `app.usuario_id` (`set_config(..., true)`, válido só até o fim da transação).
4. A aplicação conecta com um usuário **sem** superusuário e **sem** BYPASSRLS (`DB_USERNAME`). Migrations usam outro usuário, dono do banco (`DB_MIGRADOR_USERNAME`).
5. Login e validação de sessão, que acontecem antes de se saber o cliente, usam funções `SECURITY DEFINER` que devolvem só o mínimo.
6. Parâmetros: a definição (o que existe, tipo, padrão) é global; cada cliente guarda só o que mudou (`tenant_parametro`). A função `param(chave)` devolve o valor efetivo.
7. Catálogos oficiais (UF, alíquotas de ICMS com base legal e vigência, CFOP, CST, NCM, CEST, cClassTrib, IBS/CBS) são globais e somente leitura para a aplicação.
8. Matriz e filiais (escopo organizacional) ficam **dentro** de um cliente, na tabela `empresa`.

## 3. Por que no banco e não só no código

- Defesa em profundidade: um erro de código (IDOR, filtro esquecido, relatório novo) não vaza dados.
- O próprio banco recusa gravar linha de outro cliente.
- Uma conexão sem cliente definido não enxerga nada (testado).

## 4. Consequências

### Positivas

- isolamento verificável por teste automático;
- mesma estrutura para todos os clientes, com parâmetros por cliente;
- auditoria e LGPD já separadas por cliente.

### Custos e restrições

- consultas da aplicação precisam rodar dentro do contexto do cliente (middleware `AutenticarSessao`);
- parte do banco usa recursos do PostgreSQL que o Schema Builder do Laravel não cobre: esses scripts ficam em SQL puro em `backend/database/sql/` e são aplicados por migrations;
- jobs em fila precisam receber o `tenant_id` e definir o contexto antes de acessar dados.

## 5. Implementação

Sprint 1: `backend/database/sql/001_schema.sql` (políticas e gatilhos), `app/Domains/Shared/Tenancy`, testes em `tests/Feature/SegurancaDadosTest.php`.
