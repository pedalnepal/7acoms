<?php

namespace App\Mail;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class RegistrationSubmitted extends Mailable
{
    use Queueable, SerializesModels;

    public $registration;

    public function __construct(Registration $registration)
    {
        $this->registration = $registration;
    }

    public function build()
    {
        $mail = $this->subject('New Registration — ' . $this->registration->full_name)
                     ->markdown('emails.registration-submitted');

        // Sent from the site's own address, so point "Reply" at the registrant.
        if ($this->registration->email) {
            $mail->replyTo($this->registration->email, $this->registration->full_name);
        }

        foreach ([$this->registration->recommendation_letter_path, $this->registration->receipt_path] as $path) {
            if ($path && file_exists(public_path($path))) {
                $mail->attach(public_path($path));
            }
        }

        return $mail;
    }
}
