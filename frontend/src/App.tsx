import { useEffect, useState } from 'react';
import { api, ErroApi, Usuario } from './api';
import { MENU } from './menu';
import Login from './telas/Login';
import { Pessoas, Produtos, UfAliquotas } from './telas/Cadastros';
import { Auditoria, Exportacoes, MinhaConta, Parametros, Perfis, Usuarios } from './telas/Configuracoes';

const TITULOS: Record<string, string> = {
  inicio: 'Início', pessoas: 'Clientes e fornecedores', produtos: 'Produtos', 'uf-aliquotas': 'UF · Alíquotas',
  parametros: 'Parâmetros', usuarios: 'Usuários', perfis: 'Perfis e permissões', auditoria: 'Auditoria',
  'minha-conta': 'Minha senha e duas etapas', exportacoes: 'Exportações', 'em-breve': 'Em construção',
};

export default function App() {
  const [usuario, setUsuario] = useState<Usuario | null | undefined>(undefined);
  const [aba, setAba] = useState('Cadastros');
  const [tela, setTela] = useState('inicio');

  const carregar = () => api<Usuario>('/me').then(setUsuario).catch(() => setUsuario(null));
  useEffect(() => { carregar(); }, []);

  if (usuario === undefined) return <div className="carregando">Carregando…</div>;
  if (usuario === null) return <Login aoEntrar={carregar} />;

  const pode = (p?: string) => !p || usuario.permissoes.includes(p);
  const abas = MENU.filter(a => pode(a.perm));
  const abaAtual = abas.find(a => a.nome === aba) ?? abas[0];

  const sair = async () => { await api('/auth/logout', { corpo: {} }).catch(() => {}); setUsuario(null); setTela('inicio'); };

  return (
    <div className="app">
      <header className="topo">
        <div className="marca">MOVY</div>
        <nav className="abas">
          {abas.map(a => <button key={a.nome} className={a.nome === abaAtual?.nome ? 'ativa' : ''} onClick={() => setAba(a.nome)}>{a.nome}</button>)}
        </nav>
        <div className="quem">{usuario.nome} · {usuario.perfil} <button className="link" onClick={sair}>Sair</button></div>
      </header>
      {abaAtual && (
        <div className="faixa">
          {abaAtual.grupos.map(g => (
            <div className="grupo" key={g.nome}>
              <div className="botoes">
                {g.botoes.filter(b => pode(b.perm)).map(b => (
                  <button key={b.rotulo} className={tela === b.tela && b.tela !== 'em-breve' ? 'ativo' : ''} onClick={() => setTela(b.tela)}>{b.rotulo}</button>
                ))}
              </div>
              <div className="nome-grupo">{g.nome}</div>
            </div>
          ))}
        </div>
      )}
      <main className="conteudo">
        <h1>{TITULOS[tela] ?? tela}</h1>
        <Tela tela={tela} usuario={usuario} />
      </main>
      <footer className="status">
        <span>{new Date().toLocaleDateString('pt-BR')}</span>
        <span>Perfil: {usuario.perfil}</span>
        <span>Tela: {TITULOS[tela] ?? tela}</span>
      </footer>
    </div>
  );
}

function Tela({ tela, usuario }: { tela: string; usuario: Usuario }) {
  switch (tela) {
    case 'pessoas': return <Pessoas usuario={usuario} />;
    case 'produtos': return <Produtos />;
    case 'uf-aliquotas': return <UfAliquotas />;
    case 'parametros': return <Parametros />;
    case 'usuarios': return <Usuarios />;
    case 'perfis': return <Perfis />;
    case 'auditoria': return <Auditoria />;
    case 'minha-conta': return <MinhaConta />;
    case 'exportacoes': return <Exportacoes usuario={usuario} />;
    case 'em-breve': return <p className="aviso">Esta tela entra nas próximas sprints. O desenho dela já está no protótipo.</p>;
    default: return <p>Escolha uma opção no menu acima.</p>;
  }
}

export function Erro({ erro }: { erro: unknown }) {
  if (!erro) return null;
  const e = erro instanceof ErroApi ? erro : null;
  return (
    <div className="erro">
      {e ? e.message : 'Não foi possível concluir.'}
      {e?.detalhes && <ul>{e.detalhes.map(d => <li key={d.campo}>{d.campo}: {d.msg}</li>)}</ul>}
    </div>
  );
}
