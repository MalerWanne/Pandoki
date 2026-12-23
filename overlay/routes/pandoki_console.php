<?php
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('pandoki:rank {name} {rank} {--remove}', function(){
    $name=strtolower(trim($this->argument('name')));$rank=strtolower($this->argument('rank'));
    $roles=['owner'=>'founder','admin'=>'administrator','dev'=>'developer','gm'=>'game_master','ga'=>'game_assistant','help'=>'helper','player'=>'player'];
    if(!isset($roles[$rank])&&!in_array($rank,['beta','prem'],true)){$this->error('Ränge: owner, admin, dev, gm, ga, help, player, beta, prem.');return 1;}
    if($this->option('remove')&&!in_array($rank,['beta','prem'],true)){$this->error('Für Hauptrolle bitte player verwenden.');return 1;}
    $user=User::where('username_key',$name)->first();
    if(!$user){$this->error('Spieler nicht gefunden.');return 1;}
    if(!$this->confirm('Rang von '.$user->name.' ändern: '.$rank.($this->option('remove')?' entfernen':' vergeben').'?'))return 1;
    DB::transaction(function()use($user,$roles,$rank){
        $locked=User::whereKey($user->id)->lockForUpdate()->firstOrFail();
        if($rank==='beta')$locked->is_beta_tester=!$this->option('remove');
        elseif($rank==='prem')$locked->is_premium=!$this->option('remove');
        else $locked->role=$roles[$rank];
        $locked->save();
    });
    $this->info('Rang aktualisiert. Der nächste Weltstatus übernimmt den Tag.');return 0;
})->purpose('Vergibt Pandoki-Spielränge nur aus der privaten Serverkonsole.');

Artisan::command('pandoki:chat-prune',function(){
    // Ordinary chat logs expire after seven days; open reports may keep evidence up to 30 days.
    $count=DB::table('pandoki_chat_messages')->where('created_at','<',now()->subDays(30))->delete();
    $count+=DB::table('pandoki_chat_messages')->where('created_at','<',now()->subDays(7))
      ->whereNotIn('id',DB::table('pandoki_chat_reports')->where('status','open')->select('message_id'))->delete();
    $this->info($count.' alte Chatnachrichten entfernt.');
})->purpose('Löscht alte Chatnachrichten und zugehörige beendete Meldungen.');

Artisan::command('pandoki:club {name} {plan=monthly} {--revoke}',function(){
    if(!app()->environment('local','testing')){$this->error('Nur private lokale Vorschau!');return 1;}
    $user=User::where('username_key',strtolower($this->argument('name')))->first();
    $key=$this->argument('plan');$plan=config('pandoki_club.plans')[$key]??null;
    if(!$user||!$plan){$this->error('Spieler oder Tarif unbekannt.');return 1;}
    if(!$this->confirm('Club-Vorschau ohne Zahlung für '.$user->name.' ändern?'))return 1;
    DB::transaction(function()use($user,$key,$plan){
        User::whereKey($user->id)->lockForUpdate()->firstOrFail();
        $prior=DB::table('pandoki_club_memberships')->where('user_id',$user->id)->first();
        if($prior&&$prior->source!=='preview')throw new \RuntimeException('Eine Stripe-Mitgliedschaft kann nicht über die Vorschau geändert werden.');
        if($this->option('revoke')){DB::table('pandoki_club_memberships')->where(['user_id'=>$user->id,'source'=>'preview'])->update(['status'=>'ended','updated_at'=>now()]);return;}
        DB::table('pandoki_club_memberships')->updateOrInsert(['user_id'=>$user->id],['plan'=>$key,'status'=>'active','source'=>'preview','lifetime'=>!$plan['months'],'expires_at'=>$plan['months']?now()->addMonthsNoOverflow($plan['months']):null,'created_at'=>now(),'updated_at'=>now()]);
    },3);
    $this->info('Club-Vorschau aktualisiert. Kein Geld wurde abgebucht.');return 0;
})->purpose('Testet die Club-Vorteile in einer privaten lokalen Vorschau ohne Zahlungen.');

Artisan::command('pandoki:tutorial {name}',function(){
    $user=User::where('username_key',strtolower(trim($this->argument('name'))))->first();
    if(!$user||!$user->playerProfile()->whereNotNull('avatar_created_at')->exists()){
        $this->error('Kein Spieler mit erstelltem Panda gefunden.');return 1;
    }
    if(!$this->confirm('Die Akademie für '.$user->name.' erneut starten? Inventar, Club, Credits und Story bleiben unverändert.'))return 1;
    DB::transaction(function()use($user){
        $p=$user->playerProfile()->lockForUpdate()->firstOrFail();
        $p->tutorial_step=0;$p->save();
        DB::table('pandoki_presences')->where('user_id',$user->id)->delete();
    },3);
    $this->info('Beim nächsten Weltstatus startet die Akademie. Eine bereits erhaltene Abschlussbelohnung wird nicht erneut vergeben.');return 0;
})->purpose('Startet die Akademie gezielt für einen bestehenden Spieler zum Testen.');
