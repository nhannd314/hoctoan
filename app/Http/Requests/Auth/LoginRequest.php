<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const MAX_ATTEMPTS = 5;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'login.*' => 'Em nhập email hoặc số điện thoại nhé',
            'password.*' => 'Em nhập mật khẩu nhé',
        ];
    }

    /**
     * Log the user in, allowing a limited number of failed attempts per login and IP address.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $throttleKey = $this->throttleKey();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'login' => "Em thử nhiều lần quá. Em đợi {$seconds} giây rồi thử lại nhé",
            ]);
        }

        if (! Auth::attempt($this->credentials(), $this->boolean('remember'))) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'login' => 'Email, số điện thoại hoặc mật khẩu chưa đúng',
            ]);
        }

        RateLimiter::clear($throttleKey);
    }

    protected function prepareForValidation(): void
    {
        $login = $this->input('login');

        if (is_string($login)) {
            $this->merge(['login' => $this->isEmail($login) ? Str::lower($login) : User::normalizePhone($login)]);
        }
    }

    /**
     * Get the credentials to check, looking the user up by email or by phone number.
     *
     * @return array<string, string>
     */
    private function credentials(): array
    {
        $login = $this->validated('login');

        return [
            $this->isEmail($login) ? 'email' : 'phone' => $login,
            'password' => $this->validated('password'),
        ];
    }

    private function isEmail(string $login): bool
    {
        return str_contains($login, '@');
    }

    private function throttleKey(): string
    {
        return 'login:'.Str::transliterate($this->validated('login')).'|'.$this->ip();
    }
}
