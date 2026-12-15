<?php

return [
    // Sessão expira depois deste total de horas, mesmo em uso. O tempo sem uso é parâmetro do cliente (sessao_minutos).
    'sessao_horas_max' => (int) env('MOVY_SESSAO_HORAS_MAX', 12),

    // Cookie só por HTTPS (desligue apenas no desenvolvimento local).
    'cookie_seguro' => (bool) env('MOVY_COOKIE_SEGURO', env('APP_ENV') === 'production'),

    // Tentativas de login por minuto, por IP.
    'limite_login' => (int) env('MOVY_LIMITE_LOGIN', 10),

    // Origem do frontend (CORS).
    'frontend_url' => env('MOVY_FRONTEND_URL', 'http://localhost:5173'),
];
