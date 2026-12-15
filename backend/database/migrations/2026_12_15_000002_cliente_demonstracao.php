<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Cliente de demonstração com dados fictícios (slug "exemplo").
 * Só roda fora de produção. Usuários são criados com: php artisan movy:usuario
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->environment('production')) {
            return;
        }
        $db = DB::connection($this->getConnection());
        $db->unprepared(file_get_contents(database_path('sql/demo.sql')));
        $db->unprepared('SET search_path = public');
    }

    public function down(): void
    {
        // Sem volta: a auditoria é imutável e guarda o histórico do cliente de demonstração.
    }
};
