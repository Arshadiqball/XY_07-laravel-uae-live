<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StoreTableSlotes extends Model
{
    use HasFactory;
    protected $fillable = ['store_id','is_available',
    'day',
    'time_from',
    'time_to',
    'created_at',
    'updated_at'];

    public function getTimeFromAttribute($value){
        return date('H:i',strtotime($value));
    }
    public function getTimeToAttribute($value){
        return date('H:i',strtotime($value));
    }
}
