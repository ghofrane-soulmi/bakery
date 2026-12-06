<?php

namespace Modules\CakeRequest\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class CakeRequestController extends Controller
{
    /** GET /custom-cake — the CakeRequestForm Livewire component validates and calls the service. */
    public function handleCreateCakeRequest(): View
    {
        return view('cake-request::pages.create');
    }
}
