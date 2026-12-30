<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('gift_awards', fn (Blueprint $t) => $t->dateTime('collected_at')->nullable());
    }
    public function down(): void {
        Schema::table('gift_awards', fn (Blueprint $t) => $t->dropColumn('collected_at'));
    }
};
