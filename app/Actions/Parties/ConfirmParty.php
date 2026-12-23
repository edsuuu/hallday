<?php

declare(strict_types=1);

namespace App\Actions\Parties;

use App\Actions\Contracts\GenerateContract;
use App\Actions\Tasks\GenerateTasksFromTemplates;
use App\Domain\Exceptions\InvalidTransition;
use App\Domain\Exceptions\PlanMismatch;
use App\Domain\PartyStatus;
use App\Models\Party;
use App\Models\PartyLog;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final readonly class ConfirmParty
{
    public function __construct(
        private GenerateContract $generateContract,
        private GenerateTasksFromTemplates $generateTasks,
    ) {}

    /**
     * Registra a assinatura e confirma a festa. Com $seen (sha256 do texto que a
     * tela mostrava), recusa se o contrato foi gerado de novo nesse meio tempo.
     *
     * @throws InvalidTransition
     * @throws PlanMismatch
     * @throws ValidationException
     */
    public function handle(Party $party, User $actor, DateTimeInterface $signedAt, ?string $note, ?string $seen = null): Party
    {
        Validator::make(
            ['signed_at' => $signedAt, 'note' => $note],
            ['signed_at' => ['before_or_equal:now'], 'note' => ['nullable', 'string', 'max:500']],
            attributes: ['signed_at' => 'data da assinatura', 'note' => 'observação'],
        )->validate();

        return DB::transaction(function () use ($party, $actor, $signedAt, $note, $seen): Party {
            $fresh = Party::with(['customer', 'space', 'items', 'installments', 'contract'])->findOrFail($party->id);

            if (! $fresh->status->canBecome(PartyStatus::Confirmed)) {
                throw InvalidTransition::between($fresh->status, PartyStatus::Confirmed);
            }

            $contract = $fresh->contract ?? throw new InvalidTransition('Gere o contrato antes de confirmar.');

            if (! is_null($contract->signed_at)) {
                throw new InvalidTransition('O contrato já está assinado.');
            }

            if ((! is_null($seen) && $seen !== hash('sha256', $contract->body)) || $this->generateContract->isOutdated($fresh, $contract)) {
                throw new PlanMismatch('Contrato desatualizado, gere de novo.');
            }

            $contract->update(['signed_at' => $signedAt, 'signed_note' => $note]);
            $fresh->update(['status' => PartyStatus::Confirmed, 'hold_until' => null]);
            $this->generateTasks->handle($fresh);

            PartyLog::record($fresh, $actor, 'confirmed', ['signed_at' => $signedAt->format('Y-m-d')]);

            return $fresh;
        });
    }
}
