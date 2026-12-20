<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MailPurchaseOrder extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $mail_data;
    public $pdf;
    public $filename;
    public $subjectLine;

    public function __construct($mail_data, string $pdf, string $filename, string $subjectLine)
    {
        $this->mail_data = $mail_data;
        $this->pdf = base64_encode($pdf);
        $this->filename = $filename;
        $this->subjectLine = $subjectLine;
    }

    public function build()
    {
        return $this->markdown('emails.purchase-order')
            ->subject($this->subjectLine)
            ->attachData(base64_decode($this->pdf), $this->filename, ['mime' => 'application/pdf']);
    }
}
