<?php

namespace Modules\Oven\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Oven\Services\OvenService;

/**
 * "En direct du four" section. Re-renders on every broadcast of the public "oven"
 * channel; progress bars and countdowns then run client-side (Alpine) between events.
 */
class LiveOven extends Component
{
    public int $recentLimit = 6;

    #[On('echo:oven,.batch.status-changed')]
    #[On('echo:oven,.stock.updated')]
    #[On('oven-refresh')]
    public function refreshOven(): void
    {
        // Re-render only: state is always read fresh from OvenService.
    }

    public function render(OvenService $oven): View
    {
        return view('oven::livewire.live-oven', [
            'state' => $oven->getOvenState($this->recentLimit),
        ]);
    }
}
