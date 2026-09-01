# Política de Segurança — Movy ERP

> **Produto:** Movy ERP  
> **Documento:** Política de Segurança da Informação e Desenvolvimento Seguro  
> **Status:** Em desenvolvimento  
> **Versão:** 1.0  
> **Última atualização:** 31/08/2026

---

# 1. Objetivo

Este documento define os princípios, requisitos e controles mínimos de segurança que deverão orientar o desenvolvimento, implantação, operação e evolução do **Movy ERP**.

O Movy processará informações empresariais sensíveis, incluindo:

- dados cadastrais de pessoas físicas e jurídicas;
- informações financeiras;
- contas a pagar e receber;
- dados bancários;
- documentos fiscais;
- XML de documentos fiscais;
- certificados digitais;
- informações tributárias;
- dados de usuários;
- históricos de auditoria;
- informações comerciais;
- estoque;
- fornecedores;
- clientes.

Por esse motivo, segurança deverá ser tratada como requisito estrutural do produto.

---

# 2. Princípio fundamental

> **Segurança não é funcionalidade opcional do Movy. Segurança faz parte da arquitetura.**

Nenhuma funcionalidade deverá ser considerada concluída apenas porque funciona tecnicamente.

Também deverá ser avaliada quanto a:

- confidencialidade;
- integridade;
- disponibilidade;
- autenticidade;
- autorização;
- rastreabilidade;
- resiliência.

---

# 3. Security by Design

O Movy seguirá o conceito de **Security by Design**.

Isso significa que segurança deverá ser considerada:

```text
Requisito
↓
Arquitetura
↓
Desenvolvimento
↓
Testes
↓
Deploy
↓
Operação
↓
Monitoramento
```

Segurança não deverá ser adicionada somente após o desenvolvimento.

---

# 4. Security by Default

Configurações padrão deverão favorecer segurança.

Exemplos:

- acesso negado por padrão;
- permissões mínimas;
- recursos sensíveis desativados até configuração explícita;
- comunicação segura;
- logs habilitados;
- erros técnicos ocultos em produção;
- banco de dados não exposto publicamente.

---

# 5. Defesa em profundidade

O Movy utilizará múltiplas camadas de proteção.

Nenhum controle isolado será considerado suficiente.

Exemplo:

```text
Usuário
↓
Autenticação
↓
MFA
↓
Autorização
↓
Escopo organizacional
↓
Validação
↓
Regra de negócio
↓
Banco de dados
↓
Auditoria
↓
Monitoramento
```

A falha de uma camada não deverá resultar automaticamente em comprometimento total do sistema.

---

# 6. Princípio do menor privilégio

Usuários, serviços e processos deverão possuir somente as permissões necessárias para executar suas funções.

Exemplo:

Um vendedor poderá:

```text
visualizar produtos
criar orçamento
criar pedido
```

mas não necessariamente poderá:

```text
visualizar saldo bancário
alterar regras fiscais
cancelar NF-e
estornar pagamentos
administrar usuários
```

---

# 7. Negar por padrão

Quando uma permissão não estiver explicitamente concedida, o acesso deverá ser negado.

O sistema não deverá presumir autorização.

---

# 8. Autenticação

A autenticação deverá ser implementada no backend utilizando mecanismos seguros.

Requisitos:

- senhas nunca armazenadas em texto puro;
- hashing forte;
- proteção contra brute force;
- rate limiting;
- sessão revogável;
- expiração de sessão;
- recuperação segura de senha;
- registro de tentativas de autenticação;
- encerramento de sessões quando necessário.

---

# 9. Política de senhas

A aplicação deverá incentivar senhas fortes.

Deverão ser evitadas regras que reduzam a segurança ou incentivem padrões previsíveis.

O sistema deverá permitir evolução para:

- verificação contra senhas comprometidas;
- política administrativa de senha;
- bloqueio de senhas extremamente fracas;
- expiração somente quando houver justificativa de segurança.

Senhas não deverão ser exibidas ou recuperáveis pelo sistema.

---

# 10. MFA — Autenticação Multifator

O Movy deverá possuir suporte a autenticação multifator.

MFA deverá ser fortemente recomendado e poderá ser obrigatório para:

- administradores;
- usuários fiscais;
- usuários financeiros;
- administradores de segurança;
- contas com privilégios elevados.

Operações extremamente críticas poderão exigir autenticação reforçada.

---

# 11. Reautenticação para operações críticas

Algumas operações poderão exigir confirmação adicional da identidade.

Exemplos:

- alterar permissões administrativas;
- trocar certificado digital;
- alterar dados bancários;
- cancelar documento fiscal;
- realizar estorno financeiro relevante;
- alterar configurações críticas;
- criar outro administrador.

Dependendo do risco, poderá ser exigido:

```text
senha novamente
+
MFA
+
motivo da operação
```

---

# 12. Controle de acesso

O Movy utilizará autorização granular.

Exemplos:

```text
produto.visualizar
produto.criar
produto.editar
produto.inativar

financeiro.visualizar
financeiro.criar
financeiro.baixar
financeiro.estornar

fiscal.emitir
fiscal.cancelar
fiscal.inutilizar

usuario.criar
usuario.editar
usuario.permissoes
```

Perfis serão conjuntos de permissões.

---

# 13. Separação entre perfil e permissão

Perfis não deverão conter lógica rígida no código.

Exemplo:

```text
Perfil: Financeiro

financeiro.visualizar
financeiro.criar
financeiro.baixar
```

Um administrador autorizado poderá alterar o conjunto conforme necessidade.

---

# 14. Escopo organizacional

Além da permissão funcional, o sistema deverá verificar o escopo organizacional.

Permissão responde:

> O que esse usuário pode fazer?

Escopo responde:

> Em qual unidade ele pode fazer?

Exemplo:

```text
Gerente da Matriz

financeiro.visualizar = SIM

Escopo:
Matriz + filiais autorizadas
```

Enquanto:

```text
Caixa Filial 02

venda.criar = SIM

Escopo:
Somente Filial 02
```

---

# 15. Matriz e filiais

Filiais não deverão acessar dados de outras filiais sem autorização explícita.

A matriz poderá possuir visão consolidada conforme permissões.

O controle deverá existir no backend.

Não será suficiente ocultar informações na interface.

---

# 16. Isolamento futuro entre empresas

Quando o Movy evoluir para multiempresa, o isolamento entre empresas será um requisito crítico.

A Empresa A não poderá acessar dados da Empresa B por:

- alteração de ID;
- alteração de URL;
- alteração de parâmetros;
- requisição manual de API;
- manipulação do frontend;
- enumeração de registros.

O backend deverá sempre validar pertencimento e escopo.

---

# 17. Proteção contra IDOR / BOLA

Todas as operações que recebem identificadores deverão verificar autorização sobre o recurso solicitado.

Exemplo inseguro:

```text
GET /financeiro/1500
```

não poderá retornar o registro apenas porque ele existe.

O sistema deverá verificar:

```text
Usuário
+
Empresa
+
Unidade
+
Permissão
+
Recurso
```

antes de fornecer o dado.

---

# 18. Segurança da API

Toda API deverá ser considerada uma superfície de ataque.

Os endpoints deverão possuir:

- autenticação;
- autorização;
- validação;
- rate limiting quando aplicável;
- proteção contra enumeração;
- controle de payload;
- tratamento seguro de erros;
- logs;
- proteção contra abuso.

---

# 19. Validação de entrada

Nunca deverá existir confiança automática nos dados enviados pelo frontend.

Toda entrada deverá ser validada no backend.

Exemplos:

- tipos;
- tamanho;
- formato;
- limites;
- relacionamentos;
- permissões;
- estado da entidade;
- regras de negócio.

---

# 20. Mass Assignment

O backend deverá limitar explicitamente quais campos podem ser alterados por uma requisição.

Um usuário não deverá conseguir enviar campos não apresentados na interface para obter privilégios adicionais.

Exemplo de ataque que deverá ser evitado:

```json
{
  "nome": "Usuário",
  "is_admin": true
}
```

quando `is_admin` não deveria ser alterável.

---

# 21. SQL Injection

Consultas ao banco deverão utilizar:

- ORM;
- query builder;
- prepared statements;
- parâmetros.

Concatenação direta de dados do usuário em comandos SQL deverá ser evitada.

---

# 22. XSS

Dados fornecidos por usuários deverão ser tratados como não confiáveis.

O frontend deverá aplicar mecanismos adequados para impedir execução arbitrária de scripts.

HTML fornecido pelo usuário somente deverá ser aceito quando houver necessidade real e processo de sanitização.

---

# 23. CSRF

Quando sessões baseadas em cookies forem utilizadas, proteções contra Cross-Site Request Forgery deverão ser implementadas conforme o modelo de autenticação adotado.

---

# 24. CORS

CORS deverá possuir configuração restritiva.

Não deverão ser utilizados padrões excessivamente permissivos em produção.

Exemplo inadequado:

```text
Access-Control-Allow-Origin: *
```

quando a API utiliza autenticação ou dados sensíveis.

---

# 25. Rate Limiting

Limites de requisição deverão ser utilizados em áreas sujeitas a abuso.

Exemplos:

- login;
- recuperação de senha;
- MFA;
- API pública;
- emissão de documentos;
- consultas de alta carga;
- exportações;
- integrações externas.

---

# 26. Proteção contra brute force

Tentativas repetidas de autenticação deverão gerar mecanismos de proteção.

Possíveis controles:

- rate limiting;
- atraso progressivo;
- bloqueio temporário;
- alertas;
- MFA.

---

# 27. Sessões

Sessões deverão possuir:

- identificador seguro;
- expiração;
- possibilidade de revogação;
- invalidação após eventos relevantes;
- proteção contra reutilização indevida.

O usuário deverá futuramente poder visualizar e encerrar sessões ativas quando aplicável.

---

# 28. Cookies

Quando utilizados, cookies sensíveis deverão possuir atributos adequados, como:

```text
HttpOnly
Secure
SameSite
```

conforme o contexto da aplicação.

---

# 29. HTTPS

Toda comunicação em produção deverá utilizar HTTPS.

HTTP sem criptografia não deverá ser aceito para autenticação ou tráfego da aplicação.

---

# 30. Criptografia em trânsito

Dados trafegando entre:

- usuário e servidor;
- serviços internos;
- integrações externas

deverão utilizar protocolos seguros sempre que tecnicamente possível.

---

# 31. Criptografia em repouso

Informações de alta sensibilidade deverão receber proteção adequada quando armazenadas.

Isso poderá incluir:

- criptografia de campos;
- criptografia de volumes;
- criptografia de backups;
- armazenamento seguro de documentos;
- armazenamento criptografado de certificados.

---

# 32. Gestão de segredos

Segredos nunca deverão ser armazenados diretamente no código-fonte.

Exemplos:

- senhas;
- tokens;
- chaves de API;
- certificados;
- credenciais bancárias;
- credenciais SEFAZ;
- chaves privadas;
- secrets de produção.

---

# 33. Git e GitHub

Os seguintes tipos de arquivos nunca deverão ser commitados:

```text
.env
.env.production
*.pfx
*.p12
*.key
*.pem
credentials.json
tokens
backups
```

O `.gitignore` deverá proteger esses arquivos quando aplicável.

---

# 34. .env.example

O projeto poderá possuir:

```text
.env.example
```

para documentar variáveis necessárias.

Esse arquivo deverá conter apenas nomes e exemplos não sensíveis.

---

# 35. Certificado Digital A1

Certificados A1 são ativos críticos.

O Movy deverá aplicar proteção específica.

Requisitos previstos:

- criptografia em repouso;
- controle de acesso;
- armazenamento fora de diretórios públicos;
- auditoria de utilização;
- não disponibilização direta para usuários;
- proteção da senha;
- processo seguro de substituição;
- registro de validade;
- alertas de vencimento.

---

# 36. Proteção de XML fiscal

XMLs de NF-e, NFC-e e NFS-e poderão conter dados fiscais e comerciais sensíveis.

Não deverão ficar acessíveis por URL pública previsível.

A entrega de arquivos deverá ocorrer somente após:

```text
autenticação
+
autorização
+
validação de escopo
```

---

# 37. Proteção de PDFs e anexos

DANFE, boletos, contratos, comprovantes e anexos deverão seguir as mesmas regras de proteção.

Armazenamento público sem controle de acesso deverá ser evitado.

---

# 38. Upload de arquivos

Uploads deverão ser tratados como entrada não confiável.

Deverão ser avaliados:

- extensão;
- MIME type;
- tamanho;
- conteúdo;
- destino;
- nome do arquivo.

Nomes fornecidos pelo usuário não deverão determinar diretamente o caminho final de armazenamento.

---

# 39. Banco de dados

PostgreSQL não deverá ser exposto diretamente à internet pública.

Somente serviços autorizados deverão possuir acesso.

O usuário utilizado pela aplicação deverá possuir somente os privilégios necessários.

---

# 40. Redis

Redis também não deverá ser exposto publicamente.

Acesso deverá ocorrer apenas por rede interna ou mecanismos equivalentes.

---

# 41. Contas administrativas de infraestrutura

Credenciais administrativas deverão ser separadas das credenciais utilizadas pela aplicação.

A aplicação não deverá utilizar usuário superadministrador do PostgreSQL no uso diário.

---

# 42. Auditoria

Operações críticas deverão gerar registros de auditoria.

Exemplos:

- login;
- alteração de senha;
- alteração de permissão;
- criação de usuário;
- alteração financeira;
- baixa;
- estorno;
- faturamento;
- cancelamento;
- alteração de estoque;
- alteração fiscal;
- emissão de documento;
- mudança de certificado.

---

# 43. Conteúdo da auditoria

Quando aplicável, deverão ser registrados:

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
motivo
```

---

# 44. Proteção dos logs de auditoria

Usuários comuns não poderão editar ou excluir registros de auditoria.

Mesmo administradores deverão possuir acesso restrito conforme função.

Alterações administrativas na auditoria deverão ser evitadas.

---

# 45. Logs técnicos

O Movy deverá possuir logs estruturados para:

- erros;
- integrações;
- filas;
- autenticação;
- segurança;
- performance;
- eventos críticos.

---

# 46. Dados sensíveis em logs

Logs não deverão armazenar desnecessariamente:

- senhas;
- tokens;
- secrets;
- números completos de cartão;
- certificados;
- chaves privadas;
- credenciais.

Dados sensíveis deverão ser mascarados quando necessário.

---

# 47. Mensagens de erro

Usuários não deverão receber detalhes internos como:

- stack trace;
- SQL;
- caminho físico de arquivos;
- credenciais;
- configurações internas.

Em produção, deverá ser exibida mensagem segura e compreensível.

Detalhes técnicos deverão permanecer nos logs.

---

# 48. Operações críticas

Operações críticas deverão possuir proteção adicional.

Exemplos:

```text
alterar regime tributário
alterar regra fiscal
trocar certificado A1
alterar conta bancária
cancelar NF-e
estornar título pago
alterar permissões
criar administrador
```

---

# 49. Confirmação de ações críticas

Quando necessário, ações críticas deverão solicitar:

- confirmação explícita;
- motivo;
- reautenticação;
- MFA.

---

# 50. Exclusão

Registros financeiros, fiscais e auditáveis não deverão ser eliminados fisicamente apenas porque o usuário selecionou "Excluir".

Preferencialmente deverão existir operações como:

```text
Cancelar
Inativar
Estornar
```

preservando o histórico.

---

# 51. Integridade financeira

Operações financeiras deverão possuir proteção contra:

- duplicidade;
- alteração silenciosa;
- exclusão indevida;
- execução repetida;
- manipulação do frontend.

---

# 52. Idempotência

Operações críticas deverão ser protegidas contra repetição.

Exemplo:

Um clique duplo em:

```text
Faturar
```

não poderá criar:

```text
2 notas
2 baixas
2 títulos
2 movimentações
```

---

# 53. Concorrência

O Movy deverá tratar concorrência entre usuários.

Exemplo:

```text
Produto disponível: 1 unidade
```

Dois vendedores tentam reservar simultaneamente.

O backend deverá impedir inconsistência utilizando mecanismos adequados de transação e locking.

---

# 54. Segurança fiscal

Operações fiscais deverão possuir controles específicos.

Exemplos:

- certificado autorizado;
- ambiente correto;
- empresa correta;
- CNPJ correto;
- numeração;
- série;
- usuário autorizado;
- auditoria.

---

# 55. Ambiente de homologação e produção

Integrações fiscais deverão separar claramente:

```text
Homologação
Produção
```

Credenciais e configurações não deverão ser compartilhadas indevidamente entre ambientes.

---

# 56. Ambientes

O Movy deverá possuir separação entre:

```text
Desenvolvimento
Homologação
Produção
```

Dados reais de clientes não deverão ser utilizados indiscriminadamente em desenvolvimento.

---

# 57. Dados de produção

Cópias de bancos de produção para ambientes de teste deverão ser evitadas.

Quando inevitáveis, dados sensíveis deverão ser anonimizados ou mascarados conforme necessidade.

---

# 58. Backups

Backups serão obrigatórios em produção.

Deverão existir estratégias para:

- banco;
- documentos;
- configurações críticas.

---

# 59. Regra 3-2-1

Quando aplicável, a estratégia de backup deverá buscar aproximação do princípio:

```text
3 cópias
2 mídias/locais diferentes
1 cópia fora do ambiente principal
```

---

# 60. Backup não é recuperação

A existência de backup não significa que os dados são recuperáveis.

Procedimentos de restauração deverão ser testados periodicamente.

---

# 61. Disaster Recovery

O Movy deverá possuir futuramente um plano de recuperação de desastre.

Deverão ser definidos:

- RPO;
- RTO;
- responsáveis;
- procedimentos;
- prioridades de restauração.

---

# 62. Disponibilidade

O sistema deverá possuir mecanismos de monitoramento para detectar:

- aplicação indisponível;
- banco indisponível;
- fila parada;
- falha de integração;
- uso excessivo de recursos.

---

# 63. Health Checks

Serviços críticos deverão futuramente possuir health checks apropriados.

---

# 64. Atualizações

Sistema operacional, framework, bibliotecas e dependências deverão receber atualizações de segurança.

Dependências obsoletas não deverão permanecer indefinidamente no projeto.

---

# 65. Dependências

Antes de incluir uma biblioteca, deverão ser avaliados:

- manutenção;
- popularidade;
- histórico de vulnerabilidades;
- frequência de atualização;
- necessidade real;
- licença.

---

# 66. Análise automatizada de dependências

O pipeline deverá evoluir para possuir ferramentas capazes de identificar dependências vulneráveis.

---

# 67. Secret Scanning

O GitHub deverá possuir mecanismos de detecção de secrets quando disponíveis.

O projeto deverá evitar qualquer segredo no histórico Git.

---

# 68. Vulnerabilidade em segredo commitado

Caso um segredo seja acidentalmente commitado, removê-lo do arquivo não será considerado suficiente.

A credencial deverá ser considerada comprometida e deverá ser:

```text
revogada
+
substituída
```

---

# 69. Secure SDLC

O desenvolvimento seguirá um ciclo seguro:

```text
Requisito
↓
Análise de risco
↓
Desenvolvimento
↓
Code Review
↓
Testes
↓
Análise de segurança
↓
Deploy
↓
Monitoramento
```

---

# 70. Code Review

Alterações críticas deverão futuramente passar por revisão antes de integração à branch principal.

Especial atenção para:

- autenticação;
- autorização;
- financeiro;
- fiscal;
- criptografia;
- upload;
- integrações;
- infraestrutura.

---

# 71. Branch Protection

A branch principal deverá futuramente possuir proteções adequadas.

Exemplo:

```text
Pull Request obrigatório
Testes aprovados
CI aprovado
```

---

# 72. CI/CD seguro

O pipeline não deverá expor secrets nos logs.

Credenciais de deploy deverão possuir privilégio mínimo.

---

# 73. Testes de segurança

O projeto deverá possuir testes específicos para controles críticos.

Exemplos:

```text
Usuário sem permissão não pode cancelar NF-e
Filial A não acessa dados da Filial B
Usuário comum não altera permissões
Requisição duplicada não gera faturamento duplo
```

---

# 74. OWASP

O Movy deverá utilizar recomendações reconhecidas de segurança, incluindo referências como:

- OWASP Top 10;
- OWASP API Security Top 10;
- OWASP ASVS.

Essas referências serão utilizadas como checklist técnico durante evolução do sistema.

---

# 75. Pentest

Antes da disponibilização comercial do Movy, deverá ser realizada avaliação de segurança compatível com o risco da aplicação.

Pentests deverão ser considerados especialmente após mudanças relevantes em:

- autenticação;
- autorização;
- arquitetura;
- infraestrutura;
- integrações financeiras;
- integrações fiscais;
- armazenamento de documentos;
- exposição pública de APIs.

---

# 76. Gestão de vulnerabilidades

Vulnerabilidades identificadas deverão ser registradas, classificadas, priorizadas e corrigidas conforme criticidade.

Falhas críticas não deverão permanecer abertas sem plano de mitigação.

---

# 77. Processo de incidentes

O Movy deverá possuir processo de resposta a incidentes de segurança.

Esse processo deverá prever:

- identificação;
- contenção;
- investigação;
- correção;
- recuperação;
- comunicação;
- registro;
- lições aprendidas.

---

# 78. LGPD e privacidade

O tratamento de dados pessoais deverá considerar os princípios e obrigações da Lei Geral de Proteção de Dados.

O sistema deverá evoluir para permitir:

- identificação de dados pessoais;
- controle de acesso;
- rastreabilidade;
- retenção adequada;
- atendimento aos direitos dos titulares;
- eliminação ou anonimização quando aplicável.

---

# 79. Minimização de dados

O Movy deverá coletar e armazenar somente os dados necessários para suas finalidades operacionais, legais e contratuais.

Dados sem finalidade definida não deverão ser coletados por conveniência.

---

# 80. Retenção de dados

Prazos de retenção deverão considerar:

- obrigações legais;
- requisitos fiscais;
- necessidades contratuais;
- auditoria;
- segurança;
- privacidade.

Dados não deverão ser mantidos indefinidamente sem justificativa.

---

# 81. Integrações externas

Integrações com bancos, SEFAZ, prefeituras, marketplaces e outros serviços deverão ser tratadas como fronteiras de segurança.

Deverão possuir:

- credenciais separadas;
- autenticação segura;
- validação de respostas;
- timeout;
- retry controlado;
- logs;
- tratamento de indisponibilidade;
- proteção contra duplicidade.

---

# 82. Webhooks

Webhooks deverão possuir mecanismos de verificação de autenticidade.

Quando aplicável, deverão utilizar:

- assinatura;
- segredo compartilhado;
- validação de origem;
- timestamp;
- proteção contra replay.

---

# 83. Princípio de confiança zero

Nenhuma requisição deverá ser considerada confiável apenas por estar dentro da rede interna.

Identidade, autorização e contexto deverão ser verificados sempre que necessário.

---

# 84. Responsabilidade compartilhada

Segurança será responsabilidade de todas as pessoas envolvidas no projeto.

Desenvolvimento, infraestrutura, produto e operação deverão colaborar na proteção do sistema.

---

# 85. Exceções de segurança

Exceções a esta política deverão ser:

- justificadas;
- documentadas;
- avaliadas quanto ao risco;
- aprovadas por responsável autorizado;
- temporárias quando possível;
- revisadas periodicamente.

---

# 86. Critério de conclusão

Uma funcionalidade não deverá ser considerada concluída sem avaliação de:

```text
Autenticação
Autorização
Validação
Auditoria
Tratamento de erro
Proteção de dados
Testes
```

---

# 87. Evolução desta política

Este documento deverá evoluir junto com o Movy.

Novos riscos, integrações, requisitos regulatórios e mudanças arquiteturais poderão exigir atualização da política.

Decisões relevantes deverão ser registradas e versionadas.

---

# 88. Compromisso do projeto

> **O Movy será desenvolvido com segurança desde a concepção, proteção dos dados, rastreabilidade das operações e respeito às responsabilidades legais e empresariais.**

