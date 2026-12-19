<?php
declare(strict_types=1);

namespace PercursoNfc\Validacao;

use PercursoNfc\Registo\ValidadorLeitura;

// Base do Decorator — delega ao validador de dentro
abstract class ValidadorDecorator implements ValidadorLeitura
{
    public function __construct(protected ValidadorLeitura $interior)
    {
    }

    public function validar(string $activityId, string $pontoId, array $query): array
    {
        return $this->interior->validar($activityId, $pontoId, $query);
    }
}
