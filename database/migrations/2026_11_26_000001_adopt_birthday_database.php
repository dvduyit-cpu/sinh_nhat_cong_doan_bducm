<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('settings')) Schema::create('settings', function (Blueprint $t) {
            $t->string('name',100)->primary(); $t->text('value')->nullable();
        });
        DB::table('settings')->insertOrIgnore(['name'=>'password','value'=>null]);
        if (!Schema::hasTable('members')) Schema::create('members', function (Blueprint $t) {
            $t->string('id',100)->primary(); $t->string('name',400); $t->string('unit',600);
            $t->unsignedTinyInteger('day'); $t->unsignedTinyInteger('month'); $t->boolean('active')->default(true);
            $t->string('gender',20)->default('unspecified'); $t->string('card_color',20)->default('blue');
        });
        foreach (['gender'=>'unspecified','card_color'=>'blue'] as $column=>$default) {
            if (!Schema::hasColumn('members',$column)) Schema::table('members',fn(Blueprint $t)=>$t->string($column,20)->default($default));
        }
        if (!Schema::hasTable('events')) Schema::create('events', function (Blueprint $t) {
            $t->string('id',100)->primary(); $t->string('member',100); $t->string('name',400); $t->string('unit',600);
            $t->date('date'); $t->text('greeting'); $t->unique(['member','date']); $t->foreign('member')->references('id')->on('members');
        });
        if (!Schema::hasTable('messages')) Schema::create('messages', function (Blueprint $t) {
            $t->bigIncrements('sequence'); $t->string('id',100)->unique(); $t->string('event',100);
            $t->string('sender',400); $t->text('message'); $t->string('status',20)->default('pending'); $t->dateTime('time');
            $t->foreign('event')->references('id')->on('events');
        });
    }
    public function down(): void { /* Preserve tables and data inherited from the PHP app. */ }
};
