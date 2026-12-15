<?php

namespace App\Domains\Shared\Security;

/** Token de sessão: 32 bytes aleatórios no cookie; no banco fica só o SHA-256. */
final class Token
{
    /** @return array{token: string, hash: string} hash em hexadecimal */
    public static function novo(): array
    {
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');

        return ['token' => $token, 'hash' => self::hash($token)];
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
