<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;

class TablePostions extends Model
{
    use HasFactory;
    
    public function getPositionNameAttribute($value){
        $ln=App::getLocale();
        if($ln=="ar"){
            if($this->position_name_ar != '') {
                return $this->position_name_ar;
            }
        }
        return $value;
    }
}
