<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class StoreExamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isTeacher() || $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'title_mn'         => 'required|string|max:200',
            'description'      => 'nullable|string|max:1000',
            'subject_id'       => 'nullable|exists:subjects,id',
            'classroom_id'     => 'nullable|exists:classrooms,id',
            'duration_minutes' => 'required|integer|min:5|max:300',
            'passing_score'    => 'required|integer|min:0|max:100',
            'available_from'   => 'nullable|date',
            'available_until'  => 'nullable|date|after_or_equal:available_from',
            'question_ids'     => 'required|array|min:1|max:200',
            'question_ids.*'   => 'integer|exists:questions,id',
            'is_random'        => 'nullable|boolean',
            'is_draft'         => 'nullable|boolean',
            'is_active'        => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'title_mn.required'         => 'Шалгалтын нэр заавал бичнэ үү.',
            'duration_minutes.required' => 'Шалгалтын хугацаа заавал тохируулна.',
            'duration_minutes.min'      => 'Хугацаа дор хаяж 5 минут байна.',
            'duration_minutes.max'      => 'Хугацаа дээд тал нь 300 минут.',
            'question_ids.required'     => 'Дор хаяж 1 асуулт сонгоно уу.',
            'question_ids.min'          => 'Дор хаяж 1 асуулт байх ёстой.',
            'question_ids.max'          => 'Дээд тал нь 200 асуулт.',
            'available_until.after_or_equal' => 'Дуусах огноо нь эхлэх огнооноос хойш байна.',
        ];
    }
}
