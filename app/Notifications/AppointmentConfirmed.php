<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Models\Patient;
use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/**
 * Sent right after booking: WhatsApp always, email when the patient gave one. Queued after
 * the booking transaction commits, so a rolled-back booking never sends a message.
 */
class AppointmentConfirmed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Appointment $appointment)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(Patient $notifiable): array
    {
        return array_values(array_filter([WhatsAppChannel::class, $notifiable->email ? 'mail' : null]));
    }

    public function toMail(Patient $notifiable): MailMessage
    {
        $a = $this->appointment;

        return (new MailMessage)
            ->subject("Appointment confirmed: {$a->clinic->name}")
            ->greeting("Hello {$notifiable->name},")
            ->line("Your appointment with {$a->doctor->name} is confirmed for {$this->when()}.")
            ->line("{$a->clinic->name}, {$a->clinic->address}, {$a->clinic->city}")
            ->action('View or cancel', $this->manageUrl())
            ->line('Please arrive 10 minutes early. Reply to this email if you need help.');
    }

    public function toWhatsApp(Patient $notifiable): string
    {
        $a = $this->appointment;

        return "Hi {$notifiable->name}, your appointment with {$a->doctor->name} at {$a->clinic->name} is confirmed for {$this->when()}. "
            ."To cancel: {$this->manageUrl()}";
    }

    private function when(): string
    {
        return $this->appointment->starts_at->setTimezone($this->appointment->clinic->timezone)->format('D j M, g:i A');
    }

    /**
     * Signed link: works without logging in, can't be guessed or altered, and expires a day
     * after the appointment.
     */
    private function manageUrl(): string
    {
        return URL::temporarySignedRoute('booking.show', $this->appointment->starts_at->addDay(), [
            'clinic' => $this->appointment->clinic->slug,
            'appointment' => $this->appointment->id,
        ]);
    }
}
