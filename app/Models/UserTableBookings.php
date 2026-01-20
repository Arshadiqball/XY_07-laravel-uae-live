<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserTableBookings extends Model
{
    use HasFactory;

    public function getCreatedAtAttribute($value){
        return date('Y-m-d H:i:s',strtotime($value));
    }
    public function getUpdatedAtAttribute($value){
        return date('Y-m-d H:i:s',strtotime($value));
    }
    public function user()
  {
    return $this->hasOne(User::class, 'id', 'user_id');
  }
  public function customer()
  {
    return $this->hasOne(User::class, 'id', 'user_id');
  }
  public function address()
  {
    return $this->hasOne(UserAdress::class, 'id', 'address_id')->select(['*'])->withDefault(['id' => '0', 'full_name' => '']);
  }
  public function store()
  {
    return $this->hasOne(User::class, 'id', 'store_id');
  }
  public function table_possition()
  {
    return $this->hasOne(TablePostions::class, 'id', 'table_possition_id');
  }
}
