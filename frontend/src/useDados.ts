import { useCallback, useEffect, useState } from 'react';
import { api } from './api';

/** Busca dados da API e devolve [dados, erro, recarregar]. */
export function useDados<T>(caminho: string): [T | null, unknown, () => void] {
  const [dados, setDados] = useState<T | null>(null);
  const [erro, setErro] = useState<unknown>(null);
  const recarregar = useCallback(() => { setErro(null); api<T>(caminho).then(setDados).catch(setErro); }, [caminho]);
  useEffect(() => { recarregar(); }, [recarregar]);
  return [dados, erro, recarregar];
}
