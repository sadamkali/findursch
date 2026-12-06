<?php

namespace App\\Services;

use App\\Models\\School;
use Illuminate\\Support\\Facades\\DB;\nuse Illuminate\\Support\\Facades\\Schema;
use Illuminate\\Validation\\ValidationException;

class SchoolIdentityLifecycleService
{
    public function archive(School $school,int $actorId,?string $reason=null): void
    {
        DB::transaction(function() use($school,$actorId,$reason) {
            $school=School::withTrashed()->lockForUpdate()->findOrFail($school->id);
            if($school->merged_into_id) throw ValidationException::withMessages(['school'=>['This record has already been merged.']]);
            if($school->trashed()) throw ValidationException::withMessages(['school'=>['This school is already archived.']]);
            $oldStatus=$school->status;
            $school->forceFill(['archived_previous_status'=>$oldStatus,'archived_at'=>now(),
                'archived_by'=>$actorId,'archive_reason'=>$reason,'status'=>'suspended'])->save();
            $school->delete();
            $this->event($school,null,$actorId,'archived',$reason,['previous_status'=>$oldStatus]);
        });
    }

    public function restore(School $school,int $actorId): void
    {
        DB::transaction(function() use($school,$actorId) {
            $school=School::withTrashed()->lockForUpdate()->findOrFail($school->id);
            if($school->merged_into_id) throw ValidationException::withMessages(['school'=>['A merged school cannot be restored independently.']]);
            if(!$school->trashed()) throw ValidationException::withMessages(['school'=>['This school is not archived.']]);
            $school->restore();
            $school->forceFill(['status'=>$school->archived_previous_status ?: 'pending',
                'archived_previous_status'=>null,'archived_at'=>null,'archived_by'=>null,'archive_reason'=>null])->save();
            $this->event($school,null,$actorId,'restored',null,[]);
        });
    }

    public function merge(School $source,int $targetId,int $actorId,?string $reason=null,string $profilePolicy='fill_empty'): array
    {
        if((int)$source->id===$targetId) throw ValidationException::withMessages(['target_school_id'=>['Choose a different surviving school.']]);
        return DB::transaction(function() use($source,$targetId,$actorId,$reason,$profilePolicy) {
            $source=School::withTrashed()->lockForUpdate()->findOrFail($source->id);
            $target=School::query()->lockForUpdate()->findOrFail($targetId);
            if($source->merged_into_id || $target->merged_into_id || $target->trashed()) {
                throw ValidationException::withMessages(['school'=>['Choose a live source and a live, non-merged surviving school.']]);
            }
            if($source->trashed() && !$source->archived_at) throw ValidationException::withMessages(['school'=>['The source record cannot be merged.']]);
            $fields=['tagline','description','founded_year','registration_number','address','town','po_box',
                'nearest_landmark','maps_url','ownership','religious_affiliation','phone','email','website','whatsapp',
                'facebook_url','instagram_url','fees_from','fees_to','activities','meta_title','meta_description'];
            $changes=[];
            foreach($fields as $field) {
                $src=$source->getAttribute($field); $dst=$target->getAttribute($field);
                if(filled($src) && ($profilePolicy==='prefer_source' || blank($dst))) $changes[$field]=$src;
            }
            if($changes) $target->forceFill($changes)->save();

            foreach(['school_curriculum'=>'curriculum_id','school_facilities'=>'facility_id'] as $table=>$key) {
                if(!Schema::hasTable($table)) continue;
                $rows=DB::table($table)->where('school_id',$source->id)->get();
                foreach($rows as $row) {
                    $exists=DB::table($table)->where('school_id',$target->id)->where($key,$row->{$key})->exists();
                    if(!$exists) {
                        $data=(array)$row; unset($data['id']); $data['school_id']=$target->id;
                        DB::table($table)->insertOrIgnore($data);
                    }
                }
                DB::table($table)->where('school_id',$source->id)->delete();
            }

            $transferred=[];
            foreach(['school_programs','school_fees','school_contacts','school_documents','school_posts','school_videos','school_advertisements'] as $table) {
                if(Schema::hasTable($table) && Schema::hasColumn($table,'school_id')) {
                    $transferred[$table]=DB::table($table)->where('school_id',$source->id)->update(['school_id'=>$target->id]);
                }
            }

            if(Schema::hasTable('media')) {
                $mediaRows=DB::table('media')->where('model_type',$source->getMorphClass())->where('model_id',$source->id)->get();
                foreach($mediaRows as $media) {
                    $single=in_array($media->collection_name,['logo','badge','cover'],true);
                    $occupied=$single && DB::table('media')->where('model_type',$target->getMorphClass())
                        ->where('model_id',$target->id)->where('collection_name',$media->collection_name)->exists();
                    if(!$occupied) DB::table('media')->where('id',$media->id)->update(['model_id'=>$target->id,'model_type'=>$target->getMorphClass()]);
                }
            }

            $status=$source->status;
            $source->forceFill(['archived_previous_status'=>$status,'status'=>'suspended','archived_at'=>now(),
                'archived_by'=>$actorId,'archive_reason'=>$reason ?: 'Merged into school #'.$target->id,
                'merged_into_id'=>$target->id,'merged_at'=>now(),'merged_by'=>$actorId])->save();
            if(!$source->trashed()) $source->delete();
            $this->event($source,$target,$actorId,'merged',$reason,['previous_status'=>$status,'transferred_rows'=>$transferred,
                'history_retained_on_source'=>['payments','subscriptions','reviews','inquiries','school_views','featured_slots','activity_log']]);
            return ['source_school_id'=>(int)$source->id,'surviving_school_id'=>(int)$target->id,'transferred_rows'=>$transferred];
        });
    }

    private function event(School $school,?School $related,int $actor,string $type,?string $reason,array $meta): void
    {
        DB::table('school_identity_events')->insert(['school_id'=>$school->id,'related_school_id'=>$related?->id,
            'actor_id'=>$actor,'event_type'=>$type,'reason'=>$reason,'metadata'=>json_encode($meta),
            'created_at'=>now(),'updated_at'=>now()]);
    }
}
