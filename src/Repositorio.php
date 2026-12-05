<?php
declare(strict_types=1);

namespace PercursoNfc;

// Guarda tudo em ficheiros JSON na pasta data/.
// Por agora: instâncias, params por aluno e leituras nos pontos.
// Os analytics ainda vêm do exemplo.json (TODO: calcular a partir das leituras).
class Repositorio
{
    private string $ficheiroInstancias;
    private string $ficheiroParams;
    private string $ficheiroLeituras;

    public function __construct(private string $pastaDados)
    {
        $this->ficheiroInstancias = $pastaDados . '/instancias.json';
        $this->ficheiroParams = $pastaDados . '/params.json';
        $this->ficheiroLeituras = $pastaDados . '/leituras.json';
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

    // Devolve os params mais recentes desta instância (são iguais para todos os alunos)
    public function lerParams(string $activityId): ?array
    {
        $porAluno = $this->lerJson($this->ficheiroParams, [])[$activityId] ?? [];
        return $porAluno ? end($porAluno) : null;
    }

    // Grava cada leitura (válida ou não) — vamos precisar disto para os analytics
    public function registarLeitura(string $activityId, string $pontoId, string $tecnologia, bool $valida): void
    {
        $leituras = $this->lerJson($this->ficheiroLeituras, []);
        $leituras[] = [
            'activityID' => $activityId,
            'ponto' => $pontoId,
            'tecnologia' => $tecnologia,
            'valida' => $valida,
            'em' => date(DATE_ATOM),
        ];
        $this->escreverJson($this->ficheiroLeituras, $leituras);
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
