# Sprint 1 — Context Recovery

**Projeto:** Movy ERP
**Data:** 15/12/2026
**Status:** Em revisão (pull request)

---

## Objetivo

Fundação técnica (Docker + Laravel + React + PostgreSQL + Redis) e o núcleo que todos os módulos usam: identidade e acesso, multiempresa, parâmetros, auditoria, LGPD e cadastros básicos.

## O que foi entregue

- `docker-compose.yml` com PostgreSQL 16, Redis, backend Laravel 13 e frontend React/Vite. Portas só em 127.0.0.1.
- Banco multiempresa com Row Level Security forçado (ADR-003). Dois usuários de banco: aplicação e dono.
- Login por empresa + e-mail + senha, com:
  - mesma mensagem para qualquer erro e tempo de resposta igualado;
  - bloqueio após N tentativas (parâmetro) até o administrador liberar;
  - duas etapas (TOTP) com segredo cifrado;
  - cookie httpOnly, SameSite=Strict, Secure em produção; só o hash do token no banco;
  - expiração por tempo sem uso (parâmetro) e por tempo máximo;
  - troca de senha derruba as outras sessões.
- Perfis e permissões (`modulo.*`, `acao.dados_pessoais`, `acao.excluir`, `acao.exportar`).
- Parâmetros por cliente com validação de tipo e "voltar ao padrão".
- Auditoria imutável (nem a aplicação apaga), com nomes dos campos alterados e sem valores pessoais.
- LGPD: cópia dos dados do titular, consentimento, anonimização, máscara de CPF/e-mail/telefone para perfis sem permissão.
- Cadastros: pessoas (cliente/fornecedor/transportador), produtos com GTIN conferido e pendências fiscais para faturar, alíquotas de ICMS por UF com base legal.
- Exportação CSV auditada, protegida contra fórmulas maliciosas no Excel.
- Frontend: login com duas etapas, menu em abas com botões agrupados, telas de cadastros e configurações.
- 17 testes automáticos da API (PostgreSQL real) e CI no GitHub Actions.

## Decisões

- O banco usa SQL puro em `backend/database/sql/` (RLS, gatilhos e funções não cabem no Schema Builder).
- Sessão própria em vez de Sanctum: a sessão precisa definir o cliente no banco a cada requisição.
- Login e duas etapas ficam fora da transação da sessão, para um cookie antigo não desfazer o contador de tentativas.

## Pendências conhecidas

- Alíquotas internas de ICMS: MA (Lei 12.426/2024) e AL (Lei 9.776/2025) conferidas na fonte oficial; as outras 25 UFs estão marcadas "A CONFERIR NA LEI ESTADUAL".
- Tabelas oficiais completas de NCM, CEST e cClassTrib ainda não importadas.
- Ficha de produto completa (6 abas do protótipo), regras fiscais, estoque, vendas, NF-e e financeiro: próximas sprints.

## Próxima sprint

Ficha de produto completa e regras fiscais (motor fiscal com vigência), seguindo o protótipo.
