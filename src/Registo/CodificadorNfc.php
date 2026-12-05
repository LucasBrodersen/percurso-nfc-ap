<?php
declare(strict_types=1);

namespace PercursoNfc\Registo;

// NFC — o URL na etiqueta leva um id fixo (hash do ponto)
// para depois o validador confirmar que bateu certo
final class CodificadorNfc implements CodificadorPonto
{
    public function __construct(private string $urlBase, private string $segredo)
    {
    }

    public function conteudoDoPonto(string $activityId, string $pontoId): string
    {
        $tag = IdEtiqueta::para($this->segredo, $activityId, $pontoId);
        return $this->urlBase . '/t/' . rawurlencode($activityId) . '/' . rawurlencode($pontoId)
            . '?tag=' . $tag;
    }

    public function suporte(): string
    {
        return 'Etiqueta NFC (registo NDEF URI, gravado uma vez)';
    }
}
