<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DriverWithDrawRequests extends Model
{
    use HasFactory;
    public function driver()
  {
    return $this->hasOne(User::class, 'id', 'user_id');
  }
}
