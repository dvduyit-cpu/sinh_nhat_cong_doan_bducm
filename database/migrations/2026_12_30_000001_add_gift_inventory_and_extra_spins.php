<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('gift_inventory', function (Blueprint $t) {
            $t->id(); $t->string('name', 150); $t->unsignedInteger('quantity')->default(0); $t->boolean('active')->default(true);
        });
        foreach (['Gậy đấm lưng', 'Móc khóa', 'Bộ bình chiết du lịch'] as $name) {
            DB::table('gift_inventory')->insert(['name' => $name, 'quantity' => 0, 'active' => true]);
        }
        Schema::table('events', fn (Blueprint $t) => $t->unsignedInteger('bonus_spins')->default(0));
        Schema::create('gift_spin_grants', function (Blueprint $t) {
            $t->id(); $t->string('event', 100); $t->foreign('event')->references('id')->on('events');
            $t->unsignedInteger('quantity'); $t->string('reason', 500); $t->dateTime('created_at');
        });
        Schema::create('gift_awards', function (Blueprint $t) {
            $t->id(); $t->string('event', 100); $t->foreign('event')->references('id')->on('events');
            $t->unsignedBigInteger('inventory_id')->nullable(); $t->foreign('inventory_id')->references('id')->on('gift_inventory');
            $t->string('request_id', 36)->nullable(); $t->unique(['event', 'request_id']);
            $t->string('email'); $t->string('prize'); $t->dateTime('drawn_at');
            $t->dateTime('receipt_sent_at')->nullable(); $t->dateTime('receipt_attempted_at')->nullable();
            $t->boolean('receipt_failed')->default(false);
        });
        DB::table('gift_draws')->whereNotNull('prize')->orderBy('event')->each(function ($draw) {
            DB::table('gift_awards')->insert(collect((array) $draw)->only(['event', 'email', 'prize', 'drawn_at', 'receipt_sent_at', 'receipt_attempted_at', 'receipt_failed'])->all());
        });
    }
    public function down(): void {
        Schema::dropIfExists('gift_awards'); Schema::dropIfExists('gift_spin_grants');
        Schema::table('events', fn (Blueprint $t) => $t->dropColumn('bonus_spins'));
        Schema::dropIfExists('gift_inventory');
    }
};
