<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WholeSaleProductImages extends Model
{
    use HasFactory;
    public function getImageAttribute($value){

        return get_uploaded_image_url( $value, 'product_image_upload_dir', 'placeholder.png' );
    }
}
