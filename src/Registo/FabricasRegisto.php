<?php
declare(strict_types=1);

namespace PercursoNfc\Registo;

// Ponto central que decide qual fábrica usar.
// É o único sítio que faz "new FabricaNfc" ou "new FabricaQr".
final class FabricasRegisto
{
    public const TECNOLOGIAS = ['nfc', 'qr'];

    public static function para(array $params, string $urlBase): FabricaRegisto
    {
        $segredo = getenv('AP_SEGREDO') ?: 'percurso-nfc-dev';
        $tecnologia = strtolower(trim((string) ($params['tecnologia'] ?? 'nfc')));

        return match ($tecnologia) {
            'qr' => new FabricaQr($urlBase, $segredo),
            default => new FabricaNfc($urlBase, $segredo),
        };
    }
}
