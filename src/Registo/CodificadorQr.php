<?php
declare(strict_types=1);

namespace PercursoNfc\Registo;

// QR — como qualquer pessoa pode tirar foto ao QR e partilhar,
// o URL leva um token assinado com data de expiração
final class CodificadorQr implements CodificadorPonto
{
    public function __construct(
        private string $urlBase,
        private string $segredo,
        private int $validadeHoras
    ) {
    }

    public function conteudoDoPonto(string $activityId, string $pontoId): string
    {
        $exp = time() + $this->validadeHoras * 3600;
        $tk = TokenQr::assinar($this->segredo, $activityId, $pontoId, $exp);
        return $this->urlBase . '/t/' . rawurlencode($activityId) . '/' . rawurlencode($pontoId)
            . '?exp=' . $exp . '&tk=' . $tk;
    }

    public function suporte(): string
    {
        return "Código QR impresso (token válido {$this->validadeHoras} h)";
    }
}
