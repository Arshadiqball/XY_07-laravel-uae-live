<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GymSubscriptionPackages extends Model
{
    use HasFactory,SoftDeletes;
    protected $fillable = ['package_name','price','no_of_days','package_description','created_at','updated_at','store_id'];

    public function store()
    {
        return $this->belongsTo(VendorModel::class, 'store_id', 'id');
    }
}
