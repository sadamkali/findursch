<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('schools') || ! Schema::hasColumn('schools', 'owner_id') || ! Schema::hasColumn('schools', 'type_id')) {
            throw new RuntimeException('School discovery import requires schools.owner_id and schools.type_id.');
        }

        DB::statement('ALTER TABLE public.schools ALTER COLUMN owner_id DROP NOT NULL');
        DB::statement('ALTER TABLE public.schools ALTER COLUMN type_id DROP NOT NULL');

        Schema::create('school_import_batches', function (Blueprint $table) {
            $table->id();
            $table->string('token_hash', 64)->unique();
            $table->string('file_name', 255);
            $table->string('file_sha256', 64);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('source_row_count')->default(0);
            $table->unsignedInteger('imported_rows')->default(0);
            $table->unsignedInteger('updated_rows')->default(0);
            $table->unsignedInteger('skipped_rows')->default(0);
            $table->unsignedInteger('unresolved_rows')->default(0);
            $table->string('status', 32)->default('completed');
            $table->timestamps();
        });

        Schema::create('school_import_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('school_import_batches')->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->string('action', 40);
            $table->string('file_sha256', 64);
            $table->jsonb('source_values')->nullable();
            $table->jsonb('corrected_values')->nullable();
            $table->jsonb('location_resolution')->nullable();
            $table->jsonb('duplicate_matches')->nullable();
            $table->jsonb('validation_errors')->nullable();
            $table->jsonb('updated_fields')->nullable();
            $table->string('duplicate_decision', 64)->nullable();
            $table->string('location_decision', 128)->nullable();
            $table->timestamps();
            $table->unique(['batch_id', 'row_number'], 'school_import_rows_batch_row_unique');
            $table->index(['school_id', 'created_at'], 'school_import_rows_school_created_idx');
        });

        DB::statement('ALTER TABLE public.school_import_batches ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE public.school_import_rows ENABLE ROW LEVEL SECURITY');
    }

    public function down(): void
    {
        if (DB::table('schools')->whereNull('owner_id')->exists()) {
            throw new RuntimeException('Assign all unclaimed schools before rolling back discovery-import support.');
        }
        if (DB::table('schools')->whereNull('type_id')->exists()) {
            throw new RuntimeException('Classify all unclassified schools before rolling back discovery-import support.');
        }

        Schema::dropIfExists('school_import_rows');
        Schema::dropIfExists('school_import_batches');
        DB::statement('ALTER TABLE public.schools ALTER COLUMN owner_id SET NOT NULL');
        DB::statement('ALTER TABLE public.schools ALTER COLUMN type_id SET NOT NULL');
    }
};
