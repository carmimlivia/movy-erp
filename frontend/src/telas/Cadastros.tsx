import { FormEvent, useState } from 'react';
import { api, Usuario } from '../api';
import { Erro } from '../App';
import { useDados } from '../useDados';

interface Pessoa { id: string; tipo: 'F' | 'J'; nome: string; documento: string | null; uf: string | null; email: string | null; telefone: string | null; eh_cliente: boolean; eh_fornecedor: boolean; anonimizado_em: string | null }

export function Pessoas({ usuario }: { usuario: Usuario }) {
  const [busca, setBusca] = useState('');
  const [lista, erro, recarregar] = useDados<Pessoa[]>(`/pessoas?busca=${encodeURIComponent(busca)}`);
  const [nova, setNova] = useState({ tipo: 'J', nome: '', documento: '', uf: '', email: '', telefone: '', eh_cliente: true, eh_fornecedor: false });
  const [erroForm, setErroForm] = useState<unknown>(null);

  const salvar = async (e: FormEvent) => {
    e.preventDefault(); setErroForm(null);
    try {
      await api('/pessoas', { corpo: { ...nova, documento: nova.documento || null, uf: nova.uf || null, email: nova.email || null, telefone: nova.telefone || null } });
      setNova({ ...nova, nome: '', documento: '', email: '', telefone: '' }); recarregar();
    } catch (x) { setErroForm(x); }
  };

  return (
    <>
      {!usuario.permissoes.includes('acao.dados_pessoais') && <p className="aviso">Seu perfil vê CPF, e-mail e telefone mascarados (LGPD).</p>}
      <form className="linha-form" onSubmit={salvar}>
        <select value={nova.tipo} onChange={e => setNova({ ...nova, tipo: e.target.value })}><option value="J">Jurídica</option><option value="F">Física</option></select>
        <input placeholder="Nome / razão social" value={nova.nome} onChange={e => setNova({ ...nova, nome: e.target.value })} required minLength={2} />
        <input placeholder={nova.tipo === 'F' ? 'CPF' : 'CNPJ'} value={nova.documento} onChange={e => setNova({ ...nova, documento: e.target.value.replace(/\D/g, '') })} />
        <input placeholder="UF" value={nova.uf} maxLength={2} onChange={e => setNova({ ...nova, uf: e.target.value.toUpperCase() })} className="curto" />
        <input placeholder="E-mail" type="email" value={nova.email} onChange={e => setNova({ ...nova, email: e.target.value })} />
        <label className="check"><input type="checkbox" checked={nova.eh_fornecedor} onChange={e => setNova({ ...nova, eh_fornecedor: e.target.checked })} /> Fornecedor</label>
        <button className="primario">Incluir</button>
      </form>
      <Erro erro={erroForm} />
      <input className="busca" placeholder="Buscar por nome ou documento" value={busca} onChange={e => setBusca(e.target.value)} />
      <Erro erro={erro} />
      <table>
        <thead><tr><th>Nome</th><th>Tipo</th><th>Documento</th><th>UF</th><th>E-mail</th><th>Telefone</th><th>Papel</th></tr></thead>
        <tbody>
          {lista?.map(p => (
            <tr key={p.id} className={p.anonimizado_em ? 'apagado' : ''}>
              <td>{p.nome}</td><td>{p.tipo === 'F' ? 'Física' : 'Jurídica'}</td><td>{p.documento}</td><td>{p.uf}</td><td>{p.email}</td><td>{p.telefone}</td>
              <td>{[p.eh_cliente && 'Cliente', p.eh_fornecedor && 'Fornecedor'].filter(Boolean).join(', ')}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </>
  );
}

interface Produto { id: string; codigo: string; descricao: string; tipo: string; unidade: string; gtin: string; ncm: string | null; preco_venda: string; estoque: string; apto: boolean; pendencias: string[] }

export function Produtos() {
  const [lista, erro, recarregar] = useDados<Produto[]>('/produtos');
  const [f, setF] = useState({ codigo: '', descricao: '', tipo: 'Revenda', unidade: 'UN', gtin: 'SEM GTIN', ncm: '', preco_venda: '' });
  const [erroForm, setErroForm] = useState<unknown>(null);
  const salvar = async (e: FormEvent) => {
    e.preventDefault(); setErroForm(null);
    try {
      await api('/produtos', { corpo: { ...f, ncm: f.ncm || null, preco_venda: f.preco_venda ? Number(f.preco_venda.replace(',', '.')) : 0 } });
      setF({ ...f, codigo: '', descricao: '', ncm: '', preco_venda: '' }); recarregar();
    } catch (x) { setErroForm(x); }
  };
  const brl = (v: string) => Number(v).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
  return (
    <>
      <form className="linha-form" onSubmit={salvar}>
        <input placeholder="Código" value={f.codigo} onChange={e => setF({ ...f, codigo: e.target.value })} required className="curto" />
        <input placeholder="Descrição" value={f.descricao} onChange={e => setF({ ...f, descricao: e.target.value })} required minLength={3} />
        <select value={f.tipo} onChange={e => setF({ ...f, tipo: e.target.value })}>{['Revenda', 'Produzido', 'Insumo', 'Uso e consumo', 'Serviço'].map(t => <option key={t}>{t}</option>)}</select>
        <input placeholder="Unid." value={f.unidade} onChange={e => setF({ ...f, unidade: e.target.value.toUpperCase() })} className="curto" />
        <input placeholder="GTIN" value={f.gtin} onChange={e => setF({ ...f, gtin: e.target.value })} />
        <input placeholder="NCM (8 dígitos)" value={f.ncm} onChange={e => setF({ ...f, ncm: e.target.value.replace(/\D/g, '').slice(0, 8) })} />
        <input placeholder="Preço" value={f.preco_venda} onChange={e => setF({ ...f, preco_venda: e.target.value })} className="curto" />
        <button className="primario">Incluir</button>
      </form>
      <p className="aviso">A ficha completa (6 abas, como no protótipo) entra na próxima etapa. A coluna "Pronto para faturar" mostra o que falta na parte fiscal.</p>
      <Erro erro={erroForm} /><Erro erro={erro} />
      <table>
        <thead><tr><th>Código</th><th>Descrição</th><th>Tipo</th><th>Un.</th><th>NCM</th><th className="num">Preço</th><th className="num">Estoque</th><th>Pronto para faturar</th></tr></thead>
        <tbody>
          {lista?.map(p => (
            <tr key={p.id}>
              <td>{p.codigo}</td><td>{p.descricao}</td><td>{p.tipo}</td><td>{p.unidade}</td><td>{p.ncm}</td>
              <td className="num">{brl(p.preco_venda)}</td><td className="num">{Number(p.estoque).toLocaleString('pt-BR')}</td>
              <td>{p.apto ? <span className="tag ok">Sim</span> : <span className="tag pend" title={p.pendencias.join('\n')}>Falta: {p.pendencias.length}</span>}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </>
  );
}

interface Aliquota { uf: string; interna: string; fcp: string; base_legal: string | null; vigencia_ini: string; alterada: boolean }

export function UfAliquotas() {
  const [lista, erro] = useDados<Aliquota[]>('/fiscal/uf-aliquotas');
  return (
    <>
      <p className="aviso">Valores conferidos na fonte oficial mostram a lei na coluna Base legal. Os marcados "A CONFERIR" ainda precisam ser checados na lei estadual.</p>
      <Erro erro={erro} />
      <table>
        <thead><tr><th>UF</th><th className="num">Interna %</th><th className="num">FCP %</th><th>Vigência</th><th>Base legal</th></tr></thead>
        <tbody>{lista?.map(a => (
          <tr key={a.uf}><td>{a.uf}</td><td className="num">{Number(a.interna).toLocaleString('pt-BR')}</td><td className="num">{Number(a.fcp).toLocaleString('pt-BR')}</td>
            <td>{new Date(a.vigencia_ini + 'T00:00').toLocaleDateString('pt-BR')}</td><td>{a.base_legal}</td></tr>
        ))}</tbody>
      </table>
    </>
  );
}
