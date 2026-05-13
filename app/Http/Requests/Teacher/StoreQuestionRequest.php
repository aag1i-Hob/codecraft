<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class StoreQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isTeacher() || $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'body'                  => 'required|string|min:5|max:5000',
            'subject_id'            => 'required|exists:subjects,id',
            'topic_id'              => 'nullable|exists:topics,id',
            'difficulty'            => 'required|in:easy,medium,hard',
            'explanation'           => 'nullable|string|max:5000',
            'status'                => 'required|in:draft,published',
            'answers'               => 'required|array|min:2|max:6',
            'answers.*.body'        => 'required|string|max:500',
            'answers.*.label'       => 'required|string|max:5',
            'answers.*.is_correct'  => 'nullable',
        ];
    }

    public function messages(): array
    {
        return [
            'body.required'                 => 'Асуултын текст заавал бичнэ.',
            'body.min'                      => 'Асуулт хэт богино байна.',
            'subject_id.required'           => 'Хичээл сонгоно уу.',
            'subject_id.exists'             => 'Сонгосон хичээл олдсонгүй.',
            'difficulty.required'           => 'Хүндрэлийн зэрэг заавал сонгоно.',
            'answers.required'              => 'Дор хаяж 2 хариулт заавал бичнэ.',
            'answers.min'                   => 'Дор хаяж 2 хариулт байх ёстой.',
            'answers.*.body.required'       => 'Хариултын текст хоосон байна.',
        ];
    }

    /** Дор хаяж нэг зөв хариулт заавал байх. */
    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            $answers = $this->input('answers', []);
            $hasCorrect = collect($answers)->contains(fn ($a) => !empty($a['is_correct']));
            if (!$hasCorrect) {
                $v->errors()->add('answers', 'Дор хаяж нэг зөв хариулт заавал тэмдэглэнэ үү.');
            }
        });
    }
}
