# Movy ERP — Backend (Laravel)

API REST do Movy. Monólito modular organizado por domínios, como definido em `docs/01-Arquitetura`.

## Estrutura

```text
app/Domains/
├── Shared/      contexto do cliente (tenant), sessão, segurança (senha, token, duas etapas, máscara)
├── Identity/    login, duas etapas, usuários, perfis e permissões
├── Companies/   parâmetros por cliente
├── MasterData/  pessoas (clientes/fornecedores), produtos, exportações
├── Fiscal/      alíquotas de ICMS por UF
├── Privacy/     LGPD (cópia dos dados, consentimento, anonimização)
└── Audit/       registro de auditoria imutável
database/sql/    estrutura do banco em SQL (aplicada pelas migrations)
```

## Segurança no banco

- **Isolamento entre clientes (multiempresa):** toda tabela de cliente tem `tenant_id` e Row Level Security
  forçado. Cada requisição autenticada roda numa transação com `app.tenant_id` definido; o PostgreSQL só
  devolve e só aceita linhas desse cliente, mesmo se o código esquecer um filtro.
- **Dois usuários de banco:** `DB_USERNAME` (aplicação, sem BYPASSRLS) e `DB_MIGRADOR_USERNAME` (dono, só
  para migrations e comandos de administração).
- **Auditoria imutável:** gatilho + REVOKE impedem alterar ou apagar registros, até pela aplicação.
- **Senhas:** Argon2id (19 MiB, 2 iterações). O banco recusa qualquer outro formato.
- **Sessão:** cookie `movy_sessao` httpOnly, SameSite=Strict, Secure em produção. No banco fica só o SHA-256 do
  token. Expira por tempo sem uso (parâmetro do cliente) e por tempo máximo.
- **Duas etapas (TOTP):** segredo cifrado com a `APP_KEY`, que fica fora do banco.
- **Força bruta:** limite por IP nas rotas de login e bloqueio do usuário após N tentativas (parâmetro).

## Rodando

Com Docker, pela raiz do repositório: veja o `README.md` principal.

Sem Docker (PostgreSQL 16 local):

```bash
cp .env.example .env            # ajuste DB_HOST=127.0.0.1 e as senhas
composer install
php artisan key:generate
php artisan migrate --database=migrador
php artisan movy:usuario exemplo admin@empresa.exemplo "Administrador"   # pede a senha
php artisan serve
```

## Testes

Precisam de um PostgreSQL acessível com o usuário dono (`DB_MIGRADOR_*`). O banco `movy_teste` é recriado a
cada execução.

```bash
php artisan test
```

Os testes cobrem: mesma mensagem para empresa/senha errada, cookie seguro, duas etapas, bloqueio por
tentativas, troca de senha derrubando outras sessões, logout, isolamento entre clientes, banco sem cliente
não devolve linhas, auditoria imutável, perfil sem permissão e máscara de dados pessoais, parâmetros por
cliente, GTIN, pendências fiscais do produto, alíquotas por UF, exportação auditada e LGPD.
