# ADR-001 — Arquitetura Geral do Movy ERP

> **Status:** Aceito  
> **Data:** 01/09/2026  
> **Decisão:** Arquitetura inicial do Movy ERP

---

## 1. Contexto

O Movy ERP será um sistema de gestão empresarial voltado inicialmente para pequenas e médias empresas brasileiras.

O sistema deverá integrar processos de:

- Comercial;
- Estoque;
- Compras;
- Financeiro;
- Fiscal;
- Auditoria;
- Usuários e Permissões.

O projeto também deverá permitir evolução futura para integrações externas, aplicações mobile, PDV, marketplaces e novas unidades empresariais.

Por se tratar de um ERP com regras financeiras, fiscais e operacionais críticas, a arquitetura precisa oferecer:

- segurança;
- integridade dos dados;
- rastreabilidade;
- manutenção simples;
- separação clara de responsabilidades;
- capacidade de evolução;
- facilidade de testes.

---

## 2. Decisão

A arquitetura inicial do Movy será baseada em:

### Frontend

- React
- TypeScript
- Vite

### Backend

- PHP
- Laravel
- API REST

### Persistência

- PostgreSQL

### Cache e processamento assíncrono

- Redis

### Ambiente

- Docker
- Docker Compose

### Organização arquitetural

- Monólito Modular
- API First
- DDD Pragmático
- Backend organizado por domínios

---

## 3. Por que Laravel?

Laravel foi escolhido porque oferece uma base madura para aplicações empresariais em PHP.

Principais motivos:

- aproveitamento do conhecimento prévio em PHP;
- autenticação e autorização;
- migrations;
- ORM;
- validação;
- filas;
- eventos;
- scheduler;
- testes;
- cache;
- integração com Redis;
- ecossistema consolidado;
- boa produtividade de desenvolvimento.

A escolha permite evoluir tecnicamente sem abandonar completamente conhecimentos já adquiridos.

---

## 4. Por que React?

O frontend do Movy terá muitas interfaces interativas, como:

- PDV;
- pedidos;
- dashboards;
- filtros;
- tabelas;
- modais;
- controles financeiros;
- atualização de estoque.

React foi escolhido para permitir a construção de uma interface moderna baseada em componentes reutilizáveis.

A separação entre frontend e backend também facilita futuras aplicações mobile e integrações.

---

## 5. Por que TypeScript?

TypeScript será utilizado no frontend para aumentar a segurança do desenvolvimento.

Ele permite detectar diversos erros antes da execução da aplicação e ajuda a manter contratos de dados mais claros entre frontend e API.

Isso se torna especialmente importante conforme o sistema cresce.

---

## 6. Por que PostgreSQL?

PostgreSQL foi escolhido como banco de dados principal devido à sua robustez para aplicações transacionais.

Motivos principais:

- forte integridade de dados;
- suporte a transações;
- constraints;
- índices avançados;
- concorrência;
- suporte a JSONB;
- consultas complexas;
- precisão adequada para sistemas financeiros;
- estabilidade em grandes volumes.

A consistência dos dados é considerada prioridade para o Movy.

---

## 7. Por que Redis?

Redis será utilizado inicialmente para:

- cache;
- filas;
- locks;
- processamento assíncrono;
- controle de tarefas.

Ele permitirá executar tarefas pesadas sem bloquear requisições do usuário.

Exemplos futuros:

- geração de PDF;
- processamento de XML;
- envio de e-mails;
- relatórios;
- integrações externas.

---

## 8. Por que Monólito Modular?

O Movy não utilizará microserviços inicialmente.

Os domínios Comercial, Financeiro, Fiscal, Estoque e Compras possuem forte integração.

Dividi-los prematuramente em serviços independentes aumentaria a complexidade de:

- infraestrutura;
- comunicação;
- deploy;
- observabilidade;
- consistência;
- tratamento de falhas.

O Monólito Modular permite manter uma aplicação única, mas com separação lógica entre domínios.

Caso haja necessidade real no futuro, determinados módulos poderão ser extraídos.

---

## 9. Por que API First?

O frontend não acessará diretamente o banco de dados.

A comunicação será:

```text
React
↓
REST API
↓
Laravel
↓
PostgreSQL

