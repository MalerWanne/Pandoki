<?php
namespace App\Support;

final class PandokiRanks
{
    public const RANKS = [
        'founder'=>['tag'=>'OWNER','label'=>'Founder','priority'=>100],
        'administrator'=>['tag'=>'ADMIN','label'=>'Administrator','priority'=>90],
        'developer'=>['tag'=>'DEV','label'=>'Developer','priority'=>75],
        'game_master'=>['tag'=>'GM','label'=>'Game Master','priority'=>60],
        'game_assistant'=>['tag'=>'GA','label'=>'Game Assistant','priority'=>40],
        'helper'=>['tag'=>'HELP','label'=>'Helper','priority'=>20],
        'player'=>['tag'=>null,'label'=>'Spieler','priority'=>0],
    ];
    public static function tags(object $user): array {
        $role=$user->role??'player';$rank=self::RANKS[$role]??self::RANKS['player'];$tags=[];
        if($rank['tag'])$tags[]=$rank['tag'];
        if(!empty($user->is_beta_tester))$tags[]='BETA';
        if(!empty($user->is_premium))$tags[]='PREM';
        return $tags;
    }
    public static function canModerate(object $user): bool {
        return in_array($user->role??'player',['founder','administrator','game_master'],true);
    }
    public static function canActOn(object $actor,object $target): bool {
        return self::canModerate($actor)&&(int)$actor->id!==(int)$target->id
          &&(self::RANKS[$actor->role]['priority']??0)>(self::RANKS[$target->role]['priority']??0);
    }
    public static function creditLimits(object $actor): array {
        return ($actor->role??'')==='game_master'?['per_grant'=>250,'per_day'=>1000]:['per_grant'=>1000,'per_day'=>5000];
    }
}
