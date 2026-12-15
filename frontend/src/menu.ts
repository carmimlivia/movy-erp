// Menu em abas com botões agrupados (organização do protótipo do MOVY).
// "tela" = chave da tela; "perm" = permissão do perfil exigida para mostrar o botão.
export interface Botao { rotulo: string; tela: string; perm?: string }
export interface Grupo { nome: string; botoes: Botao[] }
export interface Aba { nome: string; perm: string; grupos: Grupo[] }

export const MENU: Aba[] = [
  { nome: 'Cadastros', perm: 'modulo.cadastros', grupos: [
    { nome: 'Cadastros gerais', botoes: [
      { rotulo: 'Clientes e fornecedores', tela: 'pessoas' },
      { rotulo: 'Produtos', tela: 'produtos' },
    ] },
    { nome: 'Fiscal', botoes: [
      { rotulo: 'UF · Alíquotas', tela: 'uf-aliquotas' },
      { rotulo: 'Regras fiscais', tela: 'em-breve' },
    ] },
  ] },
  { nome: 'Estoque', perm: 'modulo.estoque', grupos: [
    { nome: 'Movimentação', botoes: [{ rotulo: 'Entrada de compra', tela: 'em-breve' }, { rotulo: 'Ajuste / baixa', tela: 'em-breve' }] },
    { nome: 'Consultas', botoes: [{ rotulo: 'Posição de estoque', tela: 'em-breve' }] },
  ] },
  { nome: 'Vendas', perm: 'modulo.vendas', grupos: [
    { nome: 'Vendas', botoes: [{ rotulo: 'Pedido de venda', tela: 'em-breve' }, { rotulo: 'Orçamento', tela: 'em-breve' }] },
  ] },
  { nome: 'Faturamento', perm: 'modulo.faturamento', grupos: [
    { nome: 'Emissão', botoes: [{ rotulo: 'NF-e', tela: 'em-breve' }, { rotulo: 'NFC-e', tela: 'em-breve' }] },
  ] },
  { nome: 'Financeiro', perm: 'modulo.financeiro', grupos: [
    { nome: 'Financeiro', botoes: [{ rotulo: 'Contas a receber', tela: 'em-breve' }, { rotulo: 'Contas a pagar', tela: 'em-breve' }, { rotulo: 'Fluxo de caixa', tela: 'em-breve' }] },
  ] },
  { nome: 'Configurações', perm: 'modulo.configuracoes', grupos: [
    { nome: 'Sistema', botoes: [{ rotulo: 'Parâmetros', tela: 'parametros' }] },
    { nome: 'Segurança', botoes: [
      { rotulo: 'Usuários', tela: 'usuarios' }, { rotulo: 'Perfis e permissões', tela: 'perfis' },
      { rotulo: 'Auditoria', tela: 'auditoria' }, { rotulo: 'Minha senha e duas etapas', tela: 'minha-conta' },
    ] },
    { nome: 'Dados', botoes: [{ rotulo: 'Exportações', tela: 'exportacoes', perm: 'acao.exportar' }] },
  ] },
];
