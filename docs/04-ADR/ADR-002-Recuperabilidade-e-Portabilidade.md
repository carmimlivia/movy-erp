# ADR-002 — Recuperabilidade e Portabilidade

> **Status:** Aceito  
> **Data:** 10/09/2026  
> **Decisão:** Tornar o ambiente de desenvolvimento reconstruível e proteger dados não reproduzíveis fora da máquina local

---

## 1. Contexto

O Movy ERP será desenvolvido em Windows com WSL2 e Docker. A máquina de desenvolvimento, seu SSD, a instalação do Windows, as distribuições WSL, os containers e os volumes Docker podem ser perdidos por falha física, corrupção, reinstalação ou erro humano.

Um volume Docker oferece persistência entre recriações de containers, mas permanece armazenado na máquina e não constitui backup. Código versionado também não protege banco de dados, arquivos persistentes, certificados ou segredos.

Recuperabilidade e portabilidade passam a ser requisitos não funcionais do Movy, em conjunto com segurança, integridade e rastreabilidade.

## 2. Direcionadores

- reconstruir o ambiente em uma instalação limpa do Windows;
- não depender de configuração manual não documentada;
- manter código, infraestrutura e documentação versionados;
- proteger dados não reproduzíveis fora do SSD principal;
- impedir o versionamento de segredos e dados sensíveis;
- manter o processo compatível com os recursos do ambiente de desenvolvimento.

## 3. Opções consideradas

### Preservar a máquina e os volumes locais

Rejeitada. Não protege contra perda do SSD, reinstalação do Windows, corrupção do WSL ou exclusão de volumes.

### Versionar todo o estado do ambiente

Rejeitada. Banco, certificados, credenciais, documentos reais e logs não pertencem ao Git e podem expor dados sensíveis.

### Ambiente reconstruível com backup externo independente

Aceita. O Git preserva código e configuração não sensível; backups externos preservam o estado não reproduzível; o procedimento de recuperação documenta a recomposição do ambiente.

## 4. Decisão

O Movy adotará as seguintes regras:

1. A máquina local, o Windows, o WSL2, o Docker, os containers e os volumes serão considerados descartáveis para fins de Disaster Recovery.
2. O repositório remoto será a fonte do código, da documentação, das migrations, dos arquivos de infraestrutura, dos arquivos lock e dos modelos de configuração sem segredos.
3. O PostgreSQL utilizará volume no uso diário, mas sua recuperação dependerá de dumps independentes armazenados fora do SSD principal.
4. Arquivos persistentes não reproduzíveis terão cópia externa independente do volume ou bind mount local.
5. Segredos e certificados serão recuperados de armazenamento seguro, nunca do Git.
6. Dados reais de clientes não serão usados indiscriminadamente no desenvolvimento. Migrations e seeders com dados sintéticos deverão permitir a reconstrução do cenário básico.
7. Backups relevantes serão criptografados, terão retenção definida e serão submetidos a testes periódicos de restauração.
8. Commits serão frequentes e pushes serão realizados ao menos ao final de cada sessão de desenvolvimento e após marcos relevantes.

## 5. Objetivos iniciais

- **RPO do código:** no máximo o trabalho realizado desde o último push.
- **RPO do banco de desenvolvimento:** até 24 horas quando houver dados não reproduzíveis.
- **RTO do ambiente de desenvolvimento:** até 4 horas após a disponibilidade da máquina, dos acessos e dos backups necessários.
- **Teste de restauração:** mensal e sempre que a estratégia, a versão principal do PostgreSQL ou o formato do backup mudar.

Os objetivos deverão ser revistos antes da entrada em produção. Desenvolvimento e produção terão políticas distintas.

## 6. Classificação dos ativos

| Ativo | Fonte de recuperação | Git |
|---|---|---|
| Código e documentação | Repositório remoto | Sim |
| Dockerfiles e Compose | Repositório remoto | Sim |
| Migrations e seeders sintéticos | Repositório remoto | Sim |
| Modelos de configuração | `.env.example` | Sim, sem segredos |
| Banco PostgreSQL | Dump externo validado | Não |
| Arquivos persistentes | Backup externo validado | Não |
| Certificados e chaves privadas | Cofre ou armazenamento criptografado | Não |
| Segredos e credenciais | Gerenciador seguro de segredos | Não |
| Containers e volumes | Recriação; não são fonte de backup | Não |

## 7. Consequências

### Positivas

- recuperação independente da máquina original;
- redução de configurações implícitas;
- menor risco de perda definitiva do desenvolvimento;
- processo auditável e testável;
- menor exposição de segredos no repositório.

### Custos e restrições

- manutenção de backups externos e credenciais de recuperação;
- execução periódica de testes de restauração;
- atualização conjunta da documentação e da infraestrutura;
- tempo adicional para validar integridade, compatibilidade e segurança dos backups.

## 8. Controles obrigatórios

- `.env`, certificados, dumps, backups, logs e dados locais sensíveis deverão ser ignorados pelo Git;
- alterações em Docker, persistência ou variáveis de ambiente deverão atualizar o runbook;
- nenhum backup será considerado confiável sem restauração testada;
- antes de limpezas de volumes, deverá haver identificação do alvo e confirmação de backup válido;
- dumps e arquivos persistentes com dados sensíveis deverão ser criptografados fora da máquina de desenvolvimento;
- credenciais restauradas deverão ser rotacionadas se houver suspeita de comprometimento.

## 9. Implementação incremental

Este ADR formaliza a decisão, mas não cria automações. Os scripts de backup e restauração serão implementados nas Sprints 1 e 2, após a definição do Docker Compose, dos nomes dos serviços, dos volumes e dos caminhos persistentes.

Até lá, operações manuais deverão seguir `docs/07-Operacao/Disaster-Recovery.md`, com valores conferidos no Compose e no `.env` local.

## 10. Critérios de revisão

Esta decisão deverá ser revista quando houver:

- entrada em produção;
- adoção de banco gerenciado ou object storage;
- uso de dados reais no desenvolvimento;
- mudança de provedor ou formato de backup;
- alteração material dos objetivos de RPO ou RTO;
- exigência regulatória ou contratual adicional.

## 11. Referências internas

- `docs/02-Seguranca/Politica-de-Seguranca.md`
- `docs/04-ADR/ADR-001-Arquitetura-Geral.md`
- `docs/07-Operacao/Disaster-Recovery.md`