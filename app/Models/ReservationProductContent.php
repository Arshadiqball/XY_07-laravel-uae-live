<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReservationProductContent extends Model
{
    use HasFactory;

    public function getContentAttribute($content){

        return get_uploaded_image_url( $content, 'reservation_product_upload_dir', 'placeholder.png' );
   
    }

    public function reservation_product(){
        return $this->belongsTo(ReservationProduct::class);
    }
}
