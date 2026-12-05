<?php
declare(strict_types=1);

namespace PercursoNfc\Registo;

// Fábrica concreta para QR — igual à de NFC mas os tokens expiram
final class FabricaQr implements FabricaRegisto
{
    public function __construct(
        private string $urlBase,
        private string $segredo,
        private int $validadeHoras = 24  // 24h chega para uma aula
    ) {
    }

    public function tecnologia(): string
    {
        return 'qr';
    }

    public function criarCodificador(): CodificadorPonto
    {
        return new CodificadorQr($this->urlBase, $this->segredo, $this->validadeHoras);
    }

    public function criarValidador(): ValidadorLeitura
    {
        return new ValidadorQr($this->segredo);
    }
}
