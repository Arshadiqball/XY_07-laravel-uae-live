<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;

class VendorModel extends Model
{
    use HasFactory, HasApiTokens;
    
    protected $table = "users";
    public $timestamps = true;

    // protected $fillable = ['name', 'email', 'dial_code','phone','role','first_name','user_name','last_name','user_image',
    // 'password','country_id','state_id','city_id','area','vendor','store','previllege','created_at','updated_at','designation_id','active','dob','login_type];

    protected $guarded = [];
    protected $appends = ['profile_url'];
    public function getProfileUrlAttribute(){
     $url = url('profile/'. $this->id);
     return $url;
    }

    function user_role() {
        return $this->belongsTo('App\Models\Role', 'role_id', 'id');
    }

    public function getUserImageAttribute($value)
    {
        //return $value;
        return get_uploaded_image_url($value, 'user_image_upload_dir');
        if ($value) {

            return asset($value);
        } else {
            return asset('uploads/users/640167ef9ae74_1677813743.png');
        }
    }
    public function vendordata()
    {
        return $this->hasMany(VendorDetailsModel::class, 'user_id');
    }
    public function vendor_details()
    {
        return $this->hasOne(VendorDetailsModel::class, 'user_id');
    }
    public function stores()
    {
        return $this->hasMany('App\Models\Stores', 'vendor_id', 'id');
    }

    function menu()
    {
        $this->hasOne(Menu::class, 'vendor_id', 'id');
    }
    public function user_location()
    {
        return $this->hasOne('App\Models\UserLocations', 'user_id', 'id')->withDefault(['id'=>'0','location_name'=>'']);
    }
    public function getBannerImageAttribute($value)
    {
        return get_uploaded_image_url($value, 'user_image_upload_dir');
    }

    public function activityType()
    {
        return $this->belongsTo(ActivityType::class, 'activity_type_id', 'id')->withDefault(['id'=>'0','name'=>'']);
    }
    public function getRatingAttribute($value)
    {
        return  round($value, 1);
    }

    public function reservation_bookings()
    {
        return $this->hasMany(ReservationBooking::class, 'vendor_id');
    }

    public function bank_data()
    {
        return $this->hasOne(BankdataModel::class, 'user_id');
    }

    public function vehicle()
    {
        return $this->hasOne(UserVehicle::class, 'user_id');
    }
    public function posts() {
        return $this->hasMany('App\Models\Post', 'user_id', 'id');
    }
    public function followed(){
      return $this->hasMany('App\Models\UserFollow','user_id', 'id');
    }
    public function follower(){
      return $this->hasMany('App\Models\UserFollow','follow_user_id', 'id');
    }
    public function getUserTypeIdAttribute($value){
        $account_types = \App\Models\UserAccountTypes::where(['user_id'=>$this->id])->whereNotIn('account_type_id',[3,6])->orderBy('id','desc')->get();
        $user_tye_id = $value;
        if($account_types->count() > 0){
            $user_tye_id = $account_types->first()->account_type_id??3;
        }
        return $user_tye_id;
    }
    public function getActivityTypeIdAttribute($value){
        $account_types = \App\Models\UserAccountTypes::where(['user_id'=>$this->id])->whereNotIn('account_type_id',[3,6])->orderBy('id','desc')->get();
        $user_tye_id = $value;
        if($account_types->count() > 0){
            $user_tye_id = $account_types->first()->activity_type_id??7;
        }
        return $user_tye_id;
    }
    public function active_accounts(){
        return $this->hasMany('App\Models\UserAccountTypes','user_id', 'id')->select(['id','user_id','account_type_id','activity_type_id']);
    }

    public function restaurantTables()
    {
        return $this->hasMany(RestaurantTables::class);
    }

    public function commissions()
    {
        return $this->hasMany(Commission::class, 'vendor_id');
    }
}
