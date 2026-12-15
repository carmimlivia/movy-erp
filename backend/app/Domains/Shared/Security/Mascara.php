<?php

namespace App\Domains\Shared\Security;

/** Máscara de dados pessoais para perfis sem permissão (LGPD, princípio da necessidade). */
final class Mascara
{
    public static function aplicar(?string $v): ?string
    {
        if ($v === null || $v === '') {
            return $v;
        }
        if (str_contains($v, '@')) {
            [$a, $d] = explode('@', $v, 2);

            return mb_substr($a, 0, 1).'***@'.$d;
        }

        return preg_replace('/\d(?=[\d.\-\/() ]{4})/', '*', $v);
    }
}
