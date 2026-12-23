<?php
namespace App\Http\Controllers;
use App\Models\PlayerProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class GameController extends Controller
{
    public function dashboard(Request $request) {
        $profile=$request->user()->playerProfile()->firstOrFail();
        return view('dashboard',compact('profile'));
    }
    public function character(Request $request) {
        $profile=$request->user()->playerProfile()->firstOrFail();
        if ($profile->avatar_created_at) return redirect()->route('dashboard');
        return view('character',['styles'=>config('pandoki.styles')]);
    }
    public function choose(Request $request) {
        $data=$request->validate(['style'=>['required',Rule::in(array_keys(config('pandoki.styles')))]]);
        DB::transaction(function() use ($request,$data) {
            $profile=PlayerProfile::where('user_id',$request->user()->id)->lockForUpdate()->firstOrFail();
            if (!$profile->avatar_created_at) {
                $profile->avatar_style=$data['style']; $profile->avatar_created_at=now(); $profile->tutorial_step=0; $profile->save();
            }
        });
        return redirect()->route('world');
    }
    public function world(Request $request) {
        $profile=$request->user()->playerProfile()->firstOrFail();
        if (!$profile->avatar_created_at) return redirect()->route('character');
        return view('world',['profile'=>$profile,'catalog'=>config('adventure')]);
    }
}
