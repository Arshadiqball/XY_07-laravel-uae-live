<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Kreait\Firebase\Contract\Database;
use App\Models\ReservationProduct;
use App\Models\ReservationBooking;
use App\Models\User;

class ChaletUserReviewNotification extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'chalet_user_review:user {booking_id}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'The command is used to generate notification to user for submit reviews';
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
        $reservation_booking = ReservationBooking::find($booking_id);
        
        if(!empty($reservation_booking)){

            $product = ReservationProduct::find($reservation_booking->reservation_product_id);

            $title = 'Successfully submitted Reviews';
            $notification_id = time();
            $description = "Your reviews have been submitted successfully for ".$product->name." ";
            $ntype = 'user_reviews_submitted';

          
          if($ntype != ''){
                $customer = $reservation_booking->user;
                
                if (!empty($customer->firebase_user_key)) {
                    $notification_data["Nottifications/" . $customer->firebase_user_key . "/" . $notification_id] = [
                        "title" => $title,
                        "description" => $description,
                        "notificationType" => $ntype,
                        "createdAt" => gmdate("d-m-Y H:i:s", $notification_id),
                        "orderId" => (string) $product->id,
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
                            "orderId" => (string) $product->id,
                            "imageURL" => "",
                        ]);
                }
            }  

        }    
        return 0;
    }
}
