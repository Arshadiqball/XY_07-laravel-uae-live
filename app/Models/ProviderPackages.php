<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProviderPackages extends Model
{
    use HasFactory,SoftDeletes;
    protected $fillable = ['package_name','price','no_of_days','description','created_at','updated_at'];
}
