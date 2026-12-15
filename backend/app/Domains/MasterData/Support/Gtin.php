<?php

namespace App\Domains\MasterData\Support;

/** GTIN/EAN: confere o dígito verificador (GS1). "SEM GTIN" é aceito, como na NF-e. */
final class Gtin
{
    public static function valido(string $c): bool
    {
        if (strtoupper($c) === 'SEM GTIN') {
            return true;
        }
        if (! preg_match('/^(\d{8}|\d{12,14})$/', $c)) {
            return false;
        }
        $soma = 0;
        foreach (array_reverse(str_split(substr($c, 0, -1))) as $i => $n) {
            $soma += (int) $n * ($i % 2 === 0 ? 3 : 1);
        }

        return (string) ((10 - $soma % 10) % 10) === substr($c, -1);
    }
}
