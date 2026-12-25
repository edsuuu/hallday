<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Livewire\Calendar\Day;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

final class Layout extends Component
{
    public readonly bool $opensAtMonth;

    public readonly string $day;

    public readonly ?int $partyId;

    /**
     * @param  'book'|'guest'  $layout
     */
    public function __construct(
        public ?string $title = null,
        public string $layout = 'book',
    ) {
        $this->day = Day::chosen();
        $this->opensAtMonth = request()->routeIs('calendar') && $this->day === '';
        $this->partyId = request()->routeIs('parties.show') ? (int) request()->route('party') : null;
    }

    public function render(): View
    {
        return view('layouts.app');
    }
}
