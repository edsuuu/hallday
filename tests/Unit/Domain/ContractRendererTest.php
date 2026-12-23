<?php

declare(strict_types=1);

use App\Domain\ContractRenderer;

test('troca os marcadores pelos valores', function (): void {
    expect(ContractRenderer::render('{{cliente.nome}} paga {{total}} em {{total}}.', ['cliente.nome' => 'Ana', 'total' => 'R$ 10,00']))
        ->toBe('Ana paga R$ 10,00 em R$ 10,00.');
});

test('valor com cara de marcador não é trocado de novo', function (): void {
    expect(ContractRenderer::render('{{cliente.nome}}: {{total}}', ['cliente.nome' => '{{total}}', 'total' => 'R$ 1,00']))
        ->toBe('{{total}}: R$ 1,00');
});

test('HTML no modelo fica como texto', function (): void {
    expect(ContractRenderer::render('<script>{{total}}</script>', ['total' => '1']))->toBe('<script>1</script>');
});

test('aceita todos os marcadores conhecidos', function (): void {
    $template = implode(' ', array_map(fn (string $name): string => '{{'.$name.'}}', ContractRenderer::PLACEHOLDERS));

    expect(ContractRenderer::unknownPlaceholders($template))->toBe([]);
});

test('aponta marcador desconhecido, com espaço ou sem fechar, uma vez cada', function (): void {
    expect(ContractRenderer::unknownPlaceholders('{{valor}} {{ total }} {{total} {{valor}} {{total}}'))
        ->toBe(['{{valor}}', '{{ total }}', '{{total']);
});
