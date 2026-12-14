<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('race_kit_prices', function (Blueprint $table) {
            $table->string('label', 100)->nullable();
            $table->boolean('requires_shirt')->default(false);
        });
        Schema::table('registrations', fn (Blueprint $table) => $table->string('kit_label', 100)->nullable());
        DB::table('race_kit_prices')->where('kit_type', 'full')->update(['label' => 'Full Kit', 'requires_shirt' => true]);
        DB::table('race_kit_prices')->where('kit_type', 'basic')->update(['label' => 'Basic Kit']);
    }
    public function down(): void { Schema::table('registrations', fn (Blueprint $table) => $table->dropColumn('kit_label')); Schema::table('race_kit_prices', fn (Blueprint $table) => $table->dropColumn(['label', 'requires_shirt'])); }
};
