<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class ProfilePasswordController extends Controller
{
    /**
     * Change the student's own password.
     *
     * The "auth.session" middleware then logs out every other device. Logging in again keeps this one, including its
     * "remember me" cookie.
     */
    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->update($request->safe()->only('password'));

        Auth::login($user, $request->hasCookie(Auth::getRecallerName()));

        return redirect()->route('profile.edit')->withFragment('doi-mat-khau')->with('isPasswordChanged', true);
    }
}
