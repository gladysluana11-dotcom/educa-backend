<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CloudinarySecureUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $cloudName = config('services.cloudinary.cloud_name');
        $url = is_string($value) ? filter_var($value, FILTER_VALIDATE_URL) : false;
        $parts = $url ? parse_url($value) : false;
        $pathPrefix = is_string($cloudName) && $cloudName !== '' ? '/'.$cloudName.'/' : null;

        if (
            ! $parts
            || ($parts['scheme'] ?? null) !== 'https'
            || ($parts['host'] ?? null) !== 'res.cloudinary.com'
            || isset($parts['port'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || ! $pathPrefix
            || ! str_starts_with($parts['path'] ?? '', $pathPrefix)
            || strlen($parts['path']) <= strlen($pathPrefix)
        ) {
            $fail('La URL debe pertenecer al Cloudinary configurado y usar HTTPS.');
        }
    }
}
