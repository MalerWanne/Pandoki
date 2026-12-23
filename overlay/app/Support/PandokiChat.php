<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

final class PandokiChat {
    public static function freeText(): bool {
        return app()->environment(['local','testing'])&&(bool)config('pandoki_chat.free_text',true);
    }
    public static function blockedUsers(int $id) {
        return DB::table('pandoki_blocks')->where('user_id',$id)->select('blocked_id');
    }
    public static function blockedBy(int $id) {
        return DB::table('pandoki_blocks')->where('blocked_id',$id)->select('user_id');
    }
    public static function history(int $id,object $position): array {
        $messages=DB::table('pandoki_chat_messages as m')->join('users as u','u.id','=','m.sender_id')->leftJoinSub(PandokiClub::activeQuery()->select('user_id'),'club','club.user_id','=','u.id')
            ->where('m.region',$position->region)->where('m.room_owner',(int)$position->room_owner)
            ->whereNull('m.hidden_at')->where('m.created_at','>=',now()->subMinutes((int)config('pandoki_chat.history_minutes',30)))
            ->whereNotIn('m.sender_id',self::blockedUsers($id))->whereNotIn('m.sender_id',self::blockedBy($id))
            ->orderByDesc('m.id')->limit(35)
            ->select('m.id','m.sender_id','m.body','m.kind','m.created_at','u.name','u.role','u.is_beta_tester','u.is_premium','club.user_id as club_user_id')->get()->reverse()->values()
            ->map(fn($m)=>['id'=>(int)$m->id,'sender_id'=>(int)$m->sender_id,'name'=>$m->name,'tags'=>PandokiClub::tags($m,$m->club_user_id!==null),'body'=>$m->body,'kind'=>$m->kind,
                'time'=>Carbon::parse($m->created_at)->setTimezone('Europe/Berlin')->format('H:i'),'age'=>max(0,(int)Carbon::parse($m->created_at)->diffInSeconds(now()))])->all();
        $mute=DB::table('pandoki_adventures')->where('user_id',$id)->value('muted_until');
        return ['messages'=>$messages,'free_text'=>self::freeText(),'muted'=>$mute&&Carbon::parse($mute)->isFuture(),'muted_until'=>$mute&&Carbon::parse($mute)->isFuture()?Carbon::parse($mute)->toIso8601String():null];
    }
    private static function invalid(string $message): never {
        throw ValidationException::withMessages(['body'=>$message]);
    }
    public static function validateBody(string $kind,string $raw): string {
        if($kind==='preset'){
            if(!in_array($raw,config('pandoki_chat.presets',[]),true))self::invalid('Wähle eine verfügbare Chat-Nachricht.');
            return $raw;
        }
        if($kind==='emoji'){
            if(!in_array($raw,config('pandoki_chat.emoji',[]),true))self::invalid('Wähle ein verfügbares Emoji.');
            return $raw;
        }
        if(!self::freeText())self::invalid('Freitext ist nur in der privaten Testwelt verfügbar.');
        $s=trim(preg_replace('/\s+/u',' ',$raw)??'');
        if($s===''||mb_strlen($s)>140)self::invalid('Bitte verwende 1–140 Zeichen.');
        // Prevent controls, invisible format characters (except emoji joiner), links and contact handles.
        if(preg_match('/[\p{Cc}\p{Cf}]/u',str_replace("\u{200D}",'',$s)))self::invalid('Nicht unterstützte Zeichen.');
        if(preg_match('~(?:https?\s*[:/]|www\s*\.|@|[\pL\d.-]+\s*\.\s*(?:de|com|net|org|io|gg|app|me|biz|eu|ru|co|xyz)\b|(?:\d[\s()+./-]*){7,}|\b(?:discord|whatsapp|telegram|snapchat|instagram|tiktok|handynummer|telefonnummer|e-?mail|adresse)\b)~iu',$s))
            self::invalid('Teile bitte keine Links, Kontakte oder persönlichen Daten im Spiel.');
        $plain=mb_strtolower($s);
        // A small conservative list is not a comprehensive moderation system.
        if(preg_match('/\b(?:hurensohn|wichser|fotze|vergewaltig\w*|nazi|idiot|scheiß\w*|arschloch|fick\w*|nackt\w*|porn\w*|sexy|sex)\b/iu',$plain))
            self::invalid('Bitte bleib freundlich und respektvoll.');
        return $s;
    }
}
