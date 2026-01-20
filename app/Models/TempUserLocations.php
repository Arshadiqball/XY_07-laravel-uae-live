<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TempUserLocations extends Model
{
    use HasFactory;

    protected $table = "temp_user_locations";
    protected $guarded = [];
}
