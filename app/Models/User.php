<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use DB;


class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    // protected $fillable = [
    //     'name',
    //     'email',
    //     'password',
    // ];

    protected $fillable = [
        'password_reset_time',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
     protected $hidden = [
         'password',
         'remember_token',
         'email_verified_at',
         'previllege',
         'password_reset_otp',
         'password_reset_time',
         'password_reset_code'
     ];
    protected $guarded = [];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime'
    ];
    protected $appends = ['profile_url'];
    public function getProfileUrlAttribute(){
     $url = url('profile/'. $this->id);
     return $url;
    }

    public function getCommercialLicenseAttribute($value){
        return 'https://dc8y505855e8p.cloudfront.net/company/'.$value;
    }
    public function getAssociatedLicenseAttribute($value){
        return 'https://dc8y505855e8p.cloudfront.net/company/'.$value;
    }


    public static function update_password($id,$password){
        return DB::table("users")->where("id",'=',$id)->update(['password' =>bcrypt($password),'user_access_token'=>'']);
    }
    public function getRatingAttribute($value){
      return  round((float)$value,1);
    }
    public function activityType()
    {
        return $this->belongsTo(ActivityType::class, 'activity_type_id', 'id');
    }
    public function getUserImageAttribute($value){
        // if($this->role == 3 || $this->role == 4){
        //     return public_url().$value;
        // }
      return get_uploaded_image_url($value,'user_image_upload_dir');
    }
    public function getBannerImageAttribute($value){
      return get_uploaded_image_url($value,'user_image_upload_dir');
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
    public function vendordata() {
       return $this->hasOne(VendorDetailsModel::class,'user_id');
    }
    public function country() {
       return $this->belongsTo(CountryModel::class,'country_id');
    }
    public function nationality_data() {
       return $this->belongsTo(CountryModel::class,'nationality');
    }
    public function city() {
       return $this->belongsTo(Cities::class,'city_id');
    }
    public function state() {
       return $this->belongsTo(States::class,'state_id');
    }
    public function bank_details() {
       return $this->hasOne(BankdataModel::class,'user_id');
    }
    public function cart(){
      return $this->hasMany('App\Models\Cart','user_id', 'id');
    }
    public function stories(){
      return $this->hasMany('App\Models\Stories','user_id', 'id');
    }
    public function location_data() {
      return $this->hasOne(UserLocations::class,'user_id');
   }
   public function vehicle_data() {
    return $this->hasOne(UserVehicle::class,'user_id');
  }

   public function reservation_products(){
        return $this->hasMany(ReservationProduct::class,'vendor_id','id');
   }

    public function reservation_bookings(){
        return $this->hasMany(ReservationBooking::class);
    }
    public function active_accounts(){
        return $this->hasMany('App\Models\UserAccountTypes','user_id', 'id')->select(['id','user_id','account_type_id','activity_type_id']);
    }

	public function getBalanceAttribute()
    {
       $sum_unit_Price = 0;
       $sum_service = 0;
		$total_balance = $this->hasMany('App\Models\OrderModel','store_id','id')->where('status',6)->get();
		$service_balance = $this->hasMany('App\Models\ServiceRequest','store_id','id')->where('status',8)->get();
        foreach ($service_balance as $s){
            $sum_service += (int)$s->amount + $s->service_charges - $s->admin_commission;
        }
		foreach( $total_balance as $c){
			$sum_unit_Price += (float)$c->total - (float)$c->discount - (float)$c->admin_commission;
		}
        return $sum_unit_Price + $sum_service;
    }
	public function getPendingBalanceAttribute()
    {
        $sum_unit_Price = 0;
       $sum_service = 0;
        $total_balance = $this->hasMany('App\Models\OrderModel','store_id','id')->where('status',6)->get();
        $service_balance = $this->hasMany('App\Models\ServiceRequest','store_id','id')->where('status',8)->get();
        foreach ($service_balance as $s){
            $sum_service += (int)$s->amount + $s->service_charges - $s->admin_commission;
        }
        foreach( $total_balance as $c){
			$sum_unit_Price += (float)$c->total - (float)$c->discount - (float)$c->admin_commission;
        }
        $total = $sum_service + $sum_unit_Price;
		$balance = $this->hasMany('App\Models\Withdraw','user_id','id')->whereIn('status',[1])->sum('amount');
		return $total - $balance;
    }

    public function getWithdrawlAttribute()
    {
   
		$balance = $this->hasMany('App\Models\Withdraw','user_id','id')->whereIn('status',[1])->sum('amount');
		return  $balance;
    }
    public function getUserTypeIdAttribute($value){
        $account_types = \App\Models\UserAccountTypes::where(['user_id'=>$this->id])->whereNotIn('account_type_id',[3,6])->orderBy('id','desc')->get();
        $user_tye_id = $value;
        if($account_types->count() > 0){
            $user_tye_id = $account_types->first()->account_type_id??3;
        }else{
            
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
    public function refered_user() {
      return $this->hasOne(User::class,'id','refered_by');
   }

    public function restaurantTables()
    {
        return $this->hasMany(RestaurantTables::class, 'user_id');
    }

}
