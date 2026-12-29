<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('members',fn(Blueprint $t)=>$t->softDeletes());
        Schema::table('gift_draws',function(Blueprint $t){
            $t->dateTime('receipt_sent_at')->nullable();
            $t->dateTime('receipt_attempted_at')->nullable();
            $t->boolean('receipt_failed')->default(false);
        });
    }
    public function down(): void {
        Schema::table('gift_draws',fn(Blueprint $t)=>$t->dropColumn(['receipt_sent_at','receipt_attempted_at','receipt_failed']));
        Schema::table('members',fn(Blueprint $t)=>$t->dropSoftDeletes());
    }
};
