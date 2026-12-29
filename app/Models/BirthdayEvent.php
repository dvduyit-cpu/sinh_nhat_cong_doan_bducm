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
    public function person(): BelongsTo { return $this->belongsTo(Member::class,'member')->withTrashed(); }
    public function wishes(): HasMany { return $this->hasMany(Wish::class,'event')->orderBy('sequence'); }
    public function visibleToday(): bool {
        return $this->person?->active && !$this->person->trashed() && $this->date===today()->toDateString() && $this->person->birthday((int)today()->year)===today()->toDateString();
    }
}
