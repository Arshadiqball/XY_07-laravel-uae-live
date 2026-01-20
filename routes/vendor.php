<?php

use App\Http\Controllers\vendor\ReportController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\vendor\OrderController;
use App\Http\Controllers\vendor\GymOrderController;
use App\Http\Controllers\vendor\FoodOrderController;
use App\Http\Controllers\vendor\FoodProductController;
use App\Http\Controllers\vendor\ServiceOrderController;
use App\Http\Controllers\vendor\WholesaleOrderController;
use App\Http\Controllers\vendor\ReservationOrderController;
use App\Http\Controllers\vendor\WholesaleProductController;
use App\Http\Controllers\vendor\ReservationsProductController;
use App\Http\Controllers\vendor\ReservationsGymPackageController;
use App\Http\Controllers\vendor\UsersController;


Route::prefix('vendor')->middleware(['vendor', 'is_vendor_verified'])->name('vendor.')->group(function () {
    Route::get("table_settings", [UsersController::class, 'table_settings'])->name('table_settings');
    Route::post("update_table_settings", [UsersController::class, 'update_table_settings'])->name('update_table_settings');
    Route::get("table_bookings", [FoodOrderController::class, 'table_bookings'])->name('table_bookings');

    Route::post("accept_table_booking", [FoodOrderController::class, 'accept_table_booking'])->name('accept_table_booking');
    Route::post("reject_table_booking", [FoodOrderController::class, 'reject_table_booking'])->name('reject_table_booking');
    Route::post("complete_booking", [FoodOrderController::class, 'complete_table_booking'])->name('complete_booking');
    Route::get("order_reviews", [FoodOrderController::class, 'order_reviews'])->name('order_reviews');
    // products routes
    //restaurant
    Route::get("food/products", [FoodProductController::class, 'index'])->name('food.products');
    Route::get("food_product/create/{store_id?}", [FoodProductController::class, "create"])->name('food_products.create');
    Route::post("food_product/add_product", [FoodProductController::class, "add_product"])->name('food_product.add_product');
    Route::get("food_products/edit/{id}", [FoodProductController::class, "create"])->name('food_products.edit');
    Route::delete("food_products/delete/{id}", [FoodProductController::class, "delete_product"])->name('food_products.delete');
    Route::delete("food_products/delete_doc/{id}", [FoodProductController::class, "delete_document"]);
    Route::post("food_products/change_status", [FoodProductController::class, "change_status"])->name('food_products.change_status');
    Route::post("food_products/removeProductImage", [FoodProductController::class, "removeProductImage"]);
    //food heading
    Route::get('food_product/comboRow', [FoodProductController::class, 'comboRow'])->name('food_product.combo.row');
    
    Route::get('food_product/itemRow', [FoodProductController::class, 'itemRow'])->name('food_product.item.row');
    Route::post('food_product/heading', [FoodItemsController::class, 'storeHeading'])->name('food_product.heading.store');
    Route::post('food_product/items', [FoodItemsController::class, 'storeItems'])->name('food_product.items.store');
    //reservation
    Route::get("reservations_products/slots", [ReservationsProductController::class, "getSlots"])->name('reservation.product.slots');
    Route::post("reservations_products/update_slots", [ReservationsProductController::class, "update_slots"])->name('reservation.product.update_slots');
    Route::get("reservations_products/", [ReservationsProductController::class, "list"])->name('reservation.products');
    Route::get("reservations_products/create/", [ReservationsProductController::class, "create"])->name('reservations.product.create');
    Route::get("reservations_products/edit/{id}", [ReservationsProductController::class, "edit"])->name('reservations.product.edit');
    Route::delete("reservations_products/delete/{id}", [ReservationsProductController::class, "delete"])->name('reservations.product.delete');
    Route::post("reservations_products/store", [ReservationsProductController::class, "store"])->name('reservations.product.store');
    Route::post("reservations_products/update", [ReservationsProductController::class, "update"])->name('reservations.product.update');
    Route::post("reservations_products/status", [ReservationsProductController::class, "status"])->name('reservations.product.status');
    Route::post("reservations_products/remove_content", [ReservationsProductController::class, "remove_content"])->name('reservation.product.remove.content');
    Route::post("reservations_products/fields", [ReservationsProductController::class, "product_fields"])->name('get_activity.fields');
    Route::post("get_activities", "ActivityTypeController@get_activities")->name('get_activities');
    //gym routes
    Route::get("reservations/gym/packages/create/{id?}", [ReservationsGymPackageController::class, 'create'])->name('reservation.gym.packages.create');
    Route::delete("reservations/gym/packages/delete/{id}", [ReservationsGymPackageController::class, 'delete'])->name('reservation.gym.packages.delete');
    Route::post("reservations/gym/packages/store", [ReservationsGymPackageController::class, 'store'])->name('reservation.gym.packages.store');
    Route::get("reservations/gym/packages/", [ReservationsGymPackageController::class, 'list'])->name('reservation.gym.packages');


    //orders
    // normal orders 
    Route::get("orders", [OrderController::class, 'index'])->name('orders');
    Route::get("order_details/{id}", [OrderController::class, 'details']);
    Route::post("order/change_status", [OrderController::class, 'change_status']);
    Route::post("order/change_return_status", [OrderController::class, 'change_return_status']);
    Route::post("order/cancel_order", [OrderController::class, 'cancel_order']);
    Route::get("order_edit/{id}", [OrderController::class, 'edit_order']);
    //food orders
    Route::get("food/orders", [FoodOrderController::class, 'index'])->name('food.orders');
    Route::get("food/order_details/{id}", [FoodOrderController::class, 'details']);
    Route::post("food/order/change_status", [FoodOrderController::class, 'change_status']);
    //reservation orders
    Route::get("reservation/orders", [ReservationOrderController::class, 'index'])->name('reservation.orders');
    Route::get("reservation/order_details/{id}", [ReservationOrderController::class, 'details']);
    Route::post("reservation/change_status", [ReservationOrderController::class, 'change_status']);
    //gym orders
    Route::get("gym/orders", [GymOrderController::class, 'index'])->name('gym.orders');
    Route::get("gym/subscription_details/{id}", [GymOrderController::class, 'details']);
    Route::get("gym/subscription_details/{id}", [GymOrderController::class, 'details']);
    Route::post("gym/orders/change_status", [GymOrderController::class, 'change_status']);
    //service orders
    Route::get("service/orders", [ServiceOrderController::class, 'index'])->name('service.orders');
    Route::get("service/order_details/{id}", [ServiceOrderController::class, 'details']);
    Route::post("service/accept", [ServiceOrderController::class, 'accept']);
    Route::post("service/reject", [ServiceOrderController::class, 'reject']);
    Route::post("service/cancel", [ServiceOrderController::class, 'cancel']);
    Route::post("service/on_the_way", [ServiceOrderController::class, 'on_the_way']);
    Route::post("service/work_start", [ServiceOrderController::class, 'work_start']);
    Route::post("service/work_complete", [ServiceOrderController::class, 'work_complete']);
    Route::post("service/finish", [ServiceOrderController::class, 'finish']);

    //wholesale
    Route::get("wholesale/orders", [WholesaleOrderController::class, 'index'])->name('wholesale.orders');
    Route::get("wholesale/order_details/{id}", [WholesaleOrderController::class, 'details']);
    Route::post("wholesale/order/change_status", [WholesaleOrderController::class, 'change_status']);


    //wholesale products
    Route::get("wholesale_products", [WholesaleProductController::class, "index"])->name('wholesale.products');
    Route::get("wholesale_products/create", [WholesaleProductController::class, "create"]);
    Route::post("wholesale_products/change_status", [WholesaleProductController::class, "change_status"]);
    Route::get("wholesale_products/edit/{id}", [WholesaleProductController::class, "edit"]);
    Route::delete("wholesale_products/delete/{id}", [WholesaleProductController::class, "destroy"]);
    Route::post("save_wholesale_products", [WholesaleProductController::class, "store"]);
    Route::post("wholesale_products/removeProductImage", [WholesaleProductController::class, "removeProductImage"]);

    Route::get("food/orders/drive-through", [FoodOrderController::class, 'driveThrough'])->name('food.orders.drive-through');

    Route::get("food/orders/walk-in", [FoodOrderController::class, 'walkIn'])->name('food.orders.walk-in');

    Route::get("food/order/{order_id}", [FoodOrderController::class, 'getOrderDetails'])->name('food.order.get');

    // food category routes
    Route::get("food_category", [\App\Http\Controllers\vendor\FoodCategoryController::class, "index"])->name('food_category');
    Route::post('food_category/sortdragendrop', [\App\Http\Controllers\vendor\FoodCategoryController::class, 'sortdragendrop']);

    Route::get("food_category/create", [\App\Http\Controllers\vendor\FoodCategoryController::class, "create"]);
    Route::post("food_category/change_status", [\App\Http\Controllers\vendor\FoodCategoryController::class, "change_status"]);
    Route::get("food_category/edit/{id}", [\App\Http\Controllers\vendor\FoodCategoryController::class, "edit"]);
    Route::delete("food_category/delete/{id}", [\App\Http\Controllers\vendor\FoodCategoryController::class, "destroy"]);
    Route::post("save_food_category", [\App\Http\Controllers\vendor\FoodCategoryController::class, "store"]);
    Route::match(array('GET', 'POST'), 'food_category/sort', 'FoodCategoryController@sort');


    Route::get('report/foods', [ReportController::class, 'foodReport'])->name('reports.food');

    Route::get('report/table-order', [ReportController::class, 'tableOrderReport'])->name('reports.table-order');

    Route::get('report/drive-through', [ReportController::class, 'driveThroughOrderReport'])->name('reports.drive-through');

    Route::get('report/walk-in', [ReportController::class, 'walkInOrderReport'])->name('reports.walk-in');

    Route::get('report/table-booking', [ReportController::class, 'tableBookingReport'])->name('reports.table-booking');

    Route::get("report/restaurant-commission", [ReportController::class, 'restaurantCommissionReport'])->name('reports.restaurant-commission');


});
Route::get('food_product/combo_list', [FoodProductController::class, 'combo_list'])->name('food_product.combo.combo_list');
