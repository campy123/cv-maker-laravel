<?php

use App\Models\Payment;
use App\Models\Resume;
use App\Models\ResumeVersion;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

it('relates versions to their resume and payments and derives paid state', function () {
    $user = User::factory()->create();
    $resume = Resume::create([
        'user_id' => $user->id,
        'title' => 'Versioned CV',
        'language' => 'fr',
        'template' => 'modern',
        'status' => 'draft',
    ]);

    $version = ResumeVersion::create([
        'resume_id' => $resume->id,
        'version_number' => 1,
        'snapshot' => ['title' => 'Versioned CV', 'experiences' => []],
        'content_hash' => hash('sha256', 'versioned-cv'),
        'source' => 'prepared',
    ]);

    $payment = Payment::create([
        'user_id' => $user->id,
        'resume_id' => $resume->id,
        'resume_version_id' => $version->id,
        'amount' => 1000,
        'currency' => 'XOF',
        'provider' => 'wave',
        'status' => 'pending',
    ]);

    expect($resume->versions)->toHaveCount(1)
        ->and($version->resume->is($resume))->toBeTrue()
        ->and($payment->resumeVersion->is($version))->toBeTrue()
        ->and($version->isPaid())->toBeFalse();

    $payment->update([
        'status' => 'paid',
        'transaction_id' => 'TEST-' . Illuminate\Support\Str::uuid(),
        'paid_at' => now(),
    ]);

    expect($version->isPaid())->toBeTrue();
});

it('backfills a marked current-content baseline only for resumes with paid payments', function () {
    $connectionName = 'resume_version_migration_' . Str::lower(Str::random(8));

    config([
        "database.connections.{$connectionName}" => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
    ]);

    DB::purge($connectionName);

    try {
        $schema = Schema::connection($connectionName);

        $schema->create('users', function (Blueprint $table): void {
            $table->id();
        });

        $schema->create('resumes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('language');
            $table->string('template');
            $table->string('status');
            $table->timestamps();
        });

        $schema->create('personal_informations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resume_id')->constrained()->cascadeOnDelete();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('professional_title')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('country')->nullable();
            $table->string('linkedin')->nullable();
            $table->string('website')->nullable();
            $table->text('summary')->nullable();
            $table->string('photo')->nullable();
        });

        $schema->create('experiences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resume_id')->constrained()->cascadeOnDelete();
            $table->string('job_title');
            $table->string('company');
            $table->string('location')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_current')->default(false);
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
        });

        $schema->create('educations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resume_id')->constrained()->cascadeOnDelete();
            $table->string('degree');
            $table->string('institution');
            $table->string('location')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_current')->default(false);
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
        });

        $schema->create('skills', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resume_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('level')->nullable();
            $table->string('category')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
        });

        $schema->create('languages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resume_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('level')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
        });

        $schema->create('custom_sections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('resume_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->unsignedInteger('sort_order')->default(0);
        });

        $schema->create('custom_section_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('custom_section_id')->constrained()->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->text('content')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
        });

        $schema->create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resume_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('XOF');
            $table->string('provider');
            $table->string('transaction_id')->nullable()->unique();
            $table->string('status')->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        $legacy = DB::connection($connectionName);
        $legacy->table('users')->insert(['id' => 1]);
        $legacy->table('resumes')->insert([
            'id' => 10,
            'user_id' => 1,
            'title' => 'Current CV content',
            'language' => 'fr',
            'template' => 'ats',
            'status' => 'draft',
        ]);
        $legacy->table('personal_informations')->insert([
            'resume_id' => 10,
            'first_name' => 'Awa',
            'last_name' => 'Traore',
            'summary' => 'Snapshot source data',
        ]);
        $legacy->table('experiences')->insert([
            'resume_id' => 10,
            'job_title' => 'Engineer',
            'company' => 'Example Co',
            'sort_order' => 0,
        ]);
        $legacy->table('custom_sections')->insert([
            'id' => 30,
            'resume_id' => 10,
            'title' => 'Projects',
            'sort_order' => 0,
        ]);
        $legacy->table('custom_section_items')->insert([
            'custom_section_id' => 30,
            'title' => 'Portfolio',
            'content' => 'Example project',
            'sort_order' => 0,
        ]);
        $legacy->table('payments')->insert([
            ['id' => 41, 'user_id' => 1, 'resume_id' => 10, 'amount' => 1000, 'provider' => 'wave', 'status' => 'paid'],
            ['id' => 42, 'user_id' => 1, 'resume_id' => 10, 'amount' => 1000, 'provider' => 'wave', 'status' => 'paid'],
            ['id' => 43, 'user_id' => 1, 'resume_id' => 10, 'amount' => 1000, 'provider' => 'wave', 'status' => 'pending'],
            ['id' => 44, 'user_id' => 1, 'resume_id' => 10, 'amount' => 1000, 'provider' => 'wave', 'status' => 'failed'],
        ]);

        $migration = require database_path('migrations/2026_12_19_000001_create_resume_versions_table.php');
        $migrationConnection = new ReflectionProperty($migration, 'connection');
        $migrationConnection->setValue($migration, $connectionName);
        $migration->up();

        $versions = $legacy->table('resume_versions')->get();
        $snapshot = json_decode($versions->first()->snapshot, true, flags: JSON_THROW_ON_ERROR);

        expect($versions)->toHaveCount(1)
            ->and($versions->first()->version_number)->toBe(1)
            ->and($versions->first()->source)->toBe('legacy_baseline')
            ->and($snapshot['title'])->toBe('Current CV content')
            ->and($snapshot['personal_information']['first_name'])->toBe('Awa')
            ->and($snapshot['experiences'][0]['job_title'])->toBe('Engineer')
            ->and($snapshot['custom_sections'][0]['items'][0]['content'])->toBe('Example project');

        $payments = $legacy->table('payments')->orderBy('id')->get();

        expect($payments[0]->resume_version_id)->toBe($versions->first()->id)
            ->and($payments[1]->resume_version_id)->toBe($versions->first()->id)
            ->and($payments[2]->resume_version_id)->toBeNull()
            ->and($payments[2]->status)->toBe('pending')
            ->and($payments[3]->resume_version_id)->toBeNull()
            ->and($payments[3]->status)->toBe('failed');
    } finally {
        DB::purge($connectionName);
    }
});
