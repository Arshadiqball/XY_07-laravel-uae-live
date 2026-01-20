<?php

use App\Http\Controllers\admin\FoodOrderController;
use App\Http\Controllers\admin\ReportController;
use App\Http\Controllers\admin\ReservationOrderController;
use App\Http\Controllers\admin\ServiceRequestController;
use App\Http\Controllers\ScanQRController;
use App\Http\Controllers\Table\CartController;
use App\Http\Controllers\Table\MenuController;
use App\Http\Controllers\Table\TablePreBookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
 */

// Route::get('/', function () {
//     //broadcast(new DemoEvent('karthik'));
//     return view('welcome');
// });
Route::any('/payment_web_hook', 'App\Http\Controllers\PaymentController@payment_web_hook');
Route::get('/page/{id}', 'App\Http\Controllers\front\HomeController@page');
Route::get('/terms_and_conditions', 'App\Http\Controllers\front\HomeController@terms_and_conditions');
Route::get('/privacy_policy', 'App\Http\Controllers\front\HomeController@terms_and_conditions');
Route::post('/store/{id}', 'App\Http\Controllers\front\HomeController@store_data');
Route::post('/tup', function(REQUEST $request){ exit;return response()->json(['status' => 1]); });
Route::post('get-states-by-country',"App\Http\Controllers\admin\WholeSellersController@getStateList");
    Route::post('get-cities-by-state',"App\Http\Controllers\admin\WholeSellersController@getCityList");

Route::get('/check', 'App\Http\Controllers\AjaxContoller@check');
Route::get('/del_data', 'App\Http\Controllers\AjaxContoller@del');

Route::get('/web_rtc_hook', 'App\Http\Controllers\AjaxContoller@web_rtc_hook');
Route::post('/web_rtc_hook', 'App\Http\Controllers\AjaxContoller@web_rtc_hook');
Route::get('/create-mc-client', 'App\Http\Controllers\MediaConverterController@createClient');
Route::get('/reset_password_auth', 'App\Http\Controllers\AjaxContoller@reset_password');
Route::get('/reset_password_auth/{id}', 'App\Http\Controllers\AjaxContoller@reset_password');
Route::post('/submit_reset_request', 'App\Http\Controllers\AjaxContoller@submit_reset_request')->name('submit_reset_request');
Route::get('/', 'App\Http\Controllers\front\HomeController@index');
Route::get('/register', 'App\Http\Controllers\front\HomeController@register');
Route::post('/save_vendor', 'App\Http\Controllers\front\HomeController@save_vendor');
Route::post('/checkAvailability', 'App\Http\Controllers\front\HomeController@checkAvailability');
Route::post('/checkEmailAvailability', 'App\Http\Controllers\front\HomeController@checkEmailAvailability');
Route::post("common/states/get_by_country", "App\Http\Controllers\admin\StatesController@get_by_country");
Route::post("common/cities/get_by_state", "App\Http\Controllers\admin\CitiesController@get_by_state");
Route::post("common/activity_types/get_by_account_types", "App\Http\Controllers\admin\ActivityTypeController@get_activities");
Route::get('/reset_password', 'App\Http\Controllers\front\HomeController@reset_password');
Route::get('/reset_password/{id}', 'App\Http\Controllers\front\HomeController@reset_password');
Route::post('/new_password', 'App\Http\Controllers\front\HomeController@new_password')->name('vendor.new_password');
Route::any('/update_location', 'App\Http\Controllers\front\HomeController@update_location')->name('update_location');
Route::any('/o_tab_post_ecom', 'App\Http\Controllers\front\HomeController@o_tab_post_ecom')->name('o_tab_post_ecom');
Route::any('/o_tab_post_playground', 'App\Http\Controllers\front\HomeController@o_tab_post_playground')->name('o_tab_post_playground');
Route::get('/o_tab_deligate_post', 'App\Http\Controllers\front\HomeController@o_tab_deligate_post');
Route::post('/o_tab_deligate_post', 'App\Http\Controllers\front\HomeController@o_tab_deligate_post');
Route::any('/o_tab_food_post', 'App\Http\Controllers\front\HomeController@o_tab_food_post')->name('o_tab_food_post');
Route::any('/o_tab_sevice_post', 'App\Http\Controllers\front\HomeController@o_tab_sevice_post')->name('o_tab_sevice_post');
Route::any('/o_tab_table_post', 'App\Http\Controllers\front\HomeController@o_tab_table_post')->name('o_tab_table_post');
Route::any('/o_tab_hotel_post', 'App\Http\Controllers\front\HomeController@o_tab_hotel_post')->name('o_tab_hotel_post');
Route::any('/o_tab_chalet_post', 'App\Http\Controllers\front\HomeController@o_tab_chalet_post')->name('o_tab_chalet_post');
//Auth::routes();
Route::post("get_moda_sub_category_by_category", "App\Http\Controllers\admin\ModaCategories@moda_sub_category_by_category");

Route::get('/admin', 'App\Http\Controllers\admin\LoginController@login')->name('admin.login');
Route::post('admin/check_login', 'App\Http\Controllers\admin\LoginController@check_login')->name('admin.check_login');
Route::post('admin/food_product/load_select2_products', 'App\Http\Controllers\admin\FoodProductController@load_select2_products')->name('food_product.items.load_select2_products');
Route::namespace('App\Http\Controllers\admin')->prefix('admin')->name('admin.')->group(function () {
    //food heading
    Route::get('food_product/comboRow', 'FoodProductController@comboRow')->name('food_product.combo.row');
    Route::get('food_product/itemRow', 'FoodProductController@itemRow')->name('food_product.item.row');
    Route::post('food_product/heading', 'FoodItemsController@storeHeading')->name('food_product.heading.store');
    Route::post('food_product/items', 'FoodItemsController@storeItems')->name('food_product.items.store');
    Route::get('food_product/mainItemRow', 'FoodProductController@mainItemRow')->name('food_product.main_item.row');
    Route::get('food_product/mainHeadingItemRow', 'FoodProductController@mainHeadingItemRowItemRow')->name('food_product.main_heading_item.row');
});
Route::namespace('App\Http\Controllers\admin')->prefix('admin')->middleware('admin')->name('admin.')->group(function () {

    Route::post('get-activity-categories', 'ProductController@getActivityCategory');
    
    Route::get('tga_import_export', 'TGAContoller@create')->name('tga_import_export');
    Route::post('download_order', 'TGAContoller@download_order')->name('download_order');
    Route::post('upload_order', 'TGAContoller@upload_order')->name('upload_order');


    Route::get('access-restricted', 'AdminUserController@access_restricted')->name('restricted_page');
    Route::get('change-password', 'AdminController@changePassword')->name('change.password');
    Route::post('change-password', 'AdminController@changePasswordSave')->name('change.password.save');
    Route::get('logout', 'LoginController@logout')->name('logout');
    Route::get('dashboard', 'DashboardController@dashboard')->name('dashboard');
    Route::get('import_export', 'ProductImportExport@import_export')->name('import_export');
    Route::post('Excel/upload_file', 'ProductImportExport@upload_file')->name('upload_file');
    Route::get('start_import', 'ProductImportExport@start_import')->name('start_import');
    Route::post('Excel/upload_zip_file', 'ProductImportExport@upload_zip_file')->name('upload_zip_file');
    Route::post('Excel/startUnzipImage', 'ProductImportExport@startUnzipImage')->name('startUnzipImage');
    Route::post('Excel/export', 'ProductImportExport@export_product')->name('export_product');
    Route::get('Excel/export', 'ProductImportExport@export_product')->name('export_product');
    Route::get('profile_image_requests', 'DashboardController@profile_image_requests')->name('profile_image_requests');
    Route::delete("profile_change_request/accept/{id}", "DashboardController@accept_request");
    Route::get('deligate-services','DeligateServiceController@index');
    Route::get('deligate-service/create','DeligateServiceController@create');
    Route::post('deligate-service/store','DeligateServiceController@store');
    Route::get('deligate-service/edit/{id}','DeligateServiceController@edit');
    Route::post('deligate-service/update/{id}','DeligateServiceController@update');
    Route::delete('deligate-service/delete/{id}','DeligateServiceController@destroy');
    Route::post('deligate-service/change-status','DeligateServiceController@change_status');
    Route::get('deligate-service/reviews','DeligateServiceController@deligateServiceReview');
    Route::get('verify-deligate-service-review/{id}','DeligateServiceController@deligateServiceReviewVerify');
    Route::get('deligate-service-orders','DeligateServiceController@deligateServiceList');
    Route::get('deligate_service_order/{id}','DeligateServiceController@deligateServiceView');


    Route::post('get-stores-activity', 'ProductController@getActivityStore');
    Route::post('get-store-categories', 'ProductController@getStoreCategories');
    Route::post('get-stores-activityforproduct', 'ProductController@getActivityStoreforproducst');



    // Route::get('report/customers', 'ReportController@users')->name('customer_report');
    Route::get('report/vendors', 'ReportController@vendors')->name('vendor_report');
    // Route::get('report/stores', 'ReportController@stores')->name('store_report');
    // Route::get('report/orders', 'ReportController@orders')->name('order_report');
    Route::get('report/wholesale/commission', 'ReportController@wholesaleCommission')->name('wholesaleCommission');
    Route::get('report/orders/commission', 'ReportController@order_commission')->name('wholesaleCommission');
    Route::get('report/reservation/commission', 'ReportController@reservation_commission')->name('report.reservation_commission');
    Route::get('report/subscription/commission', 'ReportController@subscription_commission')->name('report.subscription_commission');
    Route::get('report/service/commission', 'ReportController@service_commission')->name('report.service_commission');
    Route::get('withdraw-list', 'WithdrawRequest@index')->name('admin.withdraw.request.list');
    Route::get('withdraw-list-driver', 'WithdrawRequest@driver_list')->name('admin.withdraw.request.driver_list');
    Route::post('withdraw-request-update', 'WithdrawRequest@updateWithdrawRequest')->name('admin.withdraw.request.update');
    Route::get('approve-withdraw-request/{id}', 'WithdrawRequest@approveRequest')->name('admin.withdraw.request.approve');
    Route::post('get-account-activities', 'WithdrawRequest@getAccountActivity')->name('admin.withdraw.request.approve');
    Route::get('approve-withdraw-request-driver/{id}', 'WithdrawRequest@approveRequestDriver')->name('admin.withdraw.request.approve.driver');
    Route::get('reject-withdraw-request-driver/{id}', 'WithdrawRequest@rejectRequestDriver')->name('admin.withdraw.request.reject.driver');
    // Route::get('report/out_of_stock', 'ReportController@outofstock')->name('report.out_of_stock');


    Route::get("category", "Category@index");
    Route::get("category/create", "Category@create");
    Route::post("category/change_status", "Category@change_status");
    Route::get("category/edit/{id}", "Category@edit");
    Route::delete("category/delete/{id}", "Category@destroy");
    Route::post("save_category", "Category@store");
    Route::match(array('GET', 'POST'), 'category/sort', 'Category@sort');
    Route::get("/activity_categories/{id}","Category@activity_categories");

    // food category routes
    Route::get("food_category", "FoodCategoryController@index");
    Route::get("food_category/create", "FoodCategoryController@create");
    Route::post("food_category/change_status", "FoodCategoryController@change_status");
    Route::get("food_category/edit/{id}", "FoodCategoryController@edit");
    Route::delete("food_category/delete/{id}", "FoodCategoryController@destroy");
    Route::post("save_food_category", "FoodCategoryController@store");
    Route::match(array('GET', 'POST'), 'food_category/sort', 'FoodCategoryController@sort');


    Route::get("brand", "Brand@index");
    Route::get("brand/create", "Brand@create");
    Route::post("brand/change_status", "Brand@change_status");
    Route::get("brand/edit/{id}", "Brand@edit");
    Route::delete("brand/delete/{id}", "Brand@destroy");
    Route::post("save_brand", "Brand@store");
    Route::match(array('GET', 'POST'), 'brand/sort', 'Brand@sort');

    Route::get("wholesale_products", "WholeSaleProductController@index")->name('wholesale_products');
    Route::get("wholesale_products/create", "WholeSaleProductController@create");
    Route::post("wholesale_products/change_status", "WholeSaleProductController@change_status");
    Route::get("wholesale_products/edit/{id}", "WholeSaleProductController@edit");
    Route::delete("wholesale_products/delete/{id}", "WholeSaleProductController@destroy");
    Route::post("save_wholesale_products", "WholeSaleProductController@store");
    Route::post("wholesale_products/removeProductImage", "WholeSaleProductController@removeProductImage");

    Route::get("deligates", "DeligateController@index");
    Route::get("deligate/create", "DeligateController@create");
    Route::post("deligates/change_status", "DeligateController@change_status");
    Route::get("deligates/edit/{id}", "DeligateController@edit");
    Route::delete("deligates/delete/{id}", "DeligateController@destroy");
    Route::post("save_deligate", "DeligateController@store");
    Route::match(array('GET', 'POST'), 'brand/sort', 'Brand@sort');


    Route::get("facilities", "FacilityController@index");
    Route::get("facility/create", "FacilityController@create");
    Route::post("facilities/change_status", "FacilityController@change_status");
    Route::get("facilities/edit/{id}", "FacilityController@edit");
    Route::delete("facilities/delete/{id}", "FacilityController@destroy");
    Route::post("save_facility", "FacilityController@store");

    Route::get("account_type", "AccountTypeController@index");
    Route::get("account_type/create", "AccountTypeController@create");
    Route::get("account_type/edit/{id}", "AccountTypeController@edit");
    Route::delete("account_type/delete/{id}", "AccountTypeController@destroy");
    Route::post("save_account_type", "AccountTypeController@store");
    Route::post("account_type/change_status", "AccountTypeController@change_status");
    Route::match(array('GET', 'POST'),"account_type/sort", "AccountTypeController@sort");

    Route::get("activity_type", "ActivityTypeController@index");
    Route::get("activity_type/create", "ActivityTypeController@create");
    Route::get("activity_type/edit/{id}", "ActivityTypeController@edit");
    Route::delete("activity_type/delete/{id}", "ActivityTypeController@destroy");
    Route::post("save_activity_type", "ActivityTypeController@store");
    Route::post("get_activities", "ActivityTypeController@get_activities")->name('get_activities');
    Route::post("activity_type/change_status", "ActivityTypeController@change_status");
    Route::match(array('GET', 'POST'),"activity_type/sort", "ActivityTypeController@sort");

    Route::get("industry_type", "IndustryTypesController@index");
    Route::get("industry_type/create", "IndustryTypesController@create");
    Route::post("industry_type/change_status", "IndustryTypesController@change_status");
    Route::get("industry_type/edit/{id}", "IndustryTypesController@edit");
    Route::delete("industry_type/delete/{id}", "IndustryTypesController@destroy");
    Route::post("save_industry_type", "IndustryTypesController@store");
    Route::match(array('GET', 'POST'), 'industry_type/sort', 'IndustryTypesController@sort');



    Route::resource("store_type", "StoreTypeController");
    Route::post("store_type/change_status", "StoreTypeController@change_status");
    Route::get("store_type/edit/{id}", "StoreTypeController@edit");
    Route::delete("store_type/delete/{id}", "StoreTypeController@destroy");


    Route::post("products/loadProductAttribute", "ProductController@loadProductAttribute");
    Route::post("products/loadProductVariations", "ProductController@loadProductVariations");
    Route::post("products/linkNewAttrForProduct", "ProductController@linkNewAttrForProduct");

    Route::get("products", "ProductController@index");
    Route::get("product/create/", "ProductController@create");
    Route::post("product/add_product", "ProductController@add_product");
    Route::get("products/edit/{id}", "ProductController@create");
    Route::delete("products/delete/{id}", "ProductController@delete_product");
    Route::delete("products/delete_doc/{id}", "ProductController@delete_document");
    Route::post("products/change_status", "ProductController@change_status");

    Route::get("products_requests", "ProductController@products_requests");
    Route::get("products/add_to_product/{id}", "ProductController@add_to_product");
    Route::delete("products/delete_prd_req_doc/{id}", "ProductController@delete_prd_req_doc");
    Route::post("product/req_to_prd", "ProductController@req_to_prd");

    Route::post("products/unlinkAttrFromProduct", "ProductController@unlinkAttrFromProduct");
    Route::post("products/removeProductImage", "ProductController@removeProductImage");

    Route::get('product/export', 'ProductController@export')->name('product.export');
    Route::post('product/import', 'ProductController@import')->name('product.import');
    Route::post('product/image_upload', 'ProductController@unzip_image')->name('product.image_upload');
    Route::get('product/download_format', 'ProductController@download_format')->name('product.download_format');

    Route::get("products/store/{store_id}", "ProductController@index")->name('store.products');



    // food products
    Route::get("food_products", "FoodProductController@index")->name('food_products');
    Route::get("food_product/create/", "FoodProductController@create")->name('food_products.create');
    Route::post("food_product/add_product", "FoodProductController@add_product")->name('food_product.add_product');
    Route::get("food_products/edit/{id}", "FoodProductController@create");
    Route::delete("food_products/delete/{id}", "FoodProductController@delete_product");
    Route::delete("food_products/delete_doc/{id}", "FoodProductController@delete_document");
    Route::post("food_products/change_status", "FoodProductController@change_status");
    Route::post("food_products/removeProductImage", "FoodProductController@removeProductImage");

    
    
    

    // room attribute routes
    Route::get("room_attribute", "RoomAttributeController@index");
    Route::get("room_attribute/create", "RoomAttributeController@create");
    Route::post("room_attribute/change_status", "RoomAttributeController@change_status");
    Route::get("room_attribute/edit/{id}", "RoomAttributeController@edit");
    Route::delete("room_attribute/delete/{id}", "RoomAttributeController@destroy");
    Route::post("save_room_attribute", "RoomAttributeController@store");
    Route::match(array('GET', 'POST'), 'room_attribute/sort', 'RoomAttributeController@sort');

    // rooms
    Route::get("room", "RoomController@index")->name('room');
    Route::get("room/create/{hotel_id?}", "RoomController@create");
    Route::post("room/add_product", "RoomController@store")->name('room.store');
    Route::get("room/edit/{id}", "RoomController@create");
    Route::delete("room/delete/{id}", "RoomController@delete_room");
    Route::post("room/change_status", "RoomController@change_status");
    Route::post("room/remove_image", "RoomController@remove_image");

    Route::resource("coupons", "CouponsController");

    Route::resource("country", "CountryController");
    Route::resource("bank", "BankController");

    Route::resource("admin_user_designation", "AdminUserDesignation");

    Route::resource("admin_users", "AdminUserController");
    Route::post("admin_users/change_status", "AdminUserController@change_status");
    Route::post("admin_users/verify", "AdminUserController@verify");
    Route::get("admin_users/update_permission/{id}", "AdminUserController@update_permission");
    Route::post("save_privilege", "AdminUserController@save_privilege");


    Route::resource("vendors", "VendorsController");
    Route::post("vendors/change_status", "VendorsController@change_status");
    Route::post("vendors/verify", "VendorsController@verify");
    Route::get("vendors/view_details/{id}", "VendorsController@view_details");


    Route::get("customers/blocked_users", "CustomersController@blocked_users");
    Route::get("customers/reported_users", "CustomersController@reported_users");
    Route::get("customers/reported_posts", "CustomersController@reported_posts");
    Route::resource("customers", "CustomersController");
    Route::post("customers/change_status", "CustomersController@change_status");
    Route::post("customers/verify", "CustomersController@verify");

    Route::resource("wholeSellers", "WholeSellersController");


    Route::get("all", "WholeSellersController@all");
    Route::post("get-user-activity-list", "WholeSellersController@findUser");
    Route::get("pending/registrations", "VendorsController@pending_registrations");
    Route::get("vendor/change-requests", "VendorsController@change_requests")->name('vendor.change_requests');
    Route::get("vendor/change-requests/view", "VendorsController@change_requests_view");
    Route::post("vendor/change_request_status", "VendorsController@change_request_status")->name('vendor.change_request_status');
    Route::post("wholeSellers/change_status", "WholeSellersController@change_status");
    Route::post("wholeSellers/verify", "WholeSellersController@verify");
    Route::get("menu", "MenuController@menu");
    Route::post("menu/update", "MenuController@updateMenu");
    Route::get("menu/{id}/add-item", "MenuController@addItem")->name('menu.add-item');
    Route::get("menu/edit-item/{id}", "MenuController@editItem")->name('menu.edit-item');
    Route::post("menu/save-item", "MenuController@saveItem")->name('menu.save-item');

    Route::resource("delivery_representative", "DeliveryRepresentativeController");
    Route::post("delivery_representative/change_status", "DeliveryRepresentativeController@change_status");
    Route::post("delivery_representative/verify", "DeliveryRepresentativeController@verify");

    Route::resource("services_providers", "ServicesProvidersController");
    Route::post("services_providers/change_status", "ServicesProvidersController@change_status");
    Route::post("services_providers/verify", "ServicesProvidersController@verify");
    Route::get('service-requests', 'ServicesProvidersController@serviceRequests')->name('service-requests');

    Route::get("reservations_products/slots", "ReservationsProductController@getSlots")->name('reservation.product.slots');
    Route::post("reservations_products/update_slots", "ReservationsProductController@update_slots")->name('reservation.product.update_slots');

    Route::get("reservations_products/{vendor_id?}", "ReservationsProductController@list")->name('reservation.products');

    Route::get("reservations_products/create/{vendor_id?}", "ReservationsProductController@create")->name('reservations.product.create');

    Route::get("reservations_products/edit/{id}", "ReservationsProductController@edit")->name('reservations.product.edit');

    Route::delete("reservations_products/delete/{id}", "ReservationsProductController@delete")->name('reservations.product.delete');

    Route::post("reservations_products/store", "ReservationsProductController@store")->name('reservations.product.store');

    Route::post("reservations_products/update", "ReservationsProductController@update")->name('reservations.product.update');

    Route::post("reservations_products/status", "ReservationsProductController@status")->name('reservations.product.status');

    Route::post("reservations_products/remove_content", "ReservationsProductController@remove_content")->name('reservation.product.remove.content');


    Route::post("reservations_products/fields", "ReservationsProductController@product_fields")->name('get_activity.fields');

    //gym routes
    Route::get("reservations/gym/packages/create/{store_id?}", "ReservationsGymPackageController@create")->name('reservation.gym.packages.create');
    Route::delete("reservations/gym/packages/delete/{id}", "ReservationsGymPackageController@delete")->name('reservation.gym.packages.delete');
    Route::post("reservations/gym/packages/store", "ReservationsGymPackageController@store")->name('reservation.gym.packages.store');
    Route::get("reservations/gym/packages/{vendor_id?}", "ReservationsGymPackageController@list")->name('reservation.gym.packages');

    Route::resource("individuals", "IndividualsController");
    Route::post("individuals/change_status", "IndividualsController@change_status");
    Route::post("individuals/verify", "IndividualsController@verify");

    Route::resource("reservations", "ReservationsController");
    Route::post("reservations/change_status", "ReservationsController@change_status");
    Route::post("reservations/verify", "ReservationsController@verify");





    Route::get('user/wallet_history/{id}','CommercialCentersController@wallet_history');
    Route::post('user/wallet_top_up','CommercialCentersController@wallet_top_up');
    Route::resource("commercial_centers", "CommercialCentersController");
    Route::post("commercial_centers/change_status", "CommercialCentersController@change_status");
    Route::post("commercial_centers/verify", "CommercialCentersController@verify");
    Route::post("commercial_centers/verify", "CommercialCentersController@verify");
    Route::get("commercial_centers/commisssion_list/{id}", "CommercialCentersController@commisssion_list");
    Route::get("commercial_centers/{store_id}/commisssion_create/{id}", "CommercialCentersController@commisssion_create");
    Route::get("commercial_centers/{store_id}/commisssion_create", "CommercialCentersController@commisssion_create");
    Route::delete("commercial_centers/delete_commission/{id}", "CommercialCentersController@delete_commission");
    Route::post("commercial_centers/store_commission", "CommercialCentersController@store_commission");


    Route::post('users/is_admin','CommercialCentersController@isAdmin');

    Route::resource("store_managers_type", "StoremanagersTypeController");

    Route::resource("store_managers", "StoremanagersController");
    Route::post("store_managers/change_status", "StoremanagersController@change_status");


    Route::get('product_attribute', 'AttributeController@index');
    Route::post('attribute_save', 'AttributeController@save');
    Route::post('attribute_value_save', 'AttributeController@save_atr_values');
    Route::get('attribute_edit/{id}', 'AttributeController@edit');
    Route::post("attribute/change_status", "AttributeController@change_status");

    Route::delete("attribute/delete/{id}", "AttributeController@delete_attribute");
    Route::get("attribute_values/{id}", "AttributeController@attribute_values");
    Route::delete("attribute_values/delete/{id}", "AttributeController@delete_attribute_value");
    Route::get('attribute_values_edit/{id}', 'AttributeController@edit_attribute_value');


    // Route::get("attributes","AttributeController@index");
    // Route::get("attributes/create","AttributeController@create");
    // Route::post("attributes/change_status","AttributeController@change_status");
    // Route::get("attributes/edit/{id}","AttributeController@edit");
    // Route::delete("attributes/delete/{id}","AttributeController@destroy");
    // Route::post("save_attributes","AttributeController@store");

    Route::get("attribute_values/{id}", "AttributeController@attribute_values");
    Route::post('attribute_value_save', 'AttributeController@save_atr_values');
    Route::delete("attribute_values/delete/{id}", "AttributeController@delete_attribute_value");
    Route::get('attribute_values_edit/{id}', 'AttributeController@edit_attribute_value');

    Route::get("states", "StatesController@index");
    Route::get("states/create", "StatesController@create");
    Route::post("states/change_status", "StatesController@change_status");
    Route::get("states/edit/{id}", "StatesController@edit");
    Route::delete("states/delete/{id}", "StatesController@destroy");
    Route::post("save_states", "StatesController@store");
    Route::post("states/get_by_country", "StatesController@get_by_country");

    Route::get("cities", "CitiesController@index");
    Route::get("cities/create", "CitiesController@create");
    Route::post("cities/change_status", "CitiesController@change_status");
    Route::get("cities/edit/{id}", "CitiesController@edit");
    Route::delete("cities/delete/{id}", "CitiesController@destroy");
    Route::post("save_cities", "CitiesController@store");
    Route::post("cities/get_by_state", "CitiesController@get_by_state");


    Route::get("pictures", "PicturesController@index");
    Route::post("pictures/change_status", "PicturesController@change_status");
    Route::delete("pictures/delete/{id}", "PicturesController@destroy");

    Route::get("videos", "VideosController@index");
    Route::post("videos/change_status", "VideosController@change_status");
    Route::delete("videos/delete/{id}", "VideosController@destroy");

    Route::get("store", "StoreController@index");
    Route::get("store/create", "StoreController@create");
    Route::post("store/change_status", "StoreController@change_status");
    Route::post("store/verify", "StoreController@verify");
    Route::get("store/edit/{id}", "StoreController@edit");
    Route::delete("store/delete/{id}", "StoreController@destroy");
    Route::delete("store/delete_image/{id}", "StoreController@delete_image");
    Route::post("save_store", "StoreController@store");
    Route::post("store/get_by_vendor", "StoreController@get_by_vendor");
    Route::get("store/get_all_store_list", "StoreController@get_all_store_list");
    Route::match(array('GET', 'POST'), 'store/sort', 'StoreController@sort');

    Route::get("orders", "OrderController@index")->name('orders');
    Route::get("order_reviews", "OrderController@order_reviews");
    Route::get("order_details/{id}", "OrderController@details");
    Route::post("order/change_status", "OrderController@change_status");
    Route::post("order/cancel_order", "OrderController@cancel_order");
    Route::get("verify_driver_review/{id}", "OrderController@verify_driver_review");
    Route::get("verify_store_review/{id}", "OrderController@verify_store_review");
    Route::get("order_edit/{id}", "OrderController@edit_order");
    Route::get("close_requests", "OrderController@close_requests");
    Route::post("accept_close_request", "OrderController@accept_close_request");

    Route::get("wholesale/orders", "WholesaleOrderController@index");
    Route::get("wholesale/order_details/{id}", "WholesaleOrderController@details");
    Route::post("wholesale/order/change_status", "WholesaleOrderController@change_status");

    Route::get("food/order_details/{id}", [FoodOrderController::class, 'details']);
    Route::post("food/order/change_status", [FoodOrderController::class, 'change_status']);
    Route::get("food/order_reviews", [FoodOrderController::class, 'order_reviews']);


    Route::get("reservation/orders", [ReservationOrderController::class, 'index'])->name('reservation.orders');
    Route::get("reservation/order_reviews", [ReservationOrderController::class, 'ReservationReview']);
    Route::get("reservation/order_review/verify/{id}", [ReservationOrderController::class, 'verifyReview']);
    Route::get("reservation/order_details/{id}", [ReservationOrderController::class, 'details']);
    Route::post("reservation/change_status", [ReservationOrderController::class, 'change_status']);

    Route::get("service_requests", "ServiceRequestController@index");
    Route::get("service_requests_reviews", "ServiceRequestController@service_requests_reviews");
    Route::get("verify_service_review/{id}", "ServiceRequestController@verify_service_review");
    Route::get("service_details/{id}", "ServiceRequestController@service_details");
    Route::get("wholesale_requests", "WholeSaleController@index");
    Route::get("wholesale_details/{id}", "WholeSaleController@details");
    Route::post("wholesale/accept",  'WholeSaleController@accept');
    Route::post("wholesale/reject",  'WholeSaleController@reject');
    Route::post("wholesale/cancel",  'WholeSaleController@cancel');
    Route::post("wholesale/on_the_way",'WholeSaleController@on_the_way');
    Route::post("wholesale/finish", 'WholeSaleController@finish');
    Route::get('wholesale_requests_reviews','WholeSaleController@wholesale_requests_reviews');

    Route::post("service/accept", [ServiceRequestController::class, 'accept']);
    Route::post("service/reject", [ServiceRequestController::class, 'reject']);
    Route::post("service/cancel", [ServiceRequestController::class, 'cancel']);
    Route::post("service/on_the_way", [ServiceRequestController::class, 'on_the_way']);
    Route::post("service/work_start", [ServiceRequestController::class, 'work_start']);
    Route::post("service/work_complete", [ServiceRequestController::class, 'work_complete']);
    Route::post("service/finish", [ServiceRequestController::class, 'finish']);

    Route::get("subscriptions_list", "GymSubscriptionController@index");
    Route::get("subscriptions_list_reviews", "GymSubscriptionController@subscriptions_list_reviews");
    Route::get("subscription_details/{id}", "GymSubscriptionController@subscription_details");
    Route::post("gym/orders/change_status","GymSubscriptionController@change_status");
    Route::get("verify_gym_review/{id}", "GymSubscriptionController@verify_gym_review");

    //Banner
    Route::get("banners", "BannerController@index");
    Route::match(array('GET', 'POST'), 'banner/create', 'BannerController@create');
    Route::get("banner/edit/{id}", "BannerController@edit");
    Route::post("banner/update", "BannerController@update");
    Route::delete("banner/delete/{id}", "BannerController@delete");


    Route::get('cms_pages', 'PagesController@index')->name('cms_pages');
    Route::get('page/create', 'PagesController@create')->name('cms_pages.add');
    Route::get('page/edit/{id}', 'PagesController@edit')->name('cms_pages.edit');
    Route::post('page/save', 'PagesController@save')->name('cms_pages.save');
    Route::delete('page/delete/{id}', 'PagesController@delete')->name('cms_pages.delete');
    Route::get('contact_details', 'PagesController@contact_details')->name('contact_details');
    Route::post("contact_us_setting_store", "PagesController@contact_us_setting_store")->name('contact_us_setting_store');
    Route::get('settings', 'PagesController@settings');
    Route::post("setting_store", "PagesController@setting_store")->name('setting_store');
    Route::get('prompt_face_verification', 'PagesController@prompt_face_verification');

    //FAQ
    Route::get("faq", "FaqController@index");
    Route::match(array('GET', 'POST'), 'faq/create', 'FaqController@create');
    Route::get("faq/edit/{id}", "FaqController@edit");
    Route::post("faq/update", "FaqController@update");
    Route::delete("faq/delete/{id}", "FaqController@delete");

    Route::get("help", "ContactQueryController@index");
    Route::match(array('GET', 'POST'), 'help/create', 'HelpController@create');
    Route::get("help/edit/{id}", "HelpController@edit");
    Route::post("help/update", "HelpController@update");
    Route::delete("help/delete/{id}", "HelpController@delete");

    Route::post('load_vendor', 'StoreController@load_vendor');

    Route::get('notifications', 'NotificationController@notifications')->name('notifications');
    Route::get('notifications/create', 'NotificationController@create')->name('notifications.add');
    Route::post('notifications/save', 'NotificationController@save')->name('notifications.save');
    Route::delete('notifications/delete/{id}', 'NotificationController@delete')->name('notifications.delete');
    Route::post('notifications/fetch-users', 'NotificationController@fetch_users')->name('notifications.fetch-users');

    Route::get('read/notification', 'AccountNotificationController@read_notification')->name('read.notification');
    Route::get('/account-notifications/all', 'AccountNotificationController@all')->name('account-notifications');
    Route::delete('account-notifications/delete/{id}', 'AccountNotificationController@delete')->name('account-notifications.delete');

    Route::match(array('GET', 'POST'), 'change_password', 'UsersController@change_password');
    Route::match(array('GET', 'POST'), 'change_user_password', 'UsersController@change_user_password');

    Route::get("moda_category", "ModaCategories@index");
    Route::get("moda_category/create", "ModaCategories@create");
    Route::post("moda_category/change_status", "ModaCategories@change_status");
    Route::get("moda_category/edit/{id}", "ModaCategories@edit");
    Route::delete("moda_category/delete/{id}", "ModaCategories@destroy");
    Route::post("save_moda_category", "ModaCategories@store");
    Route::match(array('GET', 'POST'), 'moda_category/sort', 'ModaCategories@sort');

    Route::post("moda_sub_category_by_category", "ModaCategories@moda_sub_category_by_category");
    Route::resource("skin_color", "SkinColor");
    Route::post("skin_color/change_status", "SkinColor@change_status");

    Route::resource("hair_color", "HairColor");
    Route::post("hair_color/change_status", "HairColor@change_status");

    Route::resource("public_business_infos", "PublicBusinessInfo");
    Route::post("public_business_infos/change_status", "PublicBusinessInfo@change_status");
    Route::resource("hash_tags", "HashTag");

    //pacakge
    Route::get("packages", "ProviderPackageController@index");
    Route::get("packages/create", "ProviderPackageController@create");
    Route::post("packages/change_status", "ProviderPackageController@change_status");
    Route::get("packages/edit/{id}", "ProviderPackageController@edit");
    Route::delete("packages/delete/{id}", "ProviderPackageController@destroy");
    Route::post("save_package", "ProviderPackageController@store")->name('save_package');

    //gym package
    Route::get("gym_packages", "GymPackages@index");
    Route::get("gym_packages/create", "GymPackages@create");
    Route::post("gym_packages/change_status", "GymPackages@change_status");
    Route::get("gym_packages/edit/{id}", "GymPackages@edit");
    Route::delete("gym_packages/delete/{id}", "GymPackages@destroy");
    Route::post("gym_save_package", "GymPackages@store")->name('gym_save_package');

    // user roles
    Route::get('user_roles/list', 'UserRoleController@index')->name('user_roles.list');
    Route::get('user_roles/create', 'UserRoleController@create')->name('user_roles.create');
    Route::get('user_roles/edit/{id}', 'UserRoleController@create')->name('user_roles.edit');
    Route::post('user_roles/submit', 'UserRoleController@submit')->name('user_roles.submit');
    Route::post('user_roles/delete/{id}', 'UserRoleController@delete')->name('user_roles.delete');
    Route::post('user_roles/get_role_list', 'UserRoleController@getroleList')->name('getRoleList');
    Route::post('user_roles/status_change/{id}', 'UserRoleController@change_status')->name('user_roles.status_change');


    Route::get("table_bookings", "TableBookingController@index")->name('table_bookings');
    Route::get("table_booking_reviews", "TableBookingController@table_booking_reviews");
    Route::get("verify_table_booking_review/{id}", "TableBookingController@verify_table_booking_review");
    
    Route::get('bad_words/list','BadWordController@index')->name('bad_words.list');
    Route::delete('bad_words/delete/{id}','BadWordController@delete')->name('bad_words.delete');
    Route::get('bad_words/create','BadWordController@create')->name('bad_words.create');
    Route::get('bad_words/create/{id}','BadWordController@create')->name('bad_words.edit');
    Route::get('bad_words/import','BadWordController@import')->name('bad_words.import');
    Route::post('bad_words/import_submit','BadWordController@import_submit')->name('bad_words.import_submit');
    Route::post('bad_words/submit','BadWordController@submit')->name('bad_words.submit');



    Route::get('restaurant-tables', 'RestaurantTablesController@index' )->name("restaurant.tables");
    Route::get("restaurant-tables/create", "RestaurantTablesController@create")->name("restaurant.tables.create");
    Route::get("restaurant-tables/edit/{id}", "RestaurantTablesController@create")->name("restaurant.tables.edit");
    Route::post('restaurant-tables', 'RestaurantTablesController@store')->name('restaurant.tables.store');
    Route::get('download-qr-pdf/{id}', 'RestaurantTablesController@downloadQRCodePdf')->name('restaurant.tables.download.qr.pdf');
    Route::get("download-qr-booking/{id}", "UsersController@downloadBookingQR")->name('qr.download.booking');
    Route::get("download-qr-drive-through/{id}", "UsersController@downloadDriveThroughQR")->name('qr.download.drive.through');
    Route::delete("restaurant-tables/delete/{id}", "RestaurantTablesController@destroy")->name("restaurant.tables.destroy");

    Route::get("orders/drive-through", [\App\Http\Controllers\admin\OrderController::class, 'driveThrough'])->name('orders.drive-through');

    Route::post("restaurant-tables/bulk", "RestaurantTablesController@bulkTables")->name("restaurant.tables.bulk");

    Route::get("restaurant-tables/download-all-qr-pdf/{id}", "RestaurantTablesController@downloadAllQRCodePdf")->name("restaurant.tables.download.all.qr.pdf");

    Route::get("commissions", "CommissionController@index")->name("commissions.index");
    Route::get("commissions/create", "CommissionController@create")->name("commissions.create");
    Route::get("commissions/edit/{id}", "CommissionController@create")->name("commissions.edit");
    Route::post('commissions', 'CommissionController@store')->name('commissions.store');
    Route::delete("commissions/delete/{id}", "CommissionController@destroy")->name("commissions.destroy");
    Route::get("download-qr-walk-in/{id}", "UsersController@downloadWalkinQR")->name('qr.download.walk-in');

    Route::get("orders/walk-in", [\App\Http\Controllers\admin\OrderController::class, 'walkInOrders'])->name('orders.walk-in');

    Route::get("earnings", "EarningsController@index")->name("earnings");

    Route::get('report/foods', [\App\Http\Controllers\admin\ReportController::class, 'foodReport'])->name('reports.food');

    Route::get('report/table-order', [\App\Http\Controllers\admin\ReportController::class, 'tableOrderReport'])->name('reports.table-order');

    Route::get('report/drive-through', [\App\Http\Controllers\admin\ReportController::class, 'driveThroughOrderReport'])->name('reports.drive-through');

    Route::get('report/walk-in', [\App\Http\Controllers\admin\ReportController::class, 'walkInOrderReport'])->name('reports.walk-in');

    Route::get('report/table-booking', [ReportController::class, 'tableBookingReport'])->name('reports.table-booking');

    Route::get("report/restaurant-commission", [ReportController::class, 'restaurantCommissionReport'])->name('reports.restaurant-commission');

    Route::get("report/gateway-commission", [ReportController::class, 'gatewayCommissionReport'])->name('reports.gateway-commission');


});

/***Vendors***/

Route::get('/vendor', 'App\Http\Controllers\vendor\LoginController@login')->name('vendor.login');
Route::post('vendor/check_login', 'App\Http\Controllers\vendor\LoginController@check_login')->name('vendor.check_login');
Route::get('/forgot-password', 'App\Http\Controllers\vendor\LoginController@forgotpassword')->name('vendor.forgot');
Route::post('vendor/check_user', 'App\Http\Controllers\vendor\LoginController@check_user')->name('vendor.check_user');

Route::namespace('App\Http\Controllers\vendor')->prefix('vendor_sign_up')->name('vendor_sign_up.')->group(function () {
    Route::resource("vendors", "VendorsController");
});

Route::namespace('App\Http\Controllers\vendor')->prefix('vendor')->middleware('vendor')->name('vendor.')->group(function () {

    Route::get('edit_profile', 'UsersController@edit_profile')->name('edit_profile');
    Route::post('edit_profile/', 'UsersController@update_profile');
    Route::get('logout', 'LoginController@logout')->name('logout');

    // wait_for_verification
    Route::get('wait_for_verification', 'UsersController@wait_for_verification')->name('wait_for_verification');

    Route::middleware('is_vendor_verified')->group(function () {

        Route::get('change-password', 'AdminController@changePassword')->name('change.password');
        Route::post('change-password', 'AdminController@changePasswordSave')->name('change.password.save');
        Route::get('dashboard', 'DashboardController@dashboard')->name('dashboard');
        Route::post('updateNotificationRead', 'DashboardController@updateNotificationRead')->name('updateNotificationRead');
        Route::get('getUnreadNotificationCount', 'DashboardController@getUnreadNotificationCount')->name('getUnreadNotificationCount');
        Route::get('/download-receipt/{order_id}', 'DashboardController@downloadReceipt')->name('download.receipt');
        
        Route::resource("vendors", "VendorsController");

        Route::post("states/get_by_country", "StatesController@get_by_country");
        Route::post("cities/get_by_state", "CitiesController@get_by_state");

        Route::get('table_settings', 'StoreController@table_settings')->name('table_settings');

        /***Stores***/
        Route::get("store", "StoreController@index");
        Route::get("store/create", "StoreController@create");
        Route::post("store/change_status", "StoreController@change_status");
        Route::post("store/verify", "StoreController@verify");
        Route::get("store/edit/{id}", "StoreController@edit");
        Route::delete("store/delete/{id}", "StoreController@destroy");
        Route::delete("store/delete_image/{id}", "StoreController@delete_image");
        Route::post("save_store", "StoreController@store");
        Route::post("store/get_by_vendor", "StoreController@get_by_vendor");

        /***storeManager***/
        Route::resource("store_managers", "StoremanagersController");
        Route::post("store_managers/change_status", "StoremanagersController@change_status");

        Route::get("privilege", "PrivilegeController@privilege");
        Route::post("save_privilege", "PrivilegeController@save_privilege");

        Route::resource("store_managers_type", "StoremanagersTypeController");

        //designation
        Route::resource("designation", "DesignationController");

        /***Products***/
        Route::post("products/loadProductAttribute", "ProductController@loadProductAttribute");
        Route::post("products/loadProductVariations", "ProductController@loadProductVariations");
        Route::post("products/linkNewAttrForProduct", "ProductController@linkNewAttrForProduct");

        Route::get("products", "ProductController@index")->name('products');

        Route::get("product/create", "ProductController@create");
        Route::post("product/add_product", "ProductController@add_product");
        Route::get("products/edit/{id}", "ProductController@create");
        Route::delete("products/delete/{id}", "ProductController@delete_product");
        Route::delete("products/delete_doc/{id}", "ProductController@delete_document");
        Route::post("products/change_status", "ProductController@change_status");
        Route::get("products_requests", "ProductController@products_requests");
        Route::get("products/add_to_product/{id}", "ProductController@add_to_product");
        Route::delete("products/delete_prd_req_doc/{id}", "ProductController@delete_prd_req_doc");
        Route::post("product/req_to_prd", "ProductController@req_to_prd");

        Route::post("products/unlinkAttrFromProduct", "ProductController@unlinkAttrFromProduct");
        Route::post("products/removeProductImage", "ProductController@removeProductImage");

        Route::get('product/export', 'ProductController@export')->name('product.export');
        Route::post('product/import', 'ProductController@import')->name('product.import');
        Route::post('product/image_upload', 'ProductController@unzip_image')->name('product.image_upload');
        Route::get('product/download_format', 'ProductController@download_format')->name('product.download_format');



        /***VendorProfile***/
        Route::get('my_profile', 'VendorsController@MyProfile');

        Route::match(array('GET', 'POST'), 'change_password', 'UsersController@change_password');

        Route::get('import_export', 'ProductImportExport@import_export')->name('import_export');
        Route::post('Excel/export', 'ProductImportExport@export_product')->name('export_product');
        Route::get('Excel/export', 'ProductImportExport@export_product')->name('export_product');
        Route::post('Excel/upload_file', 'ProductImportExport@upload_file')->name('upload_file');
        Route::get('start_import', 'ProductImportExport@start_import')->name('start_import');
        Route::post('Excel/upload_zip_file', 'ProductImportExport@upload_zip_file')->name('upload_zip_file');
        Route::post('Excel/startUnzipImage', 'ProductImportExport@startUnzipImage')->name('startUnzipImage');



        Route::get("pictures", "PicturesController@index");
        Route::post("pictures/change_status", "PicturesController@change_status");
        Route::delete("pictures/delete/{id}", "PicturesController@destroy");

        Route::get("videos", "VideosController@index");
        Route::post("videos/change_status", "VideosController@change_status");
        Route::delete("videos/delete/{id}", "VideosController@destroy");


        /* WithdrawRoutes */

        Route::get('earning',"WithdrawController@earningList")->name('earning.list');
        Route::post('submit-withdraw',"WithdrawController@submitWithdrawRequest")->name('vendor.withdraw.submit');
        Route::get('withdraw-list',"WithdrawController@index")->name('vendor.withdraw.list');

        Route::post('earning-export',"WithdrawController@earningExport");
        Route::post('service-earning-export',"WithdrawController@earningServiceProviderExport");


        Route::get('restaurant-tables', 'RestaurantTablesController@index' )->name("restaurant.tables");
        Route::get("restaurant-tables/create", "RestaurantTablesController@create")->name("restaurant.tables.create");
        Route::get("restaurant-tables/edit/{id}", "RestaurantTablesController@create")->name("restaurant.tables.edit");
        Route::post('restaurant-tables', 'RestaurantTablesController@store')->name('restaurant.tables.store');
        Route::get('download-qr-pdf/{id}', 'RestaurantTablesController@downloadQRCodePdf')->name('restaurant.tables.download.qr.pdf');

        Route::get("download-qr-booking", "UsersController@downloadBookingQR")->name('qr.download.booking');
        Route::get("download-qr-drive-through", "UsersController@downloadDriveThroughQR")->name('qr.download.drive.through');
        Route::delete("restaurant-tables/delete/{id}", "RestaurantTablesController@destroy")->name("restaurant.tables.destroy");
        Route::post("restaurant-tables/bulk", "RestaurantTablesController@bulkTables")->name("restaurant.tables.bulk");

        Route::get("restaurant-tables/download-all-qr-pdf", "RestaurantTablesController@downloadAllQRCodePdf")->name("restaurant.tables.download.all.qr.pdf");

        Route::get("download-qr-walk-in", "UsersController@downloadWalkinQR")->name('qr.download.walk-in');

    });
});


/***StoreManager***/

Route::get('/store', 'App\Http\Controllers\vendor\LoginController@login')->name('store.login');
//Route::get('/store', 'App\Http\Controllers\store\LoginController@login')->name('store.login');
Route::post('store/check_login', 'App\Http\Controllers\store\LoginController@check_login')->name('store.check_login');
Route::namespace('App\Http\Controllers\store')->prefix('store')->middleware('store')->name('store.')->group(function () {

    Route::get('change-password', 'AdminController@changePassword')->name('change.password');
    Route::post('change-password', 'AdminController@changePasswordSave')->name('change.password.save');
    Route::get('logout', 'LoginController@logout')->name('logout');
    Route::get('dashboard', 'DashboardController@dashboard')->name('dashboard');
    Route::resource("vendors", "VendorsController");

    /***Stores***/
    Route::get("store", "StoreController@index");
    Route::get("store/create", "StoreController@create");
    Route::post("store/change_status", "StoreController@change_status");
    Route::post("store/verify", "StoreController@verify");
    Route::get("store/edit/{id}", "StoreController@edit");
    Route::delete("store/delete/{id}", "StoreController@destroy");
    Route::delete("store/delete_image/{id}", "StoreController@delete_image");
    Route::post("save_store", "StoreController@store");
    Route::post("store/get_by_vendor", "StoreController@get_by_vendor");

    Route::resource("store_manager", "StoreManagerController");

    /***StoreManagerProfile***/
    Route::get('my_profile', 'StoreManagerController@MyProfile');
});


Route::get("scan-qr/booking/{id}", "App\Http\Controllers\ScanQRController@table")->name("scan-qr.table");

Route::get("scan-qr/drive/{id}", "App\Http\Controllers\ScanQRController@driveThrough")->name("scan-qr.drive");

Route::get("scan-qr/table-prebook/{id}", [App\Http\Controllers\ScanQRController::class, 'tablePreBook'])->name('scan-qr.booking');

Route::get("menu/{tableId}", [MenuController::class, 'index'])->name('table.menu');

Route::get("food/details/{id}", [MenuController::class, 'foodDetails'])->name('food.details');

Route::post("place-order/{id}", [CartController::class, 'placeOrder'])->name('place.order');

Route::get("order/success/{id}", [MenuController::class, 'afterOrder'])->name('order.success');

Route::get("terms-and-conditions", [MenuController::class, 'termsAndConditions'])->name('terms.and.conditions');

Route::get("about-us", [MenuController::class, 'aboutUs'])->name('about.us');

Route::get('cart/{id}', [CartController::class, 'index'])->name('cart.index');
Route::post('cart/add', [CartController::class, 'add'])->name('cart.add');
Route::delete('cart/remove', [CartController::class, 'remove'])->name('cart.remove');
Route::post('cart/update', [CartController::class, 'update'])->name('cart.update');

Route::post('cart/removefromcart', [CartController::class, 'removeProductFromcart'])->name('cart.removefromcart');


Route::post('cart/add_food_to_cart', [CartController::class, 'add_food_to_cart'])->name('cart.add_food_to_cart');

Route::get("scan-qr/walk-in/{id}", [App\Http\Controllers\ScanQRController::class, 'walkIn'])->name('scan-qr.walk-in');
Route::post("execute_payment", [\App\Http\Controllers\Table\PaymentController::class, 'ExecutePayment'])->name('pay.execute_payment');
Route::any("fat_payment_callback", [\App\Http\Controllers\Table\PaymentController::class, 'fat_payment_callback'])->name('pay.fat_payment_callback');
Route::any("payment_completed/{order_id}", [\App\Http\Controllers\Table\PaymentController::class, 'payment_completed'])->name('pay.payment_completed');
Route::get("pay-bill/{id}", [\App\Http\Controllers\Table\PaymentController::class, 'payBill'])->name('pay.bill');
Route::post("pay-bill", [\App\Http\Controllers\Table\PaymentController::class, 'paymentInitiate'])->name('pay.order');
Route::get("pay-bill/success/{id}", [\App\Http\Controllers\Table\PaymentController::class, 'paymentSuccess'])->name('pay.success');
Route::post("send-receipt", [\App\Http\Controllers\Table\PaymentController::class, 'sendReceipt'])->name('send.receipt');
Route::post('/submit-review', [\App\Http\Controllers\Table\PaymentController::class, 'submitReview'])->name('submit.review');

Route::post("send-tablereceipt", [\App\Http\Controllers\Table\PaymentController::class, 'sendtableReceipt'])->name('send.tablereceipt');

Route::get("download-receipt/{order_id}", [\App\Http\Controllers\Table\PaymentController::class, 'downloadReceipt'])->name('download.receipt');
Route::get("download-tablereceipt/{order_id}", [\App\Http\Controllers\Table\PaymentController::class, 'downloadtableReceipt'])->name('download.tablereceipt');

Route::get("pay-bill/cancel/{id}", [\App\Http\Controllers\Table\PaymentController::class, 'paymentCancel'])->name('pay.cancel');

Route::get("add-vehicle/{id}", [MenuController::class, 'addVehicle'])->name('add.vehicle');

Route::get("states/{id}", [MenuController::class, 'getStates'])->name('get.states');
Route::get("cities/{id}", [MenuController::class, 'getCities'])->name('get.cities');

Route::post("save-vehicle", [MenuController::class, 'saveVehicle'])->name('save.vehicle');

Route::get("table-booking/{id}", [TablePreBookController::class, 'index'])->name('table.booking');
Route::post("table-booking/slots", [TablePreBookController::class, 'showSlots'])->name('table.booking.slots');
Route::post("table-booking", [TablePreBookController::class, 'preBookTable'])->name('table.booking.store');
Route::get("table-booking/success/{id}", [TablePreBookController::class, 'afterBooking'])->name('table.booking.success');
Route::post('/table-review', [TablePreBookController::class, 'submitReview'])->name('table.review');

Route::post("call/waiter", [ScanQRController::class, 'callWaiter'])->name('table.call.waiter');