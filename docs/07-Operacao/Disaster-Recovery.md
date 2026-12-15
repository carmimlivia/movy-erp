# Disaster Recovery — Ambiente de Desenvolvimento

> **Cenário:** o SSD do notebook foi completamente perdido ou formatado. Há apenas uma instalação limpa do Windows disponível.

## 1. Objetivo e escopo

Este runbook orienta a reconstrução do ambiente de desenvolvimento do Movy ERP após perda total da máquina local. Abrange código, WSL2, Docker, configurações, PostgreSQL, arquivos persistentes, certificados e validações.

Não é um plano de recuperação de produção. Não pressupõe a sobrevivência de containers, volumes Docker ou arquivos locais do SSD perdido.

## 2. Pré-requisitos externos

Antes de iniciar, confirmar acesso a:

- repositório remoto do Movy;
- conta utilizada para autenticação no repositório;
- gerenciador seguro que contém os valores do `.env`;
- dump PostgreSQL íntegro, compatível e armazenado fora do SSD perdido;
- backup dos arquivos persistentes;
- certificado e chave privada, quando aplicáveis, armazenados de forma criptografada;
- senhas de descriptografia e registros de versão necessários.

Se um item obrigatório estiver indisponível, registrar a lacuna antes de prosseguir. Não improvisar credenciais nem recuperar segredos de mensagens, histórico do terminal ou arquivos não confiáveis.

## 3. Ordem de recuperação

1. preparar Windows, Git e WSL2;
2. instalar e validar Docker;
3. clonar e conferir o repositório;
4. reconstruir o `.env` local;
5. construir e iniciar a infraestrutura;
6. restaurar o PostgreSQL;
7. restaurar arquivos persistentes;
8. instalar certificados com proteção adequada;
9. executar validações técnicas e funcionais;
10. registrar o resultado da recuperação.

## 4. Preparar o Windows

1. Concluir a instalação limpa e aplicar atualizações de segurança.
2. Habilitar virtualização no firmware, caso esteja desativada.
3. Instalar Git para Windows a partir da fonte oficial.
4. Configurar autenticação no repositório sem gravar tokens no projeto.
5. Definir um caminho curto para o projeto, por exemplo `C:\Projetos\movy-erp`.

Validações:

```powershell
git --version
systeminfo
```

## 5. Instalar e validar WSL2

Em PowerShell com privilégios administrativos:

```powershell
wsl --install
```

Reiniciar quando solicitado. Depois:

```powershell
wsl --status
wsl --list --verbose
```

Critérios:

- WSL instalado sem erro;
- distribuição Linux disponível;
- versão indicada como 2;
- terminal Linux inicia normalmente.

Se necessário, definir a versão padrão:

```powershell
wsl --set-default-version 2
```

## 6. Instalar e validar Docker

1. Instalar Docker Desktop a partir da fonte oficial.
2. Utilizar o backend WSL2.
3. Habilitar integração somente com a distribuição necessária.
4. Aplicar limites conservadores de recursos compatíveis com a máquina.
5. Não importar volumes antigos como requisito da recuperação.

Validações:

```powershell
docker version
docker compose version
docker run --rm hello-world
```

O teste `hello-world` deve concluir com sucesso. Remover somente o container efêmero criado pelo próprio comando; não executar limpezas globais.

## 7. Clonar e conferir o repositório

```powershell
New-Item -ItemType Directory -Force -Path C:\Projetos
Set-Location C:\Projetos
git clone <URL-DO-REPOSITORIO> movy-erp
Set-Location .\movy-erp
git status
git remote -v
```

Substituir `<URL-DO-REPOSITORIO>` pela URL oficial. Confirmar:

- branch correta;
- árvore de trabalho limpa;
- remoto esperado;
- presença dos Dockerfiles, Compose, migrations, arquivos lock, `.env.example` e documentação.

Não continuar se a origem ou a integridade do repositório forem duvidosas.

## 8. Reconstruir o arquivo de ambiente

Criar `.env` a partir do modelo versionado:

```powershell
Copy-Item .env.example .env
```

Preencher os valores por meio do gerenciador seguro de segredos. Nunca copiar o `.env` para o Git, tickets, mensagens ou documentação.

Validar, sem exibir valores sensíveis:

- `APP_ENV` corresponde ao ambiente de desenvolvimento;
- `APP_DEBUG` está adequado ao uso local;
- `APP_KEY` existe e foi recuperada ou gerada conforme o estágio do projeto;
- `DB_HOST` e `REDIS_HOST` correspondem aos nomes dos serviços do Compose;
- banco, usuário, portas e senhas correspondem ao ambiente restaurado;
- permissões do arquivo limitam acesso desnecessário.

Se uma nova `APP_KEY` for gerada, dados anteriormente criptografados pela aplicação poderão se tornar ilegíveis. Preservar a chave original sempre que o backup contiver dados criptografados que precisem ser recuperados.

## 9. Construir e iniciar os containers

Primeiro validar a configuração resolvida:

```powershell
docker compose config
```

Este comando pode apresentar variáveis interpoladas. Não compartilhar sua saída se contiver dados sensíveis.

Construir e iniciar:

```powershell
docker compose build --pull
docker compose up -d
docker compose ps
```

Verificar logs sem copiá-los para o repositório:

```powershell
docker compose logs --tail 100
```

Critérios:

- serviços esperados em execução ou saudáveis;
- PostgreSQL aceita conexões;
- Redis responde;
- backend e frontend iniciam sem erro bloqueante;
- nenhum segredo foi impresso ou persistido em arquivo versionável.

## 10. Restaurar o PostgreSQL

### 10.1 Identificar o formato e conferir o backup

Usar somente um dump proveniente do local externo aprovado. Antes da restauração:

- validar checksum quando disponível;
- confirmar data, ambiente, versão e origem;
- descriptografar em diretório temporário protegido, quando necessário;
- verificar se o formato é custom/tar (`pg_restore`) ou SQL texto (`psql`);
- confirmar o nome real do serviço PostgreSQL no Compose.

Os exemplos abaixo usam `postgres` como serviço e variáveis do `.env`. Ajustar aos nomes efetivamente definidos no projeto.

### 10.2 Preparar um banco vazio

Interromper gravações da aplicação durante a restauração. Recriar apenas o banco de destino confirmado. Não executar comandos de exclusão contra servidor, volume ou banco não verificado.

Política de ownership (Sprint 1):

- o volume novo do Compose cria o banco `DB_DATABASE`, cujo dono é `DB_MIGRADOR_USERNAME` (superusuário do container);
- o script `docker/postgres/01-usuario-app.sh` cria o usuário da aplicação `DB_USERNAME` (sem BYPASSRLS);
- os papéis `movy_owner` e `movy_app` são criados pela migration. Antes de restaurar um dump num volume novo, criá-los e ligar o usuário da aplicação:

```powershell
docker compose exec -T postgres psql --dbname=<DB_DATABASE> --username=<DB_MIGRADOR_USERNAME> --command="CREATE ROLE movy_owner NOLOGIN; CREATE ROLE movy_app NOLOGIN; GRANT movy_app TO <DB_USERNAME>;"
```

Nos comandos de restauração abaixo, usar `--username=<DB_MIGRADOR_USERNAME>`. Confirmar `DB_DATABASE` antes de qualquer substituição.

### 10.3 Restaurar dump custom ou tar

```powershell
Get-Content -AsByteStream <CAMINHO-DO-DUMP> | docker compose exec -T postgres pg_restore --exit-on-error --clean --if-exists --no-owner --dbname=<DB_DATABASE> --username=<DB_USERNAME>
```

### 10.4 Restaurar dump SQL texto

```powershell
Get-Content -Raw <CAMINHO-DO-DUMP-SQL> | docker compose exec -T postgres psql --set ON_ERROR_STOP=on --dbname=<DB_DATABASE> --username=<DB_USERNAME>
```

Em arquivos grandes, executar o redirecionamento no shell apropriado e validar o código de saída. Não usar `--clean` sem confirmar que o alvo é o banco descartável correto.

### 10.5 Validar o banco

```powershell
docker compose exec -T postgres psql --dbname=<DB_DATABASE> --username=<DB_USERNAME> --command="SELECT current_database(), current_user, version();"
docker compose exec -T postgres psql --dbname=<DB_DATABASE> --username=<DB_USERNAME> --command="SELECT COUNT(*) FROM migrations;"
```

Depois, executar migrations pendentes somente quando o procedimento da versão restaurada exigir:

```powershell
docker compose exec -T backend php artisan migrate --database=migrador --force
```

Confirmar previamente o nome do serviço `backend`. Não executar seeders sobre dados restaurados, salvo quando a documentação da versão exigir explicitamente.

## 11. Restaurar arquivos persistentes

1. Identificar no Compose e na documentação os caminhos persistentes autorizados.
2. Manter a aplicação em modo de manutenção ou sem gravações.
3. Validar checksum, data e origem do backup.
4. Descriptografar apenas em área temporária protegida.
5. Restaurar preservando a estrutura relativa de diretórios.
6. Corrigir proprietário e permissões conforme o usuário do container.
7. Verificar contagem, tamanho e amostra de arquivos.
8. Remover com segurança cópias temporárias descriptografadas após a validação.

Não restaurar arquivos diretamente em diretório público. XMLs, PDFs, boletos, comprovantes e anexos devem permanecer atrás dos controles de autenticação e autorização definidos pela política de segurança.

## 12. Restaurar certificados

Certificados `.pfx`, `.p12`, `.key` e `.pem` nunca devem ser adicionados ao repositório ou incluídos na imagem Docker.

1. Recuperar o certificado do cofre ou armazenamento criptografado aprovado.
2. Confirmar origem, titular, validade, cadeia e ambiente de uso.
3. Instalar ou montar o arquivo somente no caminho protegido definido pela aplicação.
4. Recuperar a senha separadamente do arquivo.
5. Restringir permissões ao serviço necessário.
6. Validar o carregamento sem registrar a chave, a senha ou o conteúdo do certificado.
7. Rotacionar o certificado ou a senha se houver suspeita de exposição.

Em desenvolvimento, preferir certificados de homologação ou artefatos sintéticos. Nunca testar emissão real sem autorização e isolamento adequados.

## 13. Validações finais

### Infraestrutura

```powershell
docker compose ps
docker compose logs --tail 100
```

- todos os serviços obrigatórios estão operacionais;
- health checks estão aprovados;
- não há reinicialização contínua;
- espaço em disco e memória permanecem adequados.

### Aplicação

```powershell
docker compose exec -T backend php artisan about
docker compose exec -T backend php artisan migrate:status --database=migrador
```

Executar também a suíte de testes definida pelo projeto quando estiver disponível.

### Dados e segurança

- tabelas e migrations esperadas existem;
- totais de controle conferem com o registro do backup;
- uma amostra de registros e anexos pode ser lida;
- login e autorização funcionam;
- Redis está acessível somente pela rede interna;
- PostgreSQL não está exposto publicamente;
- `.env`, dumps, certificados, logs e dados persistentes não aparecem em `git status`;
- nenhum segredo foi incluído em imagem, histórico do shell ou log compartilhado.

### Funcional

Validar ao menos:

- abertura do frontend;
- comunicação com a API;
- autenticação;
- consulta de registro restaurado;
- gravação controlada e leitura posterior;
- acesso autorizado a um arquivo persistente, quando aplicável.

## 14. Registro da recuperação

Registrar fora do repositório quando houver dados sensíveis:

- data e responsável;
- commit e versão restaurados;
- identificação, data e checksum do backup;
- versões do Windows, WSL, Docker e PostgreSQL;
- horários de início e término;
- resultado de cada validação;
- desvios, falhas e ações corretivas;
- RPO e RTO efetivamente observados.

Não registrar senhas, tokens, chaves privadas ou conteúdo sensível.

## 15. Teste periódico de restauração

**Backup não testado não é backup confiável.**

Executar mensalmente e após mudanças relevantes:

1. selecionar um backup conforme a retenção;
2. validar checksum e metadados;
3. criar ambiente e banco temporários isolados;
4. restaurar o dump sem tocar no banco de trabalho;
5. restaurar uma amostra representativa de arquivos;
6. executar verificações de banco, migrations, aplicação e acesso;
7. comparar totais de controle;
8. medir RPO e RTO;
9. registrar o resultado e corrigir o processo;
10. destruir somente os recursos temporários previamente identificados.

O teste deverá falhar de forma explícita se o dump não restaurar, se houver incompatibilidade de versão, se os totais divergirem ou se a aplicação não conseguir ler os dados.

## 16. Implementação futura

Scripts de backup e restauração serão criados nas Sprints 1 e 2, depois que forem definidos os nomes dos serviços, volumes, caminhos persistentes e formato oficial dos dumps. Este documento não autoriza a criação antecipada desses scripts.

Ao implementar a automação, incluir:

- geração consistente de dumps;
- checksum;
- criptografia;
- cópia para armazenamento externo;
- retenção;
- logs sem segredos;
- falha explícita e código de saída;
- teste automatizável de restauração.

## 17. Ações proibidas

- tratar volume Docker como backup;
- versionar `.env`, certificados, dumps, backups ou dados reais;
- executar limpeza global de volumes sem inventário e backup verificado;
- restaurar sobre banco não identificado;
- usar dump de origem desconhecida;
- compartilhar logs ou saídas que exponham segredos;
- considerar a recuperação concluída sem validação funcional.