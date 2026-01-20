<?php

namespace App\Http\Controllers\Api\v1;

use App\Models\FoodProduct;
use App\Models\VendorModel;
use App\Models\FoodCategory;
use Illuminate\Http\Request;
use App\Models\FoodProductLike;
use App\Models\StoreLikes;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;

class FoodController extends Controller
{
    private function getUserId($access_token){
        $user_id = 0;
        $user = User::where(['user_access_token' => $access_token])->where('user_access_token','!=','')->get();
        if($user->count()>0){
            $user_id = $user->first()->id;
        }
        return $user_id;
    }
    public function get_stores(Request $request)
    {
        $stores = VendorModel::with('user_location')
            ->where(['deleted' => 0, 'active' => 1])
            ->select('id', 'user_image', 'name', 'email', 'phone', 'dial_code', 'about_me', 'rating', 'rated_users', 'banner_image')
            ->get();

        return response()->json(
            [
                'status' => "1",
                'message' => "",
                'oData' => (object) convert_all_elements_to_string($stores),
                'errors' => (object) array()
            ],
            200
        );
    }

    public function get_store_details(Request $request)
    {
        $store_id = $request->store_id ?? 0;
        $user_id = $this->getUserId($request->access_token);
        $store = VendorModel::with('user_location')
            ->where(['deleted' => 0,  'id' => $store_id])
            ->select('id', 'user_image', 'name', 'email', 'phone', 'dial_code', 'about_me', 'rating', 'rated_users', 'banner_image','active','hide_profile')
            ->first();

        // $ratings = OrderModel::where(['store_id' => $store_id])->whereIn('status', [config('global.order_status_delivered')])->select('store_rating')->pluck('store_rating')->toArray();
        // $store->rating = count($ratings) > 0 ? round(array_sum($ratings) / count($ratings), 1) : 0;
        // $store->rated_users = count($ratings);

        if (is_null($store)) {
            return response()->json(
                [
                    'status' => "0",
                    'message' => "Store not found",
                    'oData' => (object) array(),
                    'errors' => (object) array()
                ],
                404
            );
        }

        $oData['store_details'] = $store;
         $is_liked= "0";
        if($user_id){
            $is_liked = StoreLikes::where(['store_id' => $oData['store_details']['id'], 'user_id' => $user_id])->get()->count();
           // $is_liked = StoreLikes::where(['store_id' => $oData['store_details']->id, 'user_id' => $user_id])->get()->count();
        }
        $oData['store_details']['is_liked'] = (string)$is_liked;
        $oData['categories'] = $this->get_food_categories_new($request)->getData()->oData;


        return response()->json(
            [
                'status' => "1",
                'message' => "",
                'oData' => (object) convert_all_elements_to_string($oData),
                'errors' => (object) array()
            ],
            200
        );
    }

    public function get_food_categories_new(Request $request)
    {
        $categories = FoodCategory::where(['deleted' => 0, 'active' => 1, 'parent_id' => 0])
            ->select('id', 'name', 'image', 'banner_image','name_ar')
            ->get();

        $parentIds =  $categories->pluck('id');

        $productCounts = DB::table('food_categories AS parent')
            ->leftJoin('food_categories AS subcategory', 'subcategory.parent_id', '=', 'parent.id')
            ->join('food_category_products', 'food_category_products.food_category_id', '=', 'subcategory.id')
            ->select('parent.id', 'parent.name', 'parent.name_ar', DB::raw('COUNT(DISTINCT food_category_products.food_product_id) AS product_count'))
            ->whereIn('parent.id', $parentIds)
            ->whereIn('food_category_products.food_product_id', function ($query) use ($request) {
                $query->select('id')
                    ->from('food_products')
                    ->where('product_status', 1)
                    ->where('deleted', 0)
                    ->where('store_id', $request->store_id);
            })
            ->groupBy('parent.id', 'parent.name')
            ->get();

        $productCountsForSingleCategory = DB::table('food_categories AS parent')
            ->join('food_category_products', 'food_category_products.food_category_id', '=', 'parent.id')
            ->select('parent.id', 'parent.name','parent.name_ar', DB::raw('COUNT(DISTINCT food_category_products.food_product_id) AS product_count'))
            ->whereIn('parent.id', $parentIds)
            ->whereIn('food_category_products.food_product_id', function ($query) use ($request) {
                $query->select('id')
                    ->from('food_products')
                    ->where('product_status', 1)
                    ->where('deleted', 0)
                    ->where('store_id', $request->store_id);
            })
            ->groupBy('parent.id', 'parent.name')
            ->get();

        $categories = $categories->map(function ($item) use ($productCounts) {
            $item->image = $item->getImageAttribute($item->image);
            $item->banner_image = $item->getBannerImageAttribute($item->banner_image);
            $item->product_count = $productCounts->where('id', $item->id)->first()->product_count ?? 0;
            return $item;
        });

        foreach ($categories as $key => $value) {
            if ($value->product_count == 0) {
                $cat = $productCountsForSingleCategory->where('id', $value->id)->first();

                if (!is_null($cat)) {
                    $categories[$key]->product_count = $cat->product_count;
                } else {
                    unset($categories[$key]);
                }
            }
        }

        $categories = convert_all_elements_to_string($categories->toArray());
        

        $categories = array_values($categories);
        
        $categories_list=[];
                $categories_list[] = [
                    "id" => "",
                    "name"=> __("messages.all"),
                    "image"=> "",
                    "banner_image"=> "",
                    
                    "product_count"=> array_sum(array_column($categories, 'product_count'))
                ];
                
                $categories  = array_merge($categories_list,$categories);

        return response()->json(
            [
                'status' => "1",
                'message' => "",
                'oData' => $categories,
                'errors' => (object) array()
            ],
            200
        );
    }

    public function get_food_categories(Request $request)
    {
        $categories = FoodCategory::where(['deleted' => 0, 'active' => 1,/* 'parent_id' => 0*/])
            ->with('product_category')
            ->select('id', 'name', 'image', 'banner_image','name_ar')
            ->get();

        $categories = $categories->map(function ($item) {
            $item->image = $item->getImageAttribute($item->image);
            $item->banner_image = $item->getBannerImageAttribute($item->banner_image);
            $item->product_count = $item->product_category->count();
            unset($item->product_category);
            return $item;
        });

        foreach ($categories as $key => $value) {
            if ($value->product_count == 0) {
                unset($categories[$key]);
            }
        }

        $categories = convert_all_elements_to_string($categories->toArray());

        $categories = array_values($categories);

        return response()->json(
            [
                'status' => "1",
                'message' => "",
                'oData' => $categories,
                'errors' => (object) array()
            ],
            200
        );
    }

    public function get_menus_by_category(Request $request)
    {
        $store_id = $request->store_id ?? 0;
        $category_id = $request->category_id ?? 0;
        $limit = $request->limit??10;
        $page=$request->page??1;
        $offset = ($page - 1) * $limit;

        // $child_category_ids = FoodCategory::where(['deleted' => 0, 'active' => 1, 'parent_id' => $category_id])
        //     ->select('id')
        //     ->get()
        //     ->pluck('id')
        //     ->toArray();

        $menus = FoodProduct::with(['foodProductCombo.combo_items','foodProductCombo.foodHeading','foodProductCombo.combo_items.foodItem'])->where(['deleted' => 0, 'product_status' => 1, 'store_id' => $store_id])
            ->whereHas('food_category_products', function ($query) use ($category_id) {
                if($category_id){
                    $query->whereHas('category', function ($query) use ($category_id) {
                        $query->where(['deleted' => 0, 'active' => 1, 'parent_id' => $category_id]);
                    });
                }
            })
            ->select('id', 'store_id', 'product_name', 'regular_price', 'sale_price', 'is_veg', 'promotion', 'product_images', 'pieces','description')
            ->limit($limit)->skip($offset)->get();
        if ($menus->count() == 0) { 
            $menus = FoodProduct::with(['foodProductCombo.combo_items','foodProductCombo.foodHeading','foodProductCombo.combo_items.foodItem'])->where(['deleted' => 0, 'product_status' => 1, 'store_id' => $store_id])
                ->whereHas('food_category_products', function ($query) use ($category_id) {
                    if($category_id){
                        $query->where('food_category_id', $category_id);
                    }
                })
                ->select('id', 'store_id', 'product_name', 'regular_price', 'sale_price', 'is_veg', 'promotion', 'product_images', 'pieces','description')
                ->limit($limit)->skip($offset)->get();
        }

        $user_id = getUserId($request->access_token);

        $menus = $menus->map(function ($item) use ($user_id) {
            $item->product_images = $item->getFullImagePaths();
            $item->default_image = $item->product_images[0] ?? asset('/placeholder.jpg');
            $item->isLiked = $item->isLiked($user_id);
            
            return $item;
        });

        $oData['menus'] = $menus;
        $oData['currency_code'] = config('global.default_currency_code');

        return response()->json(
            [
                'status' => ($menus->count() ?? 0) > 0 ? "1" : "0",
                'message' => "",
                'oData' => (object) convert_all_elements_to_string($oData),
                'errors' => (object) array()
            ],
            200
        );
    }
    public function product_like_dislike(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'product_id' => 'required|numeric',
            'like' => 'required|in:0,1'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = validateAccesToken($request->access_token);
            $product_id = $request->product_id;

            if ($request->like === '0') {
                FoodProductLike::where(['product_id' => $product_id, 'user_id' => $user_id])->delete();
                $status = "1";
                $message = "disliked";
            } else {
                $like = new FoodProductLike();
                $like = FoodProductLike::firstOrCreate(['product_id' => $product_id, 'user_id' => $user_id]);

                if ($like->id > 0) {
                    $status = "1";
                    $message = "liked";
                } else {
                    $message = "faild to like";
                }
            }
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    function fav_list(Request $request) {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
        ]);

        if ($validator->fails()) {
            $message = "Validation error occured";
            $errors = $validator->messages();
            return response()->json([
                'status' => "0",
                'message' => $message,
                'errors' => (object) $errors,
            ], 200);
        }

        $user_id = validateAccesToken($request->access_token);
        $limit = isset($request->limit) ? $request->limit : 10;
        $offset = isset($request->page) ? ($request->page - 1) * $request->limit : 0;

        

        $list = FoodProductLike::with(['product'])->where(['user_id'=>$user_id])->skip($offset)->take($limit)->get();
        if($list->count() > 0){
            $list = $list->toArray();
            foreach($list as $key=>$value){
                $list[$key]['is_liked'] = "1";
            }
            $o_data['list'] = convert_all_elements_to_string($list);
        }else{
            $status = "1";
        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object)$o_data], 200);
    }

    public function get_product_details(Request $request)
    {
        $product_id = $request->product_id ?? 0;

        $product = FoodProduct::with(['foodProductCombo.combo_items','foodProductCombo.foodHeading','foodProductCombo.combo_items.foodItem'])->where(['deleted' => 0, 'product_status' => 1, 'id' => $product_id])
            ->select('id', 'store_id', 'product_name', 'regular_price', 'sale_price', 'is_veg', 'promotion', 'product_images', 'pieces','description')
            ->first();

        $user_id = getUserId($request->access_token);

        if (!is_null($product)) {
            $product->product_images = $product->getFullImagePaths();
            $product->default_image = $product->product_images[0] ?? asset('/placeholder.jpg');
            $product->isLiked = $product->isLiked($user_id);
        }

        $oData['product_details'] = $product;
        $oData['currency_code'] = config('global.default_currency_code');
        $store = VendorModel::with('user_location')
            ->where(['deleted' => 0,  'id' => $product->store_id])
            ->select('id', 'user_image', 'name', 'email', 'phone', 'dial_code', 'about_me', 'rating', 'rated_users', 'banner_image','active','hide_profile')
            ->first();
        $oData['store_details'] = $store;

        return response()->json(
            [
                'status' => is_null($product) ? "0" : "1",
                'message' => is_null($product) ? "Product not found" : "",
                'oData' => (object) convert_all_elements_to_string($oData),
                'errors' => (object) array()
            ],
            200
        );
    }
}
