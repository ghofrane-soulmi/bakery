<?php

namespace Modules\CakeRequest\Services;

use DomainException;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\CakeRequest\Enums\CakeRequestStatus;
use Modules\CakeRequest\Filament\Resources\CakeRequests\CakeRequestResource;
use Modules\CakeRequest\Mail\CakeRequestReceivedMail;
use Modules\CakeRequest\Models\CakeRequest;
use Modules\Customer\Services\CustomerService;
use Modules\User\Enums\UserRole;
use Modules\User\Models\User;

class CakeRequestService
{
    public function __construct(private readonly CustomerService $customers) {}

    /** @return LengthAwarePaginator<int, CakeRequest> */
    public function listRequests(?CakeRequestStatus $status = null, int $perPage = 20): LengthAwarePaginator
    {
        return CakeRequest::query()
            ->with('customer')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderBy('desired_date')
            ->paginate($perPage);
    }

    public function getRequest(int $id): CakeRequest
    {
        return CakeRequest::query()->with('customer')->findOrFail($id);
    }

    /**
     * US-09: stores the request (photo on the private disk), sends the acknowledgement e-mail
     * and rings the back-office bell.
     *
     * @param  array{name: string, email: string, phone: string, occasion: string, servings: int, flavors?: string|null, desired_date: string, budget?: float|string|null}  $data
     */
    public function createRequest(array $data, ?UploadedFile $image = null): CakeRequest
    {
        $path = $image?->store('cake-requests', CakeRequest::DISK);

        try {
            $request = DB::transaction(fn () => CakeRequest::query()->create([
                'customer_id' => $this->customers->upsertCustomer($data)->id,
                'occasion' => trim($data['occasion']),
                'servings' => (int) $data['servings'],
                'flavors' => filled($data['flavors'] ?? null) ? trim($data['flavors']) : null,
                'desired_date' => $data['desired_date'],
                'budget' => filled($data['budget'] ?? null) ? $data['budget'] : null,
                'reference_image' => $path,
                'status' => CakeRequestStatus::New,
            ]));
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk(CakeRequest::DISK)->delete($path);
            }
            throw $e;
        }

        $request->load('customer');

        Mail::to($request->customer->email)->queue(new CakeRequestReceivedMail($request));
        $this->notifyTeam($request);

        return $request;
    }

    public function changeStatus(CakeRequest $request, CakeRequestStatus $status, ?string $notes = null): CakeRequest
    {
        if (! $request->status->canTransitionTo($status)) {
            throw new DomainException(sprintf('Impossible de passer une demande « %s » à « %s ».', $request->status->getLabel(), $status->getLabel()));
        }

        $request->update(array_filter([
            'status' => $status,
            'admin_notes' => $notes,
        ], fn ($v) => $v !== null));

        return $request;
    }

    public function deleteRequest(int $id): void
    {
        $request = $this->getRequest($id);

        if ($request->reference_image) {
            Storage::disk(CakeRequest::DISK)->delete($request->reference_image);
        }

        $request->delete();
    }

    private function notifyTeam(CakeRequest $request): void
    {
        $recipients = User::query()->whereIn('role', [UserRole::Admin, UserRole::Staff])->get();

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::make()
            ->title('Nouvelle demande de gâteau')
            ->body("{$request->customer->name} · {$request->occasion} · {$request->servings} parts · le {$request->desired_date->translatedFormat('j F')}")
            ->icon('heroicon-o-cake')
            ->iconColor('warning')
            ->actions([Action::make('view')->label('Voir')->url(CakeRequestResource::getUrl('view', ['record' => $request]))])
            ->sendToDatabase($recipients);
    }
}
