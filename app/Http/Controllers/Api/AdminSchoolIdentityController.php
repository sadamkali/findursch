<?php

namespace App\\Http\\Controllers\\Api;

use App\\Http\\Controllers\\Controller;
use App\\Models\\School;
use App\\Services\\SchoolIdentityLifecycleService;
use App\\Services\\SchoolIdentityService;
use Illuminate\\Http\\JsonResponse;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\DB;

class AdminSchoolIdentityController extends Controller
{
    private function authorizeIdentity(Request $request): void
    {
        $user=$request->user();
        abort_unless($user && ($user->hasRole('admin') || $user->can('admin.schools.edit_any')),403,'School identity management permission is required.');
    }

    public function checkDuplicates(Request $request,SchoolIdentityService $identities): JsonResponse
    {
        $this->authorizeIdentity($request);
        $data=$request->validate([
            'name'=>['required','string','min:2','max:255'],
            'district_id'=>['nullable','integer','exists:districts,id'],
            'sub_county_id'=>['nullable','integer','exists:sub_counties,id'],
            'registration_number'=>['nullable','string','max:60'],
            'phone'=>['nullable','string','max:30'],
            'exclude_school_id'=>['nullable','integer','exists:schools,id'],
        ]);
        $matches=$identities->findMatches($data,isset($data['exclude_school_id'])?(int)$data['exclude_school_id']:null);
        return response()->json(['data'=>['matches'=>$matches,'requires_review'=>collect($matches)->contains(fn($m)=>$m['confidence']==='high')]]);
    }

    public function duplicateGroups(Request $request): JsonResponse
    {
        $this->authorizeIdentity($request);
        $rows=DB::table('schools as a')->join('schools as b',function($j){
            $j->on('a.district_id','=','b.district_id')->on('a.normalized_name','=','b.normalized_name')->whereColumn('a.id','<','b.id');
        })->whereNotNull('a.normalized_name')->where('a.normalized_name','<>','')
          ->limit(300)->get(['a.id as first_id','a.name as first_name','b.id as second_id','b.name as second_name','a.district_id']);
        return response()->json(['data'=>$rows]);
    }

    public function archived(Request $request): JsonResponse
    {
        $this->authorizeIdentity($request);
        $rows=School::withTrashed()->with(['district:id,name','type:id,name'])->whereNotNull('deleted_at')->orderByDesc('archived_at')->paginate(25);
        return response()->json(['data'=>$rows->items(),'meta'=>['current_page'=>$rows->currentPage(),'last_page'=>$rows->lastPage(),'total'=>$rows->total()]]);
    }

    public function events(Request $request,int $id): JsonResponse
    {
        $this->authorizeIdentity($request);
        School::withTrashed()->findOrFail($id);
        $rows=DB::table('school_identity_events')->where('school_id',$id)->orWhere('related_school_id',$id)->orderByDesc('created_at')->paginate(50);
        return response()->json(['data'=>$rows->items(),'meta'=>['current_page'=>$rows->currentPage(),'last_page'=>$rows->lastPage(),'total'=>$rows->total()]]);
    }

    public function destroy(Request $request,int $id,SchoolIdentityLifecycleService $lifecycle): JsonResponse
    {
        $this->authorizeIdentity($request);
        $data=$request->validate(['reason'=>['nullable','string','max:1000']]);
        $school=School::query()->findOrFail($id);
        $lifecycle->archive($school,(int)$request->user()->id,$data['reason']??null);
        return response()->json(['message'=>'School #'.$id.' has been archived. Its ID and history have been retained.']);
    }

    public function restore(Request $request,int $id,SchoolIdentityLifecycleService $lifecycle): JsonResponse
    {
        $this->authorizeIdentity($request);
        $school=School::withTrashed()->findOrFail($id);
        $lifecycle->restore($school,(int)$request->user()->id);
        return response()->json(['message'=>'School #'.$id.' has been restored.']);
    }

    public function merge(Request $request,int $id,SchoolIdentityLifecycleService $lifecycle): JsonResponse
    {
        $this->authorizeIdentity($request);
        $data=$request->validate([
            'target_school_id'=>['required','integer','exists:schools,id'],
            'profile_policy'=>['sometimes','in:fill_empty,prefer_source'],
            'reason'=>['nullable','string','max:1000'],
        ]);
        $source=School::withTrashed()->findOrFail($id);
        $result=$lifecycle->merge($source,(int)$data['target_school_id'],(int)$request->user()->id,$data['reason']??null,$data['profile_policy']??'fill_empty');
        return response()->json(['message'=>'The school records have been merged. Historical references remain on the original ID.','data'=>$result]);
    }
}
