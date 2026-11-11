<?php

namespace App\Console\Commands;

use Database\Seeders\DemoSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Wipes the public demo back to its seeded state (run nightly), so visitors' test bookings,
 * notes and edits don't pile up. Refuses to run unless demo mode is on, so it can never
 * touch a real clinic's data.
 */
#[Signature('clinicos:reset-demo')]
#[Description('Reset the public demo to fresh demo data (demo mode only)')]
class ResetDemo extends Command
{
    /**
     * Every table that holds demo content. Sessions are included so stale demo logins end.
     *
     * @var list<string>
     */
    private const array TABLES = [
        'access_logs', 'visit_notes', 'appointments', 'patients', 'doctor_schedules', 'doctors',
        'users', 'clinics', 'sessions', 'jobs', 'failed_jobs',
    ];

    public function handle(): int
    {
        if (! config('clinicos.demo')) {
            $this->error('Refusing to reset: CLINICOS_DEMO is off.');

            return self::FAILURE;
        }

        // DELETE (not TRUNCATE, which commits implicitly) inside one transaction: visitors see either
        // the old demo or the new one, never an empty site halfway through.
        DB::transaction(function (): void {
            Schema::withoutForeignKeyConstraints(function (): void {
                foreach (self::TABLES as $table) {
                    DB::table($table)->delete();
                }
            });
            $this->callSilently('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
        });

        $this->info('Demo data reset.');

        return self::SUCCESS;
    }
}
