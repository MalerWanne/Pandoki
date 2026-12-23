<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Models\PlayerProfile;
use Illuminate\Support\Facades\DB;
class AdminController extends Controller
{
    public function index() {
        return view('admin',[
            'accounts'=>User::count(),
            'avatars'=>PlayerProfile::whereNotNull('avatar_created_at')->count(),
            'active'=>DB::table('pandoki_presences')->where('last_seen_at','>=',now()->subSeconds(18))->count(),
            'recent'=>User::latest('id')->limit(20)->get(['id','name','role','created_at']),
        ]);
    }
}
