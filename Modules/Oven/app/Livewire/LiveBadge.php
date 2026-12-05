<?php

namespace Modules\Oven\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Oven\Services\OvenService;

/** Persistent "En direct · N fournées" badge shown on every public page (US-03). */
class LiveBadge extends Component
{
    public int $count = 0;

    public function mount(OvenService $oven): void
    {
        $this->count = $oven->countBaking();
    }

    #[On('echo:oven,.batch.status-changed')]
    #[On('oven-refresh')]
    public function refreshCount(OvenService $oven): void
    {
        $this->count = $oven->countBaking();
    }

    public function render(): View
    {
        return view('oven::livewire.live-badge');
    }
}
