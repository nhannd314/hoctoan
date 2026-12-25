<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePasswordRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['bail', 'required', 'string', 'current_password'],
            'password' => ['bail', 'required', 'string', 'min:8', 'max:72', 'different:current_password'],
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
            'current_password.current_password' => 'Mật khẩu hiện tại chưa đúng',
            'current_password.*' => 'Em nhập mật khẩu hiện tại nhé',
            'password.max' => 'Mật khẩu chỉ được dài tối đa 72 ký tự',
            'password.different' => 'Mật khẩu mới cần khác mật khẩu hiện tại',
            'password.*' => 'Mật khẩu cần ít nhất 8 ký tự',
        ];
    }
}
