<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Wish extends Model {
    protected $table='messages';
    protected $primaryKey='sequence';
    public $timestamps=false;
    protected $guarded=[];
    public function birthdayEvent(): BelongsTo { return $this->belongsTo(BirthdayEvent::class,'event'); }
}
