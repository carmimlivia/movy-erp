-- Ajustes para o backend Laravel.
-- O segredo das duas etapas passa a ser guardado como texto cifrado pelo Laravel (Crypt, chave APP_KEY fora do banco).
SET search_path = movy, public;
ALTER TABLE movy.usuario ALTER COLUMN mfa_segredo_cifrado TYPE text USING NULL;

DROP FUNCTION IF EXISTS movy.login_buscar(text, citext);
CREATE FUNCTION movy.login_buscar(p_slug text, p_email citext)
RETURNS TABLE (tenant_id uuid, usuario_id uuid, senha_hash text, mfa_ativo boolean, mfa_segredo text, ativo boolean, tentativas smallint, bloqueado_ate timestamptz, perfil_nome text)
LANGUAGE sql SECURITY DEFINER SET search_path = movy, public AS $$
  SELECT t.id, u.id, u.senha_hash, u.mfa_ativo, u.mfa_segredo_cifrado, u.ativo AND t.ativo, u.tentativas_falhas, u.bloqueado_ate, p.nome
    FROM tenant t JOIN usuario u ON u.tenant_id = t.id JOIN perfil p ON p.id = u.perfil_id
   WHERE t.slug = p_slug AND u.email = p_email
$$;
REVOKE ALL ON FUNCTION movy.login_buscar(text, citext) FROM PUBLIC;
GRANT EXECUTE ON FUNCTION movy.login_buscar(text, citext) TO movy_app;
