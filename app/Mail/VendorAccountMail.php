<?php
namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;


class VendorAccountMail extends Mailable
{
    use Queueable, SerializesModels;

    public $vendor;
    public $password;

    /**
     * Create a new message instance.
     */
    public function __construct($vendor, $password)
    {
        $this->vendor = $vendor;
        $this->password = $password;
    }

    /**
     * Build the message.
     */
    public function build()
    {
        
        return $this->subject('Your Vendor Account Credentials')
                    ->view('emails.vendor_credentials');
    }
}
