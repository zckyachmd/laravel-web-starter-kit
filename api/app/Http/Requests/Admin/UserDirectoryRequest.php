<?php

namespace App\Http\Requests\Admin;

use App\Actions\Access\SyncAccessCatalog;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserDirectoryRequest extends FormRequest
{
    public const SIZES = [10, 25, 50];

    public const MAX_PAGE = 10000;

    public const ROLES = [SyncAccessCatalog::SUPER_ADMIN, SyncAccessCatalog::ADMIN, SyncAccessCatalog::USER];

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100', 'encoding:UTF-8'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'role' => ['nullable', Rule::in(self::ROLES)],
            'sort' => ['nullable', Rule::in(['name', 'last_login'])],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', Rule::in(self::SIZES)],
            'page' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_PAGE],
        ];
    }

    /** @return array<string, mixed> */
    public function validationData(): array
    {
        $query = Arr::only($this->query(), array_keys($this->rules()));

        if (is_string($query['q'] ?? null)) {
            $query['q'] = Str::trim($query['q']);
        }

        return array_map(fn (mixed $value): mixed => is_string($value) && Str::trim($value) === '' ? null : $value, $query);
    }

    protected function failedValidation(Validator $validator): never
    {
        $filters = $this->retainedFilters($validator);

        if ($this->routeIs('api.v1.users.index')) {
            throw new HttpResponseException(response()->json([
                'code' => 'invalid_query',
                'invalid_fields' => array_keys($validator->failed()),
                'canonical_query' => (object) $filters,
            ], 422));
        }

        if ($this->expectsJson()) {
            throw new ValidationException($validator);
        }

        throw new HttpResponseException(to_route('admin.users.index', $filters)
            ->withErrors($validator, 'userDirectoryFilters'));
    }

    /** @return array{q?: string, status?: string, role?: string, sort?: string, dir?: string, per_page?: int} */
    private function retainedFilters(Validator $validator): array
    {
        return $this->normalizeFilters(Arr::except($this->validationData(), [...array_keys($validator->failed()), 'page']));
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
    private function normalizeFilters(array $values): array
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
