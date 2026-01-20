<?php

namespace App\Http\Controllers\Admin;

use Validator;
use App\Models\Coupons;
use App\Models\AmountType;
use App\Models\Categories;
use App\Models\FoodProduct;
use App\Models\ActivityType;
use App\Models\FoodCategory;
use App\Models\User;
use App\Models\ProductModel;
use Illuminate\Http\Request;
use App\Models\CouponCategory;
use App\Models\CouponProducts;
use App\Models\FoodCouponProduct;
use App\Models\FoodCouponCategory;
use App\Models\ReservationProduct;
use App\Models\CouponHotels;
use App\Http\Controllers\Controller;
use App\Models\CouponReservationProducts;

class CouponsController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        if (!get_user_permission('coupons', 'r')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Coupons";
        $datamain = Coupons::orderBy('coupon_id', 'DESC')
            ->leftjoin('amount_type', 'amount_type.id', '=', 'coupon.amount_type')
            ->get();
        return view('admin.coupons.list', compact('page_heading', 'datamain'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!get_user_permission('coupons', 'c')) {
            return redirect()->route('admin.restricted_page');
        }
        $category_ids = [];
        $page_heading = "Coupons";
        $mode = "create";
        $id = "";
        $prefix = "";
        $name = "";
        $dial_code = "";
        $image = "";
        $active = "1";
        $amounttype = AmountType::get();

        $parent_categories_list = $parent_categories = Categories::where(['deleted' => 0, 'active' => 1, 'parent_id' => 0])->get()->toArray();
        $parent_categories_list = Categories::where(['deleted' => 0, 'active' => 1])->where('parent_id', '!=', 0)->get()->toArray();

        $parent_categories = array_column($parent_categories, 'name', 'id');
        asort($parent_categories);
        $category_list = $parent_categories;

        $sub_categories = [];
        foreach ($parent_categories_list as $row) {
            $sub_categories[$row['parent_id']][$row['id']] = $row['name'];
        }
        $sub_category_list = $sub_categories;


        $food_categories = FoodCategory::select('id', 'name')->orderBy('sort_order', 'asc')->where(['deleted' => 0, 'active' => 1, 'parent_id' => 0])->get();
        foreach ($food_categories as $key => $val) {
            $food_categories[$key]->sub = FoodCategory::select('id', 'name')->orderBy('sort_order', 'asc')->where(['deleted' => 0, 'active' => 1, 'parent_id' => $val->id])->get();
        }

        $food_products = FoodProduct::select('id', 'product_name')->orderBy('product_name', 'asc')->where(['deleted' => 0, 'product_status' => 1])->get();
        $selected_food_category_ids = [];
        $selected_food_product_ids  = [];

        $products = ProductModel::select('id', 'product_name')->orderBy('product_name', 'asc')->where(['deleted' => 0, 'product_status' => 1])->get();
        $selected_product_ids  = [];

        $reservation_products = ReservationProduct::select('id', 'name', 'activity_type_id')->orderBy('name', 'asc')->where(['status' => 1])->get();

        $chalets = $reservation_products->where('activity_type_id', ActivityType::CHALET);
        $selected_chalet_ids  = [];

        $hotels = User::select('users.*')->join('user_account_types','user_account_types.user_id','=','users.id')->where(['user_account_types.activity_type_id'=>ActivityType::HOTEL])->get();//$reservation_products->where('activity_type_id', ActivityType::HOTEL);
        $selected_hotels_ids  = [];

        return view("admin.coupons.create", compact('chalets', 'selected_chalet_ids', 'selected_product_ids', 'products', 'selected_food_product_ids', 'selected_food_category_ids', 'food_products', 'food_categories', 'page_heading', 'mode', 'id', 'name', 'dial_code', 'active', 'prefix', 'amounttype', 'category_list', 'sub_category_list', 'category_ids','hotels','selected_hotels_ids'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $redirectUrl = '';

        $validator = Validator::make($request->all(), [
            'coupone_code'    => 'required',
            'coupone_amount'  => 'required',
            'amount_type'     => 'required',
            'expirydate'      => 'required',
            'startdate'       => 'required',
            'title'           => 'required',
            'description'     => 'required',
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $input = $request->all();
            $check_exist = Coupons::where(['coupon_code' => $request->coupone_code])->where('coupon_id', '!=', $request->id)->get()->toArray();
            if (empty($check_exist)) {
                $ins = [
                    'coupon_code'      => $request->coupone_code,
                    'coupon_amount'    =>  $request->coupone_amount,
                    'amount_type'      =>  $request->amount_type,
                    'coupon_title'     => $request->title,
                    'coupon_description' => $request->description,
                    'coupon_status'    => $request->active,
                    'start_date'       => $request->startdate,
                    'coupon_end_date'  => $request->expirydate,
                    'applied_to'       => $request->applies_to,
                    'minimum_amount'   => $request->minimum_amount,
                    'coupon_usage_percoupon'   => $request->coupon_usage_percoupon,
                    'coupon_usage_peruser'     => $request->coupon_usage_peruser,
                ];


                $categories = $request->category_ids;
                $products = $request->product_ids;


                if ($request->id != "") {
                    $ins['updated_at'] = gmdate('Y-m-d H:i:s');
                    Coupons::where('coupon_id', $request->id)->update($ins);
                    CouponCategory::insertcategory($request->id, $categories);
                    CouponProducts::insertproduct($request->id, $products);
                    $status = "1";
                    $message = "Coupon updated succesfully";
                } else {
                    $ins['created_at'] = gmdate('Y-m-d H:i:s');
                    Coupons::insert($ins);
                    $inid = Coupons::orderBy('coupon_id', 'desc')->get()->first();
                    CouponCategory::insertcategory($inid->coupon_id, $categories);
                    CouponProducts::insertproduct($inid->coupon_id, $products);
                    $status = "1";
                    $message = "Coupon added successfully";
                }

                if ($request->applies_to == 3 || $request->applies_to == 4) {
                    $coupon_id = $request->id != "" ? $request->id : $inid->coupon_id;
                    $this->handleFoodCoupons($coupon_id, $request);
                } elseif ($request->applies_to == 6) {
                    $coupon_id = $request->id != "" ? $request->id : $inid->coupon_id;
                    $this->handleChaletCoupons($coupon_id, $request);
                }
                elseif ($request->applies_to == 7) {
                    $coupon_id = $request->id != "" ? $request->id : $inid->coupon_id;
                    $this->handleHotelCoupons($coupon_id, $request);
                }
            } else {
                $status = "0";
                $message = "Coupon code should be unique";
                $errors['coupone_code'] = $request->coupone_code . " already added";
            }
        }
        echo json_encode(['status' => $status, 'message' => $message, 'errors' => $errors]);
    }

    private function handleFoodCoupons($coupon_id, $request)
    {
        if ($request->applies_to == 3) {
            // for food category
            $categories = $request->food_category_ids;
            FoodCouponCategory::where('coupon_id', $coupon_id)->delete();
            if (!empty($categories)) {
                foreach ($categories as $value) {
                    $couponcat = new FoodCouponCategory();
                    $couponcat->coupon_id   = $coupon_id;
                    $couponcat->category_id = $value;
                    $couponcat->save();
                }
            }
        } elseif ($request->applies_to == 4) {
            // for food products
            $products = $request->food_product_ids;
            FoodCouponProduct::where('coupon_id', $coupon_id)->delete();
            if (!empty($products)) {
                foreach ($products as $value) {
                    $couponcat = new FoodCouponProduct();
                    $couponcat->coupon_id   = $coupon_id;
                    $couponcat->product_id = $value;
                    $couponcat->save();
                }
            }
        }
    }

    private function handleChaletCoupons($coupon_id, $request)
    {
        $products = $request->chalet_ids;
        CouponReservationProducts::where('coupon_id', $coupon_id)->delete();
        if (!empty($products)) {
            foreach ($products as $value) {
                $couponcat = new CouponReservationProducts();
                $couponcat->coupon_id   = $coupon_id;
                $couponcat->reservation_product_id = $value;
                $couponcat->save();
            }
        }
    }

    private function handleHotelCoupons($coupon_id, $request)
    {
        $products = $request->hotel_ids;
        CouponHotels::where('coupon_id', $coupon_id)->delete();
        if (!empty($products)) {
            foreach ($products as $value) {
                $couponcat = new CouponHotels();
                $couponcat->coupon_id   = $coupon_id;
                $couponcat->hotel_id = $value;
                $couponcat->save();
            }
        }
    }
    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        if (!get_user_permission('coupons', 'u')) {
            return redirect()->route('admin.restricted_page');
        }
        $category_ids = [];
        $amounttype = AmountType::get();
        $datamain = Coupons::where('coupon_id', $id)->first();
        if ($datamain) {
            $page_heading = "Coupon";
            $mode = "edit";
            $prefix = "";
            $name = "";
            $dial_code = "";
            $image = "";
            $active = "1";

            $parent_categories_list = $parent_categories = Categories::where(['deleted' => 0, 'active' => 1, 'parent_id' => 0])->get()->toArray();
            $parent_categories_list = Categories::where(['deleted' => 0, 'active' => 1])->where('parent_id', '!=', 0)->get()->toArray();

            $parent_categories = array_column($parent_categories, 'name', 'id');
            asort($parent_categories);
            $category_list = $parent_categories;


            $sub_categories = [];
            foreach ($parent_categories_list as $row) {
                $sub_categories[$row['parent_id']][$row['id']] = $row['name'];
            }
            $sub_category_list = $sub_categories;

            $product_categories = CouponCategory::where('coupon_id', $id)->get()->toArray();
            $category_ids       = array_column($product_categories, 'category_id');


            $id = "";

            $food_categories = FoodCategory::select('id', 'name')->orderBy('sort_order', 'asc')->where(['deleted' => 0, 'active' => 1, 'parent_id' => 0])->get();
            foreach ($food_categories as $key => $val) {
                $food_categories[$key]->sub = FoodCategory::select('id', 'name')->orderBy('sort_order', 'asc')->where(['deleted' => 0, 'active' => 1, 'parent_id' => $val->id])->get();
            }

            $food_products = FoodProduct::select('id', 'product_name')->orderBy('product_name', 'asc')->where(['deleted' => 0, 'product_status' => 1])->get();
            $products = ProductModel::select('id', 'product_name')->orderBy('product_name', 'asc')->where(['deleted' => 0, 'product_status' => 1])->get();
            $reservation_products = ReservationProduct::select('id', 'name', 'activity_type_id')->orderBy('name', 'asc')->where(['status' => 1])->get();
            $chalets = $reservation_products->where('activity_type_id', ActivityType::CHALET);

            $selected_food_category_ids = [];
            $selected_food_product_ids = [];
            $selected_product_ids  = [];
            $selected_chalet_ids  = [];
            $selected_hotels_ids  = [];


            if ($datamain->applied_to == 3) {
                $selected_food_category_ids = FoodCouponCategory::where('coupon_id', $datamain->coupon_id)->pluck('category_id')->toArray();
            } elseif ($datamain->applied_to == 4) {
                $selected_food_product_ids = FoodCouponProduct::where('coupon_id', $datamain->coupon_id)->pluck('product_id')->toArray();
            } elseif ($datamain->applied_to == 2) {
                $selected_product_ids = CouponProducts::where('coupon_id', $datamain->coupon_id)->pluck('product_id')->toArray();
            } elseif ($datamain->applied_to == 6) {
                $selected_chalet_ids = CouponReservationProducts::where('coupon_id', $datamain->coupon_id)->pluck('reservation_product_id')->toArray();
            }elseif ($datamain->applied_to == 7) {
                $selected_hotels_ids = CouponHotels::where('coupon_id', $datamain->coupon_id)->pluck('hotel_id')->toArray();
            }


            $hotels = User::select('users.*')->join('user_account_types','user_account_types.user_id','=','users.id')->where(['user_account_types.activity_type_id'=>ActivityType::HOTEL])->get();//$reservation_products->where('activity_type_id', ActivityType::HOTEL);
            return view("admin.coupons.create", compact('hotels','chalets', 'selected_chalet_ids', 'selected_product_ids', 'products', 'food_products', 'food_categories', 'selected_food_product_ids', 'selected_food_category_ids', 'page_heading', 'datamain', 'id', 'amounttype', 'category_list', 'sub_category_list', 'category_ids','selected_hotels_ids'));
        } else {
            abort(404);
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $datamain = Coupons::where('coupon_id', $id)->first();
        if ($datamain) {
            Coupons::where('coupon_id', $id)->delete();
            $status = "1";
            $message = "Coupon removed successfully";
        } else {
            $message = "Sorry!.. You cant do this?";
        }

        echo json_encode(['status' => $status, 'message' => $message, 'o_data' => $o_data]);
    }
}
