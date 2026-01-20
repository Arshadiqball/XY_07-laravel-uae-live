<?php

namespace App\Http\Controllers\vendor;

use Validator;
use App\Models\User;
use App\Models\Brands;
use App\Models\FoodItems;
use App\Models\AccountType;
use App\Models\FoodHeading;
use App\Models\FoodProduct;
use App\Models\VendorModel;
use App\Models\FoodCategory;
use Illuminate\Http\Request;
use App\Models\FoodMenuProduct;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use App\Models\FoodCategoryProduct;
use App\Http\Controllers\Controller;
use App\Models\ActivityType;
use App;

class FoodProductController extends Controller
{
    public function index(Request $request, $store_id = null)
    {
        $STORE_ID = auth()->user()->id;
        $page_heading = "Food Products";
        $filter = ['food_products.deleted' => 0];
        $sortby = "food_products.id";
        $sort_order = "desc";

        if (isset($_GET['sort_type']) && $_GET['sort_type'] != "") {
            if ($_GET['sort_type'] == 1) {
                $sortby = "food_products.product_name";
                $sort_order = "asc";
            } else if ($_GET['sort_type'] == 2) {
                $sortby = "food_products.product_name";
                $sort_order = "desc";
            } else if ($_GET['sort_type'] == 3) {
                $sortby = "food_products.id";
                $sort_order = "asc";
            } else if ($_GET['sort_type'] == 4) {
                $sortby = "food_products.id";
                $sort_order = "desc";
            } else if ($_GET['sort_type'] == 5) {
                $sortby = "food_products.updated_at";
                $sort_order = "asc";
            } else if ($_GET['sort_type'] == 6) {
                $sortby = "food_products.updated_at";
                $sort_order = "desc";
            }
        }

        // $params = [];
        // $category_ids = [];
        $search_key = $request->search_key;
        $from = isset($_GET['from']) ? $_GET['from'] : '';
        $to = isset($_GET['to']) ? $_GET['to'] : '';
        $category_ids[0] = $request->category;
        $category = $request->category;
        // $store = isset($_GET['store']) ? $_GET['store'] : '';
        // $vendor = isset($_GET['vendor']) ? $_GET['vendor'] : '';
        // $params['from'] = $from;
        // $params['to'] = $to;
        // $params['store'] = $store;
        // $params['vendor'] = $vendor;

        // if ($store_id != null) {
        //     $params['store_id'] = $store_id;
        // }

        $foodProducts = FoodProduct::with('foodCategories');

        // if ($request->filled('store_id')) {
        $foodProducts->where('store_id', $STORE_ID);
        // }

        if ($request->filled('category')) {
            $foodProducts->whereHas('food_category_products', function ($query) use ($request) {
                $query->where('food_category_id', $request->category);
            });
        }

         if ($request->filled('search_key')) {
            $searchKey = $request->search_key; // Laravel handles escaping safely
            $foodProducts->where('food_products.product_name', 'LIKE', "%{$searchKey}%");
        }

        $list = $foodProducts->where($filter)->orderBy($sortby, $sort_order)->paginate(10);

        $parent_categories_list = $parent_categories = FoodCategory::where(['deleted' => 0, 'active' => 1, 'parent_id' => 0,'created_uid' => session("user_id")])->get()->toArray();
        $parent_categories_list = FoodCategory::where(['deleted' => 0, 'active' => 1,'created_uid' => session("user_id")])->where('parent_id', '!=', 0)->get()->toArray();

        $parent_categories = array_column($parent_categories, 'name', 'id');
        asort($parent_categories);
        $category_list = $parent_categories;

        $sub_categories = [];
        foreach ($parent_categories_list as $row) {
            $sub_categories[$row['parent_id']][$row['id']] = $row['name'];
        }
        $sub_category_list = $sub_categories;

        $extends = 'vendor.template.layout';
        $vendor_permission = true;
        $activity_types = [];
        $activity_type = '';
        $stores = [];

        return view("admin.food_product.index", compact('extends', 'vendor_permission', "page_heading", "list", "search_key", 'category_list', 'sub_category_list', 'from', 'to', 'category_ids', 'category', 'store_id','activity_types','activity_type','stores'));
    }

    public function create($id = "")
    {
        //App::setLocale('ar');
        $STORE_ID = auth()->user()->id;

        $page_heading = "Create Food Product";
        $activity_type_id = null;

        $headings = FoodHeading::where(['deleted' => 0, 'active' => 1])->get();
        $foodItems = FoodItems::where(['deleted' => 0, 'active' => 1])->get();
        $stores = User::select('id', 'name as store_name')->Where(['deleted' => 0, 'active' => 1, 'user_type_id' => AccountType::COMMERCIAL_CENTER])->get();
        $sellers = VendorModel::select('users.id', 'name')->where('user_type_id', AccountType::COMMERCIAL_CENTER)->get();
        $brand   = Brands::where(['brand.deleted' => 0])->get();
        $categories = FoodCategory::select('id', 'name','name_ar')->orderBy('sort_order', 'asc')->where(['deleted' => 0, 'active' => 1, 'parent_id' => 0,'created_uid' => session("user_id")])->get();
        $category_ids = [];
        $menu_ids = [];
        $product = new FoodProduct();
        $product_images = [];
        foreach ($categories as $key => $val) {
            $categories[$key]->sub = FoodCategory::select('id', 'name')->orderBy('sort_order', 'asc')->where(['deleted' => 0, 'active' => 1, 'parent_id' => $val->id])->get();
        }

        $mode = 'create';

        if ($id != "" && $id > 0) {
            $product = FoodProduct::with(['foodProductCombo.combo_items'])->find($id);
            $category_ids = FoodCategoryProduct::where('food_product_id', $id)->pluck('food_category_id')->toArray();
            $menu_ids = FoodMenuProduct::where('food_product_id', $id)->pluck('food_menu_id')->toArray();
            $product_images = $product->product_images;
            $mode = 'edit';
        }

        $readonly = false;
        $itemsCounter = [];
        foreach ($product->foodProductCombo as $key => $item) {
            $itemsCounter[$key] = $item->combo_items->count();
        }
        $itemsCounter = json_encode($itemsCounter);

        $extends = 'vendor.template.layout';
        $vendor_permission = true;
        $activity_types = ActivityType::where([
            'deleted' => '0'
        ])->orderBy('name', 'asc')->get();

        return view('admin.food_product.create', compact('STORE_ID', 'extends', 'vendor_permission', 'itemsCounter', 'mode', 'headings', 'foodItems', 'page_heading', 'menu_ids', 'categories', 'category_ids', 'id', 'product', 'stores', 'sellers', 'brand', 'readonly','activity_types','activity_type_id'));
    }

    public function add_product(Request $request)
    {
        $STORE_ID = auth()->user()->id;
        $status  = "0";
        $message = "";
        $errors  = [];
        $id      = $request->id;

        $request->merge(['store_id' => $STORE_ID]);

        $rules = [
            // 'vendor_id' => 'required|exists:users,id',
            // 'shared_product' => 'nullable|boolean',
            'store_id' => 'required|exists:users,id',
            // 'is_editable_by_outlets' => 'required_if:shared_product,1|boolean',
            'product_name' => 'required|string|max:255',
            'regular_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0|lte:regular_price',
            'pieces' => 'nullable|integer|min:0',
            //'is_veg' => ['required', Rule::in([0, 1, 2])],
            'promotion' => ['nullable', Rule::in([0, 1, 2])],
            'product_images' => 'nullable|array',
            'product_images.*' => 'required|image',
            //'description' => 'required|string|max:1000',
            'category_ids' => 'required|array',
            'menu_ids' => 'nullable|array',

            'food_heading_id' => 'sometimes|array',
            
            'is_required' => 'sometimes|array',

            'min_select' => 'sometimes|array',
            'max_select' => 'sometimes|array',
            'is_sub_heading' => 'sometimes|array',
            'is_under_sub_heading' => 'sometimes|array',
            'food_item_id' => 'sometimes|array',
            'food_item_title' => 'sometimes|array',
            'is_default' => 'sometimes|array',
            'extra_price' => 'sometimes|array',
            'quantity_select' => 'sometimes|array',
            'image_counter' => 'nullable',

        ];

        $validator = Validator::make(
            $request->all(),
            $rules,
            [
                'category_ids.required' => 'Category required',
                'product_images.image' => 'should be in image format (.jpg,.jpeg,.png)',
                'product_images.max' => 'max size allowed is 2MB',
                'food_heading_id.*.required_if' => 'Heading required',
                'food_heading_id.*.exists' => 'Heading not found',
            ]
        );

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

            echo json_encode(['status' => $status, 'message' => $message, 'errors' => $errors]);
            return;
        }

        $validatedData = $validator->validated();

        DB::beginTransaction();

        try {
            $res = FoodProduct::manageFoodProduct($validatedData, $id, $request);
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            $res = ['status' => 0, 'message' => $th->getMessage(), 'errors' => []];
        }

        echo json_encode($res);
    }

    function change_status(Request $request)
    {
        $STORE_ID = auth()->user()->id;
        $status  = "0";
        $message = "";
        if (FoodProduct::where(['id' => $request->id, 'store_id' => $STORE_ID])->update(['product_status' => $request->status])) {
            $status = "1";
            $msg = "Successfully activated";
            if (!$request->status) {
                $msg = "Successfully deactivated";
            }
            $message = $msg;
        } else {
            $message = "Something went wrong";
        }
        echo json_encode(['status' => $status, 'message' => $message]);
    }

    public function delete_product($id = '')
    {
        $STORE_ID = auth()->user()->id;
        $check = false; //Common::check_already('order_products', ['product_id' => $id, 'product_type' => '1']);
        $status = 0;
        if ($check != 1) {
            FoodProduct::where(['id' => $id, 'store_id' => $STORE_ID])->update(['deleted' => 1]);
            $status = "1";
            $message = "Product removed successfully";
        } else {
            $message = "Unable to delete child details exist";
        }

        echo json_encode(['status' => $status, 'message' => $message]);
    }
    public function comboRow(Request $request)
    {
        $headings = FoodHeading::where(['deleted' => 0, 'active' => 1,'store_id'=>$request->store_id])->get();
        $counter = $request->counter;
        $COUNT = $counter + 1;
        $res = '';
        $mode = 'create';

        if ($request->filled('product_id')) {
            $product = FoodProduct::with(['foodProductCombo.combo_items'=>function($q){
                $q->where(['parent_id'=>0]);
            },
            'foodProductCombo.combo_items_sub_titles','foodProductCombo.combo_items_sub_titles.sub_combo_items','foodProductCombo.combo_items_sub_titles.sub_combo_items.foodItem',
            'foodProductCombo.combo_items_without_sub_titles','foodProductCombo.combo_items.foodItem'])
            
            ->find($request->product_id);
            $foodProductCombos = $product->foodProductCombo;
            //printr($foodProductCombos->toArray());
            $COUNT = 1;
            $mode = 'edit';
        } else {
            $foodProductCombos[] = null;
        }

        foreach ($foodProductCombos as $index => $heading) {
            $pc=time().uniqid();
            if ($mode == 'edit') {
                $heading_id = $heading->food_heading_id??0;
                $display_block = $heading->display_block;
                $COUNT = $index + 1;
                $counter = $pc;
                $isRequiredSelected = $heading->is_required ? 'selected' : '';
                $minSelection = $heading->min_select ? $heading->min_select : '1';
                $maxSelection = $heading->max_select ? $heading->max_select : '1';
                $comboItems = $heading->combo_items;
                $combo_items_without_sub_titles = $heading->combo_items_without_sub_titles;
                $combo_items_sub_titles = $heading->combo_items_sub_titles;
                $append = $this->mainItemRow($request, $counter, 0, $combo_items_without_sub_titles, $mode);
                $append2='';
                foreach($combo_items_sub_titles as $t){
                    $request->rand_item_id = uniqid();
                    $request->counter = $pc;
                    $append2.=$this->mainHeadingItemRowItemRow($request, $counter, 0, $t->sub_combo_items, $mode,$t->sub_heading);
                }
                $main_display=!empty($combo_items_without_sub_titles)?'style="display:none;"':'';
            } else {
                $heading_id = '';
                $isRequiredSelected = '';
                $minSelection = '1';
                $maxSelection = '1';
                $comboItems[] = null;
                $combo_items_without_sub_titles=[];
                $append='';
                $append2='';
                $main_display='';
                $display_block='';
            }

            

            $res .= '
            <div class="jumbotron p-2" data-role="combo-block" data-block-id="'.$pc.'">
                        <div class="d-flex justify-content-between">
                            <div >
                                <legend>#' . $COUNT . '</legend>
                            </div>
                            <div class="ml-auto">
                                <a href="javascript:;" class="btn btn-sm btn-danger remove-mini-btn"
                                    data-role="delete-combo-block"><i class="flaticon-delete-fill"></i>
                                    <small>Remove</small></a>
                            </div>
                        </div>
                        <div class="form-group row ">
                            <div class="col-sm-3">
                                <label class="col-form-label d-flex align-items-center justify-content-between">Heading <a
                                        href="#" class="text-primary" data-toggle="modal" data-target="#modal-add-combo-attribute"
                                        data-company="">Add New</a></label>
                                <select class="form-control  select2" name="food_heading_id[' . $pc . '][' . $counter . ']" id="food_heading_id' . $counter . '"
                                     data-role="select2-heading">
                                    ';
                                    //<option selected value="1">Addons</option>
            foreach ($headings as $item) {
                $selected = $item->id == $heading_id ? 'selected' : '';
                $res .= "<option data-heading-id='$heading_id' $selected value='$item->id'>$item->name</option>";
            }
            $head_required_style="";
            if($isRequiredSelected=='selected'){
                $head_required_style= "";
            }
            
            $res .= "</select>
                            </div>
                            <div class='col-sm-3 d-none'>
                                <label class='col-form-label'>Display Options</label>
                                <select class='form-control jqv-input select2 display_block' name='display_block[$pc][$counter]'
                                    id='display_block' >
                                    <option ".($display_block=="single_block"?'selected':'')." value='single_block'>Single Block</option>
                                    <option ".($display_block=="list_with_image"?'selected':'')." value='list_with_image'>List with image</option>
                                    <option ".($display_block=="list"?'selected':'')." value='list'>List</option>
                                </select>
                            </div>
                            <div class='col-sm-3 '>
                                <label class='col-form-label'>Is Required?</label>
                                <select class='form-control jqv-input select2 is_required' name='is_required[$pc][$counter]'
                                    id='is_required' data-parsley-required='false'>
                                    <option value='0'>No</option>
                                    <option $isRequiredSelected value='1'>Yes</option>
                                </select>
                            </div>
                            <div class='combo_quantity col-sm-6 row ' $head_required_style>
                                <div class='col-sm-6' data-min-max='2' >
                                    <label class='col-form-label'>Min. Selection</label>
                                    <input type='number' class='form-control form-control-sm jqv-input'
                                        name='min_select[$pc][$counter]' value='$minSelection' data-jqv-required='true'
                                        data-jqv-number='true' data-jqv-min='1' min='1' />
                                </div>
                                <div class='col-sm-6' data-min-max='2' >
                                    <label class='col-form-label'>Max. Selection</label>
                                    <input type='number' class='form-control form-control-sm jqv-input'
                                        name='max_select[$pc][$counter]' value='$maxSelection' data-jqv-required='true'
                                        data-jqv-number='true' data-jqv-min='1' min='1' />
                                </div>
                            </div>
                        </div>
                        <hr />
                        <div class='main-div'></div>
                        <div class='text-right pt-3 pr-3'>
                            <button type='button' class='btn btn-primary btn-mini' data-parent-counter='$pc' data-role='add_item_table' $main_display>Add  Item</button>
                            <button type='button' class='btn btn-primary btn-mini d-none' data-parent-counter='$pc' data-sub-counter='0' data-role='add_item_table_sub'>Add Main & Sub Items</button>
                        </div>
                        <hr/>
                        ".$append."
                        ".$append2."
                    </div>";
        }

        return $res;
    }
    public function mainHeadingItemRowItemRow(REQUEST $request,$counter=0,$index=0, $comboItems = array(1), $mode = 'create',$title=''){
        
           $sub_counter = $_GET['sub_counter']??0;
           $sub_counter++;
           if($request->counter){
            $counter = $request->counter;
           }
           
       
           $rand_item_id = uniqid();
           $request->rand_item_id = $rand_item_id;

            $res = '<table class="table table-sm bg-set-1" data-role="combo-headings">
                                <thead>
                                    <tr>
                                        <td scope="col" class="text-center" style="width:5%">#</td>
                                        <td scope="col" style="width:45%">
                                        <label class="col-form-label d-flex align-items-center justify-content-between">
                                            Title 
                                            
                                        </label>                                
                                        </td>
                                        <td style="width: 5%"></td>
                                        <td scope="col" style="width:15%; ">Select by Default</td>
                                        <td style="width: 10%"></td>
                                        <td scope="col"></td>
                                        <td scope="col"><a href="javascript:;" class="btn btn-mini" data-role="delete-main-h-item-block"><i class="mdi mdi-delete"></i> <small>Remove</small></a></td>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td scope="row" class="text-center">
                                            
                                        </td>
                                        <td>
                                            <input type="text" name="food_item_id['.$counter.'][]" required data-parsley-required="true" class="form-control" value="'.$title.'">
                                            <input type="hidden" name="rand_item_id['.$counter.'][]" value="'.$rand_item_id.'">
                                        </td>
                                        <td style="width: 5%"></td>
                                        <td class="text-center">
                                            <input type="checkbox" name="is_default['.$counter.'][]" value="1">
                                            <input type="checkbox" name="is_sub_heading['.$counter.'][]" value="1" checked style="display:none;">
                                            <input type="checkbox" name="is_under_sub_heading['.$counter.'][]" value="1" checked style="display:none;">
                                        </td>
                                       
                                        <td class="text-center" >
                                            <input type="checkbox"  name="quantity_select['.$counter.'][]" value="1" style="display:none;" />
                                        </td>
                                        <td>
                                            <input type="text" class="form-control form-control-sm jqv-input" style="display:none;"
                                                name="extra_price['.$counter.'][]" value="0"/>
                                        </td>
                                        <td>
                                        
                                        </td>
                                    </tr>
                                    <tr>
                                        <td colspan="7">
                                            <table class="table table-sm" data-role="combo-lines">
                                                <thead>
                                                    <tr>
                                                        <td scope="col" class="text-center" style="width:5%">#</td>
                                                        <td scope="col" style="width:45%">
                                                        <label class="col-form-label d-flex align-items-center justify-content-between">
                                                            Items 
                                                            <a href="#" class="text-primary" data-toggle="modal" data-target="#modal-add-item-attribute" data-company="">Add New</a>
                                                        </label>                                
                                                        </td>
                                                        <td style="width: 5%"></td>
                                                        <td scope="col" style="width:15%; ">Select by Default</td>
                                                        <td style="width: 10%; display:none;">Allow Quantity Selection</td>
                                                        <td scope="col">Extra Price</td>
                                                        <td scope="col"></td>
                                                    </tr>
                                                </thead>
                                                <tbody class="sub-tbody">';
                                                    $res.= $this->itemRow($request, $counter, 0, $comboItems, $mode,$is_sub_item=1,$is_under_sub_heading=1);
                                               $res.= '</tbody>
                                            </table>
                                            
                                            
                                        </td>
                                    </tr>
                                    <tr>
                                        <td colspan="7">
                                            <div class="text-right pt-3 pr-3">
                                                <button type="button" class="btn btn-primary btn-mini" data-rand_item_id="'.$rand_item_id.'" data-parent-counter="'.$counter.'" data-sub-counter="'.$sub_counter.'" data-is_under_sub_heading="1" data-role="add_item_row">Add Item</button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>';
            return $res;
    }
    public function mainItemRow(REQUEST $request,$counter=null,$index=null, $comboItems = array(1), $mode = 'create'){
        if (($counter == null || $index == null) && $mode == 'create') {
            $counter = $request->counter;
            $index = $request->item;
        }
        
        $res = "<table class='table table-sm' data-role='combo-lines'>
                            <thead>
                                <tr>
                                    <td scope='col' class='text-center' style='width:5%'>#</td>
                                    <td scope='col' style='width:45%'>
                                    <label class='col-form-label d-flex align-items-center justify-content-between'>
                                        Items 
                                        <a
                                        href='#' class='text-primary' data-toggle='modal' data-target='#modal-add-item-attribute'
                                        data-company=''>Add New</a>
                                    </label>                                
                                    </td>
                                    <td style='width: 5%'></td>
                                    <td scope='col' style='width:15%; '>Select by Default</td>
                                    <td style='width: 10%; display:none;'>Allow Quantity Selection</td>
                                    <td scope='col'>Extra Price</td>
                                    <td scope='col'></td>
                                </tr>
                            </thead>
                            <tbody class='main_item_row_tb'>";
            $res .= $this->itemRow($request, $counter, 0, $comboItems, $mode);
            $res .= "</tbody>
                        </table>
                        <hr />
                        <div class='text-right pt-3 pr-3'>
                        <button type='button' class='btn btn-primary btn-mini'  data-parent-counter='$counter' data-role='add_item_row_2'>Add Item</button>
                        </div>
                        <hr />
                        ";
            return $res;
    }

    public function itemRow(Request $request, $parentCounter = null, $index = null, $comboItems = array(1), $mode = 'create',$is_sub_item=null,$is_under_sub_heading=null)
    {
        if (($parentCounter == null || $index == null) && $mode == 'create') {
            $parentCounter = $request->counter;
            $index = $request->item;
        }else{
           
        }
        $index=rand(1111,9999);
        
        if($is_sub_item== null){
            $is_sub_item = $request->is_sub_item??0;
        }

        if($is_under_sub_heading==null){
            $is_under_sub_heading = $request->is_under_sub_heading;
        }

        $under_sub=($is_under_sub_heading==1)?' checked ':'';
       
        if($is_sub_item == 1){
            return $this->itemSubRow($request, $parentCounter, $index, $comboItems, $mode ,$is_sub_item);
        }else{
            if($request->rand_item_id){
                $rand_item_id = $request->rand_item_id;
            }else{
                $rand_item_id = uniqid();
            }
            $store_id= auth()->user()->id;


            $foodItems = FoodItems::where(['deleted' => 0, 'active' => 1,'store_id'=>$store_id])->get();
            $COUNT = $index + 1;
            $itemRequired = $index == 0 ? 'true' : 'false';
            $res = '';
            //printr($comboItems[0]['food_item']->toArray());
            foreach ($comboItems as $key => $val) {
                if ($mode == 'edit') {
                    $itemDefault = $val->is_default == 1 ? 'checked' : '';
                    $itemPrice = $val->extra_price > 0 ? $val->extra_price : '';
                    $itemQuantitySelect = $val->allow_quantity_update == 1 ? 'checked' : '';
                    $itemID = $val->food_product_id;
                
                    $itemName = $val->foodItem->product_name;
                    $COUNT = $key + 1;
                    $index = $key;
                } else {
                    $itemDefault = '';
                    $itemQuantitySelect = '';
                    $itemPrice = '';
                    $itemID = '';
                    $itemName = '';
                }

                $res .= "
                <tr>
                    <td scope='row' class='text-center'>
                        
                    </td>
                    <td>
                        <select name='food_item_id[$parentCounter][]' class='form-control' required data-parsley-required='true' data-role='select2-items'>
                        ";
                foreach ($foodItems as $item) {
                    $selected = $item->id == $itemID ? 'selected' : '';
                    $res .= "<option $selected value='$item->id'>$item->product_name</option>";
                }
                $res .= "
                    </select>
                    <input type='hidden' name='rand_item_id[$parentCounter][]' value='$rand_item_id'>
                    </td>
                    <td style='width: 5%'></td>
                    <td class='text-center' '>
                        <input  type='checkbox' $itemDefault name='is_default[$parentCounter][]' value='1' />
                        <input type='checkbox' name='is_sub_heading[$parentCounter][]' value='1' style='display:none;' >
                        <input type='checkbox' name='is_under_sub_heading[$parentCounter][]' style='display:none;' value='1' $under_sub>
                    </td>
                    <td class='text-center' style='display:none;'>
                        <input type='checkbox' $itemQuantitySelect name='quantity_select[$parentCounter][]' value='1' />
                    </td>
                    <td>
                        <input type='text' class='form-control form-control-sm jqv-input'
                            name='extra_price[$parentCounter][]' value='$itemPrice'
                            data-jqv-number='true' />
                    </td>
                    <td>
                    <a href='javascript:;' class='btn btn-mini' data-role='delete-item-block'><i class='mdi mdi-delete'></i> <small>Remove</small></a>
                    </td>
                </tr>
                ";
            }

            return $res;
        }
    }
    
    public function itemSubRow(Request $request, $parentCounter = null, $index = null, $comboItems = array(1), $mode = 'create',$is_sub_item=null)
    {
        if (($parentCounter == null || $index == null) && $mode == 'create') {
            $parentCounter = $request->counter;
            $index = $request->item;
        }else{
           
        }

        if($is_sub_item== null){
            $is_sub_item = $request->is_sub_item??0;
        }
        $store_id=$request->store_id??0;

        if($request->rand_item_id){
            $rand_item_id = $request->rand_item_id;
        }else{
            $rand_item_id = uniqid();
        }


        $foodItems = FoodItems::where(['deleted' => 0, 'active' => 1,'store_id'=>$store_id])->get();
        $COUNT = $index + 1;
        $itemRequired = $index == 0 ? 'true' : 'false';
        $res = '';
        //printr($comboItems[0]['food_item']->toArray());
        foreach ($comboItems as $key => $val) {
            if ($mode == 'edit') {
                $itemDefault = $val->is_default == 1 ? 'checked' : '';
                $itemPrice = $val->extra_price > 0 ? $val->extra_price : '';
                $itemQuantitySelect = $val->allow_quantity_update == 1 ? 'checked' : '';
                $itemID = $val->food_product_id;
               
                $itemName = $val->foodItem->product_name;
                $COUNT = $key + 1;
                $index = $key;
            } else {
                $itemDefault = '';
                $itemQuantitySelect = '';
                $itemPrice = '';
                $itemID = '';
                $itemName = '';
            }

            $res .= "
            <tr>
                <td scope='row' class='text-center'>
                    
                </td>
                <td>
                    <select name='sub_food_item_id[$parentCounter][$rand_item_id][]' class='form-control' required data-parsley-required='true' data-role='select2-items'>
                    ";
            foreach ($foodItems as $item) {
                $selected = $item->id == $itemID ? 'selected' : '';
                $res .= "<option $selected value='$item->id'>$item->product_name</option>";
            }
            $res .= "
                </select>
                
                </td>
                <td style='width: 5%'></td>
                <td class='text-center' >
                    <input type='checkbox' $itemDefault name='sub_is_default[$parentCounter][$rand_item_id][]' value='1' />
                </td>
                <td class='text-center' style='display:none;'>
                    <input type='checkbox' $itemQuantitySelect name='sub_quantity_select[$parentCounter][$rand_item_id][]' value='1' />
                </td>
                <td>
                    <input type='text' class='form-control form-control-sm jqv-input'
                        name='sub_extra_price[$parentCounter][$rand_item_id][]' value='$itemPrice'
                        data-jqv-number='true' />
                </td>
                <td>
                <a href='javascript:;' class='btn btn-mini' data-role='delete-item-block'><i class='mdi mdi-delete'></i> <small>Remove</small></a>
                </td>
            </tr>
            ";
        }

        return $res;
    }
    public function comboRowOld(Request $request)
    {
        $STORE_ID = auth()->user()->id;
        $headings = FoodHeading::where(['deleted' => 0, 'active' => 1,'store_id'=>$request->store_id])->get();
        $counter = $request->counter;
        $COUNT = $counter + 1;
        $res = '';
        $mode = 'create';

        if ($request->filled('product_id')) {
            $product = FoodProduct::with(['foodProductCombo.combo_items','foodProductCombo.combo_items.foodItem'])->find($request->product_id);
            $foodProductCombos = $product->foodProductCombo;
            $COUNT = 1;
            $mode = 'edit';
        } else {
            $foodProductCombos[] = null;
        }

        foreach ($foodProductCombos as $index => $heading) {
            if ($mode == 'edit') {
                $heading_id = $heading->food_heading_id;
                $COUNT = $index + 1;
                $counter = $index;
                $isRequiredSelected = $heading->is_required ? 'selected' : '';
                $minSelection = $heading->min_select ? $heading->min_select : '1';
                $maxSelection = $heading->max_select ? $heading->max_select : '1';
                $comboItems = $heading->combo_items;
            } else {
                $heading_id = '';
                $isRequiredSelected = '';
                $minSelection = '1';
                $maxSelection = '1';
                $comboItems[] = null;
            }

            $res .= '
            <div class="jumbotron p-2" data-role="combo-block" data-block-id="">
                        <div class="d-flex justify-content-between">
                            <div style="display:none;">
                                <legend>#' . $COUNT . '</legend>
                            </div>
                            <div class="ml-auto">
                                <a href="javascript:;" class="btn btn-sm btn-danger remove-mini-btn"
                                    data-role="delete-combo-block"><i class="flaticon-delete-fill"></i>
                                    <small>Remove</small></a>
                            </div>
                        </div>
                        <div class="form-group row " style="display:none;">
                            <div class="col-sm-3">
                                <label class="col-form-label d-flex align-items-center justify-content-between">Heading <a
                                        href="#" class="text-primary" data-toggle="modal" data-target="#modal-add-combo-attribute"
                                        data-company="">Add New</a></label>
                                <select class="form-control jqv-input select2" name="food_heading_id[' . $counter . ']" id="food_heading_id' . $counter . '"
                                    data-parsley-required="true" data-role="select2-heading">
                                    <option selected value="1">Addons</option>';
            //foreach ($headings as $item) {
                //$selected = $item->id == $heading_id ? 'selected' : '';
                //$res .= "<option data-heading-id='$heading_id' $selected value='$item->id'>$item->name</option>";
           // }
            $head_required_style="style='display:none'";
            if($isRequiredSelected=='selected'){
                $head_required_style= "";
            }
            $res .= "</select>
                            </div>
                            <div class='col-sm-3'>
                                <label class='col-form-label'>Is Required?</label>
                                <select class='form-control jqv-input select2 is_required' name='is_required[$counter]'
                                    id='is_required' data-parsley-required='false'>
                                    <option value='0'>No</option>
                                    <option $isRequiredSelected value='1'>Yes</option>
                                </select>
                            </div>
                            <div class='combo_quantity col-sm-6 row' $head_required_style>
                                <div class='col-sm-6' data-min-max='2' >
                                    <label class='col-form-label'>Min. Selection</label>
                                    <input type='number' class='form-control form-control-sm jqv-input'
                                        name='min_select[$counter]' value='$minSelection' data-jqv-required='true'
                                        data-jqv-number='true' data-jqv-min='1' min='1' />
                                </div>
                                <div class='col-sm-6' data-min-max='2' >
                                    <label class='col-form-label'>Max. Selection</label>
                                    <input type='number' class='form-control form-control-sm jqv-input'
                                        name='max_select[$counter]' value='$maxSelection' data-jqv-required='true'
                                        data-jqv-number='true' data-jqv-min='1' min='1' />
                                </div>
                            </div>
                        </div>
                        <hr />
                        <table class='table table-sm' data-role='combo-lines'>
                            <thead>
                                <tr>
                                    <td scope='col' class='text-center' style='width:5%'>#</td>
                                    <td scope='col' style='width:45%'>
                                    <label class='col-form-label d-flex align-items-center justify-content-between'>
                                        Items 
                                    </label>                                
                                    </td>
                                    <td style='width: 5%'></td>
                                    <td scope='col' style='width:15%; '>Select by Default</td>
                                    <td style='width: 10%; display:none;'>Allow Quantity Selection</td>
                                    <td scope='col'>Extra Price</td>
                                    <td scope='col'></td>
                                </tr>
                            </thead>
                            <tbody>";
            $res .= $this->itemRow($request, $counter, 0, $comboItems, $mode);
            $res .= "</tbody>
                        </table>
                        <div class='text-right pt-3 pr-3'>
                            <button type='button' class='btn btn-primary btn-mini' data-parent-counter='$counter' data-role='add_item_row'>Add</button>
                        </div>
                    </div>";
        }

        return $res;
    }

    public function itemRowOld(Request $request, $parentCounter = null, $index = null, $comboItems = array(1), $mode = 'create')
    {
        $STORE_ID = auth()->user()->id;
        if (($parentCounter == null || $index == null) && $mode == 'create') {
            $parentCounter = $request->counter;
            $index = $request->item;
        }
        $store_id=$request->store_id??0;


        $foodItems = FoodProduct::where(['deleted' => 0, 'is_add_on_product_only' => 1,'store_id'=>$store_id])->get();
        $COUNT = $index + 1;
        $itemRequired = $index == 0 ? 'true' : 'false';
        $res = '';

        foreach ($comboItems as $key => $val) {
            if ($mode == 'edit') {
                $itemDefault = $val->is_default == 1 ? 'checked' : '';
                $itemPrice = $val->extra_price > 0 ? $val->extra_price : '';
                $itemQuantitySelect = $val->allow_quantity_update == 1 ? 'checked' : '';
                $itemID = $val->food_product_id;
                $itemName = $val->foodItem->product_name;
                $COUNT = $key + 1;
                $index = $key;
            } else {
                $itemDefault = '';
                $itemQuantitySelect = '';
                $itemPrice = '';
                $itemID = '';
                $itemName = '';
            }

            $res .= "
            <tr>
                <td scope='row' class='text-center'>
                    $COUNT
                </td>
                <td>
    
                   ";
            // foreach ($foodItems as $item) {
            //     $selected = $item->id == $itemID ? 'selected' : '';
            //     $res .= "<option $selected value='$item->id'>$item->product_name</option>";
            // }
            $res .= "<input type='text'  name='food_item_id[$parentCounter][$index]' class='form-control' value='".$itemName."' required data-parsley-required='true'>
                </td>
                <td style='width: 5%'></td>
                <td class='text-center' '>
                    <input type='checkbox' $itemDefault name='is_default[$parentCounter][$index]' value='1' />
                </td>
                <td class='text-center' >
                    <input type='checkbox' $itemQuantitySelect name='quantity_select[$parentCounter][$index]' value='1' />
                </td>
                <td>
                    <input type='text' class='form-control form-control-sm jqv-input'
                        name='extra_price[$parentCounter][$index]' value='$itemPrice'
                        data-jqv-number='true' />
                </td>
                <td>
                <a href='javascript:;' class='btn btn-mini' data-role='delete-item-block'><i class='mdi mdi-delete'></i> <small>Remove</small></a>
                </td>
            </tr>
            ";
        }

        return $res;
    }
    public function combo_list(){
        printr($_SERVER);
    }

    public function removeProductImage(Request $request)
    {
        $STORE_ID = auth()->user()->id;
        $status = 0;
        $message = "";
        $product_id = (int)$request->product_id;
        $image = (string)$request->image;
        if ($product_id != "" && $image != "") {
            $product = FoodProduct::findOrFail($product_id);
            if (is_null($product)) {
                echo json_encode(compact('status', 'message'));
                return;
            }

            $imageArr = $product->product_images;
            $arValues  = array_values($imageArr);
            $k = array_search($image, $imageArr);

            unset($imageArr[$k]);
            $imageArr = array_unique(array_filter($imageArr));
            $arValues  = array_values($imageArr);
            $product->update(['product_images' => $arValues]);
            $status = 1;
            $message = "Deleted ";
        }
        echo json_encode(compact('status', 'message'));
    }
}
