<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('runner_accounts', function (Blueprint $table) {
            $table->string('password')->nullable()->after('email');
            $table->string('phone_country_code', 8)->default('+20')->after('phone');
            $table->string('nationality', 2)->nullable()->after('phone_country_code');
            $table->string('country_of_residence', 2)->nullable()->after('nationality');
            $table->string('id_type', 20)->default('national_id')->after('country_of_residence');
            $table->timestamp('identity_locked_at')->nullable()->after('team_name');
            $table->timestamp('email_verified_at')->nullable()->change();
        });

        if (! Schema::hasTable('runner_password_reset_tokens')) {
            Schema::create('runner_password_reset_tokens', function (Blueprint $table) {
                $table->string('email', 190)->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        if (! Schema::hasTable('identity_correction_requests')) {
            Schema::create('identity_correction_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('runner_account_id')->constrained('runner_accounts')->cascadeOnDelete();
                $table->string('field_name', 40);
                $table->text('current_value')->nullable();
                $table->text('requested_value');
                $table->text('reason');
                $table->string('status', 20)->default('pending')->index();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('review_notes')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 80)->index();
                $table->string('auditable_type', 120);
                $table->unsignedBigInteger('auditable_id');
                $table->json('old_values')->nullable();
                $table->json('new_values')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();

                $table->index(['auditable_type', 'auditable_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('identity_correction_requests');
        Schema::dropIfExists('runner_password_reset_tokens');

        Schema::table('runner_accounts', function (Blueprint $table) {
            $table->dropColumn([
                'password',
                'phone_country_code',
                'nationality',
                'country_of_residence',
                'id_type',
                'identity_locked_at',
            ]);
        });
    }
};
