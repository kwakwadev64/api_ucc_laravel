<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Course;

class CoursePolicy
{
    /**
     * Vérifier que le compte est actif.
     */
    private function isActive(User $user): bool
    {
        return (bool) $user->is_active;
    }

    /**
     * Vérifier si l'utilisateur est super administrateur.
     */
    private function isSuperAdmin(User $user): bool
    {
        return $this->isActive($user)
            && $user->role === 'super_admin';
    }

    /**
     * Consulter un cours.
     */
    public function view(User $user, Course $course): bool
    {
        if (!$this->isActive($user)) {
            return false;
        }

        // Super administrateur : accès complet.
        if ($this->isSuperAdmin($user)) {
            return true;
        }

        // Enseignant : peut consulter les cours.
        if ($user->role === 'teacher') {
            return true;
        }

        // Étudiant : uniquement sa promotion et son année.
        if ($user->role === 'student') {
            return $course->is_published
                && $user->promotion_id !== null
                && $user->academic_year_id !== null
                && (int) $user->promotion_id === (int) $course->promotion_id
                && (int) $user->academic_year_id === (int) $course->academic_year_id;
        }

        return false;
    }

    /**
     * Créer un cours.
     */
    public function create(User $user): bool
    {
        if (!$this->isActive($user)) {
            return false;
        }

        return in_array($user->role, [
            'super_admin',
            'teacher',
        ], true);
    }

    /**
     * Modifier un cours.
     */
    public function update(User $user, Course $course): bool
    {
        if (!$this->isActive($user)) {
            return false;
        }

        // Super administrateur : tous les cours.
        if ($this->isSuperAdmin($user)) {
            return true;
        }

        // Enseignant : uniquement ses propres cours.
        return $user->role === 'teacher'
            && (int) $course->teacher_id === (int) $user->id;
    }

    /**
     * Supprimer un cours.
     */
    public function delete(User $user, Course $course): bool
    {
        if (!$this->isActive($user)) {
            return false;
        }

        // Super administrateur : tous les cours.
        if ($this->isSuperAdmin($user)) {
            return true;
        }

        // Enseignant : uniquement ses propres cours.
        return $user->role === 'teacher'
            && (int) $course->teacher_id === (int) $user->id;
    }
}
