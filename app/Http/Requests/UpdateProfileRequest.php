<?php

namespace App\Http\Requests;

use App\Enums\Grade;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * The grade may only stay empty for accounts that never had one, such as admins.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'grade' => [$this->user()->grade ? 'required' : 'nullable', Rule::enum(Grade::class)],
            'parent_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9][0-9 .()-]{7,}$/'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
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
            'parent_name.*' => 'Tên dài quá, em viết ngắn lại nhé',
            'phone.*' => 'Số điện thoại chưa đúng, em xem lại nhé',
            'avatar.*' => 'Em chọn ảnh JPG, PNG hoặc WebP, nhỏ hơn 2 MB nhé',
        ];
    }
}
