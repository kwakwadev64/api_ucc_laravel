<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Faculty;
use App\Models\Promotion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class AcademicReferenceCatalog
{
    public function __construct(private PublicCatalogCache $cache)
    {
    }

    public function loadCoursePromotions(Collection $courses): void
    {
        $this->loadRelations($courses, [
            'promotion' => [new Promotion, 'promotion_id'],
        ]);
    }

    public function loadScheduleReferences(Collection $schedules): void
    {
        $this->loadRelations($schedules, [
            'promotion' => [new Promotion, 'promotion_id'],
            'faculty' => [new Faculty, 'faculty_id'],
            'academicYear' => [new AcademicYear, 'academic_year_id'],
        ]);
    }

    private function loadRelations(Collection $records, array $relations): void
    {
        if ($records->isEmpty()) {
            return;
        }

        $catalog = $this->cache->remember(
            PublicCatalogCache::ACADEMIC_REFERENCES,
            60,
            fn () => [
                'promotions' => $this->publicRows(new Promotion, [
                    'id', 'faculty_id', 'name', 'level', 'academic_year_id', 'is_active', 'created_at', 'updated_at',
                ]),
                'faculties' => $this->publicRows(new Faculty, ['id', 'name']),
                'academic_years' => $this->publicRows(new AcademicYear, ['id', 'name']),
            ]
        );

        foreach ($relations as $name => [$model, $foreignKey]) {
            $rows = $catalog[$model->getTable()] ?? [];

            foreach ($records as $record) {
                $id = $record->getAttribute($foreignKey);

                if ($id === null) {
                    $record->setRelation($name, null);
                } elseif (isset($rows[$id])) {
                    $record->setRelation($name, $model->newFromBuilder($rows[$id]));
                }
            }
        }

        // Une référence absente de l’instantané peut avoir été créée entre-temps.
        $records->loadMissing(array_keys($relations));
    }

    private function publicRows(Model $model, array $columns): array
    {
        return $model->newQuery()->get($columns)
            ->mapWithKeys(fn (Model $row) => [$row->getKey() => $row->getAttributes()])
            ->all();
    }
}
