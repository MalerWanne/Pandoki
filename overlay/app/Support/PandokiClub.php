<?php
namespace App\Support;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

final class PandokiClub {
    public static function activeQuery() {
        return DB::table('pandoki_club_memberships')->where('status','active')->where(fn($q)=>$q->where('lifetime',true)->orWhere('expires_at','>',now()));
    }
    public static function active(int $id): bool {return self::activeQuery()->where('user_id',$id)->exists();}
    public static function enabled(): bool {
        return config('pandoki_club.test_checkout')&&str_starts_with((string)config('pandoki_club.stripe_secret'),'sk_test_')&&str_starts_with((string)config('pandoki_club.webhook_secret'),'whsec_')&&class_exists(\Stripe\StripeClient::class);
    }
    public static function info(int $id): array {
        $r=DB::table('pandoki_club_memberships')->where('user_id',$id)->first();
        return ['active'=>$r&&$r->status==='active'&&($r->lifetime||($r->expires_at&&Carbon::parse($r->expires_at)->isFuture())),
            'plan'=>$r?->plan,'expires_at'=>$r?->expires_at,'lifetime'=>(bool)($r?->lifetime),'source'=>$r?->source,'plans'=>config('pandoki_club.plans'),'checkout_enabled'=>self::enabled()];
    }
    public static function beta(int $id): bool {return (bool)DB::table('users')->where('id',$id)->value('is_beta_tester');}
    public static function allowed(string $key,bool $active,bool $beta=false,string $role='player'): bool {
        $item=config('adventure.items')[$key]??null;
        return $item!==null&&($active||empty($item['club_only']))&&($beta||empty($item['beta_only']))&&(empty($item['team_only'])||in_array($role,['founder','administrator','game_master'],true));
    }
    public static function equipment(array $eq,bool $active,bool $beta=false,string $role='player'): array {return array_filter($eq,fn($key)=>self::allowed($key,$active,$beta,$role));}
    public static function furniture(array $home,bool $active): array {return array_filter($home,fn($key)=>self::allowed($key,$active),ARRAY_FILTER_USE_KEY);}
    public static function tags(object $u,bool $active): array {return array_merge(PandokiRanks::tags($u),$active?['CLUB']:[]);}
}
