<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\OrderModel;
use App\Models\VendorModel;

class OrderReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    public $order;
    public $store;

    public function __construct(OrderModel $order, VendorModel $store)
    {
        $this->order = $order;
        $this->store = $store;
    }

    public function build() {
        return $this->subject("Your Order Receipt - " . $this->order->invoice_id)
                    ->view('emails.order.receipt');
    }
}
