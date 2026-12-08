<?php

namespace App\Http\Requests\Admin;

use App\Actions\Access\SyncAccessCatalog;
use Illuminate\Foundation\Http\Attributes\ErrorBag;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

#[ErrorBag('userDirectoryFilters')]
class UserDirectoryRequest extends FormRequest
{
    public const SIZES = [10, 25, 50];

    public const MAX_PAGE = 10000;

    public const ROLES = [SyncAccessCatalog::SUPER_ADMIN, SyncAccessCatalog::ADMIN, SyncAccessCatalog::USER];

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'role' => ['nullable', Rule::in(self::ROLES)],
            'sort' => ['nullable', Rule::in(['name', 'last_login'])],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', Rule::in(self::SIZES)],
            'page' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_PAGE],
        ];
    }

    protected function getRedirectUrl(): string
    {
        $validKeys = array_diff(array_keys($this->rules()), array_keys($this->validator->failed()), ['page']);

        return route('admin.users.index', Arr::only($this->query(), $validKeys));
    }

    /** @return array{q?: string, status?: string, role?: string, sort?: string, dir?: string, per_page?: int, page?: int} */
    public function filters(): array
    {
        return $this->normalizeFilters($this->validated());
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array{q?: string, status?: string, role?: string, sort?: string, dir?: string, per_page?: int, page?: int}
     */
    protected function normalizeFilters(array $values): array
    {
        $result = array_filter(Arr::only($values, ['q', 'status', 'role', 'sort', 'dir']), is_string(...));

        foreach (['per_page', 'page'] as $key) {
            if (isset($values[$key])) {
                $result[$key] = (int) $values[$key];
            }
        }

        return $result;
    }
}
