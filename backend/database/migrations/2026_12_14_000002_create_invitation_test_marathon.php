<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::transaction(function () {
            // Do not overwrite an existing event with this slug or recreate it on deploy.
            if (DB::table('events')->where('slug', 'invitation-test-marathon')->exists()) return;

            $now = now();
            $eventId = DB::table('events')->insertGetId([
                'title' => 'Invitation Test Marathon',
                'title_ar' => 'ماراثون تجريبي بالدعوات',
                'slug' => 'invitation-test-marathon',
                'event_year' => 2026,
                'summary' => 'Test event for one-time invitation registration.',
                'summary_ar' => 'حدث تجريبي للتسجيل بدعوات تستخدم مرة واحدة.',
                'is_published' => false,
                'is_current' => false,
                'is_default' => false,
                'registration_enabled' => true,
                'payments_enabled' => false,
                'countdown_enabled' => false,
                'invitation_required' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $raceId = DB::table('races')->insertGetId([
                'event_id' => $eventId, 'name' => 'Test 5K', 'slug' => 'invitation-test-5k',
                'distance_label' => '5 KM', 'category_type' => 'individual', 'sort_order' => 0,
                'is_active' => true, 'bib_number_start' => 90000000, 'next_bib_number' => 90000000,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach (['basic', 'full'] as $kit) {
                DB::table('race_kit_prices')->insert([
                    'race_id' => $raceId, 'kit_type' => $kit, 'price' => 0, 'currency' => 'EGP',
                    'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        });
    }

    // Keep any test registrations and admin changes intact on rollback.
    public function down(): void {}
};
