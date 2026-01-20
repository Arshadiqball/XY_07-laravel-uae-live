<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TempUserAccountTypes extends Model
{
    use HasFactory;
    public function activity_type()
    {
        return $this->hasOne(ActivityType::class, 'id','activity_type_id');
    }
}
