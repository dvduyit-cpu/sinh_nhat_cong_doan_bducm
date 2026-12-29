<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('members',fn(Blueprint $table)=>$table->string('email')->nullable());
        Schema::create('gift_draws',function(Blueprint $table){
            $table->string('event',100)->primary();
            $table->foreign('event')->references('id')->on('events');
            $table->string('email');
            $table->string('code_hash');
            $table->dateTime('expires_at');
            $table->dateTime('sent_at');
            $table->unsignedTinyInteger('send_count')->default(1);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('prize')->nullable();
            $table->dateTime('drawn_at')->nullable();
        });
    }
    public function down(): void {
        Schema::dropIfExists('gift_draws');
        Schema::table('members',fn(Blueprint $table)=>$table->dropColumn('email'));
    }
};
