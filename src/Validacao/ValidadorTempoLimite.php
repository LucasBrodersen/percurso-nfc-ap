<?php
declare(strict_types=1);

namespace PercursoNfc\Validacao;

use PercursoNfc\Registo\ValidadorLeitura;
use PercursoNfc\Repositorio;

// Recusa se o aluno ultrapassou o tempo limite
final class ValidadorTempoLimite extends ValidadorDecorator
{
    public function __construct(
        ValidadorLeitura $interior,
        private Repositorio $repo,
        private int $minutos,
        private ?string $stdId
    ) {
        parent::__construct($interior);
    }

    public function validar(string $activityId, string $pontoId, array $query): array
    {
        if ($this->stdId === null || $this->minutos <= 0) {
            return parent::validar($activityId, $pontoId, $query);
        }

        $inicio = $this->repo->inicioDoAluno($activityId, $this->stdId);
        if ($inicio === null) {
            return parent::validar($activityId, $pontoId, $query);
        }

        $passados = (time() - strtotime($inicio)) / 60;
        if ($passados > $this->minutos) {
            return ['valida' => false, 'motivo' => "Tempo esgotado — limite de {$this->minutos} min."];
        }

        return parent::validar($activityId, $pontoId, $query);
    }
}
