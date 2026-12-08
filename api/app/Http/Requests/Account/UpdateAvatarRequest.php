<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;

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
}
