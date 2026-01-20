<?php

namespace App\Http\Controllers\Table;

use App\Events\OrderPlacement;
use App\Http\Controllers\Controller;
use App\Models\SettingsModel;
use App\Models\VendorModel;
use App\Models\StoreTableSlotes;
use App\Models\RestaurantTiming;
use App\Models\User;
use App\Models\UserTableBookings;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class TablePreBookController extends Controller
{
    public function index($id){
        $restaurant     = User::findOrFail($id);
        $logo           = $restaurant->banner_image;
        $logo_banners    = $restaurant->user_image;
        $store_id       = $id;
        $date           = date('Y-m-d');
        $day            = date('D',strtotime($date));
        $store_data     = User::find($store_id);
        $restaurantTimings = RestaurantTiming::where('vendor_id', $store_id)->first();
        $currentDay = strtolower(date('l')); 
        $closingTime = $restaurantTimings ? Carbon::parse($restaurantTimings->{$currentDay . '_close'})->format('h:i A') : null;
        $timezone = 'Asia/Dubai';
        $closingTimecheck = $restaurantTimings ? Carbon::parse($restaurantTimings->{$currentDay . '_close'},$timezone) : null;
        $openingTimecheck = $restaurantTimings ? Carbon::parse($restaurantTimings->{$currentDay . '_open'},$timezone) : null;
        $slot_list      = [];
        if($store_data->is_table_booking_available	== 1){
            
            $availablity = StoreTableSlotes::where(['store_id'=>$store_id,'is_available'=>1,'day'=>strtolower($day)])->get();
            if($availablity->count() > 0){
                $availablity = $availablity->first();
                $opening_hour = $availablity->time_from;
                $opening_to   = $availablity->time_to;
                $slot_minute = $store_data->slot_gap??30;
                $slot_difference = $store_data->slot_difference??30;

                $slots2=$slots = SplitTime($date." ".$opening_hour,$date." ".$opening_to,$slot_minute,$slot_difference);
                array_pop($slots);
                array_shift($slots2);
                $StartTime    = strtotime ($date." ".$opening_hour); //Get Timestamp
                $EndTime      = strtotime ($date." ".$opening_to);

                while ($StartTime <= $EndTime) //Run loop
                {
                    $slot = date ("G:i", $StartTime);
                    $StartTime += ($slot_minute * 60);
                    $slot2 = date ("G:i", $StartTime);
                    $StartTime += ($slot_difference * 60);
                    //$booked_count = UserTableBookings::where(['store_id'=>$store_id,'booking_date'=>$date,'booking_status'=>config('global.table_booking_status_accepted'),'booking_from'=>$slot.":00",'booking_to'=>$slot2.":00"])->get()->sum('no_of_persons');
                    $booked_count = UserTableBookings::where(['store_id'=>$store_id,'booking_date'=>$date,'booking_from'=>$slot.":00",'booking_to'=>$slot2.":00"])->whereIn('booking_status',[config('global.table_booking_status_accepted'),config('global.table_booking_status_completed')])->get()->count();
                    $is_available="1";
                    if($booked_count >= $store_data->no_of_seats){ //$store_data->no_of_seats
                        $is_available="0";
                    }
                    $max_no_of_seats_can_be_selected=$store_data->no_of_seats-$booked_count;

                    $slot_list[]=[
                        'slot_text' => $slot." - ".$slot2,
                        'slot_from'=>$slot,
                        'slot_to' => $slot2,
                        'is_available'=>$is_available,
                        'booked_count'=>(string)$booked_count,
                        'max_no_of_seats_can_be_selected'=>(string)$max_no_of_seats_can_be_selected
                    ];
                }
                //echo "<pre>";
//                /print_r($slot_list);
               // echo "</pre>";
            }
        }
        return view('table-order.booking.index', compact(  'logo', 'logo_banners', 'id', 'slot_list','restaurantTimings','closingTime','store_data'));
    }

    public function showSlots(Request $request){
        try{
            $store_id       = $request->id;
            $date           = date('Y-m-d', strtotime($request->date));
            $day            = date('D',strtotime($date));
            $store_data     = User::findOrFail($store_id);
            $slot_list      = [];
            $slotData       = '';
            $all_slots_booked = 1;
            if($store_data->is_table_booking_available	== 1){
                $availablity = StoreTableSlotes::where(['store_id'=>$store_id,'is_available'=>1,'day'=>strtolower($day)])->get();
                if($availablity->count() > 0){
                    $availablity = $availablity->first();
                    $opening_hour = $availablity->time_from;
                    $opening_to   = $availablity->time_to;
                    $slot_minute = $store_data->slot_gap??30;
                    $slot_difference = $store_data->slot_difference??30;

                    $slots2=$slots = SplitTime($date." ".$opening_hour,$date." ".$opening_to,$slot_minute,$slot_difference);
                    array_pop($slots);
                    array_shift($slots2);
                    $StartTime    = strtotime ($date." ".$opening_hour); //Get Timestamp
                    $EndTime      = strtotime ($date." ".$opening_to);

                    while ($StartTime <= $EndTime) //Run loop
                    {
                        $slot = date ("G:i", $StartTime);
                        $StartTime += ($slot_minute * 60);
                        $slot2 = date ("G:i", $StartTime);
                        $StartTime += ($slot_difference * 60);
                        //$booked_count = UserTableBookings::where(['store_id'=>$store_id,'booking_date'=>$date,'booking_status'=>config('global.table_booking_status_accepted'),'booking_from'=>$slot.":00",'booking_to'=>$slot2.":00"])->get()->sum('no_of_persons');
                        $booked_count = UserTableBookings::where(['store_id'=>$store_id,'booking_date'=>$date,'booking_from'=>$slot.":00",'booking_to'=>$slot2.":00"])->whereIn('booking_status',[config('global.table_booking_status_accepted'),config('global.table_booking_status_completed')])->get()->count();
                        $is_available="1";
                        if($booked_count >= $store_data->no_of_seats){ //$store_data->no_of_seats
                            $is_available="0";
                            $all_slots_booked = 0;
                        }else{
                            $all_slots_booked = 1; 
                        }
                        $max_no_of_seats_can_be_selected=$store_data->no_of_seats-$booked_count;

                        $slot_list[]=[
                            'slot_text' => $slot." - ".$slot2,
                            'slot_from'=>$slot,
                            'slot_to' => $slot2,
                            'is_available'=>$is_available,
                            'all_slots_booked' => $all_slots_booked,
                            'booked_count'=>(string)$booked_count,
                            'max_no_of_seats_can_be_selected'=>(string)$max_no_of_seats_can_be_selected
                        ];
                        $slotData.='<div class="col-4">
                        <input type="radio" data-from="'.$slot.'" data-to="'.$slot2.'" class="btn-check" value="'.$slot."|".$slot2.'" name="slot" id="schedule1'.$slot.'" autocomplete="off" '.($is_available?"":"disabled").'>
                        <label class="btn btn-outline-primary w-100 position-relative" for="schedule1'.$slot.'">'.$slot." - ".$slot2.'</label>
                    </div>';
                    }
                    // echo "<pre>";
                    // print_r($slot_list);
                    //  echo "</pre>";
                }
            }
            return response()->json([
                'status' => 'success',
                'data' => $slotData,
                'all_slots_booked' => $all_slots_booked,
                'message' => 'Slots loaded successfully.',
            ]);
        }catch(\Exception $e){
            echo $e->getMessage();
            return response()->json([
                'status' => 'success',
                'message' => 'An error occurred while loading the slots.',
            ]);
        }
    }

    public function preBookTable(Request $request) {
        try {
            // Define validation rules
            $rules = [
                'customer_name' => 'required|string|min:3|max:255',
                'customer_mobile' => 'required',
                'customer_email' => 'required|email:filter|max:255',
                'slot' => 'required',
                'date' => 'required',
                'store_id' => 'required',
                'table_position' => 'required',
                'quantity'=>'required'
            ];

            // Define custom error messages (optional)
            $messages = [
                'customer_name.required' => 'Customer Name is required.',
                'customer_email.email' => 'Email address is invalid.',
                'customer_mobile.required' => 'Customer Mobile is required.',
                'table_position.required' =>"Please select a table position",
                'quantity.required'=>"Please enter Number of Persons",
                'slot.required'=>"Please select a slot"
            ];

            // Create a validator instance
            $validator = Validator::make($request->all(), $rules, $messages);

            // Check if validation fails
            if ($validator->fails()) {
                return response()->json([
                    'errors' => $validator->errors(),
                ], 422); // Unprocessable Entity
            }
            $store_id                    = $request->store_id;
            $store_data                  = User::findOrFail($store_id);
            $timeParts = explode("|", $request->slot);

// Access the individual parts
            $startTime = $timeParts[0]; // 15:00
            $endTime = $timeParts[1];   // 16:00
            $booking_from                = $startTime;
            $booking_to                  = $endTime;
            $lastBookingId = UserTableBookings::max('id') ?? 0;
            $nextBookingNumber = str_pad($lastBookingId + 1, 3, '0', STR_PAD_LEFT);
            $booking                     = new UserTableBookings();
            $booking->booking_status     = config('global.table_booking_status_accepted');
            //$booking->invoice_id         = "TG-TB-".time();
            $booking->invoice_id = config('global.table_booking_prefix') . $nextBookingNumber;
            $booking->store_id           = $store_id;
            $booking->no_of_persons      = $request->quantity;
            $booking->booking_date       = date('Y-m-d', strtotime($request->date));
            $booking->booking_from       = $booking_from;
            $booking->booking_to         = $booking_to;
            $booking->table_possition_id = $request->table_position??0;
            $booking->created_at         = gmdate('Y-m-d H:i:s');
            $booking->updated_at         = gmdate('Y-m-d H:i:s');
            $booking->customer_name      = $request->customer_name;
            $booking->customer_email     = $request->customer_email;
            $booking->customer_phone     = $request->customer_mobile;
            $booking->save();

            $notification_data = [
                'type'              => 'table_booking',
                'id'                => $booking->id,
                'invoice_id'        => $booking->invoice_id,
                'store_id'          => $booking->store_id,
                'booking_date'      => web_date_in_timezone($booking->booking_date,'d M Y'),
                'booking_from'      => web_date_in_timezone($booking->booking_from,'h:i'),
                'booking_to'        => web_date_in_timezone($booking->booking_to, 'h:i'),
                'persons'           => $booking->no_of_persons,
                'position'          => $booking->table_possition->position_name,
                'name'              => $booking->customer_name,
                'email'             => $booking->customer_email,
                'phone'             => $booking->customer_phone,
                'booking_status'    => $booking->booking_status,
                'created_at'        => web_date_in_timezone($booking->created_at,'d-M-Y h:i A')
            ];
            //event(new OrderPlacement($notification_data));
            exec("php " . base_path() . "/artisan send:booking-notification " . $booking->id . " & ");
            return response()->json([
                'status' => 'success',
                'message' => 'Table booked successfully.',
                'redirect_url' => route('table.booking.success', ['id' => $booking->invoice_id ])
            ]);
        }catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unable to pre-book table. Please try again later.',
            ]);
        }catch (Exception $e) {
            echo $e->getMessage();
            return response()->json([
                'status' => 'error',
                'message' => 'Something went wrong. Please try again later.',
            ]);
        }
    }
    public function submitReview(Request $request)
    {
        $request->validate([
            'order_id' => 'required',
            'rating'   => 'required|numeric|min:1|max:5',
            'review'   => 'required|string|min:5'
        ]);

        
        $order = UserTableBookings::where('invoice_id', $request->order_id)->with('store')->first();
        if (!$order) {
            return response()->json(['message' => 'Order not found.'], 404);
        }

        $order->rating = $request->rating;
        $order->review = $request->review;
        $order->save();

        return response()->json(['message' => 'Table Review submitted successfully.']);
    }

    

    public function afterBooking($id)
    {
        $booking = UserTableBookings::where("invoice_id",$id)->firstOrFail();
        $store = VendorModel::find($booking->store_id);
        return view('table-order.booking.success', compact('booking','store'));
    }
}
