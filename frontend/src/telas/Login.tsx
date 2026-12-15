import { FormEvent, useState } from 'react';
import { api } from '../api';
import { Erro } from '../App';

export default function Login({ aoEntrar }: { aoEntrar: () => void }) {
  const [empresa, setEmpresa] = useState(localStorage.getItem('movy_empresa') ?? '');
  const [email, setEmail] = useState('');
  const [senha, setSenha] = useState('');
  const [desafio, setDesafio] = useState<string | null>(null);
  const [codigo, setCodigo] = useState('');
  const [erro, setErro] = useState<unknown>(null);
  const [enviando, setEnviando] = useState(false);

  const entrar = async (e: FormEvent) => {
    e.preventDefault(); setErro(null); setEnviando(true);
    try {
      if (desafio) {
        await api('/auth/mfa', { corpo: { desafio, codigo } });
        aoEntrar();
      } else {
        const r = await api<{ etapa: string; desafio?: string }>('/auth/login', { corpo: { empresa, email, senha } });
        localStorage.setItem('movy_empresa', empresa);   // só o código da empresa; nunca senha ou token
        setSenha('');
        if (r.etapa === 'mfa') setDesafio(r.desafio!); else aoEntrar();
      }
    } catch (x) { setErro(x); if (desafio) setCodigo(''); } finally { setEnviando(false); }
  };

  return (
    <div className="login">
      <form onSubmit={entrar} className="cartao">
        <div className="marca grande">MOVY</div>
        {!desafio ? (
          <>
            <label>Empresa<input value={empresa} onChange={e => setEmpresa(e.target.value)} autoComplete="organization" required minLength={3} /></label>
            <label>E-mail<input type="email" value={email} onChange={e => setEmail(e.target.value)} autoComplete="username" required /></label>
            <label>Senha<input type="password" value={senha} onChange={e => setSenha(e.target.value)} autoComplete="current-password" required /></label>
          </>
        ) : (
          <label>Código do app autenticador
            <input value={codigo} onChange={e => setCodigo(e.target.value.replace(/\D/g, '').slice(0, 6))} autoComplete="one-time-code" pattern="\d{6}" required autoFocus />
          </label>
        )}
        <Erro erro={erro} />
        <button className="primario" disabled={enviando}>{desafio ? 'Confirmar' : 'Entrar'}</button>
        {desafio && <button type="button" className="link" onClick={() => { setDesafio(null); setCodigo(''); }}>Voltar</button>}
        <p className="rodape-login">Acesso registrado na auditoria. Após tentativas erradas o usuário é bloqueado.</p>
      </form>
    </div>
  );
}
