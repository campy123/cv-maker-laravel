<?php

namespace App\Services;

use App\Models\CustomSection;
use App\Models\CustomSectionItem;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Language;
use App\Models\PersonalInformation;
use App\Models\Resume;
use App\Models\ResumeVersion;
use App\Models\Skill;
use Illuminate\Database\Eloquent\Collection;
use UnexpectedValueException;

class ResumeVersionSnapshotPresenter
{
    /**
     * Create the Eloquent-shaped data contract used by the existing PDF views.
     * No current resume or relation data is queried or merged here.
     */
    public function present(ResumeVersion $version): Resume
    {
        $snapshot = $version->snapshot;

        if (!is_array($snapshot) || !isset($snapshot['template'], $snapshot['language'])) {
            throw new UnexpectedValueException('Resume version snapshot is incomplete.');
        }

        $resume = new Resume([
            'title' => $snapshot['title'] ?? 'CV',
            'language' => $snapshot['language'],
            'template' => $snapshot['template'],
            'status' => 'snapshot',
        ]);
        $resume->setRawAttributes(['id' => $version->resume_id] + $resume->getAttributes());

        $personal = $snapshot['personal_information'] ?? null;
        $resume->setRelation(
            'personalInformation',
            is_array($personal) ? new PersonalInformation($personal) : null
        );

        $resume->setRelation('experiences', $this->models(Experience::class, $snapshot['experiences'] ?? []));
        $resume->setRelation('educations', $this->models(Education::class, $snapshot['educations'] ?? []));
        $resume->setRelation('skills', $this->models(Skill::class, $snapshot['skills'] ?? []));
        $resume->setRelation('languages', $this->models(Language::class, $snapshot['languages'] ?? []));

        $sections = [];
        foreach ($snapshot['custom_sections'] ?? [] as $sectionData) {
            $section = new CustomSection([
                'title' => $sectionData['title'] ?? '',
                'sort_order' => $sectionData['sort_order'] ?? 0,
            ]);
            $section->setRelation(
                'items',
                $this->models(CustomSectionItem::class, $sectionData['items'] ?? [])
            );
            $sections[] = $section;
        }
        $resume->setRelation('customSections', new Collection($sections));

        return $resume;
    }

    /** @param class-string<\Illuminate\Database\Eloquent\Model> $model
     *  @param array<int, array<string, mixed>> $rows
     */
    private function models(string $model, array $rows): Collection
    {
        return new Collection(array_map(fn (array $row) => new $model($row), $rows));
    }
}
