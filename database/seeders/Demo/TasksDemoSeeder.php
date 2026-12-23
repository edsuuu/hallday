<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Domain\PartyStatus;
use App\Models\Party;
use App\Models\TaskTemplate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

final class TasksDemoSeeder extends Seeder
{
    /**
     * O modelo vale para as próximas confirmações; a primeira pré-reserva ganha
     * uma tarefa atrasada e outra por vir, para as telas não abrirem vazias.
     */
    public function run(): void
    {
        foreach (['Fechar o cardápio' => 30, 'Confirmar a decoração' => 15, 'Conferir o pagamento final' => 7, 'Testar som e iluminação' => 1] as $title => $daysBefore) {
            TaskTemplate::query()->create(['title' => $title, 'days_before' => $daysBefore]);
        }

        $attendant = User::query()->where('email', 'atendente@hallday.test')->firstOrFail();
        $party = Party::query()->where('status', PartyStatus::Held)->orderBy('id')->firstOrFail();
        $today = CarbonImmutable::today();

        $party->tasks()->create(['title' => 'Ligar para o fotógrafo', 'due_date' => $today->subDay(), 'assignee_id' => $attendant->id]);
        $party->tasks()->create(['title' => 'Pedir a lista de convidados', 'due_date' => $today->addDays(3)]);
    }
}
