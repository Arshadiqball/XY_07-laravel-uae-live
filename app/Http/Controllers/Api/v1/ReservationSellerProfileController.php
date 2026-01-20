<?php

namespace App\Http\Controllers\Api\v1;

use App\Models\VendorModel;
use App\Models\ActivityType;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\AccountType;
use App\Models\ReservationBooking;
use App\Models\ReservationSellerRating;
use Illuminate\Support\Facades\Validator;

class ReservationSellerProfileController extends Controller
{
    public function index(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'vendor_id' => 'required'
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors()->toArray();
            $message = "Validation Error";
            return sendResponseV1($status, $message, $errors, $o_data);
        }

        validateAccesToken($request->access_token);

        $vendor_id = $request->vendor_id;

        $seller = VendorModel::with('user_location')
            // ->where('user_type_id', AccountType::RESERVATIONS)
            ->where(['deleted' => 0, 'active' => 1, 'id' => $vendor_id])
            ->select('id', 'user_image', 'name', 'email', 'phone', 'dial_code', 'about_me', 'rating', 'rated_users', 'banner_image', 'wallet_amount')
            ->first();


        if (!is_null($seller)) {
            $seller->my_orders_count = ReservationBooking::where(['vendor_id' => $vendor_id])->count();
            $avg = ReservationSellerRating::where(['vendor_id' => $vendor_id, 'status' => '1'])->get();
            if ($avg && $avg->count() > 0) {
                $seller->my_reviews = $avg->avg('ratings') ?? "0";
            }

            $status = "1";
            $message = "";
            $o_data['seller'] = $seller;
            $errors =  array();
        } else {
            $status = "0";
            $message = "Seller not found";
            $o_data =  array();
            $errors =  array();
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    public function reviews(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required'
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors()->toArray();
            $message = "Validation Error";
            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $vendor_id = validateAccesToken($request->access_token);

        $reviews = ReservationSellerRating::with(['user' => function ($q) {
            $q->select('id', 'name', 'user_image');
        }])->where(['vendor_id' => $vendor_id, 'status' => '1'])->get();

        if (!is_null($reviews)) {
            $status = "1";
            $message = "";
            $o_data['reviews'] = $reviews;
            $o_data['avg'] = $reviews->avg('ratings') ?? "0";
            $o_data['total'] = $reviews->count();
            $errors =  array();
        } else {
            $status = "0";
            $message = "No reviews found";
            $o_data =  array();
            $errors =  array();
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }
}
