<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Texto puro com marcadores; o que entra no lugar deles já vem formatado.
 */
final class ContractRenderer
{
    public const array PLACEHOLDERS = [
        'empresa.nome', 'empresa.documento', 'empresa.endereco',
        'cliente.nome', 'cliente.documento', 'cliente.telefone', 'cliente.email',
        'festa.titulo', 'festa.data', 'festa.inicio', 'festa.fim', 'festa.convidados',
        'espaco.nome', 'itens', 'desconto', 'total', 'parcelas', 'hoje',
    ];

    /**
     * Uma passada só: valor com cara de marcador não é trocado de novo.
     *
     * @param  array<string, string>  $values
     */
    public static function render(string $template, array $values): string
    {
        $pairs = [];

        foreach ($values as $name => $value) {
            $pairs['{{'.$name.'}}'] = $value;
        }

        return strtr($template, $pairs);
    }

    /**
     * Pega também o marcador que ficou sem fechar, que sairia cru no contrato.
     *
     * @return list<string>
     */
    public static function unknownPlaceholders(string $template): array
    {
        preg_match_all('/\{\{[^{}\r\n]*(?:\}\})?/', $template, $matches);

        $known = array_map(fn (string $name): string => '{{'.$name.'}}', self::PLACEHOLDERS);

        return array_values(array_unique(array_diff($matches[0], $known)));
    }
}
