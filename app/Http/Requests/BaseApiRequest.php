<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class BaseApiRequest extends FormRequest
{
    protected function perPage(int $default = 10): int
    {
        return $this->integer('per_page') ?: $default;
    }

    protected function page(int $default = 1): int
    {
        return $this->integer('page') ?: $default;
    }

    protected function sortBy(?string $default = null): ?string
    {
        return $this->filled('sort_by')
            ? $this->string('sort_by')->toString()
            : $default;
    }

    protected function sortDirection(string $default = 'asc'): string
    {
        return $this->filled('sort_direction')
            ? $this->string('sort_direction')->toString()
            : $default;
    }

    protected function queryString(string $key = 'query'): ?string
    {
        return $this->filled($key)
            ? $this->string($key)->toString()
            : null;
    }
}
