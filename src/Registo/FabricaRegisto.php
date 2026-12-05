<?php
declare(strict_types=1);

namespace PercursoNfc\Registo;

// Interface da Abstract Factory — cada tecnologia (NFC, QR, ...)
// implementa isto para criar o par codificador + validador.
interface FabricaRegisto
{
    public function tecnologia(): string;

    public function criarCodificador(): CodificadorPonto;

    public function criarValidador(): ValidadorLeitura;
}
