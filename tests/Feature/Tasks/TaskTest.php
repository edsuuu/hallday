<?php

declare(strict_types=1);

use App\Actions\Contracts\GenerateContract;
use App\Actions\Installments\GeneratePlan;
use App\Actions\Parties\ConfirmParty;
use App\Actions\Parties\HoldParty;
use App\Domain\PartyStatus;
use App\Livewire\Parties\Tasks;
use App\Livewire\Settings\TaskTemplates;
use App\Livewire\Tasks\Index;
use App\Models\Party;
use App\Models\PartyItem;
use App\Models\Task;
use App\Models\TaskTemplate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-22 10:00'));
    $this->user = User::factory()->create(['name' => 'Ana Souza']);
    $this->actingAs($this->user);
});

test('ao confirmar, a festa recebe as tarefas do modelo com prazo nunca antes de hoje', function (): void {
    TaskTemplate::factory()->create(['title' => 'Fechar cardápio', 'days_before' => 30]);
    TaskTemplate::factory()->create(['title' => 'Conferir som', 'days_before' => 1]);
    TaskTemplate::factory()->create(['title' => 'No dia', 'days_before' => 0]);
    TaskTemplate::factory()->create(['title' => 'Desativada', 'active' => false]);

    $party = Party::factory()->create(['starts_at' => '2027-01-05 18:00', 'ends_at' => '2027-01-05 23:00']);
    PartyItem::factory()->for($party)->create(['unit_price_cents' => 100000, 'per_guest' => false]);
    resolve(HoldParty::class)->handle($party, $this->user, null);
    resolve(GeneratePlan::class)->handle($party, $this->user, 0, 1, CarbonImmutable::today());
    resolve(GenerateContract::class)->handle($party->refresh(), $this->user);

    expect(Task::query()->count())->toBe(0);

    resolve(ConfirmParty::class)->handle($party, $this->user, CarbonImmutable::today(), null);

    $tasks = Task::query()->where('party_id', $party->id)->orderBy('id')->get()
        ->mapWithKeys(fn (Task $task): array => [$task->title => $task->due_date->format('Y-m-d')])
        ->all();

    expect($tasks)->toBe(['Fechar cardápio' => '2026-12-22', 'Conferir som' => '2027-01-04', 'No dia' => '2027-01-05']);
});

test('na ficha dá para adicionar, atribuir, concluir e reabrir', function (): void {
    $party = Party::factory()->create();
    $bia = User::factory()->create(['name' => 'Bia Lima']);

    $screen = Livewire::test(Tasks::class, ['partyId' => $party->id]);

    $screen->assertSee('Nenhuma tarefa')
        ->set('title', 'Ligar para o fotógrafo')->set('dueDate', '2026-12-28')
        ->call('add')->assertHasNoErrors();
    $screen->assertSet('title', '')->assertSee('Ligar para o fotógrafo');

    $task = Task::query()->sole();
    expect($task->assignee_id)->toBeNull();

    $screen->call('assign', $task->id, (string) $bia->id);
    expect($task->fresh()?->assignee_id)->toBe($bia->id);

    $screen->call('complete', $task->id)->assertSee('Concluída em 22/12/2026 por Ana Souza');
    expect($task->fresh()?->done_by)->toBe($this->user->id);

    // Clique repetido de outra aba não troca quem concluiu.
    $this->actingAs($bia);
    $screen->call('complete', $task->id);
    expect($task->fresh()?->done_by)->toBe($this->user->id);

    $screen->call('reopen', $task->id);
    expect($task->fresh()?->done_at)->toBeNull()
        ->and($task->fresh()?->done_by)->toBeNull();

    $screen->call('assign', $task->id, '');
    expect($task->fresh()?->assignee_id)->toBeNull();
});

test('usuário desativado mantém a tarefa e não é oferecido como responsável', function (): void {
    $party = Party::factory()->create();
    $gone = User::factory()->create(['name' => 'Saiu Daqui', 'active' => false]);
    $kept = Task::factory()->for($party)->create(['assignee_id' => $gone->id]);
    $other = Task::factory()->for($party)->create();

    $screen = Livewire::test(Tasks::class, ['partyId' => $party->id])->assertSee('Saiu Daqui (desativado)');

    expect($screen->viewData('assignees'))->not->toHaveKey($gone->id);

    $screen->call('assign', $other->id, (string) $gone->id)->assertDispatched('toast', variant: 'danger');
    $screen->set('title', 'Nova')->set('assigneeId', (string) $gone->id)->call('add')->assertHasErrors('assigneeId');
    $screen->assertSet('assigneeId', '');

    expect($other->fresh()?->assignee_id)->toBeNull()
        ->and($kept->fresh()?->assignee_id)->toBe($gone->id)
        ->and(Task::query()->count())->toBe(2);
});

test('troca de responsável recusada recria o select, para a tela não mostrar quem não foi gravado', function (): void {
    $party = Party::factory()->create();
    $gone = User::factory()->create(['active' => false]);
    $task = Task::factory()->for($party)->create(['assignee_id' => $this->user->id]);
    $screen = Livewire::test(Tasks::class, ['partyId' => $party->id]);
    $selectKey = fn (): string => str($screen->html())->match('/wire:key="(assignee-[^"]+)"/')->toString();

    $before = $selectKey();
    $screen->call('assign', $task->id, (string) $gone->id)->assertDispatched('toast', variant: 'danger');
    $refused = $selectKey();
    $screen->call('assign', $task->id, (string) $gone->id);

    expect($before)->not->toBe('')
        ->and($refused)->not->toBe($before)
        ->and($selectKey())->not->toBe($refused)
        ->and($task->fresh()?->assignee_id)->toBe($this->user->id);
});

test('tarefa inválida não grava', function (string $field, string $value): void {
    Livewire::test(Tasks::class, ['partyId' => Party::factory()->create()->id])
        ->set('title', 'Ligar')->set('dueDate', '2026-12-28')
        ->set($field, $value)
        ->call('add')->assertHasErrors($field);

    expect(Task::query()->count())->toBe(0);
})->with([['title', ''], ['dueDate', ''], ['dueDate', '2025-12-28'], ['assigneeId', '999']]);

test('tarefa de outra festa não muda pela ficha desta', function (): void {
    $foreign = Task::factory()->create();

    Livewire::test(Tasks::class, ['partyId' => Party::factory()->create()->id])
        ->call('complete', $foreign->id)->assertDispatched('toast', variant: 'danger');

    expect($foreign->fresh()?->done_at)->toBeNull();
});

test('festa cancelada mostra as tarefas e não deixa mexer', function (): void {
    $party = Party::factory()->create(['status' => PartyStatus::Cancelled]);
    $task = Task::factory()->for($party)->create(['title' => 'Comprar gelo']);

    $screen = Livewire::test(Tasks::class, ['partyId' => $party->id]);

    $screen->assertSee('Comprar gelo')->call('complete', $task->id)->assertDispatched('toast', variant: 'danger');
    $screen->set('title', 'Outra')->call('add')->assertDispatched('toast', variant: 'danger');

    expect($task->fresh()?->done_at)->toBeNull()
        ->and(Task::query()->count())->toBe(1);
});

test('a tela de tarefas separa atrasadas e próximos 7 dias', function (): void {
    $party = Party::factory()->create(['title' => 'Casamento']);
    $make = fn (string $title, string $due): Task => Task::factory()->for($party)->create(['title' => $title, 'due_date' => $due]);

    $late = $make('Atrasada', '2026-12-21');
    $today = $make('Para hoje', '2026-12-22');
    $edge = $make('No sétimo dia', '2026-12-29');
    $make('Depois', '2026-12-30');
    $make('Feita', '2026-12-21')->update(['done_at' => now(), 'done_by' => $this->user->id]);
    Task::factory()->for(Party::factory()->create(['status' => PartyStatus::Cancelled]))->create(['due_date' => '2026-12-21']);

    $screen = Livewire::test(Index::class);

    $screen->assertSee(route('parties.show', ['party' => $party->id, 'aba' => 'tasks']));

    /** @var list<array{id: int}> $overdue */
    $overdue = $screen->viewData('overdue');
    /** @var list<array{id: int}> $upcoming */
    $upcoming = $screen->viewData('upcoming');

    expect(array_column($overdue, 'id'))->toBe([$late->id])
        ->and(array_column($upcoming, 'id'))->toBe([$today->id, $edge->id]);
});

test('gerente mantém o modelo de tarefas, que se desativa sem apagar', function (): void {
    $this->actingAs(User::factory()->manager()->create());

    $screen = Livewire::test(TaskTemplates::class);

    $screen->assertSee('Nenhum modelo')
        ->set('title', 'Fechar cardápio')->set('daysBefore', '30')
        ->call('save')->assertHasNoErrors();
    $screen->assertSee('30 dias antes');

    $template = TaskTemplate::query()->sole();

    $screen->call('edit', $template->id)->set('daysBefore', '0')->call('save')
        ->assertSee('No dia da festa');
    // Repetido como viria de uma aba velha: não pode reativar.
    $screen->call('setActive', $template->id, false)->call('setActive', $template->id, false)->assertSee('Desativado');

    expect($template->fresh()?->active)->toBeFalse()
        ->and($template->fresh()?->days_before)->toBe(0)
        ->and(TaskTemplate::query()->count())->toBe(1);
});

test('modelo inválido não grava', function (string $field, string $value): void {
    $this->actingAs(User::factory()->manager()->create());

    Livewire::test(TaskTemplates::class)
        ->set('title', 'Fechar cardápio')->set('daysBefore', '30')
        ->set($field, $value)
        ->call('save')->assertHasErrors($field);

    expect(TaskTemplate::query()->count())->toBe(0);
})->with([['title', ''], ['daysBefore', '-1'], ['daysBefore', '366'], ['daysBefore', 'trinta']]);

test('atendente não mantém o modelo de tarefas', function (): void {
    Livewire::test(TaskTemplates::class)->assertForbidden();
});
