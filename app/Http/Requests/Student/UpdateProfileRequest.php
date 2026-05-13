<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $uid = $this->user()->id;

        return [
            'name'      => 'required|string|max:100',
            'email'     => ['required', 'email', 'max:255', Rule::unique('users')->ignore($uid)],
            'school'    => 'nullable|string|max:200',
            'grade'     => 'nullable|integer|min:9|max:12',
            'city'      => 'nullable|string|max:100',
            'exam_date' => 'nullable|date',
            'avatar'    => 'nullable|image|max:5120',
            'phone'     => 'nullable|string|max:30',
            'bio'       => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'  => 'Нэрээ заавал бичнэ үү.',
            'email.required' => 'Имэйл хаягаа заавал бичнэ үү.',
            'email.email'    => 'Имэйл хаяг буруу форматтай байна.',
            'email.unique'   => 'Энэ имэйл өөр хэрэглэгчид бүртгэлтэй.',
            'avatar.image'   => 'Зөвхөн зураг файл байх ёстой.',
            'avatar.max'     => 'Зургийн хэмжээ 5MB-аас бага байна.',
            'bio.max'        => 'Намтар 500 тэмдэгтээс хэтрэхгүй байх.',
        ];
    }
}
