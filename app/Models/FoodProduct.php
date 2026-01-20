<?php

namespace App\Models;

use App\Traits\StoreImageTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FoodProduct extends Model
{
    use HasFactory, StoreImageTrait;

    protected $table = "food_products";

    protected $primaryKey = "id";

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'product_images' => 'array',
    ];
    
    public $appends = ['processed_product_images','processed_default_image'];
    
    public function getProcessedProductImagesAttribute(){
        $list = $this->product_images;
        $item = [];
        if($list){
            foreach($list as $key){
                if($key)
                    $item[] = $key; //get_uploaded_image_url($key, 'product_image_upload_dir', 'placeholder.png');
            }
        }
        return $item;
    }
    public function getProcessedDefaultImageAttribute(){
        if(isset($this->processed_product_images[0])){
            return get_uploaded_image_url($this->processed_product_images[0], 'product_image_upload_dir', 'placeholder.png');
        }else{
            return '';
        }
    }

    public function foodCategories()
    {
        return $this->belongsToMany(FoodCategory::class, 'food_category_products', 'food_product_id', 'food_category_id');
    }

    public function food_category_products()
    {
        return $this->hasMany(FoodCategoryProduct::class, 'food_product_id', 'id');
    }

    // public function foodMenus()
    // {
    //     return $this->belongsToMany(FoodMenu::class, 'food_menu_products', 'product_id', 'menu_id');
    // }

    public function likes()
    {
        return $this->hasMany(FoodProductLike::class, 'product_id', 'id');
    }

    public function isLiked($user_id)
    {
        if (is_null($user_id) || $user_id == 0) {
            return "0";
        }
        $like = $this->likes()->where('user_id', $user_id)->first();

        if (is_null($like)) {
            return "0";
        }

        return "1";
    }

    public function food_menu_products()
    {
        return $this->hasMany(FoodMenuProduct::class, 'food_product_id', 'id');
    }

    public function vendor()
    {
        return $this->belongsTo(VendorModel::class, 'vendor_id', 'id');
    }

    public function store()
    {
        return $this->belongsTo(User::class, 'store_id', 'id');
    }

    public function foodProductCombo()
    {
        return $this->hasMany(FoodProductCombo::class, 'food_product_id', 'id');
    }

    public function getPrimaryImage()
    {
        $image = asset('/placeholder.jpg');
        if (!empty($this->product_images) && is_array($this->product_images)) {
            $image = get_uploaded_image_url($this->product_images[0], 'product_image_upload_dir', 'placeholder.png');
        }

        return $image;
    }

    public function getFullImagePaths()
    {
        $images = [];
        if (!empty($this->product_images)) {
            foreach ($this->product_images as $image) {
                $images[] = get_uploaded_image_url($image, 'product_image_upload_dir', 'placeholder.png');
            }
        } else {
            $images[] = asset('/placeholder.jpg');
        }

        return $images;
    }

    public static function manageFoodProduct($validatedData, $id, $request)
    {
        $foodProduct = empty($id) ? new FoodProduct() : FoodProduct::find($id);

        $foodProduct->vendor_id = $validatedData['vendor_id'] ?? null;
        $foodProduct->shared_product = $validatedData['shared_product'] ?? 0;
        $foodProduct->store_id = $validatedData['store_id'] ?? null;
        $foodProduct->is_editable_by_outlets = $validatedData['is_editable_by_outlets'] ?? 0;
        $foodProduct->product_name = $validatedData['product_name'] ?? null;
        $foodProduct->regular_price = $validatedData['regular_price'] ?? null;
        $foodProduct->sale_price = $validatedData['sale_price'] ?? null;
        $foodProduct->pieces = $validatedData['pieces'] ?? 0;
        $foodProduct->is_veg = $validatedData['is_veg'] ?? null;
        $foodProduct->promotion = $validatedData['promotion'] ?? 0;
        $foodProduct->description = $validatedData['description'] ?? null;
        
        $foodProduct->is_add_on_product_only = $request->is_add_on_product_only??0;

        $foodProduct->bestseller = $request->bestseller??0;
        $foodProduct->sold_out= $request->sold_out??0;
        $foodProduct->new_product = $request->new_product??0;

        $imagesList = [];
        if (!empty($foodProduct->product_images)) {
            $imagesList = $foodProduct->product_images;
        }

        for ($i = 0; $i < $validatedData['image_counter']; $i++) {
            if ($file = $request->file("product_image_" . $i)) {
                $file_name = "";
                $imageuploaded = $foodProduct->verifyAndStoreImage($request, "product_image_" . $i, config("global.product_image_upload_dir"));
                if ($imageuploaded != "") {
                    $file_name = $imageuploaded;
                }

                $imagesList[] = $file_name;
            }
        }

        if (is_array($imagesList) && count($imagesList) > 0) {
            $foodProduct->product_images = $imagesList;
        }
        if(empty($id)){
            $foodProduct->created_at = gmdate("Y-m-d H:i:s");
        }
        $foodProduct->save();
        
        CartFood::where(['product_id'=>$foodProduct->id])->delete();

        $foodProduct->foodCategories()->sync($validatedData['category_ids']);

        if (isset($validatedData['menu_ids']) && is_array($validatedData['menu_ids']) && count($validatedData['menu_ids']) > 0) {
            $foodProduct->food_menu_products()->delete();
            foreach ($validatedData['menu_ids'] as $value) {
                $foodProduct->food_menu_products()->create([
                    'food_menu_id' => $value,
                ]);
            }
        }
        //printr($request->food_item_title);
            
        //printr($request->food_item_id); exit;
        //save food product combos

        $foodProductCombos = $foodProduct->foodProductCombo();
        if($foodProductCombos){
            foreach ($foodProductCombos as $i) {
                $i->combo_items()->delete();
            }
            $foodProductCombos->delete();
        }
        if (isset($validatedData['food_heading_id'])) {
            

            //printr($request->is_sub_heading); exit;

            foreach ($validatedData['food_heading_id'] as $ukey => $value1) {
                foreach($value1 as $key=>$value){
                    $headingId = $validatedData['food_heading_id'][$ukey][$key];
                    $isRequired = $validatedData['is_required'][$ukey][$key] ?? false;
                    $minSelect = $isRequired == 0 ? null : $validatedData['min_select'][$ukey][$key] ?? null;
                    $maxSelect = $isRequired == 0 ? null : $validatedData['max_select'][$ukey][$key] ?? null;
                    $display_block = $request->display_block[$ukey][$key]??'';
                        
                    $foodProductCombo = $foodProduct->foodProductCombo()->create([
                        'food_heading_id' => $headingId,
                        'is_required' => $isRequired,
                        'min_select' => $minSelect,
                        'max_select' => $maxSelect,
                        'display_block'=>$display_block
                    ]);

                    // echo "rand_item_id";
                    // printr($request->rand_item_id);
                    // echo "food items";
                    // printr($request->food_item_id);
                    // echo "is_default";
                    // printr($request->is_default);
                    // echo "extra price";
                    // printr($request->extra_price);

                    // echo "sub products";
                    // printr($request->sub_food_item_id);

                    

                       
                        foreach ($validatedData['food_item_id'][$ukey] ?? [] as $itemKey => $comboItem) {
                            //printr($validatedData['food_item_id'][$ukey][$itemKey]);
                            if (!isset($validatedData['food_item_id'][$ukey][$itemKey])) {
                                continue;
                            }

                            $is_default = isset($validatedData['is_default'][$ukey][$itemKey]) ? $validatedData['is_default'][$ukey][$itemKey] : false;
                            $extra_price = isset($validatedData['extra_price'][$ukey][$itemKey]) ? $validatedData['extra_price'][$ukey][$itemKey] : 0;
                            $allow_quantity_update = isset($validatedData['quantity_select'][$ukey][$itemKey]) ? $validatedData['quantity_select'][$ukey][$itemKey] : false;
                            $is_under_sub_heading  = isset($validatedData['is_under_sub_heading'][$ukey][$itemKey]) ? $validatedData['is_under_sub_heading'][$ukey][$itemKey] : '';
                            $is_sub_heading = isset($validatedData['is_sub_heading'][$ukey][$itemKey]) ? $validatedData['is_sub_heading'][$ukey][$itemKey] : '';
                            
                            
                                if(is_numeric($validatedData['food_item_id'][$ukey][$itemKey])){
                                    $foodProductCombo->combo_items()->create([
                                        'food_product_id' =>$validatedData['food_item_id'][$ukey][$itemKey],
                                        'is_default' => $is_default,
                                        'extra_price' => $extra_price,
                                        'allow_quantity_update' => $allow_quantity_update,
                                        'parent_id'=>0
                                    ]);
                                }else{
                                    
                                     $cItems = $foodProductCombo->combo_items()->create([
                                        'food_product_id' =>0,
                                        'is_default' => $is_default,
                                        'extra_price' => 0,
                                        'allow_quantity_update' => 0,
                                        'is_sub_heading'=>1,
                                        'sub_heading'=>$validatedData['food_item_id'][$ukey][$itemKey]
                                    ]);
                                    
                                    //printr($request->rand_item_id[$ukey]);
                                    //printr($request->sub_food_item_id[$ukey]);
                                    $parent_id = $cItems->id;
                                    $rand_id = $request->rand_item_id[$ukey][$itemKey]??'';
                                    $sub_items_list = $request->sub_food_item_id[$ukey][$rand_id]??[];
                                    $sub_is_default = $request->sub_is_default[$ukey][$rand_id]??[];
                                    $sub_quantity_select = $request->sub_quantity_select[$ukey][$rand_id]??[];
                                    $sub_extra_price = $request->sub_extra_price[$ukey][$rand_id]??[];

                                    //printr($sub_is_default);
                                    foreach($sub_items_list as $sk=>$sv){
                                        $is_default = $sub_is_default[$sk]??0;
                                        $extra_price = $sub_extra_price[$sk]??0;
                                        $allow_quantity_update = $sub_quantity_select[$sk]??0;
                                        
                                        $foodProductCombo->combo_items()->create([
                                            'food_product_id' =>$sv,
                                            'is_default' => $is_default,
                                            'extra_price' => $extra_price,
                                            'allow_quantity_update' => $allow_quantity_update,
                                            'parent_id'=>$parent_id
                                        ]);
                                    }
                                }
                            
                        }
                    
                        
                }
            }
        }


        $res = ['status' => 1, 'message' => $id ? 'Product Updated' : 'Product Added', 'errors' => []];

        return $res;
    }


    public function categories()
    {
        return $this->belongsToMany(
            FoodCategory::class,
            'food_category_products',
            'food_product_id',
            'food_category_id'
        );
    }
}
