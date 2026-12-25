<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create immutable resume snapshots and associate legacy paid payments
     * with an explicitly marked cutover snapshot of the current resume data.
     */
    public function up(): void
    {
        $connectionName = $this->getConnection() ?? DB::getDefaultConnection();
        $connection = DB::connection($connectionName);
        $schema = Schema::connection($connectionName);

        $connection->transaction(function () use ($connection, $schema): void {
            $schema->create('resume_versions', function (Blueprint $table): void {
                $table->id();

                $table->foreignId('resume_id')
                    ->constrained()
                    ->cascadeOnDelete();

                $table->unsignedInteger('version_number');
                $table->json('snapshot');
                $table->char('content_hash', 64);

                // legacy_baseline identifies cutover snapshots; it does not
                // claim that the snapshot matches the original paid content.
                $table->string('source')->default('prepared');

                $table->timestamps();

                $table->unique(['resume_id', 'version_number']);
                $table->unique(['resume_id', 'content_hash']);
            });

            $schema->table('payments', function (Blueprint $table): void {
                $table->foreignId('resume_version_id')
                    ->nullable()
                    ->constrained('resume_versions')
                    ->cascadeOnDelete();
            });

            $paidResumeIds = $connection->table('payments')
                ->where('status', 'paid')
                ->distinct()
                ->orderBy('resume_id')
                ->pluck('resume_id');

            foreach ($paidResumeIds as $resumeId) {
                $resume = $connection->table('resumes')
                    ->where('id', $resumeId)
                    ->first();

                if (!$resume) {
                    continue;
                }

                $snapshot = $this->captureSnapshot($connection, $resume);
                $snapshotJson = json_encode(
                    $snapshot,
                    JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                        | JSON_THROW_ON_ERROR
                );

                $versionId = $connection->table('resume_versions')->insertGetId([
                    'resume_id' => $resumeId,
                    'version_number' => 1,
                    'snapshot' => $snapshotJson,
                    'content_hash' => hash('sha256', $snapshotJson),
                    'source' => 'legacy_baseline',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Preserve all confirmed legacy entitlements for this CV.
                // Pending and failed payment records are deliberately untouched.
                $connection->table('payments')
                    ->where('resume_id', $resumeId)
                    ->where('status', 'paid')
                    ->update(['resume_version_id' => $versionId]);
            }
        });
    }

    /**
     * Capture every field currently needed by the resume PDF templates.
     * Arrays are ordered by sort_order and then primary key for stable hashes.
     *
     * @return array<string, mixed>
     */
    private function captureSnapshot($connection, object $resume): array
    {
        $resumeId = $resume->id;

        $personalInformation = $connection->table('personal_informations')
            ->where('resume_id', $resumeId)
            ->orderBy('id')
            ->first([
                'first_name',
                'last_name',
                'professional_title',
                'email',
                'phone',
                'address',
                'city',
                'country',
                'linkedin',
                'website',
                'summary',
                'photo',
            ]);

        $snapshot = [
            'title' => $resume->title,
            'language' => $resume->language,
            'template' => $resume->template,
            'personal_information' => $personalInformation
                ? (array) $personalInformation
                : null,
            'experiences' => $this->orderedRows($connection, 'experiences', $resumeId, [
                'job_title',
                'company',
                'location',
                'start_date',
                'end_date',
                'is_current',
                'description',
                'sort_order',
            ]),
            'educations' => $this->orderedRows($connection, 'educations', $resumeId, [
                'degree',
                'institution',
                'location',
                'start_date',
                'end_date',
                'is_current',
                'description',
                'sort_order',
            ]),
            'skills' => $this->orderedRows($connection, 'skills', $resumeId, [
                'name',
                'level',
                'category',
                'sort_order',
            ]),
            'languages' => $this->orderedRows($connection, 'languages', $resumeId, [
                'name',
                'level',
                'sort_order',
            ]),
            'custom_sections' => [],
        ];

        $sections = $connection->table('custom_sections')
            ->where('resume_id', $resumeId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'title', 'sort_order']);

        foreach ($sections as $section) {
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

    /**
     * @param  list<string>  $columns
     * @return list<array<string, mixed>>
     */
    private function orderedRows($connection, string $table, int $resumeId, array $columns): array
    {
        return $connection->table($table)
            ->where('resume_id', $resumeId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get($columns)
            ->map(fn (object $row): array => (array) $row)
            ->all();
    }

    public function down(): void
    {
        $schema = Schema::connection($this->getConnection() ?? DB::getDefaultConnection());

        $schema->table('payments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('resume_version_id');
        });

        $schema->dropIfExists('resume_versions');
    }
};
