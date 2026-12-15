<?php

namespace App\Console\Commands;

use App\Domains\Shared\Security\DuasEtapas;
use App\Domains\Shared\Security\Senha;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Cria um usuário num cliente. Exemplo (cliente de demonstração):
 *   php artisan movy:usuario exemplo admin@empresa.exemplo "Administrador" --perfil=Administrador
 * A senha é pedida no terminal (não fica no histórico).
 */
class CriarUsuario extends Command
{
    protected $signature = 'movy:usuario {cliente : slug do cliente} {email} {nome} {--perfil=Administrador} {--senha= : evite; prefira digitar quando pedir} {--mfa : ativa duas etapas e mostra o segredo}';

    protected $description = 'Cria um usuário do MOVY (roda com a conexão de dono do banco)';

    public function handle(): int
    {
        $db = DB::connection('migrador');
        $t = $db->selectOne('SELECT id FROM movy.tenant WHERE slug = ?', [$this->argument('cliente')]);
        if (! $t) {
            $this->error('Cliente não encontrado.');

            return self::FAILURE;
        }
        $p = $db->selectOne('SELECT id FROM movy.perfil WHERE tenant_id = ? AND nome = ?', [$t->id, $this->option('perfil')]);
        if (! $p) {
            $this->error('Perfil não encontrado nesse cliente.');

            return self::FAILURE;
        }
        $senha = $this->option('senha') ?: $this->secret('Senha');
        if ($fraca = Senha::fraca((string) $senha, 10)) {
            $this->error($fraca);

            return self::FAILURE;
        }
        $segredo = $this->option('mfa') ? DuasEtapas::novoSegredo() : null;
        $db->transaction(function () use ($db, $t, $p, $senha, $segredo) {
            $db->select("SELECT set_config('app.tenant_id', ?, true)", [$t->id]);
            $db->insert(
                'INSERT INTO movy.usuario (tenant_id, nome, email, perfil_id, senha_hash, mfa_ativo, mfa_segredo_cifrado) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$t->id, $this->argument('nome'), $this->argument('email'), $p->id, Senha::hash($senha), $segredo ? 'true' : 'false', $segredo ? DuasEtapas::cifrar($segredo) : null]
            );
        });
        $this->info('Usuário criado.');
        if ($segredo) {
            $this->line('Cadastre no app autenticador: '.DuasEtapas::uri($this->argument('email'), $segredo));
        }

        return self::SUCCESS;
    }
}
