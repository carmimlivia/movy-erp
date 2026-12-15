<?php

namespace App\Domains\Shared\Tenancy;

/** Quem está logado nesta requisição. */
final class Sessao
{
    /** @param list<string> $permissoes */
    public function __construct(
        public readonly string $sessaoId,
        public readonly string $tenantId,
        public readonly string $usuarioId,
        public readonly string $nome,
        public readonly string $email,
        public readonly string $perfil,
        public readonly string $perfilId,
        public readonly array $permissoes,
    ) {}

    public function pode(string ...$permissoes): bool
    {
        return array_diff($permissoes, $this->permissoes) === [];
    }
}
