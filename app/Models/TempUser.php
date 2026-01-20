<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;

class TempUser extends Model
{
    use HasFactory, HasApiTokens;

    protected $table = "temp_users";
    public $timestamps = true;

    protected $guarded = [];
    protected $appends = ['profile_url'];
    public function getProfileUrlAttribute(){
        $url = url('profile/'. $this->id);
        return $url;
    }

    function user_role() {
        return $this->belongsTo('App\Models\Role', 'role_id', 'id');
    }

    // public function getUserImageAttribute($value)
    // {
    //     //return $value;
    //     return get_uploaded_image_url($value, 'user_image_upload_dir');
    //     if ($value) {

    //         return asset($value);
    //     } else {
    //         return asset('uploads/users/640167ef9ae74_1677813743.png');
    //     }
    // }

    public function user_location()
    {
        return $this->hasOne('App\Models\TempUserLocations', 'temp_user_id', 'id')->withDefault(['id'=>'0','location_name'=>'']);
    }


    // public function getBannerImageAttribute($value)
    // {
    //     return get_uploaded_image_url($value, 'user_image_upload_dir');
    // }

    public function activityType()
    {
        return $this->belongsTo(ActivityType::class, 'activity_type_id', 'id')->withDefault(['id'=>'0','name'=>'']);
    }
    public function getRatingAttribute($value)
    {
        return  round($value, 1);
    }

    public function bank_data()
    {
        return $this->hasOne(TempBankDetails::class, 'temp_user_id');
    }

    public function vehicle()
    {
        return $this->hasOne(TempUserVehicles::class, 'temp_user_id');
    }
    public function active_accounts(){
        return $this->hasMany('App\Models\TempUserAccountTypes','temp_user_id', 'id')->select(['id','temp_user_id','account_type_id','activity_type_id']);
    }
    public function getUserTypeIdAttribute($value){
        $account_types = \App\Models\TempUserAccountTypes::where(['temp_user_id'=>$this->id])->whereNotIn('account_type_id',[3,6])->orderBy('id','desc')->get();
        $user_tye_id = $value;
        if($account_types->count() > 0){
            $user_tye_id = $account_types->first()->account_type_id??3;
        }
        return $user_tye_id;
    }

    
}
