<?php

namespace App\Concerns;

trait AddressValidationRules // @phpstan-ignore trait.unused
{
    /**
     * Aturan validasi untuk data penerima dan alamat pengiriman.
     *
     * @return array<string, array<int, string>>
     */
    protected function addressRules(): array
    {
        return [
            'recipient_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'province' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'digits:5'],
        ];
    }
}
