<?php
declare(strict_types=1);

namespace PercursoNfc\Registo;

// Verifica assinatura + prazo do token QR
final class ValidadorQr implements ValidadorLeitura
{
    public function __construct(private string $segredo)
    {
    }

    public function validar(string $activityId, string $pontoId, array $query): array
    {
        $exp = (int) ($query['exp'] ?? 0);
        $tk = (string) ($query['tk'] ?? '');
        if ($exp === 0 || $tk === '') {
            return ['valida' => false, 'motivo' => 'Código QR incompleto.'];
        }
        if (!hash_equals(TokenQr::assinar($this->segredo, $activityId, $pontoId, $exp), $tk)) {
            return ['valida' => false, 'motivo' => 'Código QR adulterado ou de outro ponto.'];
        }
        if ($exp < time()) {
            return ['valida' => false, 'motivo' => 'Código QR expirado: peça ao professor um novo.'];
        }
        return ['valida' => true, 'motivo' => 'Código QR válido.'];
    }
}
