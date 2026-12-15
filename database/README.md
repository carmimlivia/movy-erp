# Banco de dados

Os scripts do banco ficam junto do backend, para rodarem pelas migrations do Laravel:

- `backend/database/sql/`: estrutura (schema `movy`), catálogos fiscais e ajustes.
- `backend/database/migrations/`: migrations que aplicam esses scripts.

Dumps, backups e dados reais **não** entram no Git (ver ADR-002).
