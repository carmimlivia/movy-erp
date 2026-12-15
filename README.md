# 🚀 Movy ERP

> ERP Comercial Brasileiro desenvolvido para pequenas e médias empresas, preparado para a Reforma Tributária e construído com arquitetura moderna.

---

## 📖 Sobre o projeto

O **Movy ERP** é um sistema de gestão empresarial (ERP) desenvolvido para integrar os principais processos de uma empresa em uma única plataforma.

O projeto foi concebido desde o início para atender empresas brasileiras, com foco em:

- Gestão Comercial
- Controle de Estoque
- Compras
- Financeiro
- Emissão de NF-e
- NFC-e
- NFS-e
- Reforma Tributária Brasileira
- Dashboard Gerencial
- API para integrações futuras

---

## 🎯 Objetivo

Construir um ERP moderno, seguro e escalável, capaz de acompanhar o crescimento de pequenas e médias empresas brasileiras.

O sistema será desenvolvido priorizando:

- Simplicidade para o usuário
- Segurança
- Performance
- Escalabilidade
- Arquitetura limpa
- Rastreabilidade das operações

---

## 🛠 Stack Tecnológica

### Frontend

- React
- TypeScript
- Vite

### Backend

- Laravel
- PHP

### Banco de Dados

- PostgreSQL

### Infraestrutura

- Docker
- Redis

---

## 📌 Módulos

- Comercial
- Estoque
- Compras
- Financeiro
- Fiscal
- Dashboard
- Auditoria
- API REST

---

## ▶️ Como rodar (desenvolvimento)

Pré-requisitos: Docker (no Windows, Docker Desktop com WSL2).

```bash
cp .env.example .env
# preencha DB_PASSWORD, DB_MIGRADOR_PASSWORD e REDIS_PASSWORD (guarde no gerenciador de senhas)
docker compose run --rm --no-deps backend php artisan key:generate --show
# cole o valor em APP_KEY no .env
docker compose up -d
docker compose exec backend php artisan movy:usuario exemplo admin@empresa.exemplo "Administrador"
```

- Interface: http://localhost:5173 (empresa: `exemplo`)
- API: http://localhost:8000/api

O cliente `exemplo` é de demonstração, com dados fictícios, e só é criado fora de produção.

---

## 🚧 Status

Sprint 1 — fundação técnica e núcleo:

- Docker Compose com PostgreSQL 16, Redis, Laravel e React;
- banco multiempresa com isolamento por Row Level Security (ADR-003);
- login com duas etapas, perfis e permissões, parâmetros por cliente, auditoria imutável, LGPD;
- cadastros de pessoas e produtos, alíquotas de ICMS por UF com base legal, exportação CSV;
- testes automáticos da API e CI no GitHub Actions.

---

## 👨‍💻 Desenvolvido por

**Sandra Lívia**

---

## 📚 Documentação

A documentação técnica do projeto encontra-se em:

- Vision Document
- Arquitetura de Software
- Política de Segurança
- ADRs (Architecture Decision Records)

Toda decisão estrutural relevante será registrada durante o desenvolvimento do projeto.