// Cliente da API do MOVY. O cookie de sessão é httpOnly: o JavaScript nunca vê o token.
export class ErroApi extends Error {
  constructor(public status: number, mensagem: string, public detalhes?: { campo: string; msg: string }[]) { super(mensagem); }
}

export async function api<T = unknown>(caminho: string, opcoes: { metodo?: string; corpo?: unknown } = {}): Promise<T> {
  const r = await fetch(`/api${caminho}`, {
    method: opcoes.metodo ?? (opcoes.corpo === undefined ? 'GET' : 'POST'),
    credentials: 'same-origin',
    headers: { Accept: 'application/json', ...(opcoes.corpo !== undefined ? { 'Content-Type': 'application/json' } : {}) },
    body: opcoes.corpo !== undefined ? JSON.stringify(opcoes.corpo) : undefined,
  });
  const tipo = r.headers.get('content-type') ?? '';
  const dados = tipo.includes('json') ? await r.json() : await r.text();
  if (!r.ok) {
    const d = typeof dados === 'object' && dados ? dados as { erro?: string; detalhes?: { campo: string; msg: string }[] } : {};
    throw new ErroApi(r.status, d.erro ?? 'Não foi possível concluir.', d.detalhes);
  }
  return dados as T;
}

export interface Usuario { nome: string; email: string; perfil: string; permissoes: string[] }
