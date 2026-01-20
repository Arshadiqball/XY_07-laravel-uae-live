<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Kreait\Firebase\Contract\Database;
use App\Models\ReservationProduct;
use App\Models\ReservationBooking;
use App\Models\User;

class ChaletUserBookingNotification extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'chalet_user_booking:user {booking_id}';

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
     * 
     */
    public function handle()
    {
        $booking_id = $this->argument('booking_id');
        $reservation_booking = ReservationBooking::find($booking_id);

        if(!empty($reservation_booking)){

            $title = 'Successfully placed Chalet Booking';
            $notification_id = time();
            $description = "You have successfully placed a booking request #".$reservation_booking->booking_id." ";
            $ntype = '';


            if($reservation_booking->status == config('global.booking_status_waiting_for_confirmation'))
            {
                $title = 'Successfully placed Chalet Booking';
                $notification_id = time();
                $description = "You have successfully placed a booking request #".$reservation_booking->booking_id." ";
                $ntype = 'user_new_chalet_booking';
            }

            if($reservation_booking->status == config('global.booking_status_booking_confirmed'))
            {
                $title = 'Chalet Booking Confirmed';
                $notification_id = time();
                $description = "Your booking request #".$reservation_booking->booking_id."  has confirmed";
                $ntype = 'user_confirmed_chalet_booking';
            }

            if($reservation_booking->status == config('global.booking_status_wait_for_schedule'))
            {
                $title = 'Chalet Booking Wait For Your Scheduled';
                $notification_id = time();
                $description = "Your booking has been confirmed, you have to wait for your Schedule in booking request #".$reservation_booking->booking_id." ";
                $ntype = 'user_wait_for_schedule_chalet_booking';
            }

            if($reservation_booking->status == config('global.booking_status_reserved'))
            {
                $title = 'Chalet Booking Reserved';
                $notification_id = time();
                $description = "You have reserved booking request #".$reservation_booking->booking_id." ";
                $ntype = 'user_reserved_chalet_booking';
            }

            if($reservation_booking->status == config('global.booking_status_completed'))
            {
                $title = 'Chalet Booking Completed';
                $notification_id = time();
                $description = "Your booking request #".$reservation_booking->booking_id." has been completed";
                $ntype = 'user_completed_chalet_booking';
            }

            if($reservation_booking->status == config('global.booking_status_rejected'))
            {
                $title = 'Chalet Booking Rejected';
                $notification_id = time();
                $description = "Your booking request #".$reservation_booking->booking_id." has been rejected";
                $ntype = 'user_rejected_chalet_booking';
            }

            if($ntype != ''){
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
                    send_single_notification($customer->user_device_token, [
                        "title" => $title,
                        "body" => $description,
                        "icon" => 'myicon',
                        "sound" => 'default',
                        "click_action" => "EcomNotification"],
                        ["type" => $ntype,
                            "notificationID" => $notification_id,
                            "orderId" => (string) $reservation_booking->id,
                            "invoiceId" => (string) $reservation_booking->booking_id,
                            "imageURL" => "",
                        ]);
                }
            }

            
        }   
        return 0;
    }
}
