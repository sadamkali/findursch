<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\SchoolDiscoveryImportService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AdminSchoolImportController extends Controller
{
    public function preview(Request $request): JsonResponse
    {
        $this->authorizeImport($request);
        $file = $this->validatedFile($request);
        $hash = hash_file('sha256', $file->getRealPath());
        if (! is_string($hash)) return response()->json(['message'=>'Could not fingerprint the uploaded workbook.'],422);

        $service = app(SchoolDiscoveryImportService::class);
        $previewToken = hash('sha256',$request->user()->id.'|'.$hash.'|findursch-discovery-v1');
        $batchTokenHash = hash('sha256',$previewToken);
        $priorBatch = DB::table('school_import_batches')->where('token_hash',$batchTokenHash)->first();
        $alreadyProcessedRows = [];
        if ($priorBatch) {
            $alreadyProcessedRows = DB::table('school_import_rows')
                ->where('batch_id',$priorBatch->id)
                ->whereIn('action',['imported_unclaimed','updated_selected_fields','skipped_duplicate'])
                ->pluck('row_number')
                ->mapWithKeys(fn ($number) => [(string) $number => true])
                ->all();
        }
        $rows = $service->prepare($file,[],[],[],[],[],$alreadyProcessedRows);
        $summary = $service->summarise($rows,$service->schoolTypes());
        $summary['file_name']=$file->getClientOriginalName();
        $summary['preview_token']=$previewToken;
        return response()->json(['data'=>$summary]);
    }

    public function import(Request $request): JsonResponse
    {
        $this->authorizeImport($request);
        $file=$this->validatedFile($request);
        $valid=Validator::make($request->all(),[
            'preview_token'=>['required','string','size:64'],
            'duplicate_decisions'=>['nullable','string'],'location_decisions'=>['nullable','string'],
            'duplicate_signatures'=>['nullable','string'],'location_signatures'=>['nullable','string'],
            'update_field_decisions'=>['nullable','string'],
        ]);
        if($valid->fails()) return response()->json(['message'=>'Check the file again before importing. The preview confirmation is missing or invalid.'],422);

        $hash=hash_file('sha256',$file->getRealPath());
        $token=(string)$request->input('preview_token');
        $expected=is_string($hash)?hash('sha256',$request->user()->id.'|'.$hash.'|findursch-discovery-v1'):'';
        if($expected===''||!hash_equals($expected,$token)) return response()->json(['message'=>'The file has changed since preview. Run Check file again.'],409);

        if(!$this->schemaReady()) return response()->json(['message'=>'The discovery-import migration has not been applied. Nothing was imported. Reconcile existing migration history before applying it.'],503);

        $maps=[];
        foreach(['duplicate_decisions','location_decisions','duplicate_signatures','location_signatures','update_field_decisions'] as $field) $maps[$field]=$this->decodeMap($request->input($field),$field);

        $service=app(SchoolDiscoveryImportService::class);
        $rows=$service->prepare($file,$maps['duplicate_decisions'],$maps['location_decisions'],$maps['duplicate_signatures'],$maps['location_signatures'],$maps['update_field_decisions']);
        $summary=$service->summarise($rows,$service->schoolTypes());
        $processable=array_filter($rows,fn($r)=>$r['skipped']||($r['ready']&&($r['duplicate_candidates']===[]||$r['duplicate_decision']==='create_separately'||str_starts_with($r['duplicate_decision'],'update_existing:'))));
        if($processable===[]) return response()->json(['message'=>'No rows are ready. Resolve School Name, District, location and duplicate decisions. Nothing was saved.','data'=>$summary],422);

        $tokenHash=hash('sha256',$token);
        $prior=DB::table('school_import_batches')->where('token_hash',$tokenHash)->first();
        if($prior && $prior->status === 'completed') return $this->priorResult($prior);

        $alreadyProcessedRows = [];
        if ($prior) {
            $alreadyProcessedRows = DB::table('school_import_rows')
                ->where('batch_id',$prior->id)
                ->whereIn('action',['imported_unclaimed','updated_selected_fields','skipped_duplicate'])
                ->pluck('row_number')
                ->mapWithKeys(fn ($number) => [(string) $number => true])
                ->all();
        }
        $service=app(SchoolDiscoveryImportService::class);
        $rows=$service->prepare($file,$maps['duplicate_decisions'],$maps['location_decisions'],$maps['duplicate_signatures'],$maps['location_signatures'],$maps['update_field_decisions'],$alreadyProcessedRows);
        $summary=$service->summarise($rows,$service->schoolTypes());
        $processable=array_filter($rows,fn($r)=>!($r['already_processed']??false)&&($r['skipped']||($r['ready']&&($r['duplicate_candidates']===[]||$r['duplicate_decision']==='create_separately'||str_starts_with($r['duplicate_decision'],'update_existing:')))));
        if($processable===[]) {
            if ($prior) return $this->priorResult($prior);
            return response()->json(['message'=>'No rows are ready. Resolve School Name, District, location and duplicate decisions. Nothing was saved.','data'=>$summary],422);
        }

        try {
            $result=DB::transaction(function() use($rows,$request,$tokenHash,$file,$hash,$prior) {
                if ($prior) {
                    DB::table('school_import_batches')->where('id',$prior->id)->lockForUpdate()->first();
                    $batch=(int)$prior->id;
                    DB::table('school_import_batches')->where('id',$batch)->update(['status'=>'processing','updated_at'=>now()]);
                } else {
                    $batch=DB::table('school_import_batches')->insertGetId([
                        'token_hash'=>$tokenHash,'file_name'=>Str::limit($file->getClientOriginalName(),255,''),
                        'file_sha256'=>$hash,'created_by'=>$request->user()->id,'source_row_count'=>count($rows),
                        'imported_rows'=>0,'updated_rows'=>0,'skipped_rows'=>0,'unresolved_rows'=>0,'status'=>'processing',
                        'created_at'=>now(),'updated_at'=>now(),
                    ]);
                }
                $counts=['imported'=>0,'updated'=>0,'skipped'=>0,'unresolved'=>0];
                $audit=[];
                foreach(array_chunk($rows,200) as $chunk) {
                    foreach($chunk as $r) {
                        if ($r['already_processed'] ?? false) {
                            continue;
                        }
                        $schoolId=null; $action='needs_review'; $updated=[];
                        if($r['skipped']) {$action='skipped_duplicate';$counts['skipped']++;}
                        elseif($r['ready']&&str_starts_with($r['duplicate_decision'],'update_existing:')) {
                            $id=(int)substr($r['duplicate_decision'],strlen('update_existing:'));
                            $target=School::query()->findOrFail($id);
                            foreach($r['update_payload'] as $field=>$value){$target->{$field}=$value;$updated[]=$field;}
                            if($updated!==[]){$target->save();$schoolId=(int)$target->id;$action='updated_selected_fields';$counts['updated']++;}
                            else {$action='needs_duplicate_review';$counts['unresolved']++;}
                        } elseif($r['ready']) {
                            $school=School::query()->create($r['data']);
                            if($r['curriculum_ids']!==[]) $school->curricula()->sync($r['curriculum_ids']);
                            $schoolId=(int)$school->id;$action='imported_unclaimed';$counts['imported']++;
                        } else {
                            $counts['unresolved']++;
                            if($r['errors']!==[]) $action='blocked_validation';
                            elseif($r['location']['decision_required']) $action='needs_location_review';
                            elseif($r['duplicate_unresolved']) $action='needs_duplicate_review';
                        }
                        $l=$r['location'];
                        $audit[]=[
                            'batch_id'=>$batch,'row_number'=>$r['row_number'],'school_id'=>$schoolId,'action'=>$action,
                            'file_sha256'=>$hash,
                            'source_values'=>json_encode($r['source_values'],JSON_UNESCAPED_UNICODE),
                            'corrected_values'=>json_encode(['name'=>$r['school_name'],'district_id'=>$r['data']['district_id'],'county_id'=>$r['data']['county_id'],'sub_county_id'=>$r['data']['sub_county_id'],'parish_id'=>$r['data']['parish_id'],'type_id'=>$r['data']['type_id'],'owner_id'=>null,'address'=>$r['data']['address']],JSON_UNESCAPED_UNICODE),
                            'location_resolution'=>json_encode(['source'=>['district'=>$r['district'],'county'=>$r['county'],'subcounty'=>$r['subcounty'],'parish'=>$r['parish']],'official'=>['district'=>$l['district_name'],'county'=>$l['county_name'],'subcounty'=>$l['subcounty_name'],'parish'=>$l['parish_name']],'completeness'=>$l['completeness'],'resolution'=>$l['resolution'],'decision'=>$l['decision']],JSON_UNESCAPED_UNICODE),
                            'duplicate_matches'=>json_encode($r['duplicate_candidates'],JSON_UNESCAPED_UNICODE),
                            'validation_errors'=>json_encode(['errors'=>$r['errors'],'warnings'=>$r['warnings']],JSON_UNESCAPED_UNICODE),
                            'updated_fields'=>json_encode($updated,JSON_UNESCAPED_UNICODE),
                            'duplicate_decision'=>$r['duplicate_decision']?:null,'location_decision'=>$l['decision']?:null,
                            'created_at'=>now(),'updated_at'=>now(),
                        ];
                    }
                    if($audit!==[]){
                        DB::table('school_import_rows')->upsert(
                            $audit,
                            ['batch_id','row_number'],
                            ['school_id','action','file_sha256','source_values','corrected_values','location_resolution','duplicate_matches','validation_errors','updated_fields','duplicate_decision','location_decision','updated_at']
                        );
                        $audit=[];
                    }
                }
                $importedTotal=DB::table('school_import_rows')->where('batch_id',$batch)->where('action','imported_unclaimed')->count();
                $updatedTotal=DB::table('school_import_rows')->where('batch_id',$batch)->where('action','updated_selected_fields')->count();
                $skippedTotal=DB::table('school_import_rows')->where('batch_id',$batch)->where('action','skipped_duplicate')->count();
                $unresolvedTotal=DB::table('school_import_rows')->where('batch_id',$batch)
                    ->whereNotIn('action',['imported_unclaimed','updated_selected_fields','skipped_duplicate'])->count();
                DB::table('school_import_batches')->where('id',$batch)->update([
                    'imported_rows'=>$importedTotal,'updated_rows'=>$updatedTotal,'skipped_rows'=>$skippedTotal,
                    'unresolved_rows'=>$unresolvedTotal,'status'=>$unresolvedTotal>0?'partial':'completed','updated_at'=>now(),
                ]);
                return ['imported_rows'=>$importedTotal,'updated_rows'=>$updatedTotal,'skipped_rows'=>$skippedTotal,'unresolved_rows'=>$unresolvedTotal,'file_name'=>$file->getClientOriginalName()];
            });
        } catch(QueryException $e) {
            $prior=DB::table('school_import_batches')->where('token_hash',$tokenHash)->first();
            if($prior) return $this->priorResult($prior);
            throw $e;
        }
        return response()->json([
            'message'=>$result['imported_rows'].' school(s) imported as pending, unverified and unclaimed; '.$result['updated_rows'].' existing record(s) updated; '.$result['skipped_rows'].' duplicate row(s) skipped; '.$result['unresolved_rows'].' row(s) left for correction.',
            'data'=>$result+['error_rows'=>$summary['error_rows'],'location_review_rows'=>$summary['location_review_rows'],'duplicate_review_rows'=>$summary['unresolved_duplicate_rows']],
        ]);
    }

    private function authorizeImport(Request $request): void
    {
        $user=$request->user();
        abort_unless($user&&($user->hasRole('admin')||$user->can('admin.schools.edit_any')),403,'Your administrator role cannot import school records.');
    }
    private function validatedFile(Request $request): UploadedFile
    {
        return $request->validate(['file'=>['required','file','max:20480','mimes:csv,txt,xlsx,xls']])['file'];
    }
    private function decodeMap(mixed $value,string $label): array
    {
        if($value===null||$value==='') return [];
        if(!is_string($value)) abort(422,$label.' must be JSON.');
        $decoded=json_decode($value,true);
        if(!is_array($decoded)) abort(422,$label.' are invalid JSON.');
        return $decoded;
    }
    private function schemaReady(): bool
    {
        foreach(['normalized_name','deleted_at','custom_fields','owner_id','type_id','county_id','parish_id','sub_county_id'] as $c) if(!Schema::hasColumn('schools',$c)) return false;
        foreach(['school_import_batches','school_import_rows'] as $t) if(!Schema::hasTable($t)) return false;
        $owner=DB::selectOne("SELECT is_nullable FROM information_schema.columns WHERE table_schema='public' AND table_name='schools' AND column_name='owner_id'");
        $type=DB::selectOne("SELECT is_nullable FROM information_schema.columns WHERE table_schema='public' AND table_name='schools' AND column_name='type_id'");
        return $owner?->is_nullable==='YES'&&$type?->is_nullable==='YES';
    }
    private function priorResult(object $prior): JsonResponse
    {
        return response()->json(['message'=>'This checked workbook has already been processed. No duplicate import was created.','data'=>[
            'imported_rows'=>(int)$prior->imported_rows,'updated_rows'=>(int)$prior->updated_rows,
            'skipped_rows'=>(int)$prior->skipped_rows,'unresolved_rows'=>(int)$prior->unresolved_rows,
            'already_processed'=>true,'file_name'=>$prior->file_name,
        ]]);
    }
}
