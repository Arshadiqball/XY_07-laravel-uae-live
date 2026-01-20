<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;

class DeligateModel extends Model
{
    use HasFactory;
    protected $table = "deligates";
    protected $primaryKey = "id";

    protected $fillable = ['deligate_name','deligate_icon','deligate_status','shipping_charge','service_name_ar'];

    public function getDeligateIconAttribute($deligate_icon){

        return get_uploaded_image_url( $deligate_icon, 'deligates_upload_dir', 'placeholder.png' );
   
    }
    
    public function getDeligateNameAttribute($value){
        
        $ln=App::getLocale();
        if($ln=="ar"){
            if($this->service_name_ar != '') {
                return $this->service_name_ar;
            }
        }
        return $value;
    }
}
