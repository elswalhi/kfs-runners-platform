<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('events', function (Blueprint $table) {
            $table->boolean('free_registration')->default(false);
            $table->json('registration_fields')->nullable();
            $table->string('confirmation_subject')->nullable();
            $table->text('confirmation_message')->nullable();
        });
        Schema::table('registrations', function (Blueprint $table) {
            $table->date('birth_date')->nullable()->change();
            $table->string('gender', 30)->nullable()->change();
        });
    }
    public function down(): void {
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn(['free_registration', 'registration_fields', 'confirmation_subject', 'confirmation_message']));
    }
};
