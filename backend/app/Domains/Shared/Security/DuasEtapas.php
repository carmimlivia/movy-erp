<?php

namespace App\Domains\Shared\Security;

use Illuminate\Support\Facades\Crypt;
use PragmaRX\Google2FA\Google2FA;

/** Código de duas etapas (TOTP, compatível com Google Authenticator, Microsoft Authenticator etc.). */
final class DuasEtapas
{
    public static function novoSegredo(): string
    {
        return (new Google2FA)->generateSecretKey(32);
    }

    /** O segredo vai cifrado para o banco; a chave (APP_KEY) fica fora dele. */
    public static function cifrar(string $segredo): string
    {
        return Crypt::encryptString($segredo);
    }

    public static function confere(?string $segredoCifrado, string $codigo): bool
    {
        if (! $segredoCifrado || ! preg_match('/^\d{6}$/', $codigo)) {
            return false;
        }
        try {
            return (bool) (new Google2FA)->verifyKey(Crypt::decryptString($segredoCifrado), $codigo, 1);
        } catch (\Throwable) {
            return false;
        }
    }

    public static function uri(string $email, string $segredo): string
    {
        return (new Google2FA)->getQRCodeUrl('MOVY', $email, $segredo);
    }
}
