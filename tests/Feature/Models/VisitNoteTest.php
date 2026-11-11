<?php

namespace Tests\Feature\Models;

use App\Models\VisitNote;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VisitNoteTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_stores_clinical_fields_encrypted_and_reads_them_back_in_plain_text(): void
    {
        $note = VisitNote::factory()->create([
            'notes' => 'Patient reports severe anxiety about dental work.',
            'diagnosis' => 'Dental caries (26)',
            'prescription' => 'Amoxicillin 500 mg TDS',
        ]);

        $raw = DB::table('visit_notes')->where('id', $note->id)->first(['notes', 'diagnosis', 'prescription']);

        foreach (['notes' => 'severe anxiety', 'diagnosis' => 'caries', 'prescription' => 'Amoxicillin'] as $column => $secret) {
            $this->assertStringNotContainsString($secret, $raw->{$column});
        }
        $this->assertSame('Dental caries (26)', $note->fresh()->diagnosis);
    }

    public function test_hides_clinical_fields_when_serialized(): void
    {
        $note = VisitNote::factory()->create();

        $serialized = $note->toArray();

        $this->assertArrayNotHasKey('notes', $serialized);
        $this->assertArrayNotHasKey('diagnosis', $serialized);
        $this->assertArrayNotHasKey('prescription', $serialized);
    }
}
