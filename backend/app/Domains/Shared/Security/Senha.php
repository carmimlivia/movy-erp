<?php

namespace App\Domains\Shared\Security;

use Illuminate\Support\Facades\Hash;

/** Senhas: Argon2id (config/hashing.php, parâmetros da OWASP) e política mínima. */
final class Senha
{
    private static ?string $hashFicticio = null;

    public static function hash(string $senha): string
    {
        return Hash::driver('argon2id')->make($senha);
    }

    public static function confere(string $senha, ?string $hash): bool
    {
        if (! $hash) {
            return false;
        }
        try {
            return Hash::driver('argon2id')->check($senha, $hash);
        } catch (\Throwable) {
            return false;
        }
    }

    /** Gasta o mesmo tempo de uma conferência real quando o usuário não existe. */
    public static function conferenciaFicticia(string $senha): void
    {
        self::$hashFicticio ??= self::hash(Token::novo()['token']);
        self::confere($senha, self::$hashFicticio);
    }

    /** Devolve a mensagem de erro, ou null se a senha atende à política. */
    public static function fraca(string $senha, int $minimo): ?string
    {
        if (mb_strlen($senha) < $minimo) {
            return "A senha precisa ter pelo menos {$minimo} caracteres.";
        }
        if (! preg_match('/[A-Z]/', $senha) || ! preg_match('/[a-z]/', $senha) || ! preg_match('/\d/', $senha) || ! preg_match('/[^A-Za-z0-9]/', $senha)) {
            return 'A senha precisa ter letra maiúscula, minúscula, número e símbolo.';
        }

        return null;
    }
}
