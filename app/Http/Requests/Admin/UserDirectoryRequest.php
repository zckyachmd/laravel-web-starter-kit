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
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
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
        $result = array_filter($this->safe()->only(['q', 'status', 'role', 'sort', 'dir']), is_string(...));

        foreach (['per_page', 'page'] as $key) {
            if ($this->validated($key) !== null) {
                $result[$key] = $this->integer($key);
            }
        }

        return $result;
    }
}
