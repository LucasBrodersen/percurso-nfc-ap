<?php
declare(strict_types=1);

namespace PercursoNfc\Registo;

// Gera o conteúdo (URL) que fica gravado na etiqueta ou impresso no QR
interface CodificadorPonto
{
    public function conteudoDoPonto(string $activityId, string $pontoId): string;

    // texto tipo "Etiqueta NFC" ou "Código QR" para mostrar na página
    public function suporte(): string;
}
