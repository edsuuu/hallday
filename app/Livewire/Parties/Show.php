<?php

declare(strict_types=1);

namespace App\Livewire\Parties;

use App\Actions\Parties\CancelParty;
use App\Actions\Parties\CompleteParty;
use App\Actions\Parties\HoldParty;
use App\Actions\Parties\ReleaseHold;
use App\Actions\Parties\RescheduleParty;
use App\Concerns\RunsActions;
use App\Domain\Exceptions\InvalidPeriod;
use App\Domain\Exceptions\SpaceUnavailable;
use App\Domain\Money;
use App\Domain\PartyStatus;
use App\Models\Party;
use App\Models\Space;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

final class Show extends Component
{
    use RunsActions;

    private const array TABS = [
        'items' => 'Itens',
        'contract' => 'Contrato',
        'installments' => 'Parcelas',
        'tasks' => 'Tarefas',
        'history' => 'Histórico',
    ];

    #[Locked]
    public int $partyId;

    #[Url(as: 'aba')]
    public string $tab = 'items';

    public string $holdUntil = '';

    public string $spaceId = '';

    public string $startsOn = '';

    public string $startsAt = '';

    public string $endsOn = '';

    public string $endsAt = '';

    public string $cancelReason = '';

    public function mount(): void
    {
        $this->fillRescheduleForm();

        $this->holdUntil = Date::today()->addDays(7)->format('Y-m-d');
    }

    public function openTab(string $tab): void
    {
        $this->tab = $tab;
    }

    /**
     * @throws ValidationException
     */
    public function hold(HoldParty $holdParty): void
    {
        $this->validate(
            ['holdUntil' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today']],
            attributes: ['holdUntil' => 'validade da pré-reserva'],
        );

        /** @var User $user */
        $user = Auth::user();

        $held = $this->runAction(function () use ($holdParty, $user): void {
            $holdParty->handle($this->party(), $user, $this->holdUntil === '' ? null : Date::parse($this->holdUntil));
        });

        $this->finish($held, 'Data reservada.');
    }

    public function release(ReleaseHold $releaseHold): void
    {
        /** @var User $user */
        $user = Auth::user();

        $released = $this->runAction(function () use ($releaseHold, $user): void {
            $releaseHold->handle($this->party(), $user);
        });

        $this->finish($released, 'Pré-reserva liberada.');
    }

    /**
     * Chamado também ao abrir o diálogo: aba velha mostra o que está gravado.
     */
    public function fillRescheduleForm(): void
    {
        $party = $this->party();

        $this->resetValidation();
        $this->spaceId = (string) $party->space_id;
        $this->startsOn = $party->starts_at->format('Y-m-d');
        $this->startsAt = $party->starts_at->format('H:i');
        $this->endsOn = $party->ends_at->format('Y-m-d');
        $this->endsAt = $party->ends_at->format('H:i');
    }

    /**
     * Horário inválido e espaço ocupado ficam dentro do diálogo, para a pessoa
     * ajustar sem digitar tudo de novo.
     *
     * @throws ValidationException
     */
    public function reschedule(RescheduleParty $rescheduleParty): void
    {
        $this->validate(
            [
                'spaceId' => ['required', 'integer'],
                'startsOn' => ['required', 'date_format:Y-m-d'],
                'startsAt' => ['required', 'date_format:H:i'],
                'endsOn' => ['required', 'date_format:Y-m-d'],
                'endsAt' => ['required', 'date_format:H:i'],
            ],
            attributes: [
                'spaceId' => 'espaço',
                'startsOn' => 'data de início',
                'startsAt' => 'hora de início',
                'endsOn' => 'data do fim',
                'endsAt' => 'hora do fim',
            ],
        );

        /** @var User $user */
        $user = Auth::user();

        $rescheduled = $this->runAction(function () use ($rescheduleParty, $user): void {
            try {
                $rescheduleParty->handle(
                    $this->party(),
                    $user,
                    (int) $this->spaceId,
                    Date::parse($this->startsOn.' '.$this->startsAt),
                    Date::parse($this->endsOn.' '.$this->endsAt),
                );
            } catch (InvalidPeriod|SpaceUnavailable $exception) {
                throw ValidationException::withMessages(['period' => $exception->getMessage()]);
            } catch (ValidationException $validationException) {
                throw ValidationException::withMessages(['spaceId' => $validationException->getMessage()]);
            }
        });

        $this->finish($rescheduled, 'Festa remarcada.');
    }

    /**
     * @throws ValidationException
     */
    public function cancel(CancelParty $cancelParty): void
    {
        $this->validate(
            ['cancelReason' => ['required', 'string', 'max:500']],
            attributes: ['cancelReason' => 'motivo'],
        );

        /** @var User $user */
        $user = Auth::user();

        $cancelled = $this->runAction(function () use ($cancelParty, $user): void {
            $cancelParty->handle($this->party(), $user, $this->cancelReason);
        });

        $this->finish($cancelled, 'Festa cancelada.');
    }

    public function complete(CompleteParty $completeParty): void
    {
        /** @var User $user */
        $user = Auth::user();

        $completed = $this->runAction(function () use ($completeParty, $user): void {
            $completeParty->handle($this->party(), $user);
        });

        $this->finish($completed, 'Festa marcada como realizada.');
    }

    #[On('party-updated')]
    public function render(): View
    {
        $party = $this->party();
        $period = sprintf('%s a %s', $party->starts_at->format('d/m/Y H:i'), $party->ends_at->format('d/m/Y H:i'));

        return view('livewire.parties.show', [
            'party' => $party,
            'period' => $period,
            'facts' => array_filter([
                'Período' => $period,
                'Espaço' => $party->space->name,
                'Convidados' => (string) $party->guests,
                'Total' => Money::format($party->totalCents()),
                'Pré-reserva até' => $party->hold_until?->format('d/m/Y'),
            ]),
            'canHold' => $party->status->canBecome(PartyStatus::Held),
            'canRelease' => $party->status->canBecome(PartyStatus::Quote),
            'canReschedule' => $party->status->isEditable(),
            'canCancel' => $party->status->canBecome(PartyStatus::Cancelled)
                && ($party->status !== PartyStatus::Confirmed || Gate::allows('cancel-confirmed')),
            'canComplete' => $party->status->canBecome(PartyStatus::Done) && ! $party->starts_at->isFuture(),
            'spaces' => Space::query()->where('active', true)->orWhere('id', $party->space_id)->orderBy('name')->pluck('name', 'id'),
            'tabs' => self::TABS,
            'currentTab' => array_key_exists($this->tab, self::TABS) ? $this->tab : 'items',
        ]);
    }

    private function party(): Party
    {
        return Party::with(['customer', 'space', 'items'])->findOrFail($this->partyId);
    }

    private function finish(bool $succeeded, string $message): void
    {
        $this->dispatch('close-dialogs');

        if (! $succeeded) {
            return;
        }

        $this->dispatch('party-updated');
        $this->dispatch('toast', variant: 'success', text: $message);
    }
}
