## Resumo da Sprint

**Sprint:** 00

**Objetivo:**
Fundação do projeto.

**Status:** ✅ Concluída

**Arquivos criados:** 6

**ADRs criados:** 1

**Domínios implementados:** 0

**Módulos implementados:** 0

**Próxima Sprint:**
Configuração do ambiente Docker + Laravel + React.

# Sprint 0 --- Context Recovery

**Projeto:** Movy ERP\
**Data de encerramento:** 01/09/2026\
**Status:** ✅ Concluída

------------------------------------------------------------------------

# Objetivo da Sprint

Construir a fundação técnica e arquitetural do Movy ERP antes do início
do desenvolvimento.

O foco desta sprint foi definir a identidade do projeto, organizar o
repositório e registrar as principais decisões arquiteturais para evitar
retrabalho nas próximas etapas.

------------------------------------------------------------------------

# Decisões consolidadas

## Objetivo do produto

O Movy será um ERP comercial brasileiro, inicialmente voltado para
pequenas e médias empresas, preparado para evoluir para um produto
multiempresa.

Domínios prioritários:

-   Comercial
-   Estoque
-   Compras
-   Financeiro
-   Fiscal
-   Cadastros
-   Identidade e Permissões
-   Auditoria

------------------------------------------------------------------------

## Arquitetura

Foi definida a seguinte stack:

-   Backend: Laravel (PHP)
-   Frontend: React + TypeScript
-   Banco: PostgreSQL
-   Cache/Filas: Redis
-   Containers: Docker
-   Versionamento: Git + GitHub

Arquitetura escolhida:

-   Monólito Modular
-   API First
-   DDD Pragmático
-   Organização por domínios

Decisão importante:

> O Movy será um motor de processos empresariais, e não apenas um
> conjunto de CRUDs.

------------------------------------------------------------------------

## Segurança

Foi adotado o princípio de **Security by Design**.

Diretrizes principais:

-   Backend como fonte de verdade
-   Auditoria completa
-   Controle granular de permissões
-   Preparação para LGPD
-   Proteção de certificados A1
-   Defesa em profundidade
-   Escopo organizacional (empresa, matriz e filiais)

------------------------------------------------------------------------

# Estrutura do repositório

Foram criadas as bases do projeto:

``` text
backend/
frontend/
database/
docker/

docs/
├── 00-Visao-Geral
├── 01-Arquitetura
├── 02-Seguranca
├── 03-Regras-de-Negocio
├── 04-ADR
├── 05-Design
└── 06-UI-UX
```

Também foram criados:

-   README.md
-   .gitignore

------------------------------------------------------------------------

# Documentação criada

-   Vision Document
-   Arquitetura de Software
-   Política de Segurança
-   ADR-001 --- Arquitetura Geral

A estratégia definida é de **documentação viva**: novos documentos serão
criados conforme a evolução do código.

------------------------------------------------------------------------

# Git

Foi criado o primeiro commit oficial do projeto utilizando Conventional
Commits.

Mensagem:

``` text
docs: estrutura inicial e documentação arquitetural do Movy ERP
```

Também foi configurado o GitHub para utilizar o e-mail `noreply`,
preservando a privacidade da conta.

------------------------------------------------------------------------

# O que NÃO faremos

-   Não utilizaremos XAMPP neste projeto.
-   Não construiremos microserviços neste momento.
-   Não criaremos documentação antecipadamente sem necessidade.

------------------------------------------------------------------------

# Próxima Sprint

## Sprint 1 --- Fundação Técnica

Objetivos:

1.  Configurar Docker.
2.  Criar o ambiente de desenvolvimento.
3.  Subir PostgreSQL.
4.  Subir Redis.
5.  Criar a aplicação Laravel.
6.  Criar a aplicação React.
7.  Integrar React e Laravel.
8.  Exibir a primeira tela do Movy.

Ao final da Sprint 1 deveremos possuir um ambiente totalmente funcional
para iniciar o desenvolvimento dos domínios do ERP.

------------------------------------------------------------------------

# Observação

Este documento existe apenas para recuperação rápida de contexto. Ele
resume o estado do projeto ao final da Sprint 0 e serve como ponto de
partida para a Sprint 1.
