<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\App;

class FoodCategory extends Model
{
    use HasFactory;

    protected $table = "food_categories"; 

    protected $primaryKey = "id";

    protected $guarded = ['id', 'updated_at', 'created_at', 'deleted_at'];
    
    public function getNameAttribute($value){
        $ln=App::getLocale();
        if($ln=="ar"){
            if($this->name_ar != '') {
                return $this->name_ar;
            }
        }
        return $value;
    }

    public function getImageAttribute($image)
    {
        return get_uploaded_image_url($image, 'food_category_image_upload_dir', 'placeholder.png');
    }

    public function getBannerImageAttribute($banner_image)
    {
        return get_uploaded_image_url($banner_image, 'food_category_image_upload_dir', 'placeholder.png');
    }

    public function children()
    {
        return $this->hasMany(FoodCategory::class, 'parent_id', 'id');
    }

    public function products()
    {
        return $this->hasManyThrough(
            FoodProduct::class,
            FoodCategoryProduct::class,
            'food_category_id', // Foreign key on food_category_products table
            'id',               // Foreign key on food_products table
            'id',               // Local key on food_categories table
            'food_product_id'   // Local key on food_category_products table
        );
    }

    public function product_category()
    {
        return $this->hasMany(FoodCategoryProduct::class, 'food_category_id', 'id');
    }

    public static function sort_item($item = [])
    {
        if (!empty($item)) {
            DB::beginTransaction();
            try {
                $i = 0;
                foreach ($item as $key) {
                    FoodCategory::where('id', $key)
                        ->update(['sort_order' => $i]);
                    $i++;
                }
                DB::commit();
                return 1;
            } catch (\Exception $e) {
                DB::rollback();
                return 0;
            }
        } else {
            return 0;
        }
    }

    // Recursive relationship to get all child categories
    public function allChildren()
    {
        return $this->children()->with('allChildren');
    }

    public function parent()
    {
        return $this->belongsTo(FoodCategory::class, 'parent_id');
    }

    public function productsForStore($storeId)
    {
        return $this->hasManyThrough(
            FoodProduct::class,
            FoodCategoryProduct::class,
            'food_category_id', // Foreign key on food_category_products table
            'id',               // Foreign key on food_products table
            'id',               // Local key on food_categories table
            'food_product_id'   // Local key on food_category_products table
        )->where('store_id', $storeId);
    }
}
