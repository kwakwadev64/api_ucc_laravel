<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use App\Http\Requests\StoreCourseRequest;
use App\Http\Requests\UpdateCourseRequest;
use App\Services\AcademicReferenceCatalog;
use App\Services\PrivateDocuments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CourseController extends Controller
{
    /**
     * Liste des cours.
     */
    public function index(AcademicReferenceCatalog $catalog)
    {
        $user = auth()->user();

        // Vérifier que le compte est actif.
        abort_unless(
            $user instanceof User && $user->is_active === true,
            403,
            'Votre compte est désactivé.'
        );

        // Seuls les étudiants, enseignants et super administrateurs
        // peuvent accéder à cette liste.
        abort_unless(
            in_array($user->role, [
                'student',
                'teacher',
                'super_admin',
            ], true),
            403,
            'Vous n\'êtes pas autorisé à consulter les cours.'
        );

        $query = Course::with([
            'teacher:id,first_name,last_name',
            'academicYear',
        ]);

        /**
         * Étudiant :
         * uniquement les cours de sa promotion
         * et de son année académique.
         */
        if ($user->role === 'student') {

            // Sans promotion ou année académique, aucun cours.
            if (!$user->promotion_id || !$user->academic_year_id) {
                return response()->json([
                    'data' => [],
                    'message' => 'Aucun cours disponible pour votre promotion.',
                ]);
            }

            $query->where('is_published', true)
                  ->where('promotion_id', $user->promotion_id)
                  ->where('academic_year_id', $user->academic_year_id);
        }

        $courses = $query->latest()->paginate(15);
        $catalog->loadCoursePromotions($courses->getCollection());

        return response()->json($courses->through($this->formatCourse(...)));
    }

    /**
     * Consulter un cours.
     */
    public function show(Course $course)
    {
        $this->authorize('view', $course);

        return response()->json(
            $this->formatCourse($course->load([
                'teacher:id,first_name,last_name',
                'promotion',
                'academicYear',
            ]))
        );
    }

    /**
     * Créer un cours.
     */
    public function store(StoreCourseRequest $request)
    {
        $this->authorize('create', Course::class);

        $data = $request->validated();

        $filePath = null;

        /**
         * Upload du fichier.
         */
        if ($request->hasFile('file')) {

            $file = $request->file('file');

            $filePath = $file->store('courses', PrivateDocuments::DISK);

            if (!$filePath) {
                return response()->json([
                    'message' => 'Impossible d\'enregistrer le fichier.',
                ], 500);
            }

            $data['file_path'] = $filePath;

            // Extension déterminée à partir du fichier reçu.
            $data['file_type'] = $file->guessExtension();
        }

        unset($data['file']);

        /**
         * Un enseignant ne peut créer un cours
         * qu'en son propre nom.
         */
        if ($request->user()->role === 'teacher') {
            $data['teacher_id'] = $request->user()->id;
        }

        try {
            $course = Course::create($data);
        } catch (\Throwable $e) {

            // Nettoyer le fichier si la création échoue.
            if ($filePath) {
                Storage::disk(PrivateDocuments::DISK)->delete($filePath);
            }

            throw $e;
        }

        return response()->json([
            'message' => 'Cours créé avec succès.',
            'course' => $this->formatCourse($course->load([
                'teacher:id,first_name,last_name',
                'promotion',
                'academicYear',
            ])),
        ], 201);
    }

    /**
     * Modifier un cours.
     */
    public function update(
        UpdateCourseRequest $request,
        Course $course
    ) {
        $this->authorize('update', $course);

        $data = $request->validated();

        unset($data['file']);

        $oldFilePath = $course->file_path;
        $newFilePath = null;

        /**
         * Enregistrer le nouveau fichier avant
         * de supprimer l'ancien.
         */
        if ($request->hasFile('file')) {

            $file = $request->file('file');

            $newFilePath = $file->store('courses', PrivateDocuments::DISK);

            if (!$newFilePath) {
                return response()->json([
                    'message' => 'Impossible d\'enregistrer le nouveau fichier.',
                ], 500);
            }

            $data['file_path'] = $newFilePath;
            $data['file_type'] = $file->guessExtension();
        }

        try {
            $course->update($data);
        } catch (\Throwable $e) {

            // Nettoyer le nouveau fichier si la modification échoue.
            if ($newFilePath) {
                Storage::disk(PrivateDocuments::DISK)->delete($newFilePath);
            }

            throw $e;
        }

        /**
         * Supprimer l'ancien fichier uniquement
         * après la réussite de la modification.
         */
        if (
            $newFilePath &&
            $oldFilePath &&
            $oldFilePath !== $newFilePath
        ) {
            Storage::disk(PrivateDocuments::DISK)->delete($oldFilePath);
        }

        return response()->json([
            'message' => 'Cours modifié avec succès.',
            'course' => $this->formatCourse($course->fresh()->load([
                'teacher:id,first_name,last_name',
                'promotion',
                'academicYear',
            ])),
        ]);
    }

    /**
     * Supprimer un cours.
     */
    public function destroy(Course $course)
    {
        $this->authorize('delete', $course);

        $filePath = $course->file_path;

        $course->delete();

        // Supprimer le fichier après la suppression du cours.
        if ($filePath) {
            Storage::disk(PrivateDocuments::DISK)->delete($filePath);
        }

        return response()->json([
            'message' => 'Cours supprimé avec succès.',
        ]);
    }

    /**
     * Télécharger un cours.
     */
    public function download(Course $course)
    {
        $this->authorize('view', $course);

        return PrivateDocuments::response($course->file_path);
    }

    private function formatCourse(Course $course): array
    {
        return $course->makeHidden('file_path')->toArray() + [
            'file_url' => $course->file_path ? route('api.courses.download', $course) : null,
        ];
    }
}
