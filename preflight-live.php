<?php
// CLI only, boot Laravel so .env parsing and connection settings match the app.
if(PHP_SAPI!=='cli')exit(1);
require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
function stopLive(string $message):never {fwrite(STDERR,$message."\n");exit(1);}
try {
    if(!app()->isProduction()||config('app.debug')||config('app.url')!=='https://pandoki.de'||config('pandoki.registration_open')||config('pandoki_club.test_checkout')||config('session.secure')!==true)stopLive('Ungültige Live-Konfiguration: production, debug=false, https://pandoki.de, Registrierung/Checkout geschlossen, sichere Cookies.');
    $conn=DB::connection();$d=$conn->getConfig();
    if(!in_array($d['driver'],['mysql','mariadb'],true)||empty($d['password']))stopLive('Bitte MariaDB-Zugang und DB_PASSWORD in .env setzen.');
    $conn->getPdo();
    $tables=Schema::getTableListing();
    // Schema listing can be qualified with the current database.
    $tables=array_map(fn($t)=>str_contains($t,'.')?substr($t,strrpos($t,'.')+1):$t,$tables);
    $base=['migrations','users','password_reset_tokens','sessions','cache','cache_locks','jobs','job_batches','failed_jobs','passkeys'];
    if($tables&&!in_array('migrations',$tables,true))stopLive('Vorhandene Tabellen ohne Laravel-Migrationshistorie. Verwende eine separate leere Datenbank.');
    $ledger=Schema::hasTable('migrations')?DB::table('migrations')->pluck('migration')->all():[];
    $known=[];$expected=[];
    foreach(glob(database_path('migrations/*.php')) as $f){
        $m=basename($f,'.php');$known[]=$m;
        preg_match_all("/Schema::create\(\s*'([^']+)'/",file_get_contents($f),$matches);
        foreach($matches[1] as $t)$expected[$t]=$m;
    }
    foreach($tables as $t){
        if(!in_array($t,$base,true)&&!isset($expected[$t]))stopLive('Unbekannte Tabelle: '.$t.'. Verwende eine eigene Pandoki-Datenbank.');
        if(isset($expected[$t])&&!in_array($expected[$t],$ledger,true))stopLive('Tabelle ohne passende Migration: '.$t.'. Bitte Datenbank separat migrieren.');
    }
    foreach($expected as $t=>$migration)if(in_array($migration,$ledger,true)&&!in_array($t,$tables,true))stopLive('Unvollständige Migration: '.$t);
    $account='2026_12_22_100000_add_pandoki_account_fields';
    if(Schema::hasTable('users')){
        $cols=['username_key','role','is_beta_tester','is_premium'];
        if(!in_array($account,$ledger,true)){
            if(DB::table('users')->exists())stopLive('Bestehende Accounts aus einem anderen CMS. Nicht automatisch verändert; verwende eine neue DB oder lasse die Datenübernahme vorbereiten.');
            foreach($cols as $c)if(Schema::hasColumn('users',$c))stopLive('Alte, inkompatible Account-Spalten. Verwende eine neue leere DB.');
        }else foreach($cols as $c)if(!Schema::hasColumn('users',$c))stopLive('Unvollständiges Pandoki-Kontoschema.');
    }
    $tutorialMigration='2026_12_22_190000_add_pandoki_tutorial';
    if(Schema::hasTable('player_profiles')){
        $hasStep=Schema::hasColumn('player_profiles','tutorial_step');
        $hasCompleted=Schema::hasColumn('player_profiles','tutorial_completed_at');
        if(in_array($tutorialMigration,$ledger,true)&&(!$hasStep||!$hasCompleted))stopLive('Tutorial-Migration ist unvollständig.');
        if(!in_array($tutorialMigration,$ledger,true)&&($hasStep||$hasCompleted))stopLive('Tutorial-Spalten ohne passende Migrationshistorie.');
    }
    foreach($ledger as $m)if(!in_array($m,$known,true)&&!preg_match('/^\d{4}_\d{2}_\d{2}_\d{6}_(add_two_factor_columns_to_users_table|create_passkeys_table)$/',$m))stopLive('Unbekannte Migration: '.$m.'. Die Live-DB wird nicht verändert.');
    echo 'Datenbankschema geprüft: '.count($tables)." Tabellen.\n";
    // Dump client credentials: a private defaults file; never print passwords or put them in argv.
    $path=$argv[1]??'';if(!$path||file_exists($path))stopLive('Ungültiger Backup-Pfad.');
    $q=fn($s)=>'"'.str_replace(["\\","\"","\n","\r"],["\\\\","\\\"","\\n","\\r"],(string)$s).'"';
    umask(0077);
    if(file_put_contents($path,"[client]\nhost=".$q($d['host'])."\nport=".$q($d['port'])."\nuser=".$q($d['username'])."\npassword=".$q($d['password'])."\n",LOCK_EX)===false)stopLive('Backup-Konfiguration konnte nicht geschrieben werden.');
    chmod($path,0600);
    file_put_contents(dirname($path).'/db-name',(string)$d['database'],LOCK_EX);
}catch(Throwable $e){stopLive('Datenbankprüfung fehlgeschlagen: '.get_class($e).'. Prüfe die .env und DB-Erreichbarkeit; keine Live-Datei geändert.');}
