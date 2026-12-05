<?php

namespace Modules\Oven\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Modules\Oven\Services\OvenService;

class OvenController extends Controller
{
    public function __construct(private readonly OvenService $oven) {}

    /** GET /api/oven — polling fallback when the WebSocket is down (US-05). */
    public function handleGetOvenState(): JsonResponse
    {
        return ApiResponse::success($this->oven->getOvenState());
    }
}
