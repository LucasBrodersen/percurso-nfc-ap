<?php
declare(strict_types=1);

namespace PercursoNfc\Registo;

// HMAC para assinar os tokens QR
final class TokenQr
{
    public static function assinar(string $segredo, string $activityId, string $pontoId, int $exp): string
    {
        return substr(hash_hmac('sha256', "qr|{$activityId}|{$pontoId}|{$exp}", $segredo), 0, 24);
    }
}
