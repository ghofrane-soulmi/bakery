<?php

namespace Modules\Customer\Services;

use Modules\Customer\Models\Customer;

class CustomerService
{
    /**
     * Guest checkout: the e-mail identifies the customer, name and phone are refreshed on each order.
     *
     * @param  array{name: string, email: string, phone: string}  $data
     */
    public function upsertCustomer(array $data): Customer
    {
        return Customer::query()->updateOrCreate(
            ['email' => mb_strtolower(trim($data['email']))],
            ['name' => trim($data['name']), 'phone' => trim($data['phone'])],
        );
    }
}
