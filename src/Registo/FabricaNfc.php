<?php
declare(strict_types=1);

namespace PercursoNfc\Registo;

// Fábrica concreta para NFC
final class FabricaNfc implements FabricaRegisto
{
    public function __construct(private string $urlBase, private string $segredo)
    {
    }

    public function tecnologia(): string
    {
        return 'nfc';
    }

    public function criarCodificador(): CodificadorPonto
    {
        return new CodificadorNfc($this->urlBase, $this->segredo);
    }

    public function criarValidador(): ValidadorLeitura
    {
        return new ValidadorNfc($this->segredo);
    }
}
