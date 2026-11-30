<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Course extends Model
{
    use HasFactory;

    /**
     * Champs autorisés pour le remplissage du modèle.
     *
     * Attention : les champs sensibles comme teacher_id,
     * file_path et file_type doivent être renseignés
     * uniquement par du code serveur de confiance.
     */
    protected $fillable = [
        'teacher_id',
        'promotion_id',
        'academic_year_id',
        'title',
        'description',
        'file_path',
        'file_type',
        'is_published',
    ];

    /**
     * Conversion automatique des types.
     */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    /**
     * Enseignant responsable du cours.
     */
    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /**
     * Promotion concernée par le cours.
     */
    public function promotion()
    {
        return $this->belongsTo(Promotion::class);
    }

    /**
     * Année académique du cours.
     */
    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
