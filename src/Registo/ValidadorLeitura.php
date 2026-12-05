<?php
declare(strict_types=1);

namespace PercursoNfc\Registo;

// Valida a leitura que chega quando o aluno faz check-in
interface ValidadorLeitura
{
    // devolve ['valida' => bool, 'motivo' => string]
    public function validar(string $activityId, string $pontoId, array $query): array;
}
