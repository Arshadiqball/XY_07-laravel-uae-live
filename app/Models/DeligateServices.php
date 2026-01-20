<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\App;

class DeligateServices extends Model
{
    protected $fillable =[
        'service_name','service_status','image_path','service_name_ar'
    ];
    use HasFactory,SoftDeletes;
    
    public $appends = ['processed_image_url'];
    public $hidden =['deleted_at'];
    
    public function getProcessedImageUrlAttribute(){
        return 'https://dc8y505855e8p.cloudfront.net/' . $this->image_path;
    }
    public function getServiceNameAttribute($value){
        $ln=App::getLocale();
        if($ln=="ar"){
            if($this->service_name_ar != '') {
                return $this->service_name_ar;
            }
        }
        return $value;
    }
}
