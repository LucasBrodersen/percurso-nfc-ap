<?php
declare(strict_types=1);

namespace PercursoNfc;

// Guarda tudo em ficheiros JSON na pasta data/.
// Por agora: instâncias, params por aluno, leituras e inícios.
// Os analytics ainda vêm do exemplo.json (TODO: calcular a partir das leituras).
class Repositorio
{
    private string $ficheiroInstancias;
    private string $ficheiroParams;
    private string $ficheiroLeituras;
    private string $ficheiroInicios;

    public function __construct(private string $pastaDados)
    {
        $this->ficheiroInstancias = $pastaDados . '/instancias.json';
        $this->ficheiroParams = $pastaDados . '/params.json';
        $this->ficheiroLeituras = $pastaDados . '/leituras.json';
        $this->ficheiroInicios = $pastaDados . '/inicios.json';
    }

    // Regista uma nova instância (ou devolve a existente se já existir)
    public function registarInstancia(string $activityId): array
    {
        $instancias = $this->lerJson($this->ficheiroInstancias, []);

        if (!isset($instancias[$activityId])) {
            $instancias[$activityId] = [
                'activityID' => $activityId,
                'criadaEm' => date(DATE_ATOM),
            ];
            $this->escreverJson($this->ficheiroInstancias, $instancias);
        }

        return $instancias[$activityId];
    }

    // Guarda os json_params quando um aluno entra (Provide activity)
    public function guardarParams(string $activityId, string $stdId, array $params): void
    {
        $todos = $this->lerJson($this->ficheiroParams, []);
        $todos[$activityId][$stdId] = $params;
        $this->escreverJson($this->ficheiroParams, $todos);
    }

    // Devolve os params desta instância (do aluno se vier stdId, senão os mais recentes)
    public function lerParams(string $activityId, ?string $stdId = null): ?array
    {
        $porAluno = $this->lerJson($this->ficheiroParams, [])[$activityId] ?? [];
        if ($stdId !== null && isset($porAluno[$stdId])) {
            return $porAluno[$stdId];
        }
        return $porAluno ? end($porAluno) : null;
    }

    // Grava cada leitura (válida ou não) — vamos precisar disto para os analytics
    public function registarLeitura(string $activityId, string $pontoId, string $tecnologia, bool $valida, ?string $stdId = null): void
    {
        $leituras = $this->lerJson($this->ficheiroLeituras, []);
        $leituras[] = [
            'activityID' => $activityId,
            'ponto' => $pontoId,
            'tecnologia' => $tecnologia,
            'valida' => $valida,
            'stdId' => $stdId,
            'em' => date(DATE_ATOM),
        ];
        $this->escreverJson($this->ficheiroLeituras, $leituras);
    }

    // Regista a hora de início do aluno numa atividade
    public function registarInicio(string $activityId, string $stdId): void
    {
        $inicios = $this->lerJson($this->ficheiroInicios, []);
        if (!isset($inicios[$activityId][$stdId])) {
            $inicios[$activityId][$stdId] = date(DATE_ATOM);
            $this->escreverJson($this->ficheiroInicios, $inicios);
        }
    }

    // Quando é que este aluno começou? null se não houver registo
    public function inicioDoAluno(string $activityId, string $stdId): ?string
    {
        return $this->lerJson($this->ficheiroInicios, [])[$activityId][$stdId] ?? null;
    }

    // Pontos já validados por este aluno, sem repetições, pela ordem da primeira leitura
    public function leiturasValidasDoAluno(string $activityId, string $stdId): array
    {
        $todas = $this->lerJson($this->ficheiroLeituras, []);
        $pontos = [];
        foreach ($todas as $l) {
            if (($l['activityID'] ?? '') === $activityId
                && ($l['stdId'] ?? '') === $stdId
                && !empty($l['valida'])
            ) {
                $pontos[] = $l['ponto'];
            }
        }
        return array_values(array_unique($pontos));
    }

    // Carrega os dados de exemplo (3 alunos fictícios)
    public function exemplo(): array
    {
        return $this->lerJson($this->pastaDados . '/exemplo.json', []);
    }

    private function escreverJson(string $ficheiro, array $dados): void
    {
        // @ para não rebentar se a pasta não tiver permissões de escrita
        @file_put_contents(
            $ficheiro,
            json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );
    }

    private function lerJson(string $ficheiro, array $omissao): array
    {
        if (!is_file($ficheiro)) {
            return $omissao;
        }
        $dados = json_decode((string) file_get_contents($ficheiro), true);
        return is_array($dados) ? $dados : $omissao;
    }
}
