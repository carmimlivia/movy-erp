-- Login: o cliente é identificado por um código curto (slug) antes de existir sessão.
SET search_path = movy, public;
ALTER TABLE movy.tenant ADD COLUMN slug text UNIQUE CHECK (slug ~ '^[a-z0-9-]{3,40}$');

-- Funções que rodam ANTES de o cliente estar definido na sessão. Ficam com SECURITY DEFINER
-- e devolvem só o mínimo. Em produção o dono delas é movy_owner com BYPASSRLS.
CREATE OR REPLACE FUNCTION movy.login_buscar(p_slug text, p_email citext)
RETURNS TABLE (tenant_id uuid, usuario_id uuid, senha_hash text, mfa_ativo boolean, mfa_segredo bytea, ativo boolean, tentativas smallint, bloqueado_ate timestamptz, perfil_nome text)
LANGUAGE sql SECURITY DEFINER SET search_path = movy, public AS $$
  SELECT t.id, u.id, u.senha_hash, u.mfa_ativo, u.mfa_segredo_cifrado, u.ativo AND t.ativo, u.tentativas_falhas, u.bloqueado_ate, p.nome
    FROM tenant t JOIN usuario u ON u.tenant_id = t.id JOIN perfil p ON p.id = u.perfil_id
   WHERE t.slug = p_slug AND u.email = p_email
$$;

CREATE OR REPLACE FUNCTION movy.sessao_validar(p_hash bytea)
RETURNS TABLE (sessao_id uuid, tenant_id uuid, usuario_id uuid)
LANGUAGE sql SECURITY DEFINER SET search_path = movy, public AS $$
  UPDATE sessao s SET ultimo_uso = now()
   WHERE s.token_hash = p_hash AND s.revogada_em IS NULL AND s.expira_em > now()
     AND s.ultimo_uso > now() - make_interval(mins => (SELECT coalesce(
           (SELECT tp.valor FROM tenant_parametro tp WHERE tp.tenant_id = s.tenant_id AND tp.chave = 'sessao_minutos'),
           (SELECT d.padrao FROM parametro_definicao d WHERE d.chave = 'sessao_minutos'))::int))
  RETURNING s.id, s.tenant_id, s.usuario_id
$$;
REVOKE ALL ON FUNCTION movy.login_buscar(text, citext), movy.sessao_validar(bytea) FROM PUBLIC;
GRANT EXECUTE ON FUNCTION movy.login_buscar(text, citext), movy.sessao_validar(bytea) TO movy_app;
GRANT SELECT, UPDATE ON movy.tenant TO movy_app;

-- Sessão aguardando o código de duas etapas (vale 5 minutos e não dá acesso a nada).
ALTER TABLE movy.sessao ADD COLUMN mfa_pendente boolean NOT NULL DEFAULT false;
CREATE OR REPLACE FUNCTION movy.sessao_validar(p_hash bytea)
RETURNS TABLE (sessao_id uuid, tenant_id uuid, usuario_id uuid)
LANGUAGE sql SECURITY DEFINER SET search_path = movy, public AS $$
  UPDATE sessao s SET ultimo_uso = now()
   WHERE s.token_hash = p_hash AND s.revogada_em IS NULL AND s.expira_em > now() AND NOT s.mfa_pendente
     AND s.ultimo_uso > now() - make_interval(mins => (SELECT coalesce(
           (SELECT tp.valor FROM tenant_parametro tp WHERE tp.tenant_id = s.tenant_id AND tp.chave = 'sessao_minutos'),
           (SELECT d.padrao FROM parametro_definicao d WHERE d.chave = 'sessao_minutos'))::int))
  RETURNING s.id, s.tenant_id, s.usuario_id
$$;
CREATE OR REPLACE FUNCTION movy.sessao_mfa_buscar(p_hash bytea)
RETURNS TABLE (sessao_id uuid, tenant_id uuid, usuario_id uuid)
LANGUAGE sql SECURITY DEFINER SET search_path = movy, public AS $$
  SELECT s.id, s.tenant_id, s.usuario_id FROM sessao s
   WHERE s.token_hash = p_hash AND s.mfa_pendente AND s.revogada_em IS NULL AND s.expira_em > now()
$$;
REVOKE ALL ON FUNCTION movy.sessao_mfa_buscar(bytea) FROM PUBLIC;
GRANT EXECUTE ON FUNCTION movy.sessao_validar(bytea), movy.sessao_mfa_buscar(bytea) TO movy_app;
