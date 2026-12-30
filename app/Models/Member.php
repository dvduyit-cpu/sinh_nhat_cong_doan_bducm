<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Member extends Model {
    use \Illuminate\Database\Eloquent\SoftDeletes;
    public $timestamps=false;
    public $incrementing=false;
    protected $keyType='string';
    protected $guarded=[];
    protected function casts(): array { return ['birth_year'=>'integer','day'=>'integer','month'=>'integer','active'=>'boolean']; }
    public function birthday(int $year): string {
        $day=$this->day;
        if ($this->month===2 && $day===29 && !checkdate(2,29,$year)) $day=28;
        return sprintf('%04d-%02d-%02d',$year,$this->month,$day);
    }
    public function theme(): string { return $this->gender==='female'?'rose':($this->card_color==='red'?'ruby':'ocean'); }
}
