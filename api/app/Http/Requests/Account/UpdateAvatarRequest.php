<?php

namespace App\Http\Requests\Account;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateAvatarRequest extends FormRequest
{
    protected $errorBag = 'avatar';

    protected $redirectRoute = 'account.avatar.edit';

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'photo' => ['bail', 'required', 'file', 'max:2048', 'mimetypes:image/jpeg,image/png,image/webp', 'dimensions:min_width=64,min_height=64,max_width=2048,max_height=2048'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['photo' => __('account.avatar.file')];
    }

    protected function failedValidation(Validator $validator): void
    {
        if ($this->routeIs('api.v1.account.avatar.store')) {
            throw new HttpResponseException(response()->json([
                'code' => 'validation_failed',
                'errors' => $validator->errors()->toArray(),
            ], 422)->header('Cache-Control', 'private, no-store'));
        }

        parent::failedValidation($validator);
    }
}
