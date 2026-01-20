<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserDeligateServices extends Model
{
    use HasFactory,SoftDeletes;
    // protected $casts = [
    //     'created_at' => 'datetime',
    //     'updated_at' => 'datetime',
    // ];
    public function user(){
        return $this->belongsTo('App\Models\User','user_id','id')->select(['id','name','email','dial_code','phone','firebase_user_key','user_device_token','user_image'])->withDefault([
            'id' => "0",
            'name' => '',
            'email' => "",
            'dial_code' => "",
            'phone' => "",
            'firebase_user_key' => "",
            'user_device_token' => "",
            'user_image' => ''
        ]);
    }
    public function customer(){
        return $this->belongsTo('App\Models\User','user_id','id')->select(['id','name','email','dial_code','phone','firebase_user_key','user_device_token','user_image']);
    }
    public function driver(){
        return $this->belongsTo('App\Models\User','driver_id','id')->select(['id','name','email','dial_code','phone','firebase_user_key','user_device_token','user_image','rating'])->withDefault(['id'=>0,'name'=>'','email'=>'','dial_code'=>'','phone'=>'','firebase_user_key'=>'','user_device_token'=>'','user_image'=>'','rating'=>'']);
    }
    public function deligate_service(){
        return $this->belongsTo('App\Models\DeligateServices','deligate_service_id','id');
    }
    public function delivery_type(){
        return $this->belongsTo('App\Models\DeligateModel','mode_of_delivery','id');
    }
    public function images(){
        return $this->hasMany('App\Models\UserDeligateServiceImages','user_deligate_service_id','id');
    }
    public function getCreatedAtAttribute($value){
        return date('Y-m-d H:i:s',strtotime($value));
    }
}
