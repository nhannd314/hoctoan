<?php

namespace App\Http\Requests\Auth;

use App\Enums\Grade;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'grade' => ['required', Rule::enum(Grade::class)],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['bail', 'required', 'string', 'min:8', 'max:72'],
            'consent' => ['accepted'],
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
            'name.max' => 'Tên dài quá, em viết ngắn lại nhé',
            'name.*' => 'Em điền tên của mình nhé',
            'grade.*' => 'Em nhập lớp từ 1 đến 5 nhé',
            'email.unique' => 'Email này đã có tài khoản. Em đăng nhập nhé',
            'email.*' => 'Email cần có dạng ten@vidu.com',
            'password.max' => 'Mật khẩu chỉ được dài tối đa 72 ký tự',
            'password.*' => 'Mật khẩu cần ít nhất 8 ký tự',
            'consent.*' => 'Cần bố hoặc mẹ đánh dấu ô này',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }
}
