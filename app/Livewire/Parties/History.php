<?php

declare(strict_types=1);

namespace App\Livewire\Parties;

use App\Domain\Money;
use App\Models\PartyLog;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

final class History extends Component
{
    private const array LABELS = [
        'quote_created' => 'Criou o orçamento',
        'quote_updated' => 'Editou o orçamento',
        'held' => 'Reservou a data',
        'released' => 'Liberou a data',
        'rescheduled' => 'Remarcou',
        'cancelled' => 'Cancelou a festa',
        'completed' => 'Marcou como realizada',
        'contract_generated' => 'Gerou o contrato',
        'confirmed' => 'Registrou a assinatura e confirmou',
        'plan_generated' => 'Gerou o plano de parcelas',
        'installment_updated' => 'Editou uma parcela',
        'installment_paid' => 'Registrou um pagamento',
        'payment_undone' => 'Desfez um pagamento',
    ];

    #[Locked]
    public int $partyId;

    #[On('party-updated')]
    public function render(): View
    {
        $entries = [];

        foreach (PartyLog::with('user')->where('party_id', $this->partyId)->latest('id')->get() as $log) {
            $entries[] = [
                'id' => $log->id,
                'label' => self::LABELS[$log->action] ?? $log->action,
                'detail' => $this->detail($log),
                'user' => $log->user->name ?? 'Sistema',
                'at' => $log->created_at->format('d/m/Y H:i'),
            ];
        }

        return view('livewire.parties.history', ['entries' => $entries]);
    }

    private function detail(PartyLog $log): string
    {
        /** @var array{number?: int, amount_cents?: int, reason?: string, signed_at?: string, from?: array{space: string, starts_at: string, ends_at: string}, to?: array{space: string, starts_at: string, ends_at: string}} $details */
        $details = $log->details ?? [];

        if ($log->action === 'cancelled') {
            return 'Motivo: '.($details['reason'] ?? 'não informado');
        }

        if (isset($details['signed_at'])) {
            return 'Assinado em '.CarbonImmutable::parse($details['signed_at'])->format('d/m/Y');
        }

        if (isset($details['number'], $details['amount_cents'])) {
            return sprintf('Parcela %d, %s', $details['number'], Money::format($details['amount_cents']));
        }

        if ($log->action === 'rescheduled' && isset($details['from'], $details['to'])) {
            return sprintf('De %s para %s', $this->describe($details['from']), $this->describe($details['to']));
        }

        return '';
    }

    /**
     * @param  array{space: string, starts_at: string, ends_at: string}  $period
     */
    private function describe(array $period): string
    {
        return sprintf(
            '%s, %s a %s',
            $period['space'],
            CarbonImmutable::parse($period['starts_at'])->format('d/m/Y H:i'),
            CarbonImmutable::parse($period['ends_at'])->format('d/m/Y H:i'),
        );
    }
}
