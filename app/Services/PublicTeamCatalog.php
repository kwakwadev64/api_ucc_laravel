<?php

namespace App\Services;

use App\Models\Membre;
use App\Models\SectionEquipe;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;

class PublicTeamCatalog
{
    private const SECTION_TEXT = ['titre', 'description'];

    private const MEMBER_TEXT = ['role', 'description'];

    public function __construct(private PublicCatalogCache $cache)
    {
    }

    public function sections(): Collection
    {
        // Les liens du profil, la photo et les rattachements restent lus en SQL.
        $sections = SectionEquipe::with('membres:id,nom,photo,sujet_memoire,github,linkedin,portfolio,updated_at')
            ->orderBy('id')->get(['id', 'annee', 'section_id', 'updated_at']);

        $members = $sections->flatMap(fn (SectionEquipe $section) => $section->membres)->unique('id');

        if ($sections->count() > 200 || $members->count() > 500) {
            return SectionEquipe::with('membres')->orderBy('id')->get();
        }

        $version = hash('sha256', serialize($sections->map(fn (SectionEquipe $section) => [
            $section->id,
            $section->getRawOriginal('updated_at'),
            $section->membres->map(fn (Membre $member) => [
                $member->id,
                $member->getRawOriginal('updated_at'),
            ])->all(),
        ])->all()));

        $payload = $this->cache->remember(
            PublicCatalogCache::TEAM,
            60,
            fn () => [
                'version' => $version,
                'sections' => SectionEquipe::whereKey($sections->modelKeys())->get(['id', ...self::SECTION_TEXT])
                    ->mapWithKeys(fn (SectionEquipe $section) => [
                        $section->id => Arr::only($section->getAttributes(), self::SECTION_TEXT),
                    ])->all(),
                'members' => Membre::whereKey($members->pluck('id')->all())->get(['id', ...self::MEMBER_TEXT])
                    ->mapWithKeys(fn (Membre $member) => [
                        $member->id => Arr::only($member->getAttributes(), self::MEMBER_TEXT),
                    ])->all(),
            ],
            fn (array $cached) => ($cached['version'] ?? null) === $version
                && is_array($cached['sections'] ?? null)
                && is_array($cached['members'] ?? null)
        );

        foreach ($sections as $section) {
            $section->setRawAttributes(
                $section->getAttributes() + Arr::only($payload['sections'][$section->id] ?? [], self::SECTION_TEXT),
                true
            );

            foreach ($section->membres as $member) {
                $member->setRawAttributes(
                    $member->getAttributes() + Arr::only($payload['members'][$member->id] ?? [], self::MEMBER_TEXT),
                    true
                );
            }
        }

        return $sections;
    }
}
