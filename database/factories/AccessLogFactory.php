<?php

namespace Database\Factories;

use App\Models\AccessLog;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccessLog>
 */
class AccessLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'clinic_id' => fn (array $a) => User::find($a['user_id'])->clinic_id,
            'action' => 'viewed_clinical_record',
            'subject_type' => Patient::class,
            'subject_id' => 1,
            'ip_address' => '127.0.0.1',
        ];
    }
}
