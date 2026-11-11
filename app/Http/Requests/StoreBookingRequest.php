<?php

namespace App\Http\Requests;

use App\Support\CurrentClinic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Online booking by a patient (public, no login) or by the front desk.
 */
class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // public form; the staff route authorizes in the controller
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // The doctor must belong to THIS clinic and be accepting patients.
            'doctor_id' => ['required', 'integer', Rule::exists('doctors', 'id')
                ->where('clinic_id', app(CurrentClinic::class)->id())
                ->where('is_active', true)],
            'slot' => ['required', 'date_format:Y-m-d H:i'],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9][0-9 \-]{8,16}$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'reason' => ['nullable', 'string', 'max:500'],
            // DPDP Act: explicit, recorded consent to process health data for this purpose.
            'consent' => ['accepted'],
            // Honeypot: invisible to people, filled in by naive bots.
            'website' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slot.required' => 'Please choose a time.',
            'phone.regex' => 'Enter a valid mobile number, e.g. +91 98765 43210.',
            'consent.accepted' => 'Please agree to the privacy notice so the clinic can store your booking.',
            'website.prohibited' => 'Something went wrong. Please try again.',
        ];
    }
}
