<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\UserTableBookings;
use App\Models\User;
use Kreait\Firebase\Contract\Database;


class SendBookingNotification extends Command
{
    protected $signature = 'send:booking-notification {booking_id}';
    protected $description = 'Send notification for new table bookings';

    public function __construct(Database $database)
    {
        parent::__construct();
        $this->database = $database;
    }

    public function handle()
    {
        $booking_id = $this->argument('booking_id');
        $booking = UserTableBookings::with(['store'])->where('id', $booking_id)->first();

        if (!$booking) {
            info('Table booking not found with ID: ' . $booking_id);
            return 0;
        }

        $title = 'New Table Booking';
        $notification_id = time();
        $description = "New booking from " . $booking->customer_name . " for " . $booking->booking_date;
        $ntype = 'table_booking';

        // ✅ **Send Firebase Notification**
        if (!empty($booking->store->firebase_user_key)) {
            $notification_data["Nottifications/" . $booking->store->firebase_user_key . "/" . $notification_id] = [
                "title" => $title,
                "description" => $description,
                "notificationType" => $ntype,
                "createdAt" => gmdate("d-m-Y H:i:s", $notification_id),
                "bookingId" => (string) $booking_id,
                "invoiceId" => (string) $booking->invoice_id,
                "url" => "",
                "imageURL" => '',
                "read" => "0",
                "seen" => "0",
                "customer_name" => $booking->customer_name,
                "booking_date" => $booking->booking_date,
            ];
            $this->database->getReference()->update($notification_data);
        }

        // ✅ **Send Push Notification**
        if (!empty($booking->store->user_device_token)) {
            send_single_notification(
                $booking->store->user_device_token,
                [
                    "title" => $title,
                    "body" => $description,
                    "icon" => 'myicon',
                    "sound" => 'default',
                    "click_action" => "EcomNotification"
                ],
                [
                    "type" => $ntype,
                    "notificationID" => $notification_id,
                    "bookingId" => (string) $booking_id,
                    "invoiceId" => (string) $booking->invoice_id,
                    "imageURL" => "",
                ]
            );
        }

        return 0;
    }
}
