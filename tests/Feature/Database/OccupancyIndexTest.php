<?php

declare(strict_types=1);

use App\Models\Party;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

test('o banco recusa o mesmo espaço e slot, sem passar pela aplicação', function (): void {
    [$first, $second] = Party::factory()->count(2)->create();

    DB::insert('INSERT INTO occupancies (space_id, party_id, slot) VALUES (?, ?, 1)', [$first->space_id, $first->id]);

    expect(fn (): bool => DB::insert('INSERT INTO occupancies (space_id, party_id, slot) VALUES (?, ?, 1)', [$first->space_id, $second->id]))
        ->toThrow(UniqueConstraintViolationException::class);
});

test('o banco recusa apagar quem criou uma festa, o espaço e o cliente dela', function (string $table, string $column): void {
    $party = Party::factory()->create();

    expect(fn (): int => DB::table($table)->where('id', $party->getAttribute($column))->delete())->toThrow(QueryException::class);

    expect(User::query()->whereKey($party->created_by)->exists())->toBeTrue();
})->with([['users', 'created_by'], ['spaces', 'space_id'], ['customers', 'customer_id']]);
