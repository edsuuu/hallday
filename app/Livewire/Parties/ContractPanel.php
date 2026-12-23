<?php

declare(strict_types=1);

namespace App\Livewire\Parties;

use App\Actions\Contracts\GenerateContract;
use App\Actions\Parties\ConfirmParty;
use App\Concerns\RunsActions;
use App\Domain\PartyStatus;
use App\Models\Party;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

final class ContractPanel extends Component
{
    use RunsActions;

    #[Locked]
    public int $partyId;

    /** Marca do texto que o diálogo de assinatura mostrou. */
    #[Locked]
    public string $seen = '';

    public string $signedOn = '';

    public string $note = '';

    public function generate(GenerateContract $generateContract): void
    {
        /** @var User $user */
        $user = Auth::user();

        $generated = $this->runAction(function () use ($generateContract, $user): void {
            $generateContract->handle($this->party(), $user);
        });

        $this->finish($generated, 'Contrato gerado.');
    }

    public function openSignature(): void
    {
        $contract = $this->party()->contract;

        $this->resetValidation();
        $this->seen = is_null($contract) ? '' : hash('sha256', $contract->body);
        $this->signedOn = Date::today()->format('Y-m-d');
        $this->note = '';
    }

    /**
     * @throws ValidationException
     */
    public function confirm(ConfirmParty $confirmParty): void
    {
        $this->validate(
            ['signedOn' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'note' => ['nullable', 'string', 'max:500']],
            attributes: ['signedOn' => 'data da assinatura', 'note' => 'observação'],
        );

        /** @var User $user */
        $user = Auth::user();

        $confirmed = $this->runAction(function () use ($confirmParty, $user): void {
            $confirmParty->handle($this->party(), $user, Date::parse($this->signedOn), mb_trim($this->note) ?: null, $this->seen);
        });

        $this->finish($confirmed, 'Festa confirmada.');
    }

    #[On('party-updated')]
    public function render(GenerateContract $generateContract): View
    {
        $party = $this->party();
        $contract = $party->contract;
        $signed = ! is_null($contract?->signed_at);
        $held = $party->status === PartyStatus::Held;

        return view('livewire.parties.contract-panel', [
            'body' => $contract?->body,
            'generated' => is_null($contract) ? '' : sprintf('Gerado em %s por %s', $contract->generated_at->format('d/m/Y H:i'), $contract->generator->name ?? 'Sistema'),
            'signature' => $signed ? 'Assinado em '.$contract->signed_at->format('d/m/Y') : null,
            'signedNote' => $contract?->signed_note,
            'canGenerate' => $held && ! $signed,
            'canSign' => $held && ! $signed && ! is_null($contract),
            'outdated' => $held && ! is_null($contract) && ! $signed && $generateContract->isOutdated($party, $contract),
            'statusLabel' => $party->status->label(),
            'today' => Date::today()->format('Y-m-d'),
            'printUrl' => route('parties.print-contract', $party->id),
        ]);
    }

    private function party(): Party
    {
        return Party::with(['customer', 'space', 'items', 'installments', 'contract.generator'])->findOrFail($this->partyId);
    }

    private function finish(bool $succeeded, string $message): void
    {
        $this->dispatch('close-dialogs');

        // A ficha em volta mostra a situação; recarrega mesmo na recusa, que vem de outra aba.
        $this->js('$wire.$parent?.$refresh()');

        if (! $succeeded) {
            return;
        }

        $this->dispatch('party-updated');
        $this->dispatch('toast', variant: 'success', text: $message);
    }
}
