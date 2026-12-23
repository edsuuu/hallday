<?php

declare(strict_types=1);

use App\Domain\PartyStatus;

test('só passa para os estados do fluxo', function (): void {
    $allowed = [
        'quote' => ['held', 'cancelled'],
        'held' => ['quote', 'confirmed', 'cancelled'],
        'confirmed' => ['done', 'cancelled'],
        'done' => [],
        'cancelled' => [],
    ];

    foreach (PartyStatus::cases() as $current) {
        foreach (PartyStatus::cases() as $next) {
            expect($current->canBecome($next))->toBe(in_array($next->value, $allowed[$current->value], true));
        }
    }
});

test('ocupa o espaço da pré-reserva em diante', function (): void {
    expect(array_values(array_filter(PartyStatus::cases(), fn (PartyStatus $status): bool => $status->occupiesSpace())))
        ->toBe([PartyStatus::Held, PartyStatus::Confirmed, PartyStatus::Done]);
});

test('itens e valores só mudam em orçamento e pré-reserva', function (): void {
    expect(array_values(array_filter(PartyStatus::cases(), fn (PartyStatus $status): bool => $status->isEditable())))
        ->toBe([PartyStatus::Quote, PartyStatus::Held]);
});
