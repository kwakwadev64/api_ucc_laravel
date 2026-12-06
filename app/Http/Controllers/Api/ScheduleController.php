<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreScheduleRequest;
use App\Http\Requests\UpdateScheduleRequest;
use App\Http\Resources\ScheduleResource;
use App\Models\Schedule;
use App\Services\AcademicReferenceCatalog;
use App\Services\PrivateDocuments;
use App\Services\ScheduleService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class ScheduleController extends Controller
{
    public function __construct(
        private ScheduleService $scheduleService
    ) {}

    /*
    |--------------------------------------------------------------------------
    | HORAIRES DES COURS
    |--------------------------------------------------------------------------
    */

    /**
     * Liste des horaires de cours.
     *
     * Un étudiant reçoit :
     * - les horaires généraux (promotion_id = NULL)
     * - les horaires spécifiques à sa promotion
     */
    public function indexCourses(Request $request, AcademicReferenceCatalog $catalog)
    {
        try {
            $schedules = $this->scheduleService->getSchedulesFor(
                $request->user(),
                Schedule::TYPE_COURSE,
                loadReferences: false
            );
            $catalog->loadScheduleReferences($schedules);

            return response()->json([
                'success' => true,
                'data' => ScheduleResource::collection($schedules),
            ]);
        } catch (Throwable $e) {
            Log::error(
                'Erreur récupération horaires cours : ' . $e->getMessage()
            );

            return response()->json([
                'success' => false,
                'message' => 'Impossible de récupérer les horaires des cours.',
            ], 500);
        }
    }

    /**
     * Création horaire de cours.
     */
    public function storeCourse(StoreScheduleRequest $request)
    {
        $this->authorize('create', Schedule::class);

        try {
            $data = $request->validated();

            // Le backend impose le type.
            $data['type'] = Schedule::TYPE_COURSE;

            $schedule = $this->scheduleService->create(
                $data,
                $request->file('file'),
                $request->user()
            );

            return response()->json([
                'success' => true,
                'message' => 'Horaire des cours ajouté avec succès.',
                'data' => new ScheduleResource($schedule),
            ], 201);
        } catch (DomainException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Impossible de créer l’horaire.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | HORAIRES DES EXAMENS
    |--------------------------------------------------------------------------
    */

    /**
     * Liste des horaires d'examen.
     *
     * Un étudiant reçoit :
     * - les horaires généraux (promotion_id = NULL)
     * - les horaires spécifiques à sa promotion
     */
    public function indexExams(Request $request, AcademicReferenceCatalog $catalog)
    {
        try {
            $schedules = $this->scheduleService->getSchedulesFor(
                $request->user(),
                Schedule::TYPE_EXAM,
                loadReferences: false
            );
            $catalog->loadScheduleReferences($schedules);

            return response()->json([
                'success' => true,
                'data' => ScheduleResource::collection($schedules),
            ]);
        } catch (Throwable $e) {
            Log::error(
                'Erreur récupération horaires examens : ' . $e->getMessage()
            );

            return response()->json([
                'success' => false,
                'message' => 'Impossible de récupérer les horaires d\'examens.',
            ], 500);
        }
    }

    /**
     * Création horaire examen.
     */
    public function storeExam(StoreScheduleRequest $request)
    {
        $this->authorize('create', Schedule::class);

        try {
            $data = $request->validated();

            // Le backend impose le type.
            $data['type'] = Schedule::TYPE_EXAM;

            $schedule = $this->scheduleService->create(
                $data,
                $request->file('file'),
                $request->user()
            );

            return response()->json([
                'success' => true,
                'message' => 'Horaire d\'examen ajouté avec succès.',
                'data' => new ScheduleResource($schedule),
            ], 201);
        } catch (DomainException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Impossible de créer l’horaire.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ACTIONS COMMUNES
    |--------------------------------------------------------------------------
    */

    /**
     * Afficher un horaire.
     */
    public function show(Schedule $schedule)
    {
        $this->authorize('view', $schedule);
        $schedule->load(['faculty', 'promotion', 'academicYear', 'uploader']);

        return response()->json([
            'success' => true,
            'data' => new ScheduleResource($schedule),
        ]);
    }

    public function download(Schedule $schedule)
    {
        $this->authorize('view', $schedule);

        return PrivateDocuments::response($schedule->documentPath());
    }

    /**
     * Modifier un horaire.
     */
    public function update(
        UpdateScheduleRequest $request,
        Schedule $schedule
    ) {
        $this->authorize('update', $schedule);

        try {
            $data = $request->validated();

            // Le type ne peut pas être modifié.
            unset($data['type']);

            $schedule->update($data);

            return response()->json([
                'success' => true,
                'message' => 'Horaire modifié.',
                'data' => new ScheduleResource($schedule),
            ]);
        } catch (Throwable $e) {
            Log::error(
                'Erreur modification horaire : ' . $e->getMessage()
            );

            return response()->json([
                'success' => false,
                'message' => 'Impossible de modifier l’horaire.',
            ], 500);
        }
    }

    /**
     * Supprimer un horaire.
     */
    public function destroy(Schedule $schedule)
    {
        $this->authorize('delete', $schedule);

        try {
            $this->scheduleService->delete($schedule);

            return response()->json([
                'success' => true,
                'message' => 'Horaire supprimé.',
            ]);
        } catch (Throwable $e) {
            Log::error(
                'Erreur suppression horaire : ' . $e->getMessage()
            );

            return response()->json([
                'success' => false,
                'message' => 'Suppression impossible.',
            ], 500);
        }
    }
}
