<?php

namespace App\Http\Controllers\vendor;

use App\Models\User;
use App\Models\ActivityType;
use Illuminate\Http\Request;
use App\Models\PaymentReport;
use App\Models\ReservationBooking;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;

class ReservationOrderController extends Controller
{
    public function index(Request $request)
    {
        $vendor_id = auth()->user()->id;
        $statusType = ($request->statusType ?? null) == 'pending' ? config('global.booking_status_waiting_for_confirmation') : null;

        $page_heading = get_products_title()." Bookings";
        $booking_id = $_GET['booking_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $list = ReservationBooking::where('vendor_id', $vendor_id)
            ->with(['user' => function ($q) {
                $q->select(['id', 'name', 'user_image', 'dial_code', 'phone', 'email']);
            }, 'vendor' => function ($q) {
                $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
            },  'reservation_products']);
        if (!is_null($statusType)) {
            $list = $list->where('status', $statusType);
        }
        if ($from != '') {
            $list = $list->whereDate('created_at', '>=', $from);
        }
        if ($to != '') {
            $list = $list->whereDate('created_at', '<=', $to);
        }
        if ($booking_id != '') {
            $list = $list->where('booking_id', 'ilike', '%' . $booking_id . '%');
        }

        $list = $list->orderBy('id', 'desc')->paginate(10);

        return view('vendor.reservation_orders.list', compact('page_heading', 'booking_id', 'list', 'name', 'customer', 'from', 'to', 'vendor'));
    }
    function details($id, REQUEST $request)
    {
        $page_heading = "Booking Details";
        $list = ReservationBooking::where('vendor_id', auth()->user()->id)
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

        return view('vendor.reservation_orders.detail', compact('list', 'page_heading', 'HOTEL_ACTIVITY_ID', 'PLAYGROUND_ACTIVITY_ID', 'show_cancel', 'show_accept', 'show_reject', 'show_pending_payment', 'reserved', 'completed'));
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
            $user_id = auth()->id();

            $booking = ReservationBooking::where([
                'id' => $request->id
            ])->where('vendor_id', $user_id)->first();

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
}
