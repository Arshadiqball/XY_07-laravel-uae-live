<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;

class Article extends Model
{

    protected $table = 'articles';
    
    public $appends = ['title','description','page_url'];
    public function getTitleAttribute(){
        
        $ln=App::getLocale();
        if($ln=="ar"){
            if($this->title_ar != '') {
                return $this->title_ar;
            }
        }
        return $this->title_en;
    }
    public function getDescriptionAttribute(){
        
        $ln=App::getLocale();
        if($ln=="ar"){
            if($this->desc_ar != '') {
                return $this->desc_ar;
            }
        }
        return $this->desc_en;
    }
    
    public function getPageUrlAttribute(){
        
        $ln=App::getLocale();
        if($ln=="ar"){
            return "https://soouqlive.com/paqwepoty/public/page/".$this->id."?lang=ar";
        }
        return "https://soouqlive.com/paqwepoty/public/page/".$this->id."?lang=en";
    }
}
