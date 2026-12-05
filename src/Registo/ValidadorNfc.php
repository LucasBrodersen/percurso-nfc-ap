<?php
declare(strict_types=1);

namespace PercursoNfc\Registo;

// Confirma que o ?tag= do URL bate com o hash esperado deste ponto
final class ValidadorNfc implements ValidadorLeitura
{
    public function __construct(private string $segredo)
    {
    }

    public function validar(string $activityId, string $pontoId, array $query): array
    {
        $tag = (string) ($query['tag'] ?? '');
        if ($tag === '') {
            return ['valida' => false, 'motivo' => 'Leitura sem identificador de etiqueta.'];
        }
        if (!hash_equals(IdEtiqueta::para($this->segredo, $activityId, $pontoId), $tag)) {
            return ['valida' => false, 'motivo' => 'A etiqueta lida não pertence a este ponto.'];
        }
        return ['valida' => true, 'motivo' => 'Etiqueta NFC reconhecida.'];
    }
}
