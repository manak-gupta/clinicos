<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Models\Patient;
use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent about 24 hours before the appointment by the SendAppointmentReminders job.
 * Reminders cut no-shows, which is the most common problem for small clinics.
 */
class AppointmentReminder extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120, 600];

    public function __construct(public Appointment $appointment) {}

    /**
     * @return list<string>
     */
    public function via(Patient $notifiable): array
    {
        return array_values(array_filter([WhatsAppChannel::class, $notifiable->email ? 'mail' : null]));
    }

    public function toMail(Patient $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Reminder: your appointment tomorrow at {$this->appointment->clinic->name}")
            ->greeting("Hello {$notifiable->name},")
            ->line("This is a reminder of your appointment with {$this->appointment->doctor->name} on {$this->when()}.")
            ->line('If you can no longer come, please let the clinic know so someone else can take the slot.');
    }

    public function toWhatsApp(Patient $notifiable): string
    {
        return "Reminder: {$notifiable->name}, you have an appointment with {$this->appointment->doctor->name} at "
            ."{$this->appointment->clinic->name} on {$this->when()}. Call {$this->appointment->clinic->phone} to reschedule.";
    }

    private function when(): string
    {
        return $this->appointment->starts_at->setTimezone($this->appointment->clinic->timezone)->format('D j M, g:i A');
    }
}
