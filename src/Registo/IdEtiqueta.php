<?php
declare(strict_types=1);

namespace PercursoNfc\Registo;

// Hash curto que identifica a etiqueta NFC de um ponto
final class IdEtiqueta
{
    public static function para(string $segredo, string $activityId, string $pontoId): string
    {
        return substr(hash_hmac('sha256', "nfc|{$activityId}|{$pontoId}", $segredo), 0, 16);
    }
}
