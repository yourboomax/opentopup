<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:120'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['boolean'],
        ];
    }

    /**
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $ok = Auth::attempt($this->only('email', 'password'), $this->boolean('remember'));

        // A valid customer account must not reach the admin panel, and the
        // error must not reveal that the password was right.
        if ($ok && ! Auth::user()?->isAdmin()) {
            Auth::logout();
            $ok = false;
        }

        if (! $ok) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }
    }
}
