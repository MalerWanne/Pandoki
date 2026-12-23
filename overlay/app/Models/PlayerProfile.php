<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class PlayerProfile extends Model
{
    protected $guarded = ['*'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    protected function casts(): array {
        return ['level'=>'integer','experience'=>'integer','coins'=>'integer','tutorial_step'=>'integer','tutorial_completed_at'=>'datetime','avatar_created_at'=>'datetime','last_seen_at'=>'datetime'];
    }
}
