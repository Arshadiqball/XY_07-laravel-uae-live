<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GymSubscription extends Model
{
    use HasFactory;
    public function user()
    {
        return $this->belongsTo('App\Models\User', 'user_id')->withDefault([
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

    public function customer()
    {
        return $this->belongsTo(User::class, 'user_id')->withDefault([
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

    function store()
    {
        return $this->belongsTo('App\Models\User', 'store_id');
    }

    public function getStatusText()
    {
        return gym_status($this->subscription_status);
    }
    public function getCreatedAtAttribute($value){
        return date('Y-m-d H:i:s',strtotime($value));
    }
}
