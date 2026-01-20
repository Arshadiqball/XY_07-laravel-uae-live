<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Facility extends Model
{

    protected $table = "facilities";
    protected $primaryKey = "id";

    protected $fillable = ['name','icon','status'];

    public function getIconAttribute($icon){

        return get_uploaded_image_url( $icon, 'facilities_upload_dir', 'placeholder.png' );
   
    }

}
