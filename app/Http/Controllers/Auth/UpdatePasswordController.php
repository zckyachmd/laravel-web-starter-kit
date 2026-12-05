<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\PasswordUpdateResponse;
use Laravel\Fortify\Contracts\UpdatesUserPasswords;
use Laravel\Fortify\Events\PasswordUpdatedViaController;
use Laravel\Fortify\Http\Controllers\PasswordController;

class UpdatePasswordController extends PasswordController
{
    public function update(Request $request, UpdatesUserPasswords $updater): PasswordUpdateResponse
    {
        $updater->update($request->user(), $request->all());
        event(new PasswordUpdatedViaController($request->user()));

        return app(PasswordUpdateResponse::class);
    }
}
