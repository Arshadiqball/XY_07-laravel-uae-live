<?php

namespace App\Http\Controllers\admin;

use App\Models\ActivityType;
use App\Models\ReservationProductRating;
use App\Models\ReservationSellerRating;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Http\Request;
use App\Models\ReservationBooking;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\AccountType;
use App\Models\VendorModel;
use Illuminate\Support\Facades\Validator;

class ReservationOrderController extends Controller
{
    public function index(Request $request)
    {
        if (!get_user_permission('reservations','r')) {
            return redirect()->route('admin.restricted_page');
        }
        $vendors = VendorModel::select('id', 'name', 'user_image', 'dial_code', 'phone', 'email')
            ->where('user_type_id', AccountType::RESERVATIONS)->get();
        $vendor_id = $request->vendor_id;
        $page_heading = "Reservation Bookings";
        $booking_id = $_GET['booking_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $status = $_GET['status'] ?? '';
        $vendor = \request()->get('vendor');
        $list = ReservationBooking::when($vendor_id, function ($query, $vendor_id) {
            return $query->where('vendor_id', $vendor_id);
        })->with(['user' => function ($q) {
            $q->select(['id', 'name', 'user_image', 'dial_code', 'phone', 'email']);
        }, 'vendor' => function ($q) {
            $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
        },  'reservation_products']);
        if ($from != '') {
            $list = $list->whereDate('created_at', '>=', $from);
        }
        if ($to != '') {
            $list = $list->whereDate('created_at', '<=', $to);
        }
        if ($booking_id != '') {
            $list = $list->where('booking_id', '=', $booking_id);
        }
        if ($status != '') {
            $list = $list->where('status', '=', $status);
        }

        $list = $list->orderBy('id', 'desc')->paginate(10);

        return view('admin.reservation_orders.list', compact('page_heading', 'booking_id', 'list', 'name', 'customer', 'from', 'to', 'vendor', 'vendors'));
    }
    function details($id, REQUEST $request)
    {
        if (!get_user_permission('reservation_details','r')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Reservation Details";
        $list = ReservationBooking::query()
            ->with(['user' => function ($q) {
                $q->select(['id', 'name', 'user_image', 'dial_code', 'phone', 'email']);
            }, 'vendor' => function ($q) {
                $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
            },  'reservation_products', 'ratings'])->where(['id' => $id])->get()->first();

        $HOTEL_ACTIVITY_ID = ActivityType::HOTEL;
        $PLAYGROUND_ACTIVITY_ID = ActivityType::PLAYGROUND;

        $show_cancel = 0;
        $show_accept = 0;
        $show_reject = 0;
        $show_pending_payment = 0;
        $reserved = 0;
        $completed = 0;

        if ($list->status == config('global.booking_status_waiting_for_confirmation')) {
            $show_cancel = 1;
            $show_accept = 1;
            $show_reject = 1;
        } elseif ($list->status == config('global.booking_status_booking_confirmed')) {
            $show_pending_payment = 1;
        } elseif ($list->status == config('global.booking_status_reserved')) {
            $reserved = 1;
        } elseif ($list->status == config('global.booking_status_completed')) {
            $completed = 1;
        }

        return view('admin.reservation_orders.detail', compact('list', 'page_heading', 'HOTEL_ACTIVITY_ID', 'PLAYGROUND_ACTIVITY_ID', 'show_cancel', 'show_accept', 'show_reject', 'show_pending_payment', 'reserved', 'completed'));
    }

    public function change_status(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'status_id' => 'required',
            'id' => ['required'],
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $booking = ReservationBooking::where([
                'id' => $request->id
            ])->first();

            if (is_null($booking)) {
                $message = "Invalid booking id";
                return sendResponseV1($status, $message, $errors, $o_data);
            }
            
            if($request->status_id == config('global.booking_status_completed')){
                if($request->otp != $booking->vendor_code){
                    $message = "otp invalid";
                    return sendResponseV1($status, $message, $errors, $o_data);
                }
            }

            DB::beginTransaction();
            try {
                $booking->status = $request->status_id;

                $booking->save();

                //if payment mode is online then update payment status
                // $payObj = PaymentReport::where('transaction_id', $booking->booking_id)->get()->first();
                // $payObj->payment_status = 'I';
                // $payObj->save();
                // $users = User::find($payObj->user_id);
                // $wallet_amount_used = $payObj->wallet_amount_used;
                // if ($wallet_amount_used > 0) {
                //     if ($users) {
                //         $w_data = [
                //             'user_id' => $users->id,
                //             'wallet_amount' => $wallet_amount_used,
                //             'pay_type' => 'debited',
                //             'description' => 'Used for playground reservation checkout',
                //         ];
                //         if (wallet_history($w_data)) {
                //             $users->wallet_amount = $users->wallet_amount - $wallet_amount_used;
                //             $users->save();
                //         }
                //     }
                // }

                $o_data['booking_id'] = $booking->id;
                $o_data['invoice_id'] = $booking->booking_id;
                $status = "1";
                $message = "Booking Status Changed Successfully";

                if($booking->activity_type_id == 6){
                    //chalet
                    exec("php " . base_path() . "/artisan chalet_management_booking:management " . $booking->id . " > /dev/null 2>&1 & ");
                    exec("php " . base_path() . "/artisan chalet_user_booking:user " . $booking->id . " > /dev/null 2>&1 & ");
                    exec("php " . base_path() . "/artisan create_charge:chalet " . $booking->id . " > /dev/null 2>&1 & ");
                }
                if($booking->activity_type_id == 3){
                    //ground
                    sendReservationStatusNotification($booking->id,'Playground');
                    sendSellerReservationStatusNotification($booking->id,'Playground');
                    exec("php ".base_path()."/artisan create_charge:ground ".$booking->id." > /dev/null 2>&1 & ");
                }
                if($booking->activity_type_id == 4){
                    //HOtel
                    sendReservationStatusNotification($booking->id,'Hotel');
                    sendSellerReservationStatusNotification($booking->id,'Hotel');
                    exec("php ".base_path()."/artisan create_charge:hotel ".$booking->id." > /dev/null 2>&1 & ");
                }


                DB::commit();
            } catch (\Throwable $th) {
                DB::rollBack();

                $status = "0";
                $message = $th->getMessage();
                $errors = [];
            }
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    public function ReservationReview(){

        $page_heading = "Reservations";
        $order_id = $_GET['order_id'] ?? '';
        $booking_number  = $_GET['booking_number'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $list = ReservationProductRating::with(['user' => function ($q) {
            $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
        }, 'store' => function ($q) {
            $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
        }]);
        if ($from != '') {
            $list = $list->whereDate('created_at', '>=', $from);
        }
        if ($to != '') {
            $list = $list->whereDate('created_at', '<=', $to);
        }
        if($booking_number != ''){
            $booking_id = ReservationBooking::where('booking_id',$booking_number)->first();
            $list = $list->where('reservation_booking_id',$booking_id->id);
        }
        $list = $list->where('review','!=',NULL);
        $list = $list->orderBy('id', 'desc')->paginate(10);
        return view('admin.reservation_orders.review',compact('page_heading', 'order_id', 'list', 'booking_number', 'customer', 'from', 'to', 'vendor_name', 'vendor'));
    }

    public function verifyReview($id){
        $status = "0";
        $message = "";
        $o_data  = [];
        $errors  = [];
        $order = ReservationProductRating::find($id);
        $order->status = 1;
        $order->updated_at = gmdate('Y-m-d H:i:s');
        if($order->save()){
            $status = "1";
            $message = "Review verified successfully";
            $item = ReservationProductRating::join('reservation_products','reservation_products.id','=','reservation_product_ratings.reservation_product_id')->where(['reservation_product_ratings.id'=>$id])->get(['reservation_products.vendor_id'])->first();
           // printr($item->toArray());
            //find avg
            $avg_select = ReservationProductRating::join('reservation_products','reservation_products.id','=','reservation_product_ratings.reservation_product_id')->where(['vendor_id'=>$item->vendor_id])->where('reservation_product_ratings.status','=',1)->avg('ratings');
            $count_select = ReservationProductRating::join('reservation_products','reservation_products.id','=','reservation_product_ratings.reservation_product_id')->where(['vendor_id'=>$item->vendor_id])->where('reservation_product_ratings.status','=',1)->count('reservation_product_ratings.id');
            $vendor = User::find($item->vendor_id);
            $vendor->rating = $avg_select;
            $vendor->rated_users = $count_select;
            $vendor->save();

        }else{
            $message = "Faild to verify review";
        }


        return ['status' => $status, 'message' => $message];
    }
}
