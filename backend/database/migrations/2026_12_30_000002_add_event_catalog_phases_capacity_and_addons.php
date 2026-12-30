<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->boolean('require_runner_account')->default(false)->after('registration_enabled');
            $table->boolean('pricing_tiers_enabled')->default(false)->after('require_runner_account');
            $table->string('registration_status_override', 30)->nullable()->after('pricing_tiers_enabled');
            $table->timestamp('registration_opens_at')->nullable()->after('starts_at');
            $table->timestamp('registration_closes_at')->nullable()->after('registration_opens_at');
            $table->string('terms_version', 30)->default('1.0')->after('confirmation_message');
            $table->text('terms_text')->nullable()->after('terms_version');
            $table->text('terms_text_ar')->nullable()->after('terms_text');
            $table->text('schedule')->nullable()->after('terms_text_ar');
            $table->text('schedule_ar')->nullable()->after('schedule');
            $table->text('kit_pickup')->nullable()->after('schedule_ar');
            $table->text('kit_pickup_ar')->nullable()->after('kit_pickup');
            $table->string('map_url', 500)->nullable()->after('kit_pickup_ar');
            $table->text('rules')->nullable()->after('map_url');
            $table->text('rules_ar')->nullable()->after('rules');
            $table->text('age_restrictions')->nullable()->after('rules_ar');
            $table->text('age_restrictions_ar')->nullable()->after('age_restrictions');
            $table->text('included_items')->nullable()->after('age_restrictions_ar');
            $table->text('included_items_ar')->nullable()->after('included_items');
            $table->json('faq')->nullable()->after('included_items_ar');
        });

        Schema::table('races', function (Blueprint $table) {
            $table->unsignedInteger('capacity')->nullable()->after('is_active');
            $table->unsignedTinyInteger('min_age')->nullable()->after('capacity');
            $table->unsignedTinyInteger('max_age')->nullable()->after('min_age');
            $table->text('description')->nullable()->after('max_age');
            $table->text('description_ar')->nullable()->after('description');
        });

        Schema::table('race_kit_prices', function (Blueprint $table) {
            $table->unsignedInteger('capacity')->nullable()->after('is_active');
            $table->unsignedTinyInteger('min_age')->nullable()->after('capacity');
            $table->decimal('international_price', 10, 2)->nullable()->after('price');
            $table->text('description')->nullable()->after('min_age');
            $table->text('description_ar')->nullable()->after('description');
            $table->text('included_items')->nullable()->after('description_ar');
            $table->text('included_items_ar')->nullable()->after('included_items');
        });

        if (! Schema::hasTable('registration_phases')) {
            Schema::create('registration_phases', function (Blueprint $table) {
                $table->id();
                $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
                $table->string('name', 100);
                $table->string('name_ar', 100)->nullable();
                $table->string('slug', 60);
                $table->timestamp('starts_at');
                $table->timestamp('ends_at');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['event_id', 'slug']);
            });
        }

        if (! Schema::hasTable('race_kit_phase_prices')) {
            Schema::create('race_kit_phase_prices', function (Blueprint $table) {
                $table->id();
                $table->foreignId('race_kit_price_id')->constrained('race_kit_prices')->cascadeOnDelete();
                $table->foreignId('registration_phase_id')->constrained('registration_phases')->cascadeOnDelete();
                $table->decimal('price', 10, 2);
                $table->decimal('international_price', 10, 2)->nullable();
                $table->string('currency', 8)->default('EGP');
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['race_kit_price_id', 'registration_phase_id'], 'race_kit_phase_unique');
            });
        }

        if (! Schema::hasTable('event_addons')) {
            Schema::create('event_addons', function (Blueprint $table) {
                $table->id();
                $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
                $table->string('name', 120);
                $table->string('name_ar', 120)->nullable();
                $table->text('description')->nullable();
                $table->text('description_ar')->nullable();
                $table->decimal('price', 10, 2);
                $table->decimal('international_price', 10, 2)->nullable();
                $table->string('currency', 8)->default('EGP');
                $table->unsignedInteger('capacity')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('event_addons');
        Schema::dropIfExists('race_kit_phase_prices');
        Schema::dropIfExists('registration_phases');

        Schema::table('race_kit_prices', function (Blueprint $table) {
            $table->dropColumn([
                'capacity', 'min_age', 'international_price',
                'description', 'description_ar', 'included_items', 'included_items_ar',
            ]);
        });

        Schema::table('races', function (Blueprint $table) {
            $table->dropColumn(['capacity', 'min_age', 'max_age', 'description', 'description_ar']);
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn([
                'require_runner_account', 'pricing_tiers_enabled', 'registration_status_override',
                'registration_opens_at', 'registration_closes_at',
                'terms_version', 'terms_text', 'terms_text_ar',
                'schedule', 'schedule_ar', 'kit_pickup', 'kit_pickup_ar', 'map_url',
                'rules', 'rules_ar', 'age_restrictions', 'age_restrictions_ar',
                'included_items', 'included_items_ar', 'faq',
            ]);
        });
    }
};
