<?php

namespace App\Http\Requests;

use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCourseRequest extends FormRequest
{
    /**
     * Seul le propriétaire enseignant du cours
     * ou un super administrateur actif peut le modifier.
     */
    public function authorize(): bool
    {
        $course = $this->route('course');

        if (!$course instanceof Course) {
            return false;
        }

        return $this->user()?->can('update', $course) ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'promotion_id' => [
                'sometimes',
                'integer',
                'exists:promotions,id',
            ],

            'academic_year_id' => [
                'sometimes',
                'integer',
                'exists:academic_years,id',
            ],

            'file' => [
                'sometimes',
                'nullable',
                'file',
                'max:102400',
                'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip',
            ],

            'is_published' => [
                'sometimes',
                'boolean',
            ],
        ];
    }
}
