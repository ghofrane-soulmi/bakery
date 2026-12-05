<?php

namespace Modules\Customer\Models;

use App\Support\Concerns\HasHashid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\CakeRequest\Models\CakeRequest;
use Modules\Customer\Database\Factories\CustomerFactory;
use Modules\Order\Models\Order;

/** A guest customer: no account, identified by e-mail. */
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    use HasHashid;

    protected $fillable = ['name', 'email', 'phone'];

    protected static function newFactory(): CustomerFactory
    {
        return CustomerFactory::new();
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<CakeRequest, $this> */
    public function cakeRequests(): HasMany
    {
        return $this->hasMany(CakeRequest::class);
    }
}
