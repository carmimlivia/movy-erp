<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Cria o banco do MOVY a partir dos scripts SQL em database/sql.
 *
 * O banco usa recursos do PostgreSQL que o Schema Builder não cobre (Row Level Security,
 * funções SECURITY DEFINER, gatilhos de auditoria), por isso os scripts ficam em SQL puro.
 * Rode com a conexão de dono: php artisan migrate --database=migrador
 */
return new class extends Migration
{
    private const ARQUIVOS = ['001_schema.sql', '002_catalogos.sql', '003_login.sql', '005_laravel.sql'];

    public function up(): void
    {
        $db = DB::connection($this->getConnection());
        foreach (self::ARQUIVOS as $arquivo) {
            $db->unprepared(file_get_contents(database_path('sql/'.$arquivo)));
        }
        $db->unprepared('SET search_path = public');

        // O usuário de login da aplicação recebe só o papel movy_app (sem BYPASSRLS).
        $appUser = config('database.connections.pgsql.username');
        if ($appUser && $appUser !== $db->getConfig('username')) {
            $existe = $db->selectOne('SELECT 1 AS ok FROM pg_roles WHERE rolname = ?', [$appUser]);
            if ($existe) {
                $db->unprepared('GRANT movy_app TO '.$db->getQueryGrammar()->wrap($appUser));
            }
        }
    }

    public function down(): void
    {
        DB::connection($this->getConnection())->unprepared('DROP SCHEMA IF EXISTS movy CASCADE');
    }
};
