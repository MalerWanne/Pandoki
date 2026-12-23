<?php
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
Artisan::command('pandoki:founder {email}', function() {
    $email=strtolower(trim($this->argument('email')));
    $user=User::where('email',$email)->first();
    if (!$user) { $this->error('Kein Account mit dieser E-Mail gefunden.'); return 1; }
    if (!$this->confirm('Account '.$user->name.' zum Founder machen?')) return 1;
    DB::transaction(function() use ($user) {
        $locked=User::whereKey($user->id)->lockForUpdate()->firstOrFail();
        $locked->role='founder'; $locked->save();
    });
    $this->info('Founder-Rolle vergeben.'); return 0;
})->purpose('Vergibt Founder nur über die private Serverkonsole.');

Artisan::command('pandoki:create-founder {name} {email}', function() {
    $password=$this->secret('Neues Passwort (mindestens 8 Zeichen)');
    $confirmation=$this->secret('Passwort wiederholen');
    if (!$this->confirm('Diesen Account mit Founder-Rechten anlegen?')) return 1;
    try {
        DB::transaction(function() use ($password,$confirmation) {
            $user=app(\App\Actions\Fortify\CreateNewUser::class)->create([
                'name'=>$this->argument('name'),'email'=>$this->argument('email'),
                'password'=>$password,'password_confirmation'=>$confirmation,
            ]);
            $user->role='founder';$user->save();
        });
    } catch (\Illuminate\Validation\ValidationException $e) {
        foreach ($e->errors() as $messages) foreach ($messages as $message) $this->error($message);
        return 1;
    }
    $this->info('Founder-Account erstellt.');return 0;
})->purpose('Erstellt einen neuen Founder-Account, auch bei geschlossener Registrierung.');

Artisan::command('pandoki:mail-test {email}',function(){
    $email=$this->argument('email');
    if(!filter_var($email,FILTER_VALIDATE_EMAIL)){$this->error('Ungültige E-Mail-Adresse.');return 1;}
    if(!\App\Support\PandokiSmtp::safe()){$this->error('SMTP nicht sicher konfiguriert. Nutze MAIL_SCHEME=smtps, MAIL_PORT=465 oder SMTP mit erzwungenem STARTTLS und aktueller Symfony-Mailer-Version. MAIL_URL muss leer sein.');return 1;}
    try{
        \Illuminate\Support\Facades\Mail::mailer('smtp')->raw('SMTP-Verbindung für Pandoki erfolgreich. Diese Testmail enthält keinen Reset-Link.',function($message)use($email){$message->to($email)->subject('Pandoki · SMTP-Test');});
        $this->info('SMTP-Server hat die Testmail angenommen. Prüfe deinen Posteingang und Spam-Ordner.');return 0;
    }catch(\Throwable $e){$this->error('SMTP-Versand fehlgeschlagen: '.get_class($e).'. Prüfe Server, Port, Postfach und TLS-Einstellungen.');return 1;}
})->purpose('Testet das konfigurierte SMTP-Postfach ohne Zugangsdaten auszugeben.');

require __DIR__.'/pandoki_console.php';
