<?php

namespace Modules\Order\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Modules\Order\Http\Requests\CreateOrderRequest;
use Modules\Order\Http\Requests\UpdateOrderRequest;
use Modules\Order\Http\Resources\OrderResource;
use Modules\Order\Models\Order;
use Modules\Order\Services\OrderService;

/** Back-office orders API (Sanctum). Ids are hashids. */
class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    /** GET /api/orders?status=&date=&search= */
    public function handleListOrders(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Order::class);

        $page = $this->orders->listOrders($request->only(['status', 'date', 'search']));

        return ApiResponse::success([
            'items' => OrderResource::collection($page->items()),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    /** GET /api/orders/{order} */
    public function handleGetOrder(string $order): JsonResponse
    {
        $model = $this->orders->getOrder(Order::decodeHashid($order) ?? 0);
        Gate::authorize('view', $model);

        return ApiResponse::success(new OrderResource($model));
    }

    /** POST /api/orders — phone orders taken by the staff. */
    public function handleCreateOrder(CreateOrderRequest $request): JsonResponse
    {
        $order = $this->orders->createOrder($request->validated());

        return ApiResponse::created(new OrderResource($order), "Commande {$order->number} enregistrée.");
    }

    /** PUT /api/orders/{order} */
    public function handleUpdateOrder(UpdateOrderRequest $request, string $order): JsonResponse
    {
        $model = $this->orders->updateOrder($request->order()->id, $request->validated());

        return ApiResponse::success(new OrderResource($model->load(['customer', 'items.product'])), 'Commande mise à jour.');
    }

    /** DELETE /api/orders/{order} */
    public function handleDeleteOrder(string $order): JsonResponse
    {
        $model = $this->orders->getOrder(Order::decodeHashid($order) ?? 0);
        Gate::authorize('delete', $model);

        $this->orders->deleteOrder($model->id);

        return ApiResponse::success(null, 'Commande supprimée.');
    }
}
