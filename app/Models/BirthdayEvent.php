<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class BirthdayEvent extends Model {
    protected $table='events';
    public $timestamps=false;
    public $incrementing=false;
    protected $keyType='string';
    protected $guarded=[];
    public function birthdayAge(): ?int {
        $birthYear = $this->person?->birth_year;
        $eventYear = (int) \Carbon\Carbon::parse($this->date)->year;
        return $birthYear && $birthYear < $eventYear ? $eventYear - $birthYear : null;
    }
    public function remainingGiftSpins(): int {
        if (!$this->availableForKeepsake()) return 0;
        $claimed = \Illuminate\Support\Facades\DB::table('gift_draws')->where('event', $this->id)->whereNotNull('prize')->exists();
        return (int) $this->bonus_spins + ($this->visibleToday() && !$claimed ? 1 : 0);
    }
    public function person(): BelongsTo { return $this->belongsTo(Member::class,'member')->withTrashed(); }
    public function wishes(): HasMany { return $this->hasMany(Wish::class,'event')->orderBy('sequence'); }
    public function visibleToday(): bool {
        return $this->person?->active && !$this->person->trashed() && $this->date===today()->toDateString() && $this->person->birthday((int)today()->year)===today()->toDateString();
    }
    public function availableForKeepsake(): bool {
        return $this->person?->active && !$this->person->trashed()
            && ($this->date<today()->toDateString() || $this->visibleToday());
    }
    public function keepsakeUnlocked(\Illuminate\Http\Request $request): bool {
        $email=$this->person?->email;
        return $email && ($request->session()->get('keepsake_members.'.$this->member)===$email
            || ($request->session()->get('unlocked_cards.'.$this->id)
                && $request->session()->get('card_emails.'.$this->id)===$email));
    }
}
