<?php
namespace App\Support;

class PandokiSmtp
{
    public static function safe():bool
    {
        $smtp=config('mail.mailers.smtp',[]);
        if(!empty($smtp['url']) || empty($smtp['host']) || empty($smtp['username']) || empty($smtp['password'])) return false;
        $scheme=$smtp['scheme']??null;
        $port=(int)($smtp['port']??0);
        // Prefer implicit TLS. STARTTLS requires a mailer with the fixed TLS enforcement.
        if($scheme==='smtps' && $port===465) return true;
        if(!in_array($scheme,[null,'smtp'],true) || $port!==587 || ($smtp['require_tls']??false)!==true) return false;
        $v=\Composer\InstalledVersions::getVersion('symfony/mailer');
        if(!is_string($v)) return false;
        return version_compare($v,'8.1.12','>=') || (version_compare($v,'8.0.0','<') && version_compare($v,'7.4.24','>='));
    }
}
