<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class UsersPilotRequest extends UserDirectoryRequest
{
    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['q'][] = 'encoding:UTF-8';

        return $rules;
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
        $invalid = array_keys($validator->failed());
        $canonical = $this->normalizeFilters(Arr::except($this->validationData(), [...$invalid, 'page']));

        throw new HttpResponseException(response()->json([
            'code' => 'invalid_query',
            'invalid_fields' => $invalid,
            'canonical_query' => (object) $canonical,
        ], 422));
    }
}
