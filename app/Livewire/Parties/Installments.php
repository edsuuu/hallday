<?php

declare(strict_types=1);

namespace App\Livewire\Parties;

use App\Actions\Installments\GeneratePlan;
use App\Actions\Installments\PayInstallment;
use App\Actions\Installments\UndoPayment;
use App\Actions\Installments\UpdateInstallment;
use App\Concerns\ParsesMoney;
use App\Concerns\RunsActions;
use App\Domain\Exceptions\InvalidTransition;
use App\Domain\Exceptions\PlanMismatch;
use App\Domain\Money;
use App\Domain\PartyStatus;
use App\Models\Installment;
use App\Models\Party;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

final class Installments extends Component
{
    use ParsesMoney;
    use RunsActions;

    #[Locked]
    public int $partyId;

    /** Parcela do diálogo aberto. */
    #[Locked]
    public ?int $selectedId = null;

    public string $downPayment = '';

    public string $count = '1';

    public string $firstDueDate = '';

    public string $paidOn = '';

    public string $method = '';

    public string $dueDate = '';

    public string $amount = '';

    public function mount(): void
    {
        $this->firstDueDate = Date::today()->format('Y-m-d');
    }

    /**
     * @throws ValidationException
     */
    public function generate(GeneratePlan $generatePlan): void
    {
        $this->validate(
            [
                'downPayment' => ['nullable', 'string'],
                'count' => ['required', 'integer', 'between:0,'.GeneratePlan::MAX_INSTALLMENTS],
                'firstDueDate' => ['required', 'date_format:Y-m-d'],
            ],
            attributes: ['downPayment' => 'sinal', 'count' => 'número de parcelas', 'firstDueDate' => 'primeiro vencimento'],
        );

        $downPayment = mb_trim($this->downPayment) === '' ? 0 : $this->cents($this->downPayment, 'downPayment');

        /** @var User $user */
        $user = Auth::user();

        $generated = $this->runAction(function () use ($generatePlan, $user, $downPayment): void {
            try {
                $generatePlan->handle($this->party(), $user, $downPayment, (int) $this->count, Date::parse($this->firstDueDate));
            } catch (PlanMismatch $planMismatch) {
                throw ValidationException::withMessages(['plan' => $planMismatch->getMessage()]);
            }
        });

        $this->finish($generated, 'Plano de parcelas gerado.');
    }

    public function openPayment(int $installmentId): void
    {
        $this->resetValidation();
        $this->selectedId = $installmentId;
        $this->paidOn = Date::today()->format('Y-m-d');
        $this->method = '';
    }

    /**
     * @throws ValidationException
     */
    public function pay(PayInstallment $payInstallment): void
    {
        $this->validate(
            ['paidOn' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'method' => ['required', 'string']],
            attributes: ['paidOn' => 'data do pagamento', 'method' => 'forma de pagamento'],
        );

        /** @var User $user */
        $user = Auth::user();

        $paid = $this->runAction(function () use ($payInstallment, $user): void {
            $payInstallment->handle($this->selected(), $user, Date::parse($this->paidOn), $this->method);
        });

        $this->finish($paid, 'Pagamento registrado.');
    }

    public function openEdit(int $installmentId): void
    {
        $installment = $this->party()->installments()->find($installmentId);

        $this->resetValidation();
        $this->selectedId = $installmentId;
        $this->dueDate = $installment?->due_date->format('Y-m-d') ?? '';
        $this->amount = is_null($installment) ? '' : $this->moneyInput($installment->amount_cents);
    }

    /**
     * @throws ValidationException
     */
    public function saveEdit(UpdateInstallment $updateInstallment): void
    {
        $this->validate(
            ['dueDate' => ['required', 'date_format:Y-m-d'], 'amount' => ['required', 'string']],
            attributes: ['dueDate' => 'vencimento', 'amount' => 'valor'],
        );

        $amount = $this->cents($this->amount, 'amount');

        /** @var User $user */
        $user = Auth::user();

        $saved = $this->runAction(function () use ($updateInstallment, $user, $amount): void {
            try {
                $updateInstallment->handle($this->selected(), $user, Date::parse($this->dueDate), $amount);
            } catch (ValidationException $validationException) {
                throw ValidationException::withMessages(['amount' => $validationException->getMessage()]);
            }
        });

        $this->finish($saved, 'Parcela salva.');
    }

    public function openUndo(int $installmentId): void
    {
        $this->selectedId = $installmentId;
    }

    public function undo(UndoPayment $undoPayment): void
    {
        /** @var User $user */
        $user = Auth::user();

        $undone = $this->runAction(function () use ($undoPayment, $user): void {
            $undoPayment->handle($this->selected(), $user);
        });

        $this->finish($undone, 'Pagamento desfeito.');
    }

    #[On('party-updated')]
    public function render(): View
    {
        $party = $this->party();
        $editable = $party->status->isEditable();
        $canUndo = Gate::allows('undo-payment');
        $total = $party->totalCents();
        $planned = 0;
        $paid = 0;
        $openCount = 0;
        $rows = [];

        foreach ($party->installments as $installment) {
            $isPaid = ! is_null($installment->paid_at);
            $isOpen = ! $isPaid && is_null($installment->cancelled_at);

            if (is_null($installment->cancelled_at)) {
                $planned += $installment->amount_cents;
            }

            if ($isPaid) {
                $paid += $installment->amount_cents;
            }

            if ($isOpen) {
                $openCount++;
            }

            [$state, $stateLabel] = match (true) {
                $isPaid => ['paid', 'Paga'],
                ! $isOpen => ['cancelled', 'Cancelada'],
                $installment->isOverdue() => ['overdue', 'Atrasada'],
                default => ['open', 'Em aberto'],
            };

            $rows[] = [
                'id' => $installment->id,
                'number' => $installment->number,
                'dueDate' => $installment->due_date->format('d/m/Y'),
                'amount' => Money::format($installment->amount_cents),
                'state' => $state,
                'stateLabel' => $stateLabel,
                'payment' => $this->payment($installment),
                'canPay' => $isOpen,
                'canEdit' => $isOpen && $editable,
                'canUndo' => $isPaid && $canUndo,
            ];
        }

        $mismatch = $rows !== [] && $planned !== $total && $party->status !== PartyStatus::Cancelled;

        return view('livewire.parties.installments', [
            'rows' => $rows,
            'editable' => $editable,
            'canUndo' => $canUndo,
            'statusLabel' => $party->status->label(),
            'total' => Money::format($total),
            'paid' => Money::format($paid),
            'toSplit' => Money::format($total - $paid),
            'openCount' => $openCount,
            'warning' => $mismatch ? sprintf('As parcelas somam %s e o total é %s.', Money::format($planned), Money::format($total)) : null,
            'methods' => PayInstallment::METHODS,
            'today' => Date::today()->format('Y-m-d'),
            'maxInstallments' => GeneratePlan::MAX_INSTALLMENTS,
        ]);
    }

    private function party(): Party
    {
        return Party::with(['items', 'installments.payer'])->findOrFail($this->partyId);
    }

    /**
     * Só parcela desta festa: o id vem do navegador.
     *
     * @throws InvalidTransition
     */
    private function selected(): Installment
    {
        return $this->party()->installments()->find($this->selectedId)
            ?? throw new InvalidTransition('Esta parcela não existe mais: confira o plano.');
    }

    private function payment(Installment $installment): string
    {
        if (is_null($installment->paid_at)) {
            return '';
        }

        return sprintf(
            'Paga em %s, %s, por %s',
            $installment->paid_at->format('d/m/Y'),
            PayInstallment::METHODS[$installment->payment_method] ?? $installment->payment_method,
            $installment->payer->name ?? 'Sistema',
        );
    }

    private function finish(bool $succeeded, string $message): void
    {
        $this->dispatch('close-dialogs');

        // A ficha em volta mostra total e situação; recarrega mesmo na recusa, que vem de outra aba.
        $this->js('$wire.$parent?.$refresh()');

        if (! $succeeded) {
            return;
        }

        $this->dispatch('party-updated');
        $this->dispatch('toast', variant: 'success', text: $message);
    }
}
