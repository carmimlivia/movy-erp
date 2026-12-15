import { FormEvent, useState } from 'react';
import { api, Usuario } from '../api';
import { Erro } from '../App';
import { useDados } from '../useDados';

interface Parametro { chave: string; grupo: string; rotulo: string; tipo: string; opcoes: string[] | null; padrao: string; ajuda: string | null; valor: string; personalizado: boolean }

export function Parametros() {
  const [lista, erro, recarregar] = useDados<Parametro[]>('/parametros');
  const [erroSalvar, setErroSalvar] = useState<unknown>(null);
  const salvar = async (p: Parametro, valor: string) => {
    setErroSalvar(null);
    try { await api(`/parametros/${p.chave}`, { metodo: 'PUT', corpo: { valor } }); recarregar(); } catch (x) { setErroSalvar(x); }
  };
  const grupos = [...new Set(lista?.map(p => p.grupo))];
  return (
    <>
      <p className="aviso">Cada empresa cliente tem os mesmos parâmetros. Aqui ficam só os valores desta empresa; "Padrão" é o valor do sistema.</p>
      <Erro erro={erro} /><Erro erro={erroSalvar} />
      {grupos.map(g => (
        <section key={g} className="bloco">
          <h2>{g}</h2>
          {lista!.filter(p => p.grupo === g).map(p => (
            <div className="parametro" key={p.chave}>
              <div><strong>{p.rotulo}</strong>{p.ajuda && <small>{p.ajuda}</small>}</div>
              <Campo p={p} aoSalvar={v => salvar(p, v)} />
              <span className={`tag ${p.personalizado ? 'pers' : ''}`}>{p.personalizado ? 'Personalizado' : 'Padrão'}</span>
              {p.personalizado && <button className="link" onClick={() => salvar(p, p.padrao)}>Voltar ao padrão</button>}
            </div>
          ))}
        </section>
      ))}
    </>
  );
}

function Campo({ p, aoSalvar }: { p: Parametro; aoSalvar: (v: string) => void }) {
  const [v, setV] = useState(p.valor);
  if (p.tipo === 'booleano') return <select value={p.valor} onChange={e => aoSalvar(e.target.value)}><option value="true">Sim</option><option value="false">Não</option></select>;
  if (p.tipo === 'lista') return <select value={p.valor} onChange={e => aoSalvar(e.target.value)}>{p.opcoes?.map(o => <option key={o}>{o}</option>)}</select>;
  return <input value={v} onChange={e => setV(e.target.value)} onBlur={() => v !== p.valor && aoSalvar(v)} className="curto" />;
}

interface UsuarioLinha { id: string; nome: string; email: string; perfil: string; ativo: boolean; mfa_ativo: boolean; ultimo_acesso: string | null; bloqueado: boolean }
interface Perfil { id: string; nome: string; permissoes: string[] }

export function Usuarios() {
  const [lista, erro, recarregar] = useDados<UsuarioLinha[]>('/usuarios');
  const [perfis] = useDados<Perfil[]>('/perfis');
  const [f, setF] = useState({ nome: '', email: '', perfilId: '', senha: '' });
  const [erroForm, setErroForm] = useState<unknown>(null);
  const criar = async (e: FormEvent) => {
    e.preventDefault(); setErroForm(null);
    try { await api('/usuarios', { corpo: f }); setF({ nome: '', email: '', perfilId: f.perfilId, senha: '' }); recarregar(); } catch (x) { setErroForm(x); }
  };
  const desbloquear = async (id: string) => { await api(`/usuarios/${id}/desbloquear`, { corpo: {} }); recarregar(); };
  return (
    <>
      <form className="linha-form" onSubmit={criar}>
        <input placeholder="Nome" value={f.nome} onChange={e => setF({ ...f, nome: e.target.value })} required />
        <input placeholder="E-mail" type="email" value={f.email} onChange={e => setF({ ...f, email: e.target.value })} required />
        <select value={f.perfilId} onChange={e => setF({ ...f, perfilId: e.target.value })} required>
          <option value="">Perfil…</option>{perfis?.map(p => <option key={p.id} value={p.id}>{p.nome}</option>)}
        </select>
        <input placeholder="Senha inicial" type="password" value={f.senha} onChange={e => setF({ ...f, senha: e.target.value })} required autoComplete="new-password" />
        <button className="primario">Criar usuário</button>
      </form>
      <Erro erro={erroForm} /><Erro erro={erro} />
      <table>
        <thead><tr><th>Nome</th><th>E-mail</th><th>Perfil</th><th>Duas etapas</th><th>Último acesso</th><th>Situação</th></tr></thead>
        <tbody>{lista?.map(u => (
          <tr key={u.id}><td>{u.nome}</td><td>{u.email}</td><td>{u.perfil}</td><td>{u.mfa_ativo ? 'Ativa' : '—'}</td>
            <td>{u.ultimo_acesso ? new Date(u.ultimo_acesso).toLocaleString('pt-BR') : '—'}</td>
            <td>{u.bloqueado ? <><span className="tag pend">Bloqueado</span> <button className="link" onClick={() => desbloquear(u.id)}>Desbloquear</button></> : u.ativo ? 'Ativo' : 'Inativo'}</td></tr>
        ))}</tbody>
      </table>
    </>
  );
}

export function Perfis() {
  const [perfis, erro, recarregar] = useDados<Perfil[]>('/perfis');
  const [perms] = useDados<{ chave: string; descricao: string }[]>('/permissoes');
  const [erroSalvar, setErroSalvar] = useState<unknown>(null);
  const alternar = async (p: Perfil, chave: string) => {
    setErroSalvar(null);
    const nova = p.permissoes.includes(chave) ? p.permissoes.filter(x => x !== chave) : [...p.permissoes, chave];
    try { await api(`/perfis/${p.id}/permissoes`, { metodo: 'PUT', corpo: { permissoes: nova } }); recarregar(); } catch (x) { setErroSalvar(x); }
  };
  return (
    <>
      <Erro erro={erro} /><Erro erro={erroSalvar} />
      <table>
        <thead><tr><th>Permissão</th>{perfis?.map(p => <th key={p.id} className="centro">{p.nome}</th>)}</tr></thead>
        <tbody>{perms?.map(m => (
          <tr key={m.chave}><td>{m.descricao}</td>
            {perfis?.map(p => <td key={p.id} className="centro"><input type="checkbox" checked={p.permissoes.includes(m.chave)} onChange={() => alternar(p, m.chave)} /></td>)}</tr>
        ))}</tbody>
      </table>
    </>
  );
}

interface Registro { quando: string; usuario: string; acao: string; tabela: string | null; campos: string[] | null; detalhe: Record<string, unknown> | null }

export function Auditoria() {
  const [lista, erro] = useDados<Registro[]>('/auditoria?limite=300');
  return (
    <>
      <p className="aviso">O registro de auditoria não pode ser alterado nem apagado, nem pelo administrador. Guarda o nome dos campos alterados, não os valores pessoais.</p>
      <Erro erro={erro} />
      <table>
        <thead><tr><th>Quando</th><th>Usuário</th><th>Ação</th><th>Onde</th><th>Detalhe</th></tr></thead>
        <tbody>{lista?.map((r, i) => (
          <tr key={i}><td>{new Date(r.quando).toLocaleString('pt-BR')}</td><td>{r.usuario}</td><td>{r.acao}</td>
            <td>{r.tabela}{r.campos ? ` (${r.campos.join(', ')})` : ''}</td><td className="mono">{r.detalhe ? JSON.stringify(r.detalhe) : ''}</td></tr>
        ))}</tbody>
      </table>
    </>
  );
}

export function MinhaConta() {
  const [s, setS] = useState({ atual: '', nova: '' });
  const [msg, setMsg] = useState('');
  const [erro, setErro] = useState<unknown>(null);
  const [otp, setOtp] = useState<string | null>(null);
  const [codigo, setCodigo] = useState('');
  const trocar = async (e: FormEvent) => {
    e.preventDefault(); setErro(null); setMsg('');
    try { await api('/auth/senha', { corpo: s }); setS({ atual: '', nova: '' }); setMsg('Senha trocada. Suas outras sessões foram encerradas.'); } catch (x) { setErro(x); }
  };
  const iniciar = async () => { setErro(null); try { setOtp((await api<{ otpauth: string }>('/auth/mfa/iniciar', { corpo: {} })).otpauth); } catch (x) { setErro(x); } };
  const confirmar = async (e: FormEvent) => {
    e.preventDefault(); setErro(null);
    try { await api('/auth/mfa/confirmar', { corpo: { codigo } }); setOtp(null); setMsg('Duas etapas ativada.'); } catch (x) { setErro(x); }
  };
  const segredo = otp ? new URL(otp).searchParams.get('secret') : null;
  return (
    <>
      {msg && <p className="sucesso">{msg}</p>}
      <Erro erro={erro} />
      <section className="bloco">
        <h2>Trocar senha</h2>
        <form className="linha-form" onSubmit={trocar}>
          <input type="password" placeholder="Senha atual" value={s.atual} onChange={e => setS({ ...s, atual: e.target.value })} required autoComplete="current-password" />
          <input type="password" placeholder="Nova senha" value={s.nova} onChange={e => setS({ ...s, nova: e.target.value })} required autoComplete="new-password" />
          <button className="primario">Trocar</button>
        </form>
        <small>Mínimo definido nos parâmetros, com letra maiúscula, minúscula, número e símbolo.</small>
      </section>
      <section className="bloco">
        <h2>Verificação em duas etapas</h2>
        {!otp ? <button onClick={iniciar}>Ativar ou trocar o app autenticador</button> : (
          <form className="linha-form" onSubmit={confirmar}>
            <span>No app autenticador, adicione a chave <code>{segredo}</code> e digite o código gerado:</span>
            <input value={codigo} onChange={e => setCodigo(e.target.value.replace(/\D/g, '').slice(0, 6))} className="curto" required />
            <button className="primario">Confirmar</button>
          </form>
        )}
      </section>
    </>
  );
}

export function Exportacoes({ usuario }: { usuario: Usuario }) {
  const pessoais = usuario.permissoes.includes('acao.dados_pessoais');
  return (
    <>
      <p className="aviso">Arquivos CSV separados por ";" (abrem direto no Excel). Toda exportação fica registrada na auditoria.</p>
      <div className="linha-form">
        <a className="botao" href="/api/exportar/produtos">Produtos (CSV)</a>
        {pessoais ? <a className="botao" href="/api/exportar/pessoas">Clientes e fornecedores (CSV)</a>
          : <span className="tag">Clientes e fornecedores: exige permissão de dados pessoais</span>}
      </div>
    </>
  );
}
