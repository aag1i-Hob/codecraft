<?php

namespace App\Http\Requests\Teacher;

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
            'name'              => 'required|string|max:100',
            'email'             => ['required', 'email', Rule::unique('users', 'email')->ignore($uid)],
            'phone'             => 'nullable|string|max:30',
            'school'            => 'nullable|string|max:200',
            'bio'               => 'nullable|string|max:1000',
            'subject_expertise' => 'nullable|array|max:10',
            'subject_expertise.*' => 'string|max:50',
            'years_experience'  => 'nullable|integer|min:0|max:60',
            'linkedin_url'      => 'nullable|url|max:255',
            'website_url'       => 'nullable|url|max:255',
            'avatar'            => 'nullable|image|max:5120',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'         => 'Нэрээ заавал бичнэ үү.',
            'email.required'        => 'Имэйл хаягаа заавал бичнэ үү.',
            'email.email'           => 'Имэйл хаяг буруу форматтай байна.',
            'email.unique'          => 'Энэ имэйл бүртгэлтэй байна.',
            'avatar.image'          => 'Зөвхөн зураг файл байх ёстой.',
            'avatar.max'            => 'Зургийн хэмжээ 5MB-аас бага байна.',
            'linkedin_url.url'      => 'LinkedIn хаяг буруу форматтай.',
            'website_url.url'       => 'Вэб хаяг буруу форматтай.',
        ];
    }
}
