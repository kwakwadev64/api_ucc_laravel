<?php

namespace App\Http\Requests;

use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;

class StoreCourseRequest extends FormRequest
{
    /**
     * Seuls les enseignants actifs et super administrateurs actifs
     * peuvent créer un cours.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Course::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'promotion_id' => [
                'required',
                'integer',
                'exists:promotions,id',
            ],

            'academic_year_id' => [
                'required',
                'integer',
                'exists:academic_years,id',
            ],

            'file' => [
                'required',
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
