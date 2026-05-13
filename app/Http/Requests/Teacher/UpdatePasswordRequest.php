<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'current_password' => 'required|string',
            'password'         => 'required|string|min:8|confirmed|different:current_password',
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Одоогийн нууц үгээ оруулна уу.',
            'password.required'         => 'Шинэ нууц үгээ оруулна уу.',
            'password.min'              => 'Нууц үг дор хаяж 8 тэмдэгт байх ёстой.',
            'password.confirmed'        => 'Нууц үг таарсангүй.',
            'password.different'        => 'Шинэ нууц үг хуучнаасаа өөр байх ёстой.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if (!Hash::check($this->input('current_password'), $this->user()->password)) {
                $v->errors()->add('current_password', 'Одоогийн нууц үг буруу байна.');
            }
        });
    }
}
