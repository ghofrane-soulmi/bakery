<?php

namespace Modules\CakeRequest\Models;

use App\Support\Concerns\HasHashid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Modules\CakeRequest\Database\Factories\CakeRequestFactory;
use Modules\CakeRequest\Enums\CakeRequestStatus;
use Modules\Customer\Models\Customer;

/**
 * @property Carbon $desired_date
 * @property CakeRequestStatus $status
 */
class CakeRequest extends Model
{
    /** @use HasFactory<CakeRequestFactory> */
    use HasFactory;

    use HasHashid;

    /** Reference photos are personal data: private disk, served through short-lived signed URLs. */
    public const DISK = 'local';

    protected $fillable = [
        'customer_id', 'occasion', 'servings', 'flavors', 'desired_date', 'budget',
        'reference_image', 'status', 'admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'desired_date' => 'date',
            'servings' => 'integer',
            'budget' => 'decimal:2',
            'status' => CakeRequestStatus::class,
        ];
    }

    protected static function newFactory(): CakeRequestFactory
    {
        return CakeRequestFactory::new();
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function referenceImageUrl(int $minutes = 10): ?string
    {
        return $this->reference_image
            ? Storage::disk(self::DISK)->temporaryUrl($this->reference_image, now()->addMinutes($minutes))
            : null;
    }
}
