<?php

namespace App\Http\Requests\Customer\Concerns;

/** Mobile numbers are saved as 01XXXXXXXXX, however they are typed */
trait BangladeshiPhone
{
    public const PHONE_RULE = 'regex:/^01[3-9]\d{8}$/';

    public const PHONE_MESSAGE = 'Enter a valid Bangladeshi mobile number, e.g. 01712345678.';

    /** "+880 1712-345678" → "01712345678" */
    protected function normalizePhone(string $field = 'phone'): void
    {
        $phone = preg_replace('/[^\d+]/', '', (string) $this->input($field));

        $this->merge([$field => preg_replace('/^(\+?88)(?=01)/', '', $phone)]);
    }
}
