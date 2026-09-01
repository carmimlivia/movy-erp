# Arquitetura de Software — Movy ERP

> **Produto:** Movy ERP  
> **Documento:** Arquitetura de Software  
> **Status:** Em desenvolvimento  
> **Versão:** 1.0  
> **Última atualização:** 31/08/2026

---

# 1. Objetivo deste documento

Este documento define os princípios, decisões estruturais e diretrizes técnicas que orientarão o desenvolvimento do **Movy ERP**.

Seu objetivo não é detalhar cada implementação, classe, tabela ou endpoint, mas estabelecer uma arquitetura suficientemente sólida para garantir:

- segurança;
- manutenibilidade;
- escalabilidade;
- consistência dos dados;
- separação de responsabilidades;
- evolução dos módulos;
- integração entre domínios;
- testabilidade;
- rastreabilidade;
- flexibilidade frente a mudanças regulatórias e de negócio.

A arquitetura deverá evoluir junto com o produto.

Decisões arquiteturais relevantes deverão ser registradas por meio de **Architecture Decision Records (ADR)**.

---

# 2. Contexto arquitetural

O Movy é um ERP comercial brasileiro voltado inicialmente para pequenas e médias empresas.

O sistema deverá integrar os seguintes domínios principais:

- Comercial;
- Financeiro;
- Estoque;
- Compras;
- Fiscal;
- Cadastros;
- Identidade e Acesso;
- Auditoria;
- Relatórios e Dashboard.

Embora os módulos sejam integrados, cada domínio deverá preservar suas próprias responsabilidades e regras de negócio.

O Movy deverá suportar operações de alta criticidade, incluindo:

- movimentações financeiras;
- movimentações de estoque;
- emissão de documentos fiscais;
- cancelamentos e estornos;
- importação de documentos fiscais;
- controle de usuários e permissões;
- armazenamento de documentos confidenciais;
- certificados digitais;
- informações tributárias.

Por esse motivo, consistência, segurança e rastreabilidade são requisitos arquiteturais fundamentais.

---

# 3. Princípios arquiteturais

## 3.1 Domínio antes da tecnologia

A arquitetura deverá refletir os processos empresariais do Movy.

A organização do sistema não deverá ser determinada exclusivamente por frameworks, Controllers, Models ou tabelas.

Os principais conceitos do negócio deverão existir explicitamente no código.

Exemplos:

- Pedido;
- Reserva;
- Faturamento;
- Venda;
- Título financeiro;
- Baixa;
- Movimento de estoque;
- Recebimento;
- Documento fiscal;
- Regra fiscal;
- Cancelamento;
- Devolução.

---

## 3.2 Processos acima de telas

A interface não define a regra de negócio.

Uma mesma operação poderá futuramente ser iniciada por:

- aplicação web;
- aplicativo mobile;
- PDV;
- marketplace;
- integração externa;
- rotina automatizada.

Portanto, a regra deverá existir no backend e ser reutilizável independentemente da interface utilizada.

---

## 3.3 Backend como autoridade do sistema

O frontend nunca será considerado fonte de verdade para regras críticas.

Validações relacionadas a:

- permissões;
- estoque;
- valores financeiros;
- impostos;
- descontos;
- cancelamentos;
- faturamento;
- status;
- integridade de dados

deverão obrigatoriamente ser verificadas no backend.

Validações no frontend poderão existir para melhorar a experiência do usuário, mas nunca substituirão validações do servidor.

---

## 3.4 Segurança por padrão

Toda funcionalidade deverá ser desenvolvida segundo o princípio de **Security by Design**.

Segurança não deverá ser adicionada posteriormente como uma camada externa ao sistema.

Autenticação, autorização, segregação de dados, criptografia, logs e auditoria deverão fazer parte da arquitetura desde as primeiras versões.

---

## 3.5 Rastreabilidade

Operações críticas deverão possuir histórico.

O sistema deverá ser capaz de responder, sempre que aplicável:

- quem realizou uma operação;
- quando;
- em qual empresa/unidade;
- o que foi alterado;
- quais eram os valores anteriores;
- quais passaram a ser os novos valores;
- qual foi a origem da operação;
- qual documento ou processo gerou determinado lançamento.

---

## 3.6 Parametrização acima de hardcode

Regras que possam mudar por:

- legislação;
- empresa;
- estado;
- município;
- produto;
- cliente;
- fornecedor;
- operação;
- vigência

deverão, sempre que tecnicamente adequado, ser parametrizáveis.

Isso é especialmente importante no domínio Fiscal.

---

## 3.7 Consistência acima de conveniência

Operações que envolvam múltiplos domínios deverão preservar integridade transacional.

Uma operação não poderá gerar parcialmente seus efeitos e deixar o sistema em estado inconsistente.

---

# 4. Estilo arquitetural

O Movy será desenvolvido inicialmente como um:

> **Monólito Modular orientado a domínios, com arquitetura API First.**

Essa decisão busca equilibrar:

- simplicidade operacional;
- velocidade de desenvolvimento;
- baixo custo de infraestrutura;
- separação entre domínios;
- possibilidade futura de evolução arquitetural.

O projeto não utilizará microserviços em sua fase inicial.

---

# 5. Por que Monólito Modular?

Um ERP possui forte integração entre processos.

Exemplo:

```text
Pedido
↓
Reserva
↓
Faturamento
↓
Estoque
Financeiro
Fiscal
Auditoria
```

Separar esses processos prematuramente em microserviços aumentaria significativamente:

- complexidade distribuída;
- necessidade de mensageria;
- observabilidade;
- tratamento de falhas;
- consistência eventual;
- custo de infraestrutura;
- dificuldade de desenvolvimento e testes.

O Monólito Modular permitirá que os domínios permaneçam separados logicamente dentro da mesma aplicação.

Caso futuramente determinado domínio exija escalabilidade independente, ele poderá ser extraído de forma planejada.

---

# 6. Visão macro da arquitetura

```text
┌─────────────────────────────────────┐
│               Usuário               │
└──────────────────┬──────────────────┘
                   │
                 HTTPS
                   │
                   ▼
┌─────────────────────────────────────┐
│          Frontend Web — React       │
│             TypeScript              │
└──────────────────┬──────────────────┘
                   │
               REST API
                   │
                   ▼
┌─────────────────────────────────────┐
│             Movy Core               │
│             Laravel                 │
│                                     │
│  ┌───────────────────────────────┐  │
│  │ Application Layer             │  │
│  ├───────────────────────────────┤  │
│  │ Domain Layer                  │  │
│  ├───────────────────────────────┤  │
│  │ Infrastructure Layer          │  │
│  └───────────────────────────────┘  │
└────────────┬────────────┬───────────┘
             │            │
             ▼            ▼
       PostgreSQL        Redis
             │
             ▼
       File Storage
```

---

# 7. Stack tecnológica

## Frontend

- React;
- TypeScript;
- Vite;
- React Router;
- biblioteca de gerenciamento de requisições/cache;
- biblioteca de componentes reutilizáveis;
- design system próprio do Movy.

## Backend

- PHP;
- Laravel;
- API REST;
- filas assíncronas;
- Scheduler;
- autenticação segura;
- validação centralizada;
- políticas de autorização.

## Banco de dados

- PostgreSQL.

## Cache e filas

- Redis.

## Infraestrutura de desenvolvimento

- Docker;
- Docker Compose.

## Versionamento

- Git;
- GitHub.

---

# 8. Organização por domínios

O backend deverá ser organizado segundo os principais contextos do negócio.

Estrutura conceitual:

```text
Domains/
│
├── Identity/
├── Companies/
├── MasterData/
├── Commercial/
├── Inventory/
├── Purchasing/
├── Financial/
├── Fiscal/
├── Audit/
└── Shared/
```

---

# 9. Identity

Responsável por identidade e controle de acesso.

Inclui:

- usuários;
- autenticação;
- recuperação de acesso;
- sessões;
- MFA;
- perfis;
- permissões;
- escopo organizacional.

O domínio deverá responder:

> Quem é o usuário e o que ele pode fazer?

---

# 10. Companies

Responsável pela estrutura organizacional.

Inclui:

- empresas;
- CNPJs;
- matriz;
- filiais;
- unidades;
- configurações empresariais;
- regime tributário;
- parâmetros operacionais.

A arquitetura inicial deverá permitir uma empresa operar apenas com um CNPJ, sem impedir expansão futura para matriz e filiais.

---

# 11. Master Data

Responsável pelos cadastros mestres utilizados por outros domínios.

Exemplos:

- clientes;
- fornecedores;
- produtos;
- serviços;
- marcas;
- categorias;
- unidades de medida;
- tabelas de preço;
- códigos de barras;
- NCM;
- CEST;
- transportadoras.

Outros domínios deverão consumir esses cadastros sem assumir sua propriedade.

---

# 12. Commercial

Responsável pelo ciclo comercial.

Fluxo principal:

```text
Orçamento
↓
Pedido
↓
Reserva
↓
Faturamento
```

Também deverá existir o fluxo de venda rápida:

```text
Venda rápida
↓
Pagamento
↓
Finalização
```

Responsabilidades:

- orçamento;
- pedido;
- itens;
- tabela de preço;
- desconto;
- reserva;
- faturamento;
- venda rápida;
- status comercial.

O domínio Comercial não deverá implementar diretamente regras fiscais, financeiras ou de estoque.

Ele deverá coordenar operações com esses domínios.

---

# 13. Inventory

Responsável por toda a verdade relacionada ao estoque.

Inclui:

- saldo físico;
- saldo reservado;
- saldo disponível;
- movimentações;
- entradas;
- saídas;
- ajustes;
- transferências;
- inventário;
- custo médio;
- lote;
- validade;
- número de série;
- estoque mínimo e máximo.

Princípio:

> O saldo de estoque deverá ser resultado das movimentações registradas no sistema.

A alteração manual direta de saldo deverá ser evitada.

Ajustes deverão gerar movimentação e auditoria.

---

# 14. Purchasing

Responsável pelo ciclo de compras.

MVP:

```text
Pedido de Compra
↓
Recebimento
↓
XML / DANFE
↓
Conferência
↓
Estoque
↓
Contas a Pagar
```

Evolução futura:

```text
Solicitação de Compra
↓
Aprovação
↓
Pedido
↓
Recebimento
```

Responsabilidades:

- pedidos;
- recebimentos;
- XML;
- conferência;
- relação produto interno x produto do fornecedor;
- divergências;
- entrada de mercadoria.

---

# 15. Financial

Responsável pelos eventos e registros financeiros.

Inclui:

- contas a pagar;
- contas a receber;
- parcelas;
- baixas;
- estornos;
- contas bancárias;
- caixas;
- formas de pagamento;
- condições de pagamento;
- centro de custo;
- plano de contas;
- categorias;
- competência;
- vencimento;
- juros;
- multa;
- desconto;
- acréscimo;
- recorrência;
- fluxo de caixa;
- previsto x realizado.

Todo lançamento financeiro deverá possuir origem rastreável.

Exemplos:

```text
Venda
Compra
NF-e
NFS-e
Importação XML
Lançamento Manual
Recorrência
Conciliação Bancária
```

---

# 16. Fiscal

O domínio Fiscal será um dos mais isolados e rigorosamente estruturados do sistema.

Responsabilidades:

- motor tributário;
- NF-e;
- NFC-e;
- NFS-e;
- XML;
- eventos fiscais;
- cancelamento;
- inutilização;
- carta de correção;
- devoluções;
- documentos referenciados;
- ICMS;
- IPI;
- PIS;
- COFINS;
- ISS;
- IBS;
- CBS;
- Imposto Seletivo;
- regras fiscais;
- vigências;
- regimes tributários;
- benefícios;
- apuração.

---

# 17. Motor fiscal

Regras fiscais não deverão estar hardcoded em Controllers ou Models.

O motor fiscal deverá avaliar contexto.

Exemplo conceitual:

```text
Empresa
+
Regime tributário
+
Produto/Serviço
+
NCM
+
Operação
+
UF origem
+
UF destino
+
Tipo de destinatário
+
Contribuinte
+
Finalidade
+
Vigência
```

e produzir uma decisão tributária.

Exemplo:

```text
CFOP
CST / CSOSN
ICMS
IPI
PIS
COFINS
IBS
CBS
IS
Benefício Fiscal
Classificação Tributária
```

---

# 18. Versionamento fiscal

Nenhuma alteração legislativa deverá modificar retroativamente uma operação já realizada.

Regras fiscais deverão possuir vigência.

Exemplo:

```text
regra
vigencia_inicio
vigencia_fim
versao
fundamentacao
```

A operação fiscal deverá preservar os valores e regras efetivamente utilizados no momento de sua emissão.

---

# 19. Integrações fiscais

Integrações externas deverão ser implementadas por adaptadores.

Exemplo:

```text
Fiscal
│
├── NF-e Adapter
├── NFC-e Adapter
├── NFS-e Nacional Adapter
└── NFS-e Municipal Adapter
```

Isso impede que mudanças externas contaminem todo o domínio.

---

# 20. Application Layer

A camada de aplicação será responsável pela coordenação de casos de uso.

Exemplos:

```text
CriarPedido
ReservarPedido
FaturarPedido
CancelarVenda
ReceberCompra
BaixarTitulo
EmitirNFe
CancelarNFe
```

Controllers deverão ser finos.

Eles deverão:

1. receber requisição;
2. validar entrada;
3. verificar autorização;
4. acionar caso de uso;
5. retornar resposta.

Controllers não deverão concentrar regras complexas de negócio.

---

# 21. Domain Layer

A camada de domínio deverá concentrar regras empresariais.

Exemplos:

- pedido não pode ser faturado duas vezes;
- estoque reservado não pode ser reservado novamente;
- desconto pode exigir autorização;
- título pago não pode ser excluído;
- documento fiscal autorizado não pode simplesmente desaparecer;
- alteração fiscal precisa respeitar vigência.

A camada de domínio deverá ser independente da interface.

---

# 22. Infrastructure Layer

Responsável pela comunicação com recursos externos.

Exemplos:

- PostgreSQL;
- Redis;
- armazenamento de arquivos;
- SEFAZ;
- NFS-e;
- bancos;
- e-mail;
- APIs externas;
- mensageria;
- observabilidade.

A infraestrutura deverá ser substituível sempre que tecnicamente possível.

---

# 23. DDD pragmático

O Movy utilizará princípios de Domain-Driven Design sem implementar abstrações desnecessárias.

Serão adotados:

- domínios bem definidos;
- linguagem do negócio;
- serviços e Actions para casos de uso;
- regras fora de Controllers;
- eventos de domínio quando úteis;
- Value Objects quando agregarem segurança ou clareza;
- agregados quando existirem invariantes relevantes.

Não será adotada complexidade arquitetural apenas por aderência acadêmica ao DDD.

A arquitetura deverá servir ao produto.

---

# 24. Linguagem ubíqua

Os termos utilizados no código, documentação e interface deverão refletir o negócio.

Exemplos:

```text
Pedido
Reserva
Faturamento
Movimentação
Título
Baixa
Estorno
Recebimento
Documento Fiscal
Regra Fiscal
```

Evitar nomenclaturas técnicas que dificultem a comunicação entre negócio e desenvolvimento.

---

# 25. Comunicação entre domínios

Domínios poderão interagir por:

- Application Services;
- eventos internos;
- contratos bem definidos.

Exemplo:

```text
PedidoFaturado
      │
      ├── Estoque
      ├── Financeiro
      ├── Fiscal
      └── Auditoria
```

Nem toda comunicação deverá obrigatoriamente utilizar eventos.

Quando consistência transacional imediata for necessária, chamadas síncronas poderão ser utilizadas.

---

# 26. Consistência transacional

Operações críticas deverão utilizar transações de banco.

Exemplo:

```text
BEGIN

validar pedido
converter reserva em saída
gerar movimentação
gerar financeiro
registrar faturamento

COMMIT
```

Caso uma etapa crítica falhe:

```text
ROLLBACK
```

O sistema não deverá permanecer em estado parcialmente processado.

---

# 27. Operações externas e transações

Chamadas para serviços externos, como SEFAZ, não deverão permanecer presas dentro de longas transações de banco de dados.

Deverá existir separação entre:

- persistência do estado interno;
- tentativa de transmissão;
- resposta externa;
- atualização de status.

Isso reduz riscos de locks prolongados e inconsistências.

---

# 28. Estados explícitos

Entidades importantes deverão possuir estados claros.

Exemplo — documento fiscal:

```text
RASCUNHO
PENDENTE
PROCESSANDO
AUTORIZADO
REJEITADO
CANCELADO
```

Exemplo — pedido:

```text
ABERTO
RESERVADO
FATURADO
CANCELADO
```

Transições inválidas deverão ser bloqueadas.

---

# 29. Idempotência

Operações críticas deverão ser protegidas contra execução duplicada.

Exemplo:

O usuário clica duas vezes em:

```text
Faturar
```

O sistema não poderá gerar:

- duas notas;
- dois títulos;
- duas baixas de estoque.

A API deverá utilizar estratégias de idempotência quando necessário.

---

# 30. Concorrência

O ERP deverá considerar múltiplos usuários operando simultaneamente.

Exemplo:

```text
Estoque disponível: 1
```

Dois vendedores tentam vender a última unidade.

O backend deverá impedir condições de corrida por meio de mecanismos adequados de concorrência e locking.

---

# 31. Banco de dados

PostgreSQL será a principal fonte de persistência estruturada.

A modelagem deverá privilegiar:

- integridade referencial;
- constraints;
- índices;
- normalização adequada;
- transações;
- precisão monetária;
- rastreabilidade.

---

# 32. Dinheiro

Valores monetários nunca deverão utilizar tipos de ponto flutuante inadequados.

No banco deverão ser utilizados tipos apropriados para valores monetários/decimais.

Regras de arredondamento deverão ser explícitas, principalmente no domínio Fiscal.

---

# 33. Identificadores

Entidades deverão possuir identificadores internos independentes de identificadores de negócio.

CPF, CNPJ, chave de NF-e, número da nota e código de produto não deverão ser utilizados como chave primária técnica.

---

# 34. Exclusão de registros

Operações financeiras, fiscais ou auditáveis não deverão ser simplesmente apagadas.

Quando necessário:

- cancelar;
- inativar;
- estornar;
- versionar.

Exclusão física deverá ser restrita a cenários explicitamente seguros.

---

# 35. API First

O frontend será consumidor da mesma API que poderá futuramente atender:

- mobile;
- PDV;
- marketplace;
- e-commerce;
- integrações;
- BI;
- contabilidade.

Estrutura conceitual:

```text
React
Mobile
PDV
Marketplace
       │
       ▼
    Movy API
       │
       ▼
    Movy Core
```

---

# 36. Versionamento da API

A API deverá possuir estratégia de versionamento quando APIs públicas ou integrações estáveis forem disponibilizadas.

Exemplo:

```text
/api/v1/
```

Não é necessário versionar prematuramente APIs internas enquanto o produto estiver em forte evolução, mas contratos externos deverão possuir estabilidade.

---

# 37. Autenticação

Autenticação deverá ocorrer por mecanismos seguros.

Requisitos:

- hashing robusto de senhas;
- sessões revogáveis;
- expiração;
- proteção contra brute force;
- rate limiting;
- MFA para contextos críticos;
- recuperação segura de acesso;
- registros de autenticação.

---

# 38. Autorização

O sistema adotará autorização baseada em permissões.

Exemplo:

```text
produto.visualizar
produto.criar
produto.editar

financeiro.visualizar
financeiro.baixar
financeiro.estornar

fiscal.emitir
fiscal.cancelar
```

Perfis serão conjuntos de permissões.

Usuários de maior hierarquia poderão configurar permissões conforme autorização.

---

# 39. Escopo organizacional

Permissão responde:

> O que o usuário pode fazer?

Escopo responde:

> Onde ele pode fazer?

Exemplo:

```text
Gerente Matriz

financeiro.visualizar = SIM

Escopo:
Matriz + Filiais
```

Enquanto:

```text
Caixa Filial

venda.criar = SIM

Escopo:
Somente Filial
```

Esse controle deverá ser aplicado no backend.

---

# 40. Auditoria

Operações relevantes deverão gerar registros de auditoria.

Dados possíveis:

```text
empresa
unidade
usuario
ação
entidade
registro
dados anteriores
dados novos
data/hora
IP
sessão
origem
```

Logs de auditoria não deverão ser livremente editáveis.

---

# 41. Segurança

A arquitetura seguirá defesa em profundidade.

Entre os controles previstos:

- HTTPS;
- autenticação segura;
- MFA;
- autorização;
- princípio do menor privilégio;
- proteção contra SQL Injection;
- proteção contra XSS;
- proteção contra CSRF quando aplicável;
- política adequada de CORS;
- rate limiting;
- proteção de secrets;
- isolamento do banco;
- criptografia;
- auditoria;
- backups;
- monitoramento;
- atualização de dependências;
- testes de segurança.

Detalhes serão mantidos em:

```text
docs/02-Seguranca/
```

---

# 42. Gestão de segredos

Nunca deverão ser armazenados no repositório:

- senhas;
- tokens;
- certificados;
- chaves privadas;
- credenciais bancárias;
- credenciais SEFAZ;
- secrets de produção.

Arquivos como:

```text
.env
*.pfx
*.p12
```

deverão ser ignorados pelo Git quando aplicável.

---

# 43. Certificado A1

Certificados digitais deverão receber proteção específica.

Requisitos futuros:

- criptografia em repouso;
- restrição de acesso;
- não exposição pública;
- controle de permissões;
- auditoria de utilização;
- estratégia de rotação/substituição.

---

# 44. Arquivos e documentos

XMLs, PDFs, boletos e anexos não deverão ser tratados como simples arquivos públicos.

O acesso deverá depender de autorização.

Em produção, a arquitetura deverá permitir armazenamento seguro compatível com object storage.

---

# 45. Filas e processamento assíncrono

Redis e filas poderão ser utilizados para atividades que não precisam bloquear a requisição do usuário.

Exemplos:

- geração de PDF;
- envio de e-mail;
- processamento de XML;
- relatórios pesados;
- integrações;
- notificações.

Operações críticas síncronas não deverão ser movidas para filas apenas por conveniência.

---

# 46. Observabilidade

A aplicação deverá evoluir para possuir:

- logs estruturados;
- rastreamento de erros;
- métricas;
- health checks;
- monitoramento de filas;
- alertas;
- monitoramento de infraestrutura.

Erros técnicos não deverão ser exibidos diretamente ao usuário em produção.

---

# 47. Performance

O sistema deverá evitar otimização prematura, mas algumas regras serão obrigatórias:

- paginação;
- índices adequados;
- evitar consultas N+1;
- cache somente quando houver benefício;
- processamento assíncrono para tarefas pesadas;
- consultas eficientes;
- limites razoáveis para exportações.

---

# 48. Escalabilidade

A primeira versão deverá priorizar escalabilidade vertical e arquitetura simples.

Conforme crescimento:

```text
Aplicação
↓
Múltiplas instâncias
↓
Load Balancer
↓
Banco gerenciado / replicação
↓
Redis
↓
Object Storage
```

A evolução para microserviços somente deverá acontecer quando existir necessidade operacional comprovada.

---

# 49. Multiempresa

O Movy deverá ser preparado para evolução futura para múltiplas empresas/clientes.

O isolamento entre empresas será considerado requisito crítico de segurança.

Uma empresa jamais deverá acessar dados de outra empresa por alteração de IDs, parâmetros, rotas ou requisições.

A implementação completa de multi-tenancy poderá ocorrer posteriormente, mas decisões atuais não deverão impedir sua adoção.

---

# 50. Matriz e filiais

Inicialmente, a estrutura organizacional deverá suportar:

```text
Empresa
│
├── Matriz
│
├── Filial A
│
└── Filial B
```

A matriz poderá possuir acesso consolidado conforme permissão.

Filiais deverão possuir acesso restrito aos próprios dados operacionais, salvo permissões explícitas.

---

# 51. Frontend

O frontend será uma Single Page Application baseada em React e TypeScript.

Princípios:

- componentes reutilizáveis;
- design consistente;
- acessibilidade;
- responsividade;
- feedback imediato;
- interfaces orientadas a tarefa;
- complexidade técnica escondida do usuário.

---

# 52. UX do ERP

Telas deverão priorizar velocidade operacional.

Exemplo:

Uma venda rápida não deverá exigir que o usuário navegue por múltiplas páginas.

Dashboards deverão priorizar compreensão imediata.

Objetivo:

> O usuário deverá conseguir olhar e entender a situação operacional sem precisar interpretar relatórios complexos.

---

# 53. Design System

O Movy deverá evoluir para possuir design system próprio.

Componentes:

- botões;
- inputs;
- tabelas;
- modais;
- cards;
- alertas;
- status;
- filtros;
- navegação;
- formulários.

Isso deverá garantir consistência visual e reduzir duplicação no frontend.

---

# 54. Testes

A estratégia de qualidade deverá conter diferentes níveis.

## Unitários

Para regras específicas.

Exemplo:

```text
calcular juros
calcular reserva
validar transição
calcular tributo
```

## Integração

Para comunicação entre componentes e banco.

## Feature/API

Para casos de uso completos.

## End-to-End

Para fluxos críticos.

Exemplo:

```text
Pedido
→ Reserva
→ Faturamento
→ Estoque
→ Financeiro
```

---

# 55. Fiscal exige testes automatizados

O motor tributário deverá possuir uma bateria específica de testes.

Cada regra relevante deverá possuir:

- cenário;
- entrada;
- resultado esperado;
- vigência;
- referência da regra.

Mudanças fiscais não deverão depender apenas de testes manuais.

---

# 56. CI/CD

O GitHub deverá evoluir para possuir pipeline automatizado.

Exemplos:

```text
Push
↓
Lint
↓
Testes
↓
Análise de segurança
↓
Build
```

Deploy automático poderá ser incorporado quando houver ambiente apropriado.

---

# 57. Gestão de dependências

Dependências deverão ser adicionadas conscientemente.

Uma biblioteca externa somente deverá ser incluída quando oferecer benefício superior ao custo de:

- manutenção;
- segurança;
- atualização;
- lock-in;
- complexidade.

Pacotes sem manutenção ativa deverão ser evitados.

---

# 58. ADR — Architecture Decision Records

Decisões importantes deverão ser registradas em:

```text
docs/04-ADR/
```

Exemplos:

```text
ADR-001-Escolha-da-Stack.md
ADR-002-Monolito-Modular.md
ADR-003-DDD-Pragmatico.md
ADR-004-PostgreSQL.md
```

Um ADR deverá explicar:

- contexto;
- opções consideradas;
- decisão;
- justificativa;
- consequências.

---

# 59. Documentação viva

A documentação deverá acompanhar o sistema.

Não serão produzidos documentos extensos sem utilidade operacional.

Novos documentos deverão surgir quando houver:

- decisão arquitetural;
- regra relevante;
- integração;
- risco;
- processo complexo.

Código e documentação deverão evoluir juntos.

---

# 60. Estratégia de evolução

A arquitetura deverá ser desenvolvida incrementalmente.

Ordem inicial:

```text
Fundação
↓
Identidade
↓
Empresas
↓
Cadastros
↓
Estoque
↓
Comercial
↓
Financeiro
↓
Compras
↓
Fiscal
↓
Integrações
```

Cada domínio deverá entrar em produção somente após possuir consistência mínima e testes adequados.

---

# 61. Fluxo de referência do ERP

O seguinte fluxo será utilizado como uma das principais jornadas de arquitetura:

```text
Cliente
↓
Orçamento
↓
Pedido
↓
Reserva
↓
Faturamento
├── Estoque
├── Financeiro
├── Fiscal
└── Auditoria
```

Fluxo de compras:

```text
Fornecedor
↓
Pedido de Compra
↓
Recebimento
↓
XML
↓
Conferência
├── Estoque
├── Financeiro
└── Auditoria
```

---

# 62. Critérios para decisões futuras

Ao avaliar uma decisão técnica, deverão ser consideradas as seguintes perguntas:

1. Melhora ou prejudica a segurança?
2. Mantém as responsabilidades dos domínios claras?
3. Aumenta excessivamente a complexidade?
4. Facilita testes?
5. Facilita manutenção?
6. Cria dependência desnecessária?
7. Prejudica a consistência dos dados?
8. Permite evolução?
9. Atende uma necessidade real do negócio?
10. É compreensível para novos desenvolvedores?

---

# 63. Regra arquitetural central

> **O Movy deve ser simples para quem usa e rigoroso por dentro.**

A complexidade necessária para garantir:

- segurança;
- integridade;
- rastreabilidade;
- tributação correta;
- consistência financeira

deverá permanecer dentro da arquitetura.

O usuário não deverá ser obrigado a compreender a complexidade interna do ERP para realizar tarefas rotineiras.

---

# 64. Estado deste documento

Este documento representa a arquitetura de referência inicial do Movy ERP.

Ele deverá ser revisado sempre que houver mudanças estruturais relevantes.

Alterações significativas deverão ser acompanhadas de ADR quando necessário.

---

# Histórico de alterações

| Versão | Data | Alteração |
|---|---|---|
| 1.0 | 31/08/2026 | Definição inicial da arquitetura do Movy ERP |
