<?php

namespace App\Mail;

use App\Models\AbstractSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AbstractSubmitted extends Mailable
{
    use Queueable, SerializesModels;

    public $abstract;

    public function __construct(AbstractSubmission $abstract)
    {
        $this->abstract = $abstract;
    }

    public function build()
    {
        $mail = $this->subject('New Abstract Submission — ' . $this->abstract->title)
                     ->markdown('emails.abstract-submitted');

        // Sent from the site's own address, so point "Reply" at the submitter.
        if ($this->abstract->email) {
            $mail->replyTo($this->abstract->email, $this->abstract->presenting_author);
        }

        if ($this->abstract->file_path && file_exists(public_path($this->abstract->file_path))) {
            $mail->attach(public_path($this->abstract->file_path));
        }

        return $mail;
    }
}
