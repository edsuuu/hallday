<?php

declare(strict_types=1);

namespace App\Actions\Contracts;

use App\Domain\ContractRenderer;
use App\Domain\Exceptions\InvalidTransition;
use App\Domain\Exceptions\PlanMismatch;
use App\Domain\Money;
use App\Domain\PartyStatus;
use App\Models\Contract;
use App\Models\Party;
use App\Models\PartyLog;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class GenerateContract
{
    /**
     * @throws InvalidTransition
     * @throws PlanMismatch
     */
    public function handle(Party $party, User $actor): Contract
    {
        return DB::transaction(function () use ($party, $actor): Contract {
            $fresh = Party::with(['customer', 'space', 'items', 'installments', 'contract'])->findOrFail($party->id);

            if (! is_null($fresh->contract?->signed_at)) {
                throw new InvalidTransition('O contrato já foi assinado e não é gerado de novo.');
            }

            if ($fresh->status !== PartyStatus::Held) {
                throw new InvalidTransition(sprintf('A festa está em "%s": o contrato só é gerado em pré-reserva.', $fresh->status->label()));
            }

            $total = $fresh->totalCents();
            $planned = $this->plannedCents($fresh);

            if ($planned !== $total) {
                throw new PlanMismatch(sprintf('As parcelas somam %s e o total é %s. Acerte o plano antes de gerar o contrato.', Money::format($planned), Money::format($total)));
            }

            $generatedAt = CarbonImmutable::now();

            $contract = Contract::query()->updateOrCreate(['party_id' => $fresh->id], [
                'body' => $this->body($fresh, $generatedAt),
                'total_cents' => $total,
                'installments_hash' => $this->installmentsHash($fresh),
                'generated_at' => $generatedAt,
                'generated_by' => $actor->id,
            ]);

            PartyLog::record($fresh, $actor, 'contract_generated', ['total_cents' => $total]);

            return $contract;
        });
    }

    /**
     * Total, soma e parcelas são conferidos à parte do texto: um modelo sem
     * {{total}} e {{parcelas}} sai igual mesmo depois de uma parcela alterada.
     */
    public function isOutdated(Party $party, Contract $contract): bool
    {
        $total = $party->totalCents();

        return $contract->total_cents !== $total
            || $this->plannedCents($party) !== $total
            || $this->installmentsHash($party) !== $contract->installments_hash
            || $this->body($party, $contract->generated_at) !== $contract->body;
    }

    private function plannedCents(Party $party): int
    {
        $planned = 0;

        foreach ($party->installments as $installment) {
            if (is_null($installment->cancelled_at)) {
                $planned += $installment->amount_cents;
            }
        }

        return $planned;
    }

    /**
     * Número, vencimento e valor das parcelas não canceladas, sem situação de
     * pagamento: a soma sozinha não vê valor realocado nem vencimento mudado.
     */
    private function installmentsHash(Party $party): string
    {
        $lines = [];

        foreach ($party->installments->sortBy('number') as $installment) {
            if (is_null($installment->cancelled_at)) {
                $lines[] = sprintf('%d|%s|%d', $installment->number, $installment->due_date->format('Y-m-d'), $installment->amount_cents);
            }
        }

        return hash('sha256', implode("\n", $lines));
    }

    /**
     * Situação de pagamento fica de fora: receber o sinal antes da assinatura não
     * muda o que foi combinado.
     */
    private function body(Party $party, CarbonImmutable $generatedAt): string
    {
        /** @var array<string, string|null> $settings */
        $settings = Setting::query()->pluck('value', 'key')->all();

        $items = [];

        foreach ($party->items as $item) {
            $items[] = sprintf(
                '- %s: %d x %s = %s',
                $item->description,
                $item->per_guest ? $party->guests : $item->quantity,
                Money::format($item->unit_price_cents),
                Money::format($item->subtotalCents($party->guests)),
            );
        }

        $installments = [];

        foreach ($party->installments as $installment) {
            if (is_null($installment->cancelled_at)) {
                $installments[] = sprintf('- Parcela %d, vence em %s: %s', $installment->number, $installment->due_date->format('d/m/Y'), Money::format($installment->amount_cents));
            }
        }

        $template = $settings['contract_template'] ?? (string) file_get_contents(resource_path('contract-template.txt'));

        return ContractRenderer::render($template, [
            'empresa.nome' => $this->filled($settings['company_name'] ?? config()->string('app.name')),
            'empresa.documento' => $this->filled($settings['company_document'] ?? null),
            'empresa.endereco' => $this->filled($settings['company_address'] ?? null),
            'cliente.nome' => $party->customer->name,
            'cliente.documento' => $this->filled($party->customer->document),
            'cliente.telefone' => $this->filled($party->customer->phone),
            'cliente.email' => $this->filled($party->customer->email),
            'festa.titulo' => $party->title,
            'festa.data' => $party->starts_at->format('d/m/Y'),
            'festa.inicio' => $party->starts_at->format('H:i'),
            'festa.fim' => $party->ends_at->isSameDay($party->starts_at) ? $party->ends_at->format('H:i') : $party->ends_at->format('H:i \d\e d/m/Y'),
            'festa.convidados' => (string) $party->guests,
            'espaco.nome' => $party->space->name,
            'itens' => implode("\n", $items),
            'desconto' => Money::format($party->discount_cents),
            'total' => Money::format($party->totalCents()),
            'parcelas' => $installments === [] ? 'Sem parcelas.' : implode("\n", $installments),
            'hoje' => $generatedAt->format('d/m/Y'),
        ]);
    }

    private function filled(?string $value): string
    {
        return is_null($value) || mb_trim($value) === '' ? 'não informado' : $value;
    }
}
