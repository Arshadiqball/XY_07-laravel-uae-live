<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\ContactQuery;
use App\Models\User;
use App\Models\UserAdress;
use App\Models\UserFollow;
use App\Models\BlockUser;
use App\Models\WalletPaymentReport;
use App\Models\ProfileBio;
use App\Models\UserReport;
use App\Models\UserLocations;
use App\Models\PublicBusinessInfos;
use App\Models\UserFavorite;
use App\Models\ContactUsSetting;
use App\Models\UserProfileViewInsight;
use App\Models\PostLikes;
use App\Models\PostComment;
use App\Models\SettingsModel;
use App\Models\Post;
use App\Models\OrderModel;
use App\Models\ServiceRequest;
use App\Models\ProductModel;
use App\Models\FoodProduct;
use App\Models\WholeSaleProducts;
use App\Models\GymSubscriptionPackages;
use App\Models\ReservationProduct;
use App\Models\GymSubscription;
use App\Models\ReservationBooking;
use App\Models\ActivityType;
use App\Models\WholeSaleRequests;
use App\Models\UserDeligateServices;
use App\Models\UserTableBookings;
use App\Models\StoreTableSlotes;
use App\Models\DriverWithDrawRequests;
use App\Models\ProfileImageChangeRequest;
use App\Models\BankdataModel;
use App\Models\BroadCastHours;
use App\Models\CountryModel;
use App\Models\RestaurantTables;
use DB;
use Hash;
use Illuminate\Http\Request;
use Kreait\Firebase\Contract\Database;
use PDO;
use Validator;
use Aws\Rekognition\RekognitionClient;

class UsersController extends Controller
{
    //
    public function __construct(Database $database)
    {
        $this->database = $database;
    }
    public function get_loged_users(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $access_tokens = $request->access_token_list;
        $user_list = User::whereIn('user_access_token', $access_tokens)->get();
        if ($user_list->count() > 0) {
            $status = "1";
            $message = "success";
            $o_data = convert_all_elements_to_string($user_list->toArray());
        } else {
            $message = "not a valid token list";
        }
        return response()->json(['status' => $status, 'error' => $errors, 'message' => $message, 'oData' => $o_data], 200);
    }
    private function validateAccesToken($access_token)
    {

        $user = User::where(['user_access_token' => $access_token])->get();

        if ($user->count() == 0) {
            http_response_code(401);
            echo json_encode([
                'status' => "0",
                'message' => __("messages.session_expired"),
                'oData' => [],
                'errors' => (object) [],
            ]);
            exit;

        } else {
            $user = $user->first();
            if ($user != null) {//$user->active == 1
                return $user->id;
            } else {
                http_response_code(401);
                echo json_encode([
                    'status' => "0",
                    'message' => __("messages.session_expired"),
                    'oData' => [],
                    'errors' => (object) [],
                ]);
                exit;
                return response()->json([
                    'status' => "0",
                    'message' => __("messages.session_expired"),
                    'oData' => [],
                    'errors' => (object) [],
                ], 401);
                exit;
            }
        }
    }
    public function accept_follow_request(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'follow_request_id' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $follow_request_id = $request->follow_request_id;
            $check_exist = UserFollow::where(['id' => $follow_request_id,'follow_user_id'=>$user_id])->get();
            if ($check_exist->count() > 0) {
                UserFollow::where(['id' => $follow_request_id])->update(['request_accept_status'=>1]);
                $status = "1";
                $message = "Request accepted";
            } else {
                $message = "No request found";
            }
        }
        return response()->json(['status' => $status, 'error' => $errors, 'message' => $message, 'oData' => $o_data], 200);
    }
    public function follow_unfollow_user(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'follow_user_id' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $follow_user_id = $request->follow_user_id;
            $check_follow_user_profile = User::find($follow_user_id);
            $check_exist = UserFollow::where(['follow_user_id' => $follow_user_id, 'user_id' => $user_id])->get();
            if ($check_exist->count() > 0) {
                $request_accept_status = 1;
                if( $check_follow_user_profile->is_private_profile == 1){
                    $request_accept_status = 0;
                }
                UserFollow::where(['follow_user_id' => $follow_user_id, 'user_id' => $user_id])->delete();
                $status = "1";
                $message = ($request_accept_status==0)?"Request Removed":"Un followed";
                if (config('global.server_mode') == 'local') {
                    \Artisan::call('remove_nottification:follow ' . $user_id.' '.$follow_user_id);
                } else {
                    exec("php " . base_path() . "/artisan remove_nottification:follow " . $user_id.' '.$follow_user_id . " > /dev/null 2>&1 & ");
                }
            } else {
                $request_accept_status = 1;
                if( $check_follow_user_profile->is_private_profile == 1){
                    $request_accept_status = 0;
                }
                $follow = new UserFollow();
                $follow->follow_user_id = $follow_user_id;
                $follow->user_id = $user_id;
                $follow->request_accept_status = $request_accept_status;
                $follow->created_at = gmdate('Y-m-d H:i:s');
                $follow->save();
                if ($follow->id > 0) {
                    $status = "1";
                    $message = ($request_accept_status==0)?"Request Sent":"Followed";
                    if (config('global.server_mode') == 'local') {
                        \Artisan::call('send_nottification:follow ' . $follow->id);
                    } else {
                        exec("php " . base_path() . "/artisan send_nottification:follow " . $follow->id . " > /dev/null 2>&1 & ");
                    }
                } else {
                    $message = "faild to follow";
                }
            }
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function search_user(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            //'search_key' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $search_text = $request->search_key;
            $page = (int) $request->page ?? 1;
            $limit = 20;
            $offset = ($page - 1) * $limit;
            $user_id = $this->validateAccesToken($request->access_token);

            $search_result = User::where(['active' => 1, 'deleted' => 0])->whereRaw("(email_verified=1 OR phone_verified=1)")->where('user_image', '!=', null)->where('id', '!=', $user_id);
            if($search_text != ''){
                $search_result->where(function ($query) use ($search_text) {
                    $query->where('users.name', 'ILIKE', '%'.$search_text . '%');
                    $query->orWhere('users.user_name', 'ILIKE', '%'.$search_text . '%');
                });
            }
            $search_result=$search_result->whereNotIn('id',BlockUser::where(['blocked_user_id'=>$user_id])->select('user_id'));
            $search_result = $search_result->orderBy('name', 'asc')->orderBy('id', 'desc');
            $search_result = $search_result->skip($offset)->take($limit)->get();
            if ($search_result->count() > 0) {
                $status = "1";
                $message = "Data fetched Successfully";
                $o_data = $search_result->toArray();
                $o_data = convert_all_elements_to_string($o_data);
            } else {
                $message = "no data to show";
            }
        }

        return response()->json(['status' => $status, 'error' => $errors, 'message' => $message, 'oData' => $o_data], 200);
    }

    public function my_profile(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            
            

            $data = User::where(['users.id' => $user_id])->with('location_data')->select(['id','name','email','dial_code','phone','user_image','user_device_token','firebase_user_key','dob','about_me','user_type_id','res_dial_code','banner_image','gender','hide_profile','rating','rated_users','wallet_amount','commercial_license','commercial_reg_no','associated_license','is_notifiable','my_refereal_code','activity_type_id','is_table_booking_available','verified','driver_verified','country_id','city_id','invite_amount_received'])->get();
            if ($data->count() > 0) {
                $user = $data->first();
                // $active_accounts = $user->active_accounts;
                // $active_account_ids = array_column($active_accounts->toArray(),'account_type_id');
                $o_data['data'] = convert_all_elements_to_string($user->toArray());
                
                if($o_data['data']['location_data'] == ''){
                    $o_data['data']['location_data'] = (object)[];
                }
                $contact = ContactUsSetting::first();
                $social_contacts = [
                    'twitter'   => $contact->twitter ?? '',
                    'instagram' => $contact->instagram ?? '',
                    'facebook'  => $contact->facebook ?? '',
                    'youtube'   => $contact->youtube ?? '',
                    'tik_tok'   => $contact->tik_tok ?? '',
                ];
                $o_data['social_contacts'] = convert_all_elements_to_string($social_contacts);

                
                $status = "1";
                $message = "data fetched Successfully";
            } else {
                $message = "no data to show";
            }
        }

        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function view_profile(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'user_id' => 'required',
        ]);

        if ($validator->fails()) {
            $o_data = null;
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $profile_id = $request->user_id;

            $data = User::withCount(['posts', 'follower', 'followed'])->where(['users.id' => $profile_id])

                ->selectRaw(DB::raw(
                    "
          CASE
            WHEN
                users.is_private_profile = 0 and
                (select count(id) from user_follows where user_id='" . $user_id . "' and follow_user_id='" . $profile_id . "') >= 1
            THEN '1'
            WHEN
              (select count(id) from user_follows where user_id='" . $user_id . "' and follow_user_id='" . $profile_id . "') >= 1 and
              (select count(id) from user_follows where user_id='" . $profile_id . "' and follow_user_id='" . $user_id . "') >= 1
            THEN '1'
            WHEN
              (select count(id) from user_follows where user_id='" . $user_id . "' and follow_user_id='" . $profile_id . "') = 0 and
              (select count(id) from user_follows where user_id='" . $profile_id . "' and follow_user_id='" . $user_id . "') >= 1
            THEN '3'
            WHEN
              (select count(id) from user_follows where user_id='" . $user_id . "' and follow_user_id='" . $profile_id . "') >= 1 and
              (select count(id) from user_follows where user_id='" . $profile_id . "' and follow_user_id='" . $user_id . "') = 0
            THEN '2'
            WHEN
              (select count(id) from user_follows where user_id='" . $user_id . "' and follow_user_id='" . $profile_id . "') = 0 and
              (select count(id) from user_follows where user_id='" . $profile_id . "' and follow_user_id='" . $user_id . "') = 0
            THEN '0'
          END as is_followed


          "
                ))
                ->selectRaw(DB::raw("(select id from user_follows where user_id='".$user_id."' and follow_user_id='".$profile_id."') as follow_request_id"))
                ->selectRaw(DB::raw("(select count(id) from block_users where user_id='".$user_id."' and blocked_user_id='".$profile_id."') as is_blocked_by_me"))
                ->selectRaw(DB::raw("(select count(id) from hide_stories where user_id='".$user_id."' and hidden_user_id='".$profile_id."') as is_story_hidden_by_me"))
                ->selectRaw(DB::raw("(select count(id) from mute_stories where user_id='".$user_id."' and mute_user_id='".$profile_id."') as is_story_muted"))
                ->selectRaw(DB::raw("(select count(id) from user_favorites where user_id='".$user_id."' and fav_user_id='".$profile_id."') as is_fav"))

                ->get();
            if ($data->count() > 0) {
                $o_data = $data->first();
                $o_data->posts_count = (string) thousandsCurrencyFormat($o_data->posts_count);
                $o_data->follower_count = (string) thousandsCurrencyFormat($o_data->follower_count);
                $o_data->followed_count = (string) thousandsCurrencyFormat($o_data->followed_count);
                $o_data = convert_all_elements_to_string($o_data);

                //mark insight
                $insight = new UserProfileViewInsight();
                $insight->viewed_user_id = $user_id;
                $insight->viewed_profile_user_id = $profile_id;
                $insight->created_at = gmdate('Y-m-d H:i:s');
                $insight->updated_at = gmdate('Y-m-d H:i:s');
                $insight->save();
                $status = "1";
                $message = "data fetched Successfully";
            } else {
                $o_data = null;
                $message = "User not found";
            }
        }

        return response()->json(['status' => $status, 'error' => $errors, 'message' => $message, 'oData' => $o_data], 200);
    }
    public function add_address(Request $request)
    {

        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'full_name' => 'required',
            'dial_code' => 'required',
            'phone' => 'required',
            'address' => 'required',
            'flat_no' => 'required',
            'building_name' => 'required',
            //'postcode' => 'required',
            'longitude'=> 'required',
            'latitude' => 'required',
            //'land_mark' => 'required',
            'access_token' => 'required',
            'is_default' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);

            if ($request->is_default == 1) {
                $removedefault = UserAdress::where('user_id', $user_id)->update(['is_default' => 0]);
            }
            if($request->address_id > 0){
                $address = UserAdress::find($request->address_id);
            }else{
                $address = new UserAdress();
                $address->user_id = $user_id;
            }

            $is_default =  $request->is_default;
            if ($request->is_default == 0) {
                $check = UserAdress::where(['user_id'=>$user_id])->get()->count();
                if($check == 0){
                    $is_default =  1;
                }
            }


            $address->full_name = $request->full_name;
            $address->dial_code = $request->dial_code;
            $address->phone = $request->phone;
            $address->flat_no = $request->flat_no;
            $address->building_name = $request->building_name;
            $address->address = $request->address;
            $address->country_id = $request->country_id??0;
            $address->latitude = $request->latitude;
            $address->longitude = $request->longitude;
            $address->address_type = '';
            $address->postcode = $request->postcode;
            $address->is_default =$is_default;
            $address->land_mark  = $request->land_mark;
            $address->status = 1;
            $address->save();
            $status = "1";
            $message = __("messages.address_added_successfully");
            $o_data['list'] = UserAdress::get_address_list($user_id)->toArray();
            $o_data =convert_all_elements_to_string($o_data);
        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);

    }
    public function edit_address(Request $request)
    {

        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'address_id' => 'required',
            'full_name' => 'required',
            'dial_code' => 'required',
            'phone' => 'required',
            'address' => 'required',
            'flat_no' => 'required',
            'building_name' => 'required',
            //'postcode' => 'required',
            'longitude'=> 'required',
            'latitude' => 'required',
            //'land_mark' => 'required',
            'access_token' => 'required',
            'is_default' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $address = UserAdress::find($request->address_id);
            if (!$address) {
                $status = "0";
                $message = "No data found";
            } else {
                if ($request->is_default == 1) {
                    $removedefault = UserAdress::where('user_id', $user_id)->update(['is_default' => 0]);
                }
                $address->user_id = $user_id;
                $address->full_name = $request->full_name;
                $address->dial_code = $request->dial_code;
                $address->phone = $request->phone;
                $address->flat_no = $request->flat_no;
                $address->building_name = $request->building_name;
                $address->address = $request->address;
                $address->country_id = $request->country_id??0;
                $address->latitude = $request->latitude;
                $address->longitude = $request->longitude;
                $address->address_type = '';
                $address->postcode = $request->postcode;
                $address->is_default = $request->is_default;
                $address->land_mark = $request->land_mark;
                $address->status = 1;
                $address->save();
                $status = "1";
                $message = __("messages.address_updated_successfully");
                $o_data['list'] = UserAdress::get_address_list($user_id)->toArray();
                $o_data =convert_all_elements_to_string($o_data);
            }

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);

    }
    public function setdefault(Request $request)
    {

        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'address_id' => 'required',
            'access_token' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $address = UserAdress::find($request->address_id);
            if (!$address) {
                $status = "0";
                $message = "No data found";
            } else {
                $removedefault = UserAdress::where('user_id', $user_id)->update(['is_default' => 0]);
                $address->is_default = 1;
                $address->save();
                $status = "1";
                $message = "Address set as default";
                $o_data['list'] = UserAdress::get_address_list($user_id)->toArray();
                $o_data =convert_all_elements_to_string($o_data);
            }

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);

    }
    public function delete_address(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'address_id' => 'required',
            'access_token' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $address = UserAdress::find($request->address_id);
            if (!$address) {
                $status = "0";
                $message = "No data found";
            } else {
                $address->status = 0;
                $address->save();
                $status = "1";
                $message = "Address deleted successfully";
                $o_data['list'] = UserAdress::get_address_list($user_id)->toArray();
                $o_data =convert_all_elements_to_string($o_data);
            }
        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);

    }
    public function set_default_address(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'address_id' => 'required',
            'access_token' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $address = UserAdress::find($request->address_id);
            if (!$address) {
                $status = "0";
                $message = "No data found";
            } else {
                UserAdress::where(['user_id'=>$user_id])->update(['is_default'=>0]);
                $address->is_default = 1;
                $address->save();
                $status = "1";
                $message = "Address changed to default address";
                $o_data['list'] = UserAdress::get_address_list($user_id)->toArray();
                $o_data =convert_all_elements_to_string($o_data);
            }
        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);

    }
    public function list_address(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $status = "1";
            $message = "Address fetched successfully";
            $o_data['list'] = UserAdress::get_address_list($user_id);
            $o_data = convert_all_elements_to_string($o_data);
        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' =>(object) $o_data]);

    }
    public function update_user_profile(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'name' => 'required',
            'user_name' => 'required|min:4|max:10|unique:users,user_name,' . $user_id,
            'gender' => 'required|in:1,2,3',
            'about_me' => 'required',
            'website' => 'max:2500',
            'user_image' => 'mimes:jpeg,png,jpg',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            if(!preg_match("/^[a-zA-Z0-9._]+$/", $request->user_name)){
                return response()->json([
                    'status' =>"0",
                    'error' => (object) array(),
                    'message' => 'Username should contain only letters, numbers, dot(.) and underscore',
                ], 200);
            }

            $user = User::find($user_id);

            if ($file = $request->file("user_image")) {
                $dir = config('global.upload_path') . "/" . config('global.user_image_upload_dir');
                $file_name = time() . uniqid() . "." . $file->getClientOriginalExtension();
                $file->storeAs(config('global.user_image_upload_dir'), $file_name, config('global.upload_bucket'));
                $user->user_image = $file_name;
            }

            $user->user_name = $request->user_name;
            $user->website = $request->website;
            $user->about_me = $request->about_me;
            $user->gender = $request->gender;
            $user->is_private_profile = $request->is_private_profile ?? 0;
            $user->name = $request->name;
            $user->public_business_info = isset($request->public_business_info) ? $request->public_business_info : 0;
            if(!$user->public_business_info){
                $user->public_business_info = 0;
            }
            $user->facebook_url = isset($request->facebook_url) ? $request->facebook_url : '';
            $user->instagram_url = isset($request->instagram_url) ? $request->instagram_url : '';
            $user->linkedin_url = isset($request->linkedin_url) ? $request->linkedin_url : '';
            $user->twitter_url = isset($request->twitter_url) ? $request->twitter_url : '';
            $user->tiktok_url = isset($request->tiktok_url) ? $request->tiktok_url : '';
            $user->save();

            $data = User::where(['users.id' => $user_id])->get();
            $o_data = $data->first();
            $o_data = convert_all_elements_to_string($o_data);
            $status = "1";
            $message = "Profile updated Successfully";

            //enable exec on server
            if (config('global.server_mode') == 'local') {
                \Artisan::call('update:firebase_node ' . $user_id);
            } else {
                exec("php " . base_path() . "/artisan update:firebase_node " . $user_id . " > /dev/null 2>&1 & ");
            }

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => $errors, 'oData' => $o_data]);
    }
    public function update_profile(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'name' => 'required',
            'dial_code'=>'required',
            'phone'=>'required',
            'user_image' => 'mimes:jpeg,png,jpg',
            'banner_image' => 'mimes:jpeg,png,jpg',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $check_phone = User::where(['dial_code'=>$request->dial_code,'phone'=>$request->phone])->where('id','!=',$user_id)->get()->count();
            if($check_phone > 0){
                $message  = "Phone number already registred with another account";
            }else{
                $user = User::find($user_id);

                if ($file = $request->file("user_image")) {
                    $dir = config('global.upload_path') . "/" . config('global.user_image_upload_dir');
                    $file_name = time() . uniqid() . "." . $file->getClientOriginalExtension();
                    $file->storeAs(config('global.user_image_upload_dir'), $file_name, config('global.upload_bucket'));
                    if($user->user_type_id == DRIVER_USER_TYPE_ID){
                        $re=$this->DetectHuman(get_uploaded_image_url($file_name,'user_image_upload_dir'));
                        if(!$re){
                            $status="5";
                            $message = "Image does not contains human face";
                            return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
                        }
                    }
                    $user->user_image = $file_name;
                }
                if ($file = $request->file("banner_image")) {
                    $dir = config('global.upload_path') . "/" . config('global.user_image_upload_dir');
                    $file_name = time() . uniqid() . "." . $file->getClientOriginalExtension();
                    $file->storeAs(config('global.user_image_upload_dir'), $file_name, config('global.upload_bucket'));
                    $user->banner_image = $file_name;
                }

                $user->dial_code = $request->dial_code;
                $user->phone = $request->phone;
                $user->name = $request->name;
                $user->whatsap_number = $request->whatsap_number;
                $user->facebook_url = $request->facebook_url;
                $user->instagram_url = $request->instagram_url;
                $user->tiktok_url = isset($request->tiktok_url) ? $request->tiktok_url : '';
                $user->save();

                $data = User::where(['users.id' => $user_id])->get();
                $o_data = $data->first();
                $o_data = convert_all_elements_to_string($o_data);
                $status = "1";
                $message = "Profile updated Successfully";

                //enable exec on server
                if (config('global.server_mode') == 'local') {
                    \Artisan::call('update:firebase_node ' . $user_id);
                } else {
                    exec("php " . base_path() . "/artisan update:firebase_node " . $user_id . " > /dev/null 2>&1 & ");
                }
            }

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => $errors, 'oData' => $o_data]);
    }
    
    public function validate_profile_image(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'user_image' => 'mimes:jpeg,png,jpg',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            
                $user = User::find($user_id);
                
                if ($file = $request->file("user_image")) {
                    $dir = config('global.upload_path') . "/" . config('global.user_image_upload_dir');
                    $file_name = time() . uniqid() . "." . $file->getClientOriginalExtension();
                    $file->storeAs(config('global.user_image_upload_dir'), $file_name, config('global.upload_bucket'));
                    $re=$this->matchFaces($user->user_image,get_uploaded_image_url($file_name,'user_image_upload_dir'));
                    if(!$re){
                        $message = "Face not match with existing image";
                    }else{
                        $status = "1";
                        $message = "Face matched successfully";
                    }
                }
                
            

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => $errors, 'oData' => $o_data]);
    }
    public function matchFaces($imagePath1,$imagePath2)
    {
        try{
            // $imagePath1 = $request->file('image1')->getPathname();
            // $imagePath2 = $request->file('image2')->getPathname();
    
            // Initialize Rekognition client
            $rekognition = new RekognitionClient([
                'version' => 'latest',
                'region'  => config('services.aws.region'),
                'credentials' => [
                    'key'    => config('services.aws.key'),
                    'secret' => config('services.aws.secret'),
                ],
            ]);
            
    
            // Compare faces in the two images
            $result = $rekognition->compareFaces([
                'SimilarityThreshold' => 95, // Adjust as needed
                'SourceImage' => [
                    'Bytes' => file_get_contents($imagePath1),
                ],
                'TargetImage' => [
                    'Bytes' => file_get_contents($imagePath2),
                ],
            ]);
            
            
            // Check if faces match
            if (!empty($result['FaceMatches'])) {
                return true;
            } else {
                return false;
            }
        } catch (\Exception $e) {
        
            return false;
        }
    }

    public function change_phone_number(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'dial_code' => 'required',
            'phone' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user = User::find($user_id);
            if ($user->dial_code != $request->dial_code || $user->phone != $request->phone) {


                if (User::where('phone', $request->phone)->where('dial_code', $request->dial_code)->first() != null) {
                    return response()->json([
                        'status' => "0",
                        'error' => (object) array(),
                        'message' => 'This number already in use',
                    ], 201);
                }

                $mobile = $request->dial_code . $request->phone;
                $otp = generate_otp();
                $messagen = "OTP to confirm your mobile number at " . config('global.site_name') . " is " . $otp;
                $st = send_normal_SMS($messagen, $mobile);

                if($st!=1){
                    return response()->json([
                        'status' =>"0",
                        'error' => (object) array(),
                        'message' => $st,
                    ], 201);
                }
                $status = "1";
                $message = "Please verify the otp ";
                $o_data = [
                    'dial_code' => $request->dial_code,
                    'phone' => $request->phone,
                ];
                $user->user_phone_otp = $otp;
                $user->phone_verified = 0;
                $user->save();

            } else {
                $message = "There is no change in your phone number";
            }

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
    public function validate_otp_phone_email_update(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        $rule = [
            'access_token' => 'required',
            'type' => 'required|in:1,2',
            'otp' => 'required',
        ];

        if ($request->type == 1) {
            $rule['dial_code'] = 'required';
            $rule['phone'] = 'required';
        } else {
            $rule['email'] = 'required';
        }
        $validator = Validator::make($request->all(), $rule);
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user = User::find($user_id);
            $sent_opt = $user->user_phone_otp;
            if ($request->type == 2) {
                $sent_opt = $user->user_email_otp;
            }
            if ($sent_opt == $request->otp) {

                if ($request->type == 1) {
                    $user->dial_code = $request->dial_code;
                    $user->phone = $request->phone;
                    $user->phone_verified = 1;
                    $user->user_phone_otp = '';
                    $user->save();
                    $status = "1";
                    $message = "Phone number updated successfully";
                } else {
                    $user->email = $request->email;
                    $user->user_email_otp = '';
                    $user->save();
                    $status = "1";
                    $message = "email id updated successfully";
                }
                if (config('global.server_mode') == 'local') {
                    \Artisan::call('update:firebase_node ' . $user_id);
                } else {
                    exec("php " . base_path() . "/artisan update:firebase_node " . $user_id . " > /dev/null 2>&1 & ");
                }

            } else {
                $message = "Invalid otp sent";
            }

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' =>(object) $errors, 'oData' => (object)$o_data]);
    }

    public function change_email(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'email' => 'required|unique:users,email,' . $user_id,
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user = User::find($user_id);
            if ($user->email != $request->email) {
                $lemail = strtolower($request->email);
                if (User::whereRaw("LOWER(email) = '$lemail'")->first() != null) {
                    return response()->json([
                        'status' => "0",
                        'error' => (object) array(),
                        'message' => 'This email already in use',
                    ], 201);
                }

                $otp = generate_otp();
                $name = $user->name;
                $mailbody = view('emai_templates.change_email_otp', compact('otp', 'name'));
                $ret = send_email($request->email, config('global.site_name') . " email change request", $mailbody);
                if ($ret) {
                    $status = "1";
                    $message = "Please verify the otp ";
                    $o_data = [
                        'email' => $request->email,
                    ];
                    $user->user_email_otp = $otp;
                    $user->save();
                } else {
                    $message = "Faild to sent mail. please try again after some times";
                }
            } else {
                $message = "There is no change in your phone number";
            }

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => $errors, 'oData' => $o_data]);
    }
    public function change_password(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'old_password' => 'required',
            'new_password' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user = User::find($user_id);
            if (Hash::check($request->old_password, $user->password)) {
                $user->password = bcrypt($request->new_password);
                $user->save();
                $status = "1";
                $message = "Password Updated successfully";
            } else {
                $message = "Old password not match";
            }

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }

    public function wallet_payment_init(Request $request)
    {
        $status = "0";
        $o_data = [];
        $errors = [];
        $message = "Unable to initialize the payment";

        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'amount' => 'required|integer|min:1',
            'payment_type' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $amount = $request->amount;
            // $max_wallet_amount = 50000 - $User->wallet_amount;
            // if ($amount > $max_wallet_amount || $max_wallet_amount < 0) {
            //     if ($max_wallet_amount <= 0) {
            //         $message = 'you have reached maximum amount limit in your wallet';
            //     } else {
            //         $message = "Maximum rechargable amount is AED " . $max_wallet_amount;
            //     }

            // } else {
            $user = User::find($user_id);
            $address = UserAdress::get_user_default_address($user_id);
            
            // \Stripe\Stripe::setApiKey(env('STRIPE_SECRET'));
            // if($address != null){
            //     $checkout_session = \Stripe\PaymentIntent::create([
            //         'amount' => $amount * 100,
            //         'currency' => 'SAR',
            //         'description' => 'Wallet Recharge (via App)',
            //         'shipping' => [
            //             'name' => $user->name ?? $user->first_name . ' ' . $user->last_name,
            //             'address' => [
            //                 'line1' => $address->address,
            //                 'city' => $address->city_name,
            //                 'state' => $address->state_name,
            //                 'country' => $address->country_name,
            //             ],
            //         ],
            //     ]);
            // }else{
            //     $checkout_session = \Stripe\PaymentIntent::create([
            //         'amount' => $amount * 100,
            //         'currency' => 'SAR',
            //         'description' => 'Wallet Recharge (via App)',
            //         'shipping' => [
            //             'name' => 'livemarket',
            //             'address' => [
            //                 'line1' => 'address',
            //                 'city' => 'dubai',
            //                 'state' => 'dubai',
            //                 'country' =>'uae',
            //             ],
            //         ],
            //     ]);
            // }
            $post     = array(
                     'amount'=>$amount,
                     'currency'=>'SAR',
                     'customer_initiated'=>true,
                     'threeDSecure'=>true,
                     'save_card'=>false,
                     'description'=>"Wallet Recharge",
                     'metadata'=>[
                            'udf1'=>'Metadata 1'
                         ],
                      'reference'=>[
                            'transaction'=>"txn_".time(),
                            'order'=>'ord_'.time(),
                          ],
                      'receipt'=>[
                            'email'=>false,
                            'sms'=>false
                          ],
                      'customer'=>[
                            'first_name'=> $user->name??'test',
                            'email'=>$user->email??'livemarket@yopmail.com',
                            'phone'=>[
                                    'country_code'=>$user->dial_code??'',
                                    'number'=>$user->phone??'9876543210'
                                ]
                          ],
                        'merchant'=>[
                                'id'=>config('global.o_tab_marchent_id')
                            ],
                        'source'=>['id'=>$request->token_id],
                        'post'=>[
                                'url'=>(string)url('/o_tab_wallet_post')
                            ],
                        'redirect'=>['url'=>(string)url('/o_tab_wallet_success')]
                 );
            
             $ret = (object)[];
             
             $auth_id = '';
                $ret = o_tab_payment_create_charge($post);
                //printr($ret);
                if($ret){
                    $auth_id = $ret->id;
                }else{
                    $status = "0";
                    $message = "invalid token id ";
                    return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
                }
             

            $ref = '';
            $invoice_id = $user_id . uniqid() . time();
            $paymentreport = [
                'transaction_id' => $invoice_id,
                'payment_status' => 'P',
                'user_id' => $user->id,
                'ref_id' => $auth_id,
                'amount' => $amount,
                'method_type' => $request->payment_type,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ];

            WalletPaymentReport::insert($paymentreport);
            $o_data['o_tab_transaction'] = $ret;
            $o_data['payment_ref'] = $auth_id;
            $o_data['invoice_id'] = $invoice_id;
            $status = 1;
            $message = "";
            // }
        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }

    public function wallet_recharge(Request $request)
    {
        $status = "0";
        $o_data = [];
        $errors = [];
        $message = "Failed to recharge the wallet";

        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'invoice_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $payment_det = WalletPaymentReport::where(['transaction_id' => $request->invoice_id, 'user_id' => $user_id, 'payment_status' => 'P'])->first();
            if ($payment_det) {
                $payamount = $payment_det->amount;
                $user = User::find($user_id);
                if ($user !== null) {
                    $user->wallet_amount = $user->wallet_amount + $payamount;
                    if ($user->save()) {
                        $data = [
                            'user_id' => $user_id,
                            'wallet_amount' => $payamount,
                            'pay_type' => 'credited',
                            'pay_method' => $payment_det->method_type,
                            'description' => 'Wallet Top up (via App)',
                        ];

                        if (wallet_history($data)) {
                            WalletPaymentReport::where(['transaction_id' => $request->invoice_id, 'user_id' => $user_id])->update(['payment_status' => 'A']);
                            $status = "1";
                            $message = __("messages.wallet_recharged_successfully");
                        }
                    }
                }
            }
        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }

    public function wallet_details(Request $request)
    {
        $status = "1";
        $o_data = [];
        $errors = [];
        $message = "";

        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $last_payment_det = WalletPaymentReport::where(['user_id'=>$user_id,'payment_status'=>'A'])->orderBy('id','desc')->first();
            $last_history_det = \App\Models\WalletHistory::where(['user_id'=>$user_id])->orderBy('id','desc')->first();
            $user = User::find($user_id);
            $o_data['balance'] = $user->wallet_amount;
            $o_data['earnings'] = $user->total_driver_ernings;
            $o_data['withdrawels'] = $user->total_driver_withdrowals;
            $o_data['earning_balance'] = $user->total_driver_ernings - $user->total_driver_withdrowals;
            $o_data['earning_balance'] = round($o_data['earning_balance'],2);
            $o_data['earnings'] = round($o_data['earnings'],2);
            $o_data['withdrawels'] = round($o_data['withdrawels'],2);
            $last_request = DriverWithDrawRequests::where(['user_id'=>$user_id,'request_status'=>0])->orderBy('id','desc')->get();
            $o_data['last_requested_amount'] = "0";
            $o_data['last_withdraw_requested_date']   = "";
            if($last_request->count() > 0){
                $last_request=$last_request->first();
                $o_data['last_requested_amount'] = (string) $last_request->amount;
                $o_data['last_withdraw_requested_date']   = date('Y-m-d H:i:s',strtotime($last_request->created_at));
            }
            $o_data['currenct_code'] = config('global.default_currency_code');
            $o_data['last_recharged'] = '';
            if($last_payment_det){
              $o_data['last_recharged'] =(string)$last_payment_det->created_at;// date('d F Y h:i A',strtotime($last_payment_det->created_at));
            }
            $o_data['last_updated'] = '';
            if($last_history_det){
              $o_data['last_updated'] = (string)$last_history_det->created_at;//date('d F Y h:i A',strtotime($last_history_det->created_at));
            }
            if($request->show_earning == 1){
                $wallet_history = \App\Models\WalletHistory::where(['user_id'=>$user_id,'is_earning'=>1])->orderBy('id','desc')->get();
            }else{
                $wallet_history = \App\Models\WalletHistory::where(['user_id'=>$user_id])->orderBy('id','desc')->get();
            }
            
            foreach($wallet_history as $key=>$val){
              $wallet_history[$key]->transaction_id = 'LM-TR-'.$val->id.strtotime($val->created_at);
              $wallet_history[$key]->wallet_amount = round($val->wallet_amount,2);
              $pay_method = '';
              if($val->pay_method==PAYMENT_TYPE_CARD){
                $pay_method = 'Credit Card';
              }
              if($val->pay_method==PAYMENT_TYPE_APPLE_PAY){
                $pay_method = 'Apple Pay';
              }
              $wallet_history[$key]->pay_method = $pay_method;
            }
            $o_data['transaction']['list'] = $wallet_history;
        }
        $o_data = convert_all_elements_to_string($o_data);
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' =>(object) $o_data]);
    }
    public function bio_list(Request $request)
    {

        $bios = ProfileBio::get()->toArray();
        $bios = array_column($bios,'value');
        return response()->json([
            'status' => "1",
            'message' => 'Data fetched successfully',
            'errors' => [],
            'oData' => $bios,
        ], 200);
    }
    public function my_following_list(REQUEST $request){
        $status = "1";
        $o_data = [];
        $errors = [];
        $message = "";
        $extra_data = [];

        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $search_text = $request->search_key;
            $page  = $request->page??1;
            $limit = $request->limit??20;
            $offset= ($page - 1) * $limit;
            $list = UserFollow::my_following_list($user_id,$search_text);
            $total_count = $list->get()->count();
            $paginate  = $list->take($limit)->skip($offset)->get();
            if($paginate->count() > 0){
                $list = $paginate->toArray();
                foreach($list as $key=>$value){
                    $list[$key]['user_image'] = get_uploaded_image_url($value['user_image'],'user_image_upload_dir');
                }
                $o_data['list'] = convert_all_elements_to_string($list);
                $extra_data['current_page'] = (string)$page;
                $extra_data['total_count']  = (string)$total_count;
                $extra_data['per_page']     = (string)$limit;
                $status = "1";
                $message = "data fetched successfully";

            }else{
                $message = "no data to list";
            }
        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data, 'extra_data'=>(object)$extra_data]);
    }
    public function my_followers_list(REQUEST $request){
        $status = "1";
        $o_data = [];
        $errors = [];
        $message = "";
        $extra_data = [];

        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $search_text = $request->search_key;
            $page  = $request->page??1;
            $limit = $request->limit??20;
            $offset= ($page - 1) * $limit;
            $list = UserFollow::get_my_followers($user_id,$search_text);
            $total_count = $list->get()->count();
            $paginate  = $list->take($limit)->skip($offset)->get();
            if($paginate->count() > 0){
                $list = $paginate->toArray();
                foreach($list as $key=>$value){
                    $list[$key]['user_image'] = get_uploaded_image_url($value['user_image'],'user_image_upload_dir');
                }
                $o_data['list'] = convert_all_elements_to_string($list);
                $extra_data['current_page'] = (string)$page;
                $extra_data['total_count']  = (string)$total_count;
                $extra_data['per_page']     = (string)$limit;
                $status = "1";
                $message = "data fetched successfully";

            }else{
                $message = "no data to list";
            }
        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data, 'extra_data'=>(object)$extra_data]);
    }
    public function remove_follower(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'follow_id' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $follow_id = $request->follow_id;
            $check_exist = UserFollow::where(['id' => $follow_id,'follow_user_id'=>$user_id])->get();
            if ($check_exist->count() > 0) {
                UserFollow::where(['id' => $follow_id])->delete();
                $status = "1";
                $message = "Removed";
            } else {
                $message = "Invalid request";
            }
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function others_following_list(REQUEST $request){
        $status = "1";
        $o_data = [];
        $errors = [];
        $message = "";
        $extra_data = [];

        $loged_user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $search_text = $request->search_key;
            $user_id = $request->user_id;
            $page  = $request->page??1;
            $limit = $request->limit??20;
            $offset= ($page - 1) * $limit;
            $list = UserFollow::others_following_list($user_id,$loged_user_id,$search_text);
            $total_count = $list->get()->count();
            $paginate  = $list->take($limit)->skip($offset)->get();
            if($paginate->count() > 0){
                $list = $paginate->toArray();
                foreach($list as $key=>$value){
                    $list[$key]['user_image'] = get_uploaded_image_url($value['user_image'],'user_image_upload_dir');
                }
                $o_data['list'] = convert_all_elements_to_string($list);
                $extra_data['current_page'] = (string)$page;
                $extra_data['total_count']  = (string)$total_count;
                $extra_data['per_page']     = (string)$limit;
                $status = "1";
                $message = "data fetched successfully";

            }else{
                $message = "no data to list";
            }
        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data, 'extra_data'=>(object)$extra_data]);
    }
    public function others_followers_list(REQUEST $request){
        $status = "1";
        $o_data = [];
        $errors = [];
        $message = "";
        $extra_data = [];

        $loged_user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $search_text = $request->search_key;
            $user_id = $request->user_id;
            $page  = $request->page??1;
            $limit = $request->limit??20;
            $offset= ($page - 1) * $limit;
            $list = UserFollow::get_others_followers($user_id,$loged_user_id,$search_text);
            $total_count = $list->get()->count();
            $paginate  = $list->take($limit)->skip($offset)->get();
            if($paginate->count() > 0){
                $list = $paginate->toArray();
                foreach($list as $key=>$value){
                    $list[$key]['user_image'] = get_uploaded_image_url($value['user_image'],'user_image_upload_dir');
                }
                $o_data['list'] = convert_all_elements_to_string($list);
                $extra_data['current_page'] = (string)$page;
                $extra_data['total_count']  = (string)$total_count;
                $extra_data['per_page']     = (string)$limit;
                $status = "1";
                $message = "data fetched successfully";

            }else{
                $message = "no data to list";
            }
        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data, 'extra_data'=>(object)$extra_data]);
    }

    public function report_user(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'user_id' => 'required',
            'reason'  => 'required',
            'problem_id'  => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $profile_id = $request->user_id;
            $data = new UserReport();
            $data->user_id = $user_id;
            $data->reported_user_id = $profile_id;
            $data->reason = $request->reason;
            $data->problem_id = $request->problem_id;
            $data->save();

            if ($data->id > 0) {
                $status = "1";
                $message = "Profile Reported Successfully. Our team will look into it shortly";
            } else {
                $message = "Faild to report";
            }
        }

        return response()->json(['status' => $status, 'error' => $errors, 'message' => $message, 'oData' => $o_data], 200);
    }
    public function get_message_privacy(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $o_data = config('global.message_privacy');

            $status = "1";
        }

        return response()->json(['status' => $status, 'error' => $errors, 'message' => $message, 'oData' => $o_data], 200);
    }
    public function update_message_settings(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'privacy_id' => 'required',
            'nottification'=> 'required',
            'mute_message' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $user = User::find($user_id);
            $user->privacy_id       =  $request->privacy_id;
            $user->send_notification=  $request->nottification;
            $user->mute_message     =  $request->mute_message;
            $user->save();
            $status = "1";
            $message = "Settings updated successfully";
            if (config('global.server_mode') == 'local') {
                \Artisan::call('update:firebase_node ' . $user_id);
            } else {
                exec("php " . base_path() . "/artisan update:firebase_node " . $user_id . " > /dev/null 2>&1 & ");
            }
        }

        return response()->json(['status' => $status, 'error' => $errors, 'message' => $message, 'oData' => $o_data], 200);
    }
    public function get_report_user_problems(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $o_data = config('global.report_user_problems');

            $status = "1";
        }

        return response()->json(['status' => $status, 'error' => $errors, 'message' => $message, 'oData' => $o_data], 200);
    }
    public function get_public_business_infos()
    {
        $message = "";
        $o_data = [];
        $errors = [];
        $o_data = PublicBusinessInfos::select('id','title')->where(['deleted' => 0,'active' => 1])->get();;
        $status = "1";
        return response()->json(['status' => $status, 'error' => $errors, 'message' => $message, 'oData' => $o_data], 200);
    }

    public function get_nearest_users(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'lattitude'    => 'required',
            'longitude'    => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $lattitude = $request->lattitude;
            $longitude = $request->longitude;

            $list = UserLocations::fetch_nearest_users($lattitude,$longitude,$user_id);
            if($list->count() > 0){
                $status = "1";
                $message = "users fetched successfully";
                $o_data = convert_all_elements_to_string($list);
            }else{
                $message = "no data to list";
            }
        }

        return response()->json(['status' => $status, 'error' => $errors, 'message' => $message, 'oData' => $o_data], 200);
    }
    public function get_cross_by_users(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'lattitude'    => 'required',
            'longitude'    => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $lattitude = $request->lattitude;
            $longitude = $request->longitude;
            $page = (int)$request->page??1;
            $limit= 20;
            $offset = ($page - 1) * $limit;
            $filter['distance'] = $request->distance;
            $filter['search_key'] = $request->search_key;

            $list = UserLocations::get_cross_by_users($lattitude,$longitude,$user_id,$offset,$limit,$filter);
            if($list->count() > 0){
                $status = "1";
                $message = "users fetched successfully";
                $o_data = convert_all_elements_to_string($list);
            }else{
                $message = "no data to list";
            }
        }

        return response()->json(['status' => $status, 'error' => $errors, 'message' => $message, 'oData' => $o_data], 200);
    }

    public function fav_unfav_user(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'fav_user_id' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $fav_user_id = $request->fav_user_id;
            $check_exist = UserFavorite::where(['fav_user_id' => $fav_user_id, 'user_id' => $user_id])->get();
            if ($check_exist->count() > 0) {
                UserFavorite::where(['fav_user_id' => $fav_user_id, 'user_id' => $user_id])->delete();
                $status = "1";
                $message ="Removed from favorite";
            } else {
                $fav = new UserFavorite();
                $fav->fav_user_id = $fav_user_id;
                $fav->user_id = $user_id;
                $fav->created_at = gmdate('Y-m-d H:i:s');
                $fav->save();
                if ($fav->id > 0) {
                    $status = "1";
                    $message = "Added to favorite list";
                } else {
                    $message = "faild to favorite";
                }
            }
        }
        return response()->json(['status' => $status, 'error' => $errors, 'message' => $message, 'oData' => $o_data], 200);
    }

    public function get_fav_users(REQUEST $request)
    {
        $status = "1";
        $o_data = [];
        $errors = [];
        $message = "";
        $extra_data = [];

        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $page  = $request->page??1;
            $limit = $request->limit??20;
            $offset= ($page - 1) * $limit;
            $sort_user = isset($request->user_id)?$request->user_id : '';
            $list = UserFavorite::my_fav_list($user_id,$sort_user);
            $total_count = $list->get()->count();
            $paginate  = $list->take($limit)->skip($offset)->get();
            if($paginate->count() > 0){
                $list = $paginate->toArray();
                foreach($list as $key=>$value){
                    $list[$key]['user_image'] = get_uploaded_image_url($value['user_image'],'user_image_upload_dir');
                }
                $o_data = convert_all_elements_to_string($list);
                $extra_data['current_page'] = (string)$page;
                $extra_data['total_count']  = (string)$total_count;
                $extra_data['per_page']     = (string)$limit;
                $status = "1";
                $message = "data fetched successfully";

            }else{
                $message = "no data to list";
            }
        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => $errors, 'oData' => $o_data, 'extra_data'=>(object)$extra_data]);
    }
    public function get_user_connection_details(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $login_user_id = $this->validateAccesToken($request->access_token);
            $user_id       = $request->user_id;

            $follow_details = UserFollow::where(['user_id'=>$login_user_id,'follow_user_id'=>$user_id])->select(['id','user_id'])->get();
            if($follow_details->count() > 0){
                $user_details  = User::where(['id'=>$user_id])->select(['id','name','user_image','email','dial_code','phone','firebase_user_key','user_device_token'])->get()->first();
                $my_post_like_count = PostLikes::where('user_id','>=',$login_user_id)
                ->whereIn('post_id',function($query) use($user_id){
                    $query->select('id')->from('posts')->where('user_id','=',$user_id);
                })
                ->count();
                $my_comment_count = PostComment::where('user_id','>=',$login_user_id)
                ->whereIn('post_id',function($query) use($user_id){
                    $query->select('id')->from('posts')->where('user_id','=',$user_id);
                })->count();
                $data['user_details'] = $user_details;
                $data['post_like_count'] = $my_post_like_count;
                $data['comment_like_count'] = $my_comment_count;
                $data['follow_details'] = $follow_details->first();

                $o_data = convert_all_elements_to_string($data);
                $status = "1";
                $message = "success";
            }else{
                $message = "You are not following this person";
            }


        }
        return response()->json(['status' => $status, 'error' => $errors, 'message' => $message, 'oData' =>(object)$o_data], 200);
    }
    public function my_insight(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $days = $request->days??30;
            $prev_day = $days * 2;
            $today = gmdate('Y-m-d');
            $last_date = date('Y-m-d', strtotime('-'.$days.' day'));
            $prev_month_start_date = date('Y-m-d', strtotime('-'.$prev_day.' day'));
            $from_date_to_date_text = "Overview of $last_date to $today";
            $prev_month_date_text   = "Overview of $prev_month_start_date to $last_date";
            $my_followers_count = UserFollow::where(['follow_user_id'=>$user_id,'request_accept_status'=>1])->whereDate('created_at','>=',$last_date)->whereDate('created_at','<=',$today)->count();
            $my_prev_followers_count = UserFollow::where(['follow_user_id'=>$user_id,'request_accept_status'=>1])->whereDate('created_at','>=',$prev_month_start_date)->whereDate('created_at','<=',$last_date)->count();

            //profile view insight
            $my_profile_view_count = UserProfileViewInsight::where(['viewed_profile_user_id'=>$user_id])->whereDate('created_at','>=',$last_date)->whereDate('created_at','<=',$today)->count();
            $my_prev_profile_view_count = UserProfileViewInsight::where(['viewed_profile_user_id'=>$user_id])->whereDate('created_at','>=',$prev_month_start_date)->whereDate('created_at','<=',$last_date)->count();

            $data['current_month_data']['overview_text'] = $from_date_to_date_text;
            $data['current_month_data']['your_audience']['my_followers_count'] = $my_followers_count;
            $data['current_month_data']['your_audience']['profile_intraction'] = $my_profile_view_count;


            $data['prevous_month_data']['overview_text'] = $prev_month_date_text;
            $data['prevous_month_data']['your_audience']['my_followers_count'] = $my_prev_followers_count;
            $data['prevous_month_data']['your_audience']['profile_intraction'] = $my_prev_profile_view_count;
            //my posts intractions
            $my_post_like_count = PostLikes::whereDate('created_at','>=',$last_date)->whereDate('created_at','<=',$today)
            ->whereIn('post_id',function($query) use($user_id){
                $query->select('id')->from('posts')->where('user_id','=',$user_id);
            })
            ->count();
            $my_prev_post_like_count = PostLikes::whereDate('created_at','>=',$prev_month_start_date)->whereDate('created_at','<=',$last_date)
            ->whereIn('post_id',function($query) use($user_id){
                $query->select('id')->from('posts')->where('user_id','=',$user_id);
            })->count();
            $my_comment_count = PostComment::whereDate('created_at','>=',$last_date)->whereDate('created_at','<=',$today)
            ->whereIn('post_id',function($query) use($user_id){
                $query->select('id')->from('posts')->where('user_id','=',$user_id);
            })->count();
            $my_prev_comment_count = PostComment::whereDate('created_at','>=',$prev_month_start_date)->whereDate('created_at','<=',$last_date)
            ->whereIn('post_id',function($query) use($user_id){
                $query->select('id')->from('posts')->where('user_id','=',$user_id);
            })->count();
            $data['current_month_data']['your_audience']['content_intraction'] = $current_content_intraction = ($my_post_like_count + $my_comment_count);
            $data['prevous_month_data']['your_audience']['content_intraction'] = $prev_content_intraction    = ($my_prev_post_like_count + $my_prev_comment_count);
            if($current_content_intraction == $prev_content_intraction){
                $highlight_text = "You received same content intractions in last 30 days compared to ".date('M-Y',strtotime($last_date))." to ".date('M-Y',strtotime($prev_month_start_date));
            }else if($current_content_intraction > $prev_content_intraction){
                $diffrence_in_intraction = ($current_content_intraction - $prev_content_intraction);
                $highlight_text = "You received $diffrence_in_intraction more content intractions in last 30 days compared to ".date('M-Y',strtotime($last_date))." to ".date('M-Y',strtotime($prev_month_start_date));
            }else{
                $diffrence_in_intraction = ($prev_content_intraction - $current_content_intraction);
                $highlight_text = "You received $diffrence_in_intraction less content intractions in last 30 days compared to ".date('M-Y',strtotime($last_date))." to ".date('M-Y',strtotime($prev_month_start_date));
            }



            //ovrview
            $profile_view_count = UserProfileViewInsight::where(['viewed_user_id'=>$user_id])->whereDate('created_at','>=',$last_date)->whereDate('created_at','<=',$today)->count();
            $prev_profile_view_count = UserProfileViewInsight::where(['viewed_user_id'=>$user_id])->whereDate('created_at','>=',$prev_month_start_date)->whereDate('created_at','<=',$last_date)->count();
            $data['current_month_data']['over_view']['account_reached'] = $profile_view_count;
            $data['prevous_month_data']['over_view']['account_reached'] = $prev_profile_view_count;

            //content intraction
            $post_like_count = PostLikes::where(['user_id'=>$user_id])->whereDate('created_at','>=',$last_date)->whereDate('created_at','<=',$today)->count();
            $prev_post_like_count = PostLikes::where(['user_id'=>$user_id])->whereDate('created_at','>=',$prev_month_start_date)->whereDate('created_at','<=',$last_date)->count();
            $comment_count = PostComment::where(['user_id'=>$user_id])->whereDate('created_at','>=',$last_date)->whereDate('created_at','<=',$today)->count();
            $prev_comment_count = PostComment::where(['user_id'=>$user_id])->whereDate('created_at','>=',$prev_month_start_date)->whereDate('created_at','<=',$last_date)->count();
            $data['current_month_data']['over_view']['content_intraction'] = ($post_like_count + $comment_count);
            $data['prevous_month_data']['over_view']['content_intraction'] = ($prev_post_like_count + $prev_comment_count);

            $status = "1";
            $o_data['highlight_text'] = $highlight_text;
            $o_data['intractions'] = convert_all_elements_to_string($data);
            $post_count = Post::where(['user_id'=>$user_id])->whereDate('created_at','>=',$last_date)->whereDate('created_at','<=',$today)->count();
            $posts = Post::select(['id','caption','file_type','file','created_at'])->where(['user_id'=>$user_id])->whereDate('created_at','>=',$last_date)->whereDate('created_at','<=',$today)->get();
            $post_list = [];
            if($posts->count() > 0){
                $post_list = convert_all_elements_to_string($posts);
            }
            $o_data['posts'] = $post_list;
            $o_data['total_posts'] = (string)$post_count;
        }
        return response()->json(['status' => $status, 'error' => $errors, 'message' => $message, 'oData' =>$o_data], 200);
    }
    public function view_profile_by_username(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'username' => 'required',
        ]);

        if ($validator->fails()) {
            $o_data = null;
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $usr_det = User::where('user_name', $request->username)->first();
            $profile_id = $usr_det->id;
            if($profile_id){
                $data = User::withCount(['posts', 'follower', 'followed'])->where(['users.id' => $profile_id])

                ->selectRaw(DB::raw(
                    "
            CASE
                WHEN
                    users.is_private_profile = 0 and
                    (select count(id) from user_follows where user_id='" . $user_id . "' and follow_user_id='" . $profile_id . "') >= 1
                THEN '1'
                WHEN
                (select count(id) from user_follows where user_id='" . $user_id . "' and follow_user_id='" . $profile_id . "') >= 1 and
                (select count(id) from user_follows where user_id='" . $profile_id . "' and follow_user_id='" . $user_id . "') >= 1
                THEN '1'
                WHEN
                (select count(id) from user_follows where user_id='" . $user_id . "' and follow_user_id='" . $profile_id . "') = 0 and
                (select count(id) from user_follows where user_id='" . $profile_id . "' and follow_user_id='" . $user_id . "') >= 1
                THEN '3'
                WHEN
                (select count(id) from user_follows where user_id='" . $user_id . "' and follow_user_id='" . $profile_id . "') >= 1 and
                (select count(id) from user_follows where user_id='" . $profile_id . "' and follow_user_id='" . $user_id . "') = 0
                THEN '2'
                WHEN
                (select count(id) from user_follows where user_id='" . $user_id . "' and follow_user_id='" . $profile_id . "') = 0 and
                (select count(id) from user_follows where user_id='" . $profile_id . "' and follow_user_id='" . $user_id . "') = 0
                THEN '0'
            END as is_followed


            "
                    ))
                    ->selectRaw(DB::raw("(select id from user_follows where user_id='".$user_id."' and follow_user_id='".$profile_id."') as follow_request_id"))
                    ->selectRaw(DB::raw("(select count(id) from block_users where user_id='".$user_id."' and blocked_user_id='".$profile_id."') as is_blocked_by_me"))
                    ->selectRaw(DB::raw("(select count(id) from hide_stories where user_id='".$user_id."' and hidden_user_id='".$profile_id."') as is_story_hidden_by_me"))
                    ->selectRaw(DB::raw("(select count(id) from mute_stories where user_id='".$user_id."' and mute_user_id='".$profile_id."') as is_story_muted"))
                    ->selectRaw(DB::raw("(select count(id) from user_favorites where user_id='".$user_id."' and fav_user_id='".$profile_id."') as is_fav"))

                    ->get();
                if ($data->count() > 0) {
                    $o_data = $data->first();
                    $o_data->posts_count = (string) thousandsCurrencyFormat($o_data->posts_count);
                    $o_data->follower_count = (string) thousandsCurrencyFormat($o_data->follower_count);
                    $o_data->followed_count = (string) thousandsCurrencyFormat($o_data->followed_count);
                    $o_data = convert_all_elements_to_string($o_data);

                    //mark insight
                    $insight = new UserProfileViewInsight();
                    $insight->viewed_user_id = $user_id;
                    $insight->viewed_profile_user_id = $profile_id;
                    $insight->created_at = gmdate('Y-m-d H:i:s');
                    $insight->updated_at = gmdate('Y-m-d H:i:s');
                    $insight->save();
                    $status = "1";
                    $message = "data fetched Successfully";
                } else {
                    $o_data = null;
                    $message = "User not found";
                }
            }else{
                $o_data = null;
                $message = "User not found";
            }
        }
        return response()->json(['status' => $status, 'error' => $errors, 'message' => $message, 'oData' => $o_data], 200);
    }
    public function toggle_private_profile(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'is_private_profile' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $user = User::find($user_id);
            $user->is_private_profile = $request->is_private_profile;
            $user->save();
            $message = "Successfully updated";
            $status = "1";
        }

        return response()->json(['status' => $status, 'error' => $errors, 'message' => $message, 'oData' => $o_data], 200);
    }

    public function hide_un_hide_profile(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {


            $user = User::find($user_id);


            $user->hide_profile = !$user->hide_profile;
            $user->save();

            $data = User::where(['users.id' => $user_id])->with('bank_details','location_data')->select(['id','name','email','dial_code','phone','user_image','user_device_token','firebase_user_key','dob','about_me','user_type_id','res_dial_code','banner_image','gender','hide_profile','rating','rated_users'])->get();

            $user = $data->first();

            $o_data['data'] = convert_all_elements_to_string($user->toArray());
            if(empty($o_data['data']['bank_details'])){
                $o_data['data']['bank_details'] = (object)[];
            }
            if(empty($o_data['data']['location_data'])){
                $o_data['data']['location_data'] = (object)[];
            }
            $o_data['data']['request_count'] = (string)OrderModel::Where(['driver_id'=>$user_id])->get()->count();
            $o_data['data']['my_order_count'] = (string)OrderModel::Where(['user_id'=>$user_id])->get()->count();
            $o_data['data']['received_order_count'] = (string)OrderModel::Where(['user_id'=>$user_id])->get()->count();
            $o_data['data']['currency_code'] = (string)config('global.default_currency_code');;
            $status = "1";
            $message ="Profile Visibility changed successfully";
            if($user->hide_profile==1){
                $message = 'Your account will not receive any orders, and you cannot go live and post videos.';
            }

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
    public function update_banner_image(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'image' => 'required|mimes:jpeg,png,jpg'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {



            $user = User::find($user_id);

            if ($file = $request->file("image")) {
                $dir = config('global.upload_path') . "/" . config('global.user_image_upload_dir');
                $file_name = time() . uniqid() . "." . $file->getClientOriginalExtension();
                $file->storeAs(config('global.user_image_upload_dir'), $file_name, config('global.upload_bucket'));
                $user->banner_image = $file_name;
            }

            $user->save();

            $data = User::where(['users.id' => $user_id])->with('bank_details','location_data')->select(['id','name','email','dial_code','phone','user_image','user_device_token','firebase_user_key','dob','about_me','user_type_id','res_dial_code','banner_image','gender','hide_profile','rating','rated_users','wallet_amount'])->get();
            if ($data->count() > 0) {
                $user = $data->first();
                $o_data['data'] = convert_all_elements_to_string($user->toArray());
                if($o_data['data']['bank_details'] == ''){
                    $o_data['data']['bank_details'] = (object)[];
                }
                if($o_data['data']['location_data'] == ''){
                    $o_data['data']['location_data'] = (object)[];
                }
                $o_data['data']['request_count'] = (string)OrderModel::Where(['driver_id'=>$user_id])->get()->count();
                $o_data['data']['my_order_count'] = (string)OrderModel::Where(['user_id'=>$user_id])->get()->count();
                $o_data['data']['received_order_count'] = (string)OrderModel::Where(['user_id'=>$user_id])->get()->count();
                $o_data['data']['currency_code'] = (string)config('global.default_currency_code');;

            }
            $status = "1";
            $message = "Banner Image updated Successfully";

            //enable exec on server
            if (config('global.server_mode') == 'local') {
                \Artisan::call('update:firebase_node ' . $user_id);
            } else {
                exec("php " . base_path() . "/artisan update:firebase_node " . $user_id . " > /dev/null 2>&1 & ");
            }

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
    private function DetectHuman($imagePath1){
        try{
            $rekognition = new RekognitionClient([
                'version' => 'latest',
                'region'  => config('services.aws.region'),
                'credentials' => [
                    'key'    => config('services.aws.key'),
                    'secret' => config('services.aws.secret'),
                ],
            ]);
    
            // Detect humans in the image
            $result = $rekognition->detectLabels([
                'Image' => [
                    'Bytes' => file_get_contents($imagePath1),
                ],
                'MinConfidence' => 90, // Adjust as needed
            ]);
            
            // Check if 'Person' label is present
            $containsPerson = false;
            foreach ($result['Labels'] as $label) {
                if ($label['Name'] == 'Person') {
                    $containsPerson = true;
                    break;
                }
            }
            return $containsPerson;
        } catch (\Exception $e) {
        
            return false;
        }
        // Handle the result
        // if ($containsPerson) {
        //     return response()->json(['message' => 'Image contains humans']);
        // } else {
        //     return response()->json(['message' => 'No humans detected']);
        // }
    }
    public function update_user_image(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'image' => 'required|mimes:jpeg,png,jpg'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {



            $user = User::find($user_id);

            if ($file = $request->file("image")) {
                $dir = config('global.upload_path') . "/" . config('global.user_image_upload_dir');
                $file_name = time() . uniqid() . "." . $file->getClientOriginalExtension();
                $file->storeAs(config('global.user_image_upload_dir'), $file_name, config('global.upload_bucket'));
                if($user->user_type_id == DRIVER_USER_TYPE_ID){
                    $re=$this->DetectHuman(get_uploaded_image_url($file_name,'user_image_upload_dir'));
                    if(!$re){
                        $status="5";
                        $message = "Image does not contains human face";
                        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
                    }
                    $driver_request = ProfileImageChangeRequest::where(['user_id'=>$user_id,'status'=>1])->get();
                    if($driver_request->count() > 0){
                        $driver_request = $driver_request->first();
                        $req_item = ProfileImageChangeRequest::find($driver_request->id);
                        $req_item->status = 2;
                        $req_item->updated_at = gmdate('Y-m-d H:i:s');
                        $req_item->save();
                    }
                }
                $user->user_image = $file_name;
            }

            $user->save();

            $data = User::where(['users.id' => $user_id])->with('bank_details','location_data')->select(['id','name','email','dial_code','phone','user_image','user_device_token','firebase_user_key','dob','about_me','user_type_id','res_dial_code','banner_image','gender','hide_profile','rating','rated_users','wallet_amount'])->get();
            if ($data->count() > 0) {
                $user = $data->first();
                $o_data['data'] = convert_all_elements_to_string($user->toArray());
                if($o_data['data']['bank_details'] == ''){
                    $o_data['data']['bank_details'] = (object)[];
                }
                if($o_data['data']['location_data'] == ''){
                    $o_data['data']['location_data'] = (object)[];
                }
                $o_data['data']['request_count'] = (string)OrderModel::Where(['driver_id'=>$user_id])->get()->count();
                $o_data['data']['my_order_count'] = (string)OrderModel::Where(['user_id'=>$user_id])->get()->count();
                $o_data['data']['received_order_count'] = (string)OrderModel::Where(['user_id'=>$user_id])->get()->count();
                $o_data['data']['currency_code'] = (string)config('global.default_currency_code');;

            }
            $status = "1";
            $message = "User Image updated Successfully";

            //enable exec on server
            if (config('global.server_mode') == 'local') {
                \Artisan::call('update:firebase_node ' . $user_id);
            } else {
                exec("php " . base_path() . "/artisan update:firebase_node " . $user_id . " > /dev/null 2>&1 & ");
            }

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }

    public function check_user_product_exist(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        //$user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'user_id' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $request->user_id;
            $userData = User::find($user_id);
            $check_active_ecom_product = ProductModel::where(['store_id'=>$user_id,'product_deleted'=>0,'product_status'=>1])->get()->count();
            $check_active_food_product = FoodProduct::where(['store_id'=>$user_id,'deleted'=>0])->get()->count();
            $check_active_wholesale_product = WholeSaleProducts::where(['store_id'=>$user_id,'deleted_at'=>NULL,'product_status'=>1])->get()->count();
            $check_active_gym_product = GymSubscriptionPackages::where(['store_id'=>$user_id,'deleted_at'=>NULL])->get()->count();
            $check_active_reservation_product = ReservationProduct::where(['vendor_id'=>$user_id,'status'=>1])->get()->count();
            
            if($userData->user_type_id == 7){
                if($userData->parent_user_id > 0){
                    $userData = User::find($userData->parent_user_id);
                }
            }
            if($userData->user_type_id != 4){
                if($check_active_ecom_product > 0 || $check_active_food_product > 0 || $check_active_wholesale_product > 0 || $check_active_gym_product >0 || $check_active_reservation_product > 0){
                    $status = "1";
                    $message = "Product Exists";
                }else{
                    $message = "Sorry you can not create a post unless you have a product";
                }
            }else{
                $status = "1";
                $message = "Service Provider can post";
            }
        }

        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }

    public function sendContactQuery(Request $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        //$user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'email' => 'required',
            'message' => 'required',
            'mobile_number' => 'required',
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        }
        else{
            ContactQuery::create([
                'name' => $request->name,
                'email' => $request->email,
                'message' => $request->message,
                'mobile_number' => $request->mobile_number,
            ]);
            $status = "1";
            $message = "Query submit successfully";
        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object)$errors]);
    }

    public function switch_user(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $user = User::find($user_id);
            $user->is_notifiable = !$user->is_notifiable;
            $user->save();
            $status = "1";
            $message = "Profile switched successfully";
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function toggle_table_booking_enable(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $user = User::find($user_id);
            $user->is_table_booking_available = !$user->is_table_booking_available;
            $user->save();
            $status = "1";
            $message = "Booking option reverted successfully";
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function withdraw_ernings(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'amount'       => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $check = DriverWithDrawRequests::where(['user_id'=>$user_id,'request_status'=>0])->get()->count();
            if($check > 0){
                $message = "One request is already pending please contact admin for clearence.";
            }else{
                $amount  = $request->amount;
                $user = User::find($user_id);
                $have_amount = $user->total_driver_ernings - $user->total_driver_withdrowals;
                if($have_amount >= $amount){
                    $item =  new DriverWithDrawRequests();
                    $item->user_id = $user_id;
                    $item->request_status = 0;
                    $item->amount = $amount;
                    $item->created_at = gmdate('Y-m-d H:i:s');
                    $item->updated_at = gmdate('Y-m-d H:i:s');
                    $item->save();
                    $status = "1";
                    $message = "Withdraw request sent";
                }else{
                    $message = "You dont have this much amount in your earnings to withdraw";
                }
            }
            
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function add_cachier(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'full_name'       => 'required',
            'email'         => 'required',
            'dial_code'=>'required',
            'phone'=>'required',
            'nationality'=>'required',
            'account_no'=>'required',
            'bank_name'=>'required',
            'iban_code'=>'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            
            $email = $request->email;
            $name  = $request->full_name;
            $dial_code = $request->dial_code;
            $phone = $request->phone;
            $nationality=$request->nationality;
            $account_no = $request->account_no;
            $bank_name = $request->bank_name;
            $iban_code = $request->iban_code;
            
            $check_email = user::where(['email'=>strtolower($email)])->where('id','!=',$request->id)->get();
            if($check_email->count() > 0){
                $message = __("messages.email_already_alloted");
                return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
            }
            
            $check_phone = user::where(['dial_code'=>$dial_code,'phone'=>$phone])->where('id','!=',$request->id)->get();
            if($check_phone->count() > 0){
                $message = __("messages.phone_already_alloted");
                return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
            }
            
            if($request->is_default_cashier ==1){
                User::where(['parent_user_id'=>$user_id])->update(['is_default_cashier'=>0]);
            }
            
            if($request->id){
                $user = User::find($request->id);
            }else{
                $user = new User();
                $user->created_at = gmdate('Y-m-d H:i:s');
            }
                $user->parent_user_id = $user_id;
                $user->name = $name;
                $user->dial_code = $dial_code;
                $user->phone = $phone;
                $user->email = strtolower($email);
                $user->nationality = $nationality;
                $user->user_type_id = 7;
                if($request->password != ''){
                    $user->password = bcrypt($request->password);
                }
                if ($request->file("user_image")) {
                    $response = image_upload($request, 'users', 'user_image');
                    if ($response['status']) {
                        $user->user_image = $response['link'];
                    }
                }
                $user->active = 1;
                $user->updated_at = gmdate('Y-m-d H:i:s');
                
                $user->is_default_cashier = $request->is_default_cashier??0;
                if($request->is_default_cashier==0){
                    $ch=User::where(['parent_user_id'=>$user_id,'is_default_cashier'=>1])->get()->count();
                    if($ch==0){
                        $user->is_default_cashier = 1;
                    }
                }
                $user->save();
                if($user->my_refereal_code == ''){
                    $user->my_refereal_code = 'LM'.$user->id;
                }
                $user->save();
                $bankData = [
                        'account_no'=>$account_no,
                        'bank_name'=>$bank_name,
                        'iban_code'=>$iban_code
                    ];
                BankdataModel::updateOrCreate(['user_id'=>$user->id],$bankData);
                exec("php " . base_path() . "/artisan update:firebase_node " . $user->id . " > /dev/null 2>&1 & ");
            $status = "1";
            $message = __("messages.cashier_added_successfully");
            if($request->id){
                $message = __("messages.cashier_updated_successfully");
            }
            
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    
    public function get_cachier(REQUEST $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            
            $page = $request->page??1;
            $limit= $request->limit??10;
            $offset = ($page - 1) * $limit;
            
            $list= User::with(['bank_details'])->where(['parent_user_id'=>$user_id,'deleted'=>0])->orderBy('id','desc')->take($limit)->skip($offset)->get();
            if($list->count() > 0){
                $o_data['list'] = convert_all_elements_to_string($list->toArray());
                
                foreach($o_data['list'] as $i=> $k){
                    if(empty($k['bank_details'])){
                        $o_data['list'][$i]['bank_details'] = (object)[];
                    }
                }
                $message = "data fetched successfully";
            }else{
                $message = "no data to list";
            }
            
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    
    public function set_default_cachier(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'id'=>'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $check=User::where(['id'=>$request->id,'parent_user_id'=>$user_id])->get();
            if($check->count() > 0){
                User::where(['parent_user_id'=>$user_id])->update(['is_default_cashier'=>0]);
                
                $user= User::find($request->id);
                $user->is_default_cashier = 1;
                $user->save();
                $status = "1";
                $message = "Default Cachier changed successfully";
            }else{
                $message = "invalid id passed";
            }
            
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    
    public function get_cachier_details(REQUEST $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'cachier_user_id' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            
            $cachier_user_id = $request->cachier_user_id;
            $user_data = User::with(['bank_details','nationality_data'])->where(['id'=>$cachier_user_id])->get()->first();
            if($user_data){
                $nationality_data = CountryModel::where(['id'=>$user_data->nationality])->get()->first();
                $daily_hours = BroadCastHours::whereDate('created_at','=',date('Y-m-d'))->where(['user_id'=>$cachier_user_id])->sum('active_minites');
                $startOfWeek = date("Y-m-d", strtotime('monday this week'));
                $endOfWeek = date("Y-m-d", strtotime('sunday this week'));
                $weekly_hours = BroadCastHours::whereDate('created_at','>=',$startOfWeek)->whereDate('created_at','<=',$endOfWeek)->where(['user_id'=>$cachier_user_id])->sum('active_minites');
                $o_data = convert_all_elements_to_string($user_data->toArray());
                if(empty($o_data['nationality_data'])){
                    $o_data['nationality_data'] = (object)[];
                }
                if(empty($o_data['bank_details'])){
                    $o_data['bank_details'] = (object)[];
                }
                $o_data['nationality_name'] = $nationality_data->name??'';
                $o_data['daily_broad_cast_minuts']= (string)$daily_hours;
                $o_data['weekly_broad_cast_minuts']= (string)$weekly_hours;
                $status =  "1";
                $message = "data fethced successfully";
            }else{
                $message = "invalid user cachier user id";
            }
            
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function get_default_cashier(REQUEST $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $user_data = User::with(['bank_details','nationality_data'])->where(['parent_user_id'=>$user_id,'is_default_cashier'=>1,'deleted'=>0])->get()->first();
            if(empty($user_data))
            {
                $user_data = User::with(['bank_details','nationality_data'])->where(['parent_user_id'=>$user_id,'deleted'=>0])->get()->first();
            }
            if($user_data){
                $cachier_user_id = $user_data->id;
                $nationality_data = CountryModel::where(['id'=>$user_data->nationality])->get()->first();
                $daily_hours = BroadCastHours::whereDate('created_at','=',date('Y-m-d'))->where(['user_id'=>$cachier_user_id])->sum('active_minites');
                $startOfWeek = date("Y-m-d", strtotime('monday this week'));
                $endOfWeek = date("Y-m-d", strtotime('sunday this week'));
                $weekly_hours = BroadCastHours::whereDate('created_at','>=',$startOfWeek)->whereDate('created_at','<=',$endOfWeek)->where(['user_id'=>$cachier_user_id])->sum('active_minites');
                $o_data = convert_all_elements_to_string($user_data->toArray());
                if(empty($o_data['nationality_data'])){
                    $o_data['nationality_data'] = (object)[];
                }
                if(empty($o_data['bank_details'])){
                    $o_data['bank_details'] = (object)[];
                }
                $o_data['nationality_name'] = $nationality_data->name??'';
                $o_data['daily_broad_cast_minuts']= (string)$daily_hours;
                $o_data['weekly_broad_cast_minuts']= (string)$weekly_hours;
                $status =  "1";
                $message = "data fethced successfully";
            }else{
                $message = "no default cashier set";
            }
            
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    
    public function delete_cashier_account(Request $request)
    {
        $rules = [
            'access_token' => 'required',
            'cachier_user_id'=>'required'
        ];
        $validator = Validator::make($request->all(),$rules);
        if ($validator->fails()) {
            $message = "Validation error occured";
            $errors = $validator->messages();
            return response()->json([
                'status' => "0",
                'message' => $message,
                'error' => (object) $errors,
            ], 200);
        }
        $user = User::where(['user_access_token' => $request->access_token])->first();
        if (!$user) {
            http_response_code(401);
            echo json_encode([
                'status' => "0",
                'message' => "Invalid accesstoken",
                'oData' => [],
                'errors' => (object) [],
            ]);
            exit;
        } else {
            $cachier_user_id = $request->cachier_user_id;
            $user = User::find($cachier_user_id);
            $user->user_device_token = '';
            $user->email = $user->email."__deleted_account_cashier".$user->id;
            $user->phone = $user->phone."__deleted_account_cashier".$user->id;
            $user->deleted = 1;
            $user->user_access_token = '';
            $user->save();
            
            return response()->json(['status' => "1",
                'message' => "successfully deleted the cashier",
                'oData' => [],
                'errors' => (object) [],], 200);
        }
    }


    public function store_tables(REQUEST $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $page = $request->page??1;
            $limit=$request->limit??10;
            $offset = ($page - 1) * $limit;
            $tables = RestaurantTables::withCount([
                'orders as order_placed_count'=>function($q){
                    $q->where(['status'=>0]);
                },
                'orders as unpaid_count'=>function($q){
                    $q->where(['status'=>1]);
                }
            ])->orderBy('created_at', 'desc');
            $tables = $tables->where('user_id', $user_id);
            $tables=$tables->take($limit)->skip($offset)->get();
            if($tables->count() > 0){
                $o_data['list'] = convert_all_elements_to_string($tables->toArray());
                $message = "success";
            }else{
                $message = "no data to show";
            }
        
        }

        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function table_order_details(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'table_id' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $latest_table_order = OrderModel::where(['restaurant_table_id'=>$request->table_id])->whereIn('status',[0,1])->orderBy('order_id','desc')->get()->first();
            $id = $latest_table_order->order_id??0;
            $list = OrderModel::foodProductsOnly()
            ->with('products.product','products.combo_items','products.combo_items.product_item', 'customer', 'store', 'driver')
            ->where(['order_id' => $id])->get()->first();
            if($list){
                $status = "1";
                $o_data = convert_all_elements_to_string($list->toArray());
            }else{
                $message = "no orders to show";
            }
        
        }

        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }


    public function close_waiter_request(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'table_id' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $item = RestaurantTables::find($request->table_id);
            if($item){
                $item->is_waiter_requested = 0;
                $item->updated_at = gmdate('Y-m-d H:i:s');
                $item->save();
                $status = "1";
                $message = "Waiter request cleared";
            }else{
                $message = "invalid request";
            }
        
        }

        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
}
