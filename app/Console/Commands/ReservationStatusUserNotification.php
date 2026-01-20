<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ReservationBooking;
use Kreait\Firebase\Contract\Database;

class ReservationStatusUserNotification extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservation_user:booking {booking_id} {booking_name}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'The command is used to generate notification to user for booking each booking status';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct(Database $database)
    {
        parent::__construct();
        $this->database = $database;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $booking_id = $this->argument('booking_id');
        $booking_name = $this->argument('booking_name');
        $ntpyeBookingName = strtolower($booking_name);
        $reservation_booking = ReservationBooking::find($booking_id);

        if (!empty($reservation_booking)) {

            $title = 'Successfully placed ' . $booking_name . ' Booking';
            $notification_id = time();
            $description = "You have successfully placed a booking request #" . $reservation_booking->booking_id . " ";
            $ntype = '';


            if ($reservation_booking->status == config('global.booking_status_waiting_for_confirmation')) {
                $title = 'Successfully placed ' . $booking_name . ' Booking';
                $notification_id = time();
                $description = "You have successfully placed a booking request #" . $reservation_booking->booking_id . " ";
                $ntype = 'user_new_' . $ntpyeBookingName . '_booking';
            }

            if ($reservation_booking->status == config('global.booking_status_booking_confirmed')) {
                $title = $booking_name . ' Booking Confirmed';
                $notification_id = time();
                $description = "Your booking request #" . $reservation_booking->booking_id . "  has confirmed";
                $ntype = 'user_confirmed_' . $ntpyeBookingName . '_booking';
            }

            if ($reservation_booking->status == config('global.booking_status_wait_for_schedule')) {
                $title = $booking_name . ' Booking Wait For Your Scheduled';
                $notification_id = time();
                $description = "Your booking has been confirmed, you have to wait for your Schedule in booking request #" . $reservation_booking->booking_id . " ";
                $ntype = 'user_wait_for_schedule_' . $ntpyeBookingName . '_booking';
            }

            if ($reservation_booking->status == config('global.booking_status_reserved')) {
                $title = $booking_name . ' Booking Reserved';
                $notification_id = time();
                $description = "You have reserved booking request #" . $reservation_booking->booking_id . " ";
                $ntype = 'user_reserved_' . $ntpyeBookingName . '_booking';
            }

            if ($reservation_booking->status == config('global.booking_status_completed')) {
                $title = $booking_name . ' Booking Completed';
                $notification_id = time();
                $description = "Your booking request #" . $reservation_booking->booking_id . " has been completed";
                $ntype = 'user_completed_' . $ntpyeBookingName . '_booking';
            }

            if ($reservation_booking->status == config('global.booking_status_rejected')) {
                $title = $booking_name . ' Booking Rejected';
                $notification_id = time();
                $description = "Your booking request #" . $reservation_booking->booking_id . " has been rejected";
                $ntype = 'user_rejected_' . $ntpyeBookingName . '_booking';
            }

            if ($reservation_booking->status == config('global.booking_status_cancelled')) {
                $title = $booking_name . ' Booking Cancelled';
                $notification_id = time();
                $description = "Your booking request #" . $reservation_booking->booking_id . " has been cancelled";
                $ntype = 'user_cancelled_' . $ntpyeBookingName . '_booking';
            }

            if ($ntype != '') {
                $customer = $reservation_booking->user;

                if (!empty($customer->firebase_user_key)) {
                    $notification_data["Nottifications/" . $customer->firebase_user_key . "/" . $notification_id] = [
                        "title" => $title,
                        "description" => $description,
                        "notificationType" => $ntype,
                        "createdAt" => gmdate("d-m-Y H:i:s", $notification_id),
                        "orderId" => (string) $reservation_booking->id,
                        "invoiceId" => (string) $reservation_booking->booking_id,
                        "url" => "",
                        "imageURL" => '',
                        "read" => "0",
                        "seen" => "0",
                    ];
                    $this->database->getReference()->update($notification_data);
                }

                if (!empty($customer->user_device_token)) {
                    send_single_notification(
                        $customer->user_device_token,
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
                            "orderId" => (string) $reservation_booking->id,
                            "invoiceId" => (string) $reservation_booking->booking_id,
                            "imageURL" => "",
                        ]
                    );
                }
            }
        }
        return 0;
    }
}
