<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;
use Illuminate\\Support\\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->string('normalized_name',255)->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('archive_reason')->nullable();
            $table->string('archived_previous_status',40)->nullable();
            $table->foreignId('merged_into_id')->nullable()->constrained('schools')->restrictOnDelete();
            $table->timestamp('merged_at')->nullable();
            $table->foreignId('merged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->index(['district_id','normalized_name'],'schools_district_normalized_name_idx');
            $table->index('merged_into_id','schools_merged_into_id_idx');
            $table->index('deleted_at','schools_deleted_at_idx');
        });
        DB::table('schools')->select(['id','name'])->orderBy('id')->chunkById(500,function($schools) {
            foreach($schools as $school) {
                $name=Str::ascii(mb_strtolower(trim((string)$school->name)));
                $name=str_replace(['&','+'],' and ',$name);
                $name=preg_replace('/[^a-z0-9]+/i',' ',$name)??'';
                $name=trim(preg_replace('/\\s+/',' ',$name)??'');
                DB::table('schools')->where('id',$school->id)->update(['normalized_name'=>$name]);
            }
        });
        Schema::create('school_identity_events',function(Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->restrictOnDelete();
            $table->foreignId('related_school_id')->nullable()->constrained('schools')->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type',32);
            $table->text('reason')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamps();
            $table->index(['school_id','created_at'],'school_identity_events_school_created_idx');
            $table->index(['related_school_id','created_at'],'school_identity_events_related_created_idx');
        });
        DB::statement('ALTER TABLE public.school_identity_events ENABLE ROW LEVEL SECURITY');
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.prevent_school_hard_delete()
            RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'School records cannot be physically deleted. Archive or merge the school instead.';
            END;
            $$;
            CREATE TRIGGER schools_prevent_hard_delete BEFORE DELETE ON public.schools
            FOR EACH ROW EXECUTE FUNCTION public.prevent_school_hard_delete();
            REVOKE EXECUTE ON FUNCTION public.prevent_school_hard_delete() FROM PUBLIC;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS schools_prevent_hard_delete ON public.schools');
        DB::unprepared('DROP FUNCTION IF EXISTS public.prevent_school_hard_delete()');
        Schema::dropIfExists('school_identity_events');
        Schema::table('schools',function(Blueprint $table) {
            $table->dropForeign(['archived_by']);
            $table->dropForeign(['merged_into_id']);
            $table->dropForeign(['merged_by']);
            $table->dropIndex('schools_district_normalized_name_idx');
            $table->dropIndex('schools_merged_into_id_idx');
            $table->dropIndex('schools_deleted_at_idx');
            $table->dropSoftDeletes();
            $table->dropColumn(['normalized_name','archived_at','archived_by','archive_reason','archived_previous_status','merged_into_id','merged_at','merged_by']);
        });
    }
};
