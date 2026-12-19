<?php
declare(strict_types=1);

namespace PercursoNfc\Validacao;

use PercursoNfc\Registo\ValidadorLeitura;
use PercursoNfc\Repositorio;

// Monta a cadeia de decorators à volta do validador base
final class MontadorValidador
{
    public static function montar(
        ValidadorLeitura $base,
        array $params,
        Repositorio $repo,
        ?string $stdId
    ): ValidadorLeitura {

        $validador = $base;

        $ordem = filter_var($params['ordem_sequencial'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if ($ordem) {
            $pontos = $params['pontos'] ?? [];
            if (is_string($pontos)) {
                $pontos = json_decode($pontos, true) ?: [];
            }
            $validador = new ValidadorOrdem($validador, $repo, $pontos, $stdId);
        }

        $limite = (int) ($params['tempo_limite_min'] ?? 0);
        if ($limite > 0) {
            $validador = new ValidadorTempoLimite($validador, $repo, $limite, $stdId);
        }

        return $validador;
    }
}
