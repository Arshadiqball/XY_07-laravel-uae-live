<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WalletHistory extends Model
{
    public function getCreatedAtAttribute($value){
        return date('Y-m-d H:i:s',strtotime($value));
    }
    public function customer()
  {
    return $this->hasOne(User::class, 'id', 'user_id');
  }
  public function user()
  {
    return $this->hasOne(User::class, 'id', 'user_id');
  }
}
