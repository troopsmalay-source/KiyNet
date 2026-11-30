<?php

namespace App\Domain\Network\Validation;

use App\Domain\Network\Support\NasAddress;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validates a NAS management address; public IPs are allowed, hostnames are not.
 *
 * Used by the admin form and the v1 API so both accept exactly the same set.
 */
final class PrivateNasAddress implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_numeric($value)) {
            $fail('Alamat NAS tidak valid.');

            return;
        }

        $value = (string) $value;

        if (trim($value) === '') {
            $fail('Alamat NAS wajib diisi.');

            return;
        }

        if (! NasAddress::isIp($value)) {
            $fail('Alamat NAS harus berupa IP, bukan hostname. Masukkan IP yang bisa dijangkau server RADIUS.');

            return;
        }

        if (! NasAddress::isAcceptable($value)) {
            $fail(NasAddress::MESSAGE);
        }
    }
}
