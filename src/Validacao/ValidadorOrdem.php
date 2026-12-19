<?php
declare(strict_types=1);

namespace PercursoNfc\Validacao;

use PercursoNfc\Registo\ValidadorLeitura;
use PercursoNfc\Repositorio;

// Recusa se o ponto não for o próximo na sequência
final class ValidadorOrdem extends ValidadorDecorator
{
    private array $pontos;  // id => nome
    private array $ids;     // lista ordenada de ids

    public function __construct(
        ValidadorLeitura $interior,
        private Repositorio $repo,
        array $pontos,
        private ?string $stdId
    ) {
        parent::__construct($interior);
        $this->pontos = [];
        foreach ($pontos as $p) {
            $this->pontos[(string) $p['id']] = (string) ($p['nome'] ?? '');
        }
        $this->ids = array_keys($this->pontos);
    }

    public function validar(string $activityId, string $pontoId, array $query): array
    {
        if ($this->stdId === null) {
            return parent::validar($activityId, $pontoId, $query);
        }

        $jaVisitados = $this->repo->leiturasValidasDoAluno($activityId, $this->stdId);

        if (in_array($pontoId, $jaVisitados, true)) {
            return parent::validar($activityId, $pontoId, $query);
        }

        $idx = count($jaVisitados);
        if ($idx >= count($this->ids)) {
            return parent::validar($activityId, $pontoId, $query);
        }

        $esperado = $this->ids[$idx];
        if ($pontoId !== $esperado) {
            $nome = $this->pontos[$esperado] ?? '';
            $desc = $nome !== '' ? "{$esperado} – {$nome}" : $esperado;
            return ['valida' => false, 'motivo' => "Este ponto ainda não: o próximo é {$desc}."];
        }

        return parent::validar($activityId, $pontoId, $query);
    }
}
