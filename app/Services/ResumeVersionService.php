<?php

namespace App\Services;

use App\Models\Resume;
use App\Models\ResumeVersion;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use JsonException;

class ResumeVersionService
{
    /**
     * Capture the current resume content and reuse or create its immutable version.
     *
     * @throws JsonException
     */
    public function prepare(Resume $resume): ResumeVersion
    {
        $connectionName = $resume->getConnectionName() ?? DB::getDefaultConnection();
        $connection = DB::connection($connectionName);

        try {
            return $connection->transaction(function () use ($connection, $connectionName, $resume): ResumeVersion {
                // Serialize version allocation per resume where the database supports row locks.
                $lockedResume = $connection->table('resumes')
                    ->where('id', $resume->getKey())
                    ->lockForUpdate()
                    ->first();

                if (!$lockedResume) {
                    throw (new ModelNotFoundException())->setModel(Resume::class, [$resume->getKey()]);
                }

                $snapshot = $this->capture($connection, $lockedResume);
                $normalized = $this->normalize($snapshot);
                $snapshotJson = json_encode(
                    $normalized,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
                );
                $contentHash = hash('sha256', $snapshotJson);

                $existingVersions = ResumeVersion::on($connectionName)
                    ->where('resume_id', $lockedResume->id)
                    ->orderBy('version_number')
                    ->get();

                foreach ($existingVersions as $existingVersion) {
                    // Compare normalized snapshots as well as hashes so legacy_baseline
                    // snapshots remain reusable despite their pre-service hash encoding.
                    if ($this->normalize($existingVersion->snapshot) === $normalized) {
                        return $existingVersion;
                    }
                }

                $nextVersionNumber = ((int) $existingVersions->max('version_number')) + 1;

                return ResumeVersion::on($connectionName)->create([
                    'resume_id' => $lockedResume->id,
                    'version_number' => $nextVersionNumber,
                    'snapshot' => $normalized,
                    'content_hash' => $contentHash,
                    'source' => 'prepared',
                ]);
            }, 3);
        } catch (QueryException $exception) {
            // The unique (resume_id, content_hash) index is the final concurrency guard.
            $currentResume = $connection->table('resumes')->where('id', $resume->getKey())->first();
            if (!$currentResume) {
                throw $exception;
            }

            $snapshot = $this->capture($connection, $currentResume);
            $normalized = $this->normalize($snapshot);
            $contentHash = hash('sha256', json_encode(
                $normalized,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            ));

            $existing = ResumeVersion::on($connectionName)
                ->where('resume_id', $resume->getKey())
                ->where('content_hash', $contentHash)
                ->first();

            if ($existing) {
                return $existing;
            }

            throw $exception;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function captureCurrent(Resume $resume): array
    {
        $connectionName = $resume->getConnectionName() ?? DB::getDefaultConnection();
        $connection = DB::connection($connectionName);
        $row = $connection->table('resumes')->where('id', $resume->getKey())->first();

        if (!$row) {
            throw (new ModelNotFoundException())->setModel(Resume::class, [$resume->getKey()]);
        }

        return $this->normalize($this->capture($connection, $row));
    }

    /** @return array<string, mixed> */
    private function capture(Connection $connection, object $resume): array
    {
        $resumeId = $resume->id;
        $personalInformation = $connection->table('personal_informations')
            ->where('resume_id', $resumeId)
            ->orderBy('id')
            ->first([
                'first_name', 'last_name', 'professional_title', 'email', 'phone',
                'address', 'city', 'country', 'linkedin', 'website', 'summary', 'photo',
            ]);

        $snapshot = [
            'title' => $resume->title,
            'language' => $resume->language,
            'template' => $resume->template,
            'personal_information' => $personalInformation ? (array) $personalInformation : null,
            'experiences' => $this->rows($connection, 'experiences', $resumeId, [
                'job_title', 'company', 'location', 'start_date', 'end_date', 'is_current',
                'description', 'sort_order',
            ]),
            'educations' => $this->rows($connection, 'educations', $resumeId, [
                'degree', 'institution', 'location', 'start_date', 'end_date', 'is_current',
                'description', 'sort_order',
            ]),
            'skills' => $this->rows($connection, 'skills', $resumeId, [
                'name', 'level', 'category', 'sort_order',
            ]),
            'languages' => $this->rows($connection, 'languages', $resumeId, [
                'name', 'level', 'sort_order',
            ]),
            'custom_sections' => [],
        ];

        $sections = $connection->table('custom_sections')
            ->where('resume_id', $resumeId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'title', 'sort_order']);

        foreach ($sections as $section) {
            // Query items by their section's stable ordered position, keeping the
            // snapshot independent of database IDs and safe to hash deterministically.
            $snapshot['custom_sections'][] = [
                'title' => $section->title,
                'sort_order' => $section->sort_order,
                'items' => $connection->table('custom_section_items')
                    ->where('custom_section_id', $section->id)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get(['title', 'content', 'sort_order'])
                    ->map(fn (object $item): array => (array) $item)
                    ->all(),
            ];
        }

        return $snapshot;
    }

    /** @param list<string> $columns
     *  @return list<array<string, mixed>>
     */
    private function rows(Connection $connection, string $table, int|string $resumeId, array $columns): array
    {
        return $connection->table($table)
            ->where('resume_id', $resumeId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get($columns)
            ->map(fn (object $row): array => (array) $row)
            ->all();
    }

    /**
     * Sort object keys recursively while preserving list order and scalar values.
     * Preserving database scalar representations keeps legacy snapshots comparable.
     *
     * @param mixed $value
     * @return mixed
     */
    private function normalize(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        if (!array_is_list($value)) {
            ksort($value);
        }

        foreach ($value as $key => $item) {
            $value[$key] = $this->normalize($item);
        }

        return $value;
    }
}
