<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});


//Registration and Login
//Route::get('countries', [Api\v1\CMS::class, 'countrylist']);
Route::namespace('App\Http\Controllers\Api\v1')->prefix("v1")->middleware(['language'])->name("api.v1.")->group(function() {
    Route::post('/facematch','AwsController@detectHumans')->name('detectHumans');
    Route::post('/validate_profile_image','UsersController@validate_profile_image')->name('validate_profile_image');
    Route::post('/check_user_product_exist','UsersController@check_user_product_exist')->name('check_user_product_exist');

    Route::get('/account-types', 'ListController@getAccountTypes')->name('account-types');
    Route::get('/account-types/{type}', 'ListController@getAccountTypes')->name('account-types');
    Route::get('/activity-types/{id}', 'ListController@getActivityTypes')->name('activity-types');
    Route::get('/activity-types/{id}/{type}', 'ListController@getActivityTypes')->name('activity-types');
    Route::get('/business-types', 'ListController@getBusinessTypes')->name('business-types');
    Route::get('/vehicle-types', 'ListController@getVehicleTypes')->name('vehicle-types');

    Route::post('/create-account', 'SignupController@createAccount')->name('create-account');
    Route::get('/countries-list', 'CMS@countrylist');
    Route::post('/states-list', 'CMS@states');
    Route::post('/cities-list', 'CMS@cities');
    Route::post('/create-delivery-partner', 'SignupController@createDevliveryPartner')->name('create-delivery-partner');
    Route::post('/add-bank-details', 'SignupController@addBankDetails')->name('add-bank-details');
    Route::post('/add-bank-and-company', 'SignupController@addBankAndCompany')->name('add-bank-and-company');
    Route::post('/add-location', 'SignupController@addLocation')->name('add-location');
    Route::post('/add-vehicle-details', 'SignupController@addVehicleDetails')->name('add-vehicle-details');
    Route::post('/submit-contact-query', 'UsersController@sendContactQuery');

    //Login
    Route::post('/login', 'AuthController@signIn')->name('signIn');
    Route::post('/social_media_login', 'AuthController@social_media_login')->name('social_media_login');
    Route::post('/forgot_password_api', 'AuthController@forgot_password_api')->name('forgot_password_api');
    Route::post('/validate_otp_api', 'AuthController@validate_otp_api')->name('validate_otp_api');
    Route::post('/reset_password_api', 'AuthController@reset_password_api')->name('reset_password_api');

    Route::post('/store_details','StoreController@store_details')->name('store_details');
    Route::post('/get_deligates','StoreController@get_deligates');
    Route::post('/get_vehicle_type','StoreController@get_vehicle_type');
    Route::post('/accept_order','OrderController@accept_order');
    Route::post('/reject_order','OrderController@reject_order');
    Route::post('/init_strip_payment','OrderController@init_strip_payment');
    Route::post('/complete_payment','OrderController@complete_payment');
    Route::post('/ready_for_delivery','OrderController@ready_for_delivery');
    Route::post('/store_deliver_order','OrderController@store_deliver_order');
    Route::post('/rate_driver','OrderController@rate_driver');
    Route::post('/rate_store','OrderController@rate_store');

    Route::post('/driver_orders','OrderController@driver_orders');
    Route::post('/driver_orders_v2','OrderController@driver_orders_v2');
    Route::post('/driver_order_details','OrderController@driver_order_details');
    Route::post('/driver_accept_order','OrderController@driver_accept_order');
    Route::post('/driver_collect_order','OrderController@driver_collect_order');
    Route::post('/driver_deliver_order','OrderController@driver_deliver_order');
    Route::post('driver_profile','DriverController@my_profile')->name('driver_profile');
    Route::post('request_profile_pic_change','DriverController@request_profile_pic_change')->name('request_profile_pic_change');
    Route::post('my_reviews','DriverController@my_reviews')->name('my_reviews');
    Route::post('logout', 'AuthController@logout')->name('logout');
    Route::post('/hide_un_hide_profile', 'UsersController@hide_un_hide_profile')->name('hide_un_hide_profile');
    Route::post('/driver_mute_all_order','OrderController@driver_mute_all_order');
    Route::post('/driver_complete_order_request','OrderController@driver_complete_order_request');
    //Reservations Chalets Users
    Route::post('/reservation/products/chalets','ReservationsProductController@chalets_list')->name('reservation.products.chalets');

    Route::post('/reservation/products/chalets/show','ReservationsProductController@chalets_show')->name('reservation.products.chalet.show');

    Route::post('/reservation/chalets/checkAvailability','ReservationsProductController@chalets_checkAvailability')->name('reservation.products.chalet.checkAvailability');

    Route::post('/reservation/product_like_dislike', 'ReservationsProductController@product_like_dislike')->name('reservation.products.like_dislike');
    Route::post('/reservation/fav_list', 'ReservationsProductController@fav_list')->name('reservation.products.fav_list');

    Route::post('/reservation/liked_product', 'ReservationsProductController@likedProducts');

    Route::post('/reservation/bookings/chalets/checkout','ReservationBookingController@checkout')->name('reservation.bookings.chalet.checkout');

    Route::post('reservation/bookings/chalets/getCart','ReservationBookingController@getCart')->name('reservation.bookings.chalet.getCart');


    Route::post('/reservation/bookings/chalets/store','ReservationBookingController@chalets_store')->name('reservation.bookings.chalet.store');

    Route::post('/reservation/bookings/chalets/promo_code','ReservationBookingController@promo_code')->name('reservation.bookings.chalet.promo_code');

    Route::post('/reservation/chalets/bookings','ReservationBookingController@chalets_list')->name('reservation.bookings.chalets');

    Route::post('/reservation/bookings/chalets/show','ReservationBookingController@chalets_show')->name('reservation.bookings.chalets.show');

    Route::post('/reservation/bookings/chalets/verification_code','ReservationBookingController@chalets_verification_code')->name('reservation.bookings.chalets.verification_code');

    Route::post('/reservation/booking/chalets/payment','ReservationBookingController@chalets_make_payment')->name('reservation.bookings.chalets.make_payment');
    Route::post('/reservation/bookings/chalets/chalets_payment_init','ReservationBookingController@chalets_payment_init')->name('reservation.bookings.chalets.chalets_payment_init');
    Route::post('/reservation/bookings/chalets/chalets_payment_init_o_tab','ReservationBookingController@chalets_payment_init_o_tab')->name('reservation.bookings.chalets.chalets_payment_init_o_tab');
    Route::post('/reservation/bookings/chalets/chalets_store_o_tab','ReservationBookingController@chalets_store_o_tab')->name('reservation.bookings.chalets.chalets_store_o_tab');

    Route::post('/reservation/booking/complete_chalet_payment','ReservationBookingController@complete_chalet_payment')->name('reservation.bookings.chalets.complete_chalet_payment');

    Route::post('/reservation/booking/chalets/add_reviews','ReservationBookingController@chalets_add_reviews')->name('reservation.bookings.chalets.add_reviews');

    Route::post('/reservation/vendor/profile/show','ReservationsProductController@vendor_profile')->name('reservation.vendor.profile.show');
    //Reservations Chalets Management
    Route::post('/reservation/management/chalets','ChaletManagementController@chalets_list')->name('reservation.management.chalets');

    Route::post('/reservation/management/chalets/show','ChaletManagementController@chalets_show')->name('reservation.management.chalet.show');

    Route::post('/reservation/management/chalets/bookings','ChaletManagementController@booking_list')->name('reservation.management.chalet.bookings');

    Route::post('/reservation/management/chalets/booking_show','ChaletManagementController@booking_show')->name('reservation.management.chalet.booking_show');

    Route::post('/reservation/management/chalets/booking_show/{id}','ChaletManagementController@booking_show')->name('reservation.management.chalet.booking_show');

    Route::post('/reservation/management/chalets/booking_response','ChaletManagementController@booking_response')->name('reservation.management.chalet.booking_response');

    Route::post('/reservation/management/chalets/verification_code','ChaletManagementController@booking_verification_code')->name('reservation.management.chalets.verification_code');

    Route::post('/reservation/management/profile/details','ChaletManagementController@profile_details')->name('reservation.management.chalets.profile_details');

    Route::post('/reservation/management/reviews/list','ChaletManagementController@review_list')->name('reservation.management.chalets.reviews_list');

    Route::post('/reservation/management/balance/list','ChaletManagementController@balance_list')->name('reservation.management.chalets.balance_list');

    Route::post('/reservation/managment/profile/show','ChaletManagementController@profile_show')->name('reservation.management.chalets.profile_show');

    ///
    Route::post('/get_service_payment_data','ServiceRequestController@get_service_payment_data');
    Route::post('/service_request_payment_init','ServiceRequestController@payment_init');
    Route::post('/place_service_request','ServiceRequestController@place_service_request');
    Route::post('/payment_init_service_request_o_tab','ServiceRequestController@payment_init_service_request_o_tab');
    Route::post('/place_service_request_o_tab','ServiceRequestController@place_service_request_o_tab');
    Route::post('/my_service_requests','ServiceRequestController@my_service_requests');
    Route::post('/my_service_details','ServiceRequestController@my_service_details');
    Route::post('/provider_service_requests','ServiceRequestController@provider_service_requests');
    Route::post('/provider_service_details','ServiceRequestController@provider_service_details');
    Route::post('/accept_service_request','ServiceRequestController@accept_service_request');
    Route::post('/reject_service_request','ServiceRequestController@reject_service_request');
    Route::post('/accept_quote','ServiceRequestController@accept_quote');
    Route::post('/reject_quote','ServiceRequestController@reject_quote');
    Route::post('/on_the_way_to_site','ServiceRequestController@on_the_way_to_site');
    Route::post('/work_started','ServiceRequestController@work_started');
    Route::post('/work_completed','ServiceRequestController@work_completed');
    Route::post('/init_service_strip_payment','ServiceRequestController@init_service_strip_payment');
    Route::post('/complete_service_payment','ServiceRequestController@complete_service_payment');
    Route::post('/work_finished','ServiceRequestController@work_finished');
    Route::post('/add_cachier','UsersController@add_cachier');
    Route::post('/get_cachier','UsersController@get_cachier');
    Route::post('/get_cachier_details', 'UsersController@get_cachier_details')->name('get_cachier_details');
    Route::post('/get_default_cashier', 'UsersController@get_default_cashier')->name('get_default_cashier');
    Route::post('/set_default_cachier','UsersController@set_default_cachier');
    Route::post('/delete_cashier_account','UsersController@delete_cashier_account');

    Route::post('/update_profile','UsersController@update_profile');
    Route::post('/change_phone_number','UsersController@change_phone_number');
    Route::post('/update_banner_image','UsersController@update_banner_image');
    Route::post('/update_user_image','UsersController@update_user_image');
    Route::post('/get_provider_packages','ServiceRequestController@get_provider_packages');
    Route::post('/rate_service','ServiceRequestController@rate_service');
    Route::post('/get_provider_package_details','ServiceRequestController@get_provider_package_details');
    Route::post('/subscription_payment_init','ServiceRequestController@subscription_payment_init');
    Route::post('/subscription_payment_complete','ServiceRequestController@subscription_payment_complete');
    Route::post('/service_reviews','ServiceRequestController@service_reviews');
    Route::post('/all_reviews_list','ServiceRequestController@all_reviews_list');

    Route::post('/get_gym_packages','GymSubscriptionController@get_gym_packages');
    Route::post('/get_gym_package_details','GymSubscriptionController@get_gym_package_details');
    Route::post('/gym_details','GymSubscriptionController@gym_details');
    Route::post('/init_gym_strip_payment','GymSubscriptionController@init_gym_strip_payment');
    Route::post('/place_gym_subscription','GymSubscriptionController@place_gym_subscription');
    Route::post('/init_gym_strip_payment_o_tab','GymSubscriptionController@init_gym_strip_payment_o_tab');
    Route::post('/place_gym_subscription_otab','GymSubscriptionController@place_gym_subscription_otab');
    Route::post('/my_subscriptions','GymSubscriptionController@my_subscriptions');
    Route::post('/my_subscription_details','GymSubscriptionController@my_subscription_details');

    Route::post('/my_received_subscriptions','GymSubscriptionController@my_received_subscriptions');
    Route::post('/my_received_subscription_details','GymSubscriptionController@my_received_subscription_details');
    Route::post('/accept_gym_subscription','GymSubscriptionController@accept_gym_subscription');
    Route::post('/reject_subscription_request','GymSubscriptionController@reject_subscription_request');
    Route::post('/rate_subscription','GymSubscriptionController@rate_subscription');
});


//Route::get('countries', [Api\v1\CMS::class, 'countrylist']);
Route::namespace('App\Http\Controllers\Api\v1')->prefix("v1")->middleware(['language'])->name("api.v1.")->group(function(){
  Route::get('/countries', 'CMS@countrylist')->name('countries');
  // Route::get('/categories', 'CMS@categorylist')->name('categorylist');
  Route::match(array('GET','POST'),'/categories', 'CMS@categorylist')->name('categorylist');
  Route::post('/states', 'CMS@states')->name('states');
  Route::post('/cities', 'CMS@cities')->name('cities');
  Route::post('/add_address', 'UsersController@add_address')->name('add_address');
  Route::post('/edit_address', 'UsersController@edit_address')->name('edit_address');
  Route::post('/delete_address', 'UsersController@delete_address')->name('delete_address');
  Route::post('/set_default_address', 'UsersController@set_default_address')->name('set_default_address');
  Route::post('/list_address', 'UsersController@list_address')->name('list_address');
  Route::post('/set_default', 'UsersController@setdefault')->name('set_default');
  Route::post('/get_loged_users', 'UsersController@get_loged_users')->name('get_loged_users');
  Route::post('/get_tag_users', 'PostController@get_tag_users')->name('get_tag_users');
  Route::post('/check_hash_tag', 'PostController@check_hash_tag')->name('check_hash_tag');
  Route::post('/add_post', 'PostController@add_post')->name('add_post');
  Route::post('/discard_share', 'PostController@discard_share')->name('discard_share');
  Route::post('/like_dislike', 'PostController@like_dislike')->name('like_dislike');
  Route::post('/post_comment', 'PostController@post_comment')->name('post_comment');
  Route::post('/comment_like_dislike', 'PostController@comment_like_dislike')->name('comment_like_dislike');
  Route::post('/search_user', 'UsersController@search_user')->name('search_user');
  Route::post('/follow_unfollow_user', 'UsersController@follow_unfollow_user')->name('follow_unfollow_user');
  Route::post('/my_profile', 'UsersController@my_profile')->name('my_profile');
  Route::post('/toggle_private_profile', 'UsersController@toggle_private_profile')->name('toggle_private_profile');
  Route::post('/view_profile', 'UsersController@view_profile')->name('view_profile');
  Route::post('/view_profile_by_username', 'UsersController@view_profile_by_username')->name('view_profile_by_username');
  Route::post('/get_user_posts', 'PostController@get_user_posts')->name('get_user_posts');
  Route::post('/get_posts', 'PostController@get_posts')->name('get_posts');
  Route::post('/make_default_post', 'PostController@make_default_post')->name('make_default_post');

  Route::post('/validate_otp_phone_email_update','UsersController@validate_otp_phone_email_update');
  Route::post('/change_email','UsersController@change_email');
  Route::post('/change_password','UsersController@change_password');
  Route::post('/get_page','CMS@get_page');
  Route::post('/get_faq','CMS@get_faq');
  Route::post('/get_help','CMS@gethelp');
  Route::post('/save_unsave_post', 'PostController@save_unsave_post')->name('save_unsave_post');
  Route::post('/get_saved_posts', 'PostController@get_saved_posts')->name('get_saved_posts');
  Route::post('/remove_post', 'PostController@remove_post')->name('remove_post');
  Route::post('/hide_post', 'PostController@hide_post')->name('hide_post');
  Route::post('/get_comments', 'PostController@get_comments')->name('get_comments');
  Route::post('/accept_follow_request', 'UsersController@accept_follow_request')->name('accept_follow_request');
  Route::post('/my_followers_list', 'UsersController@my_followers_list')->name('my_followers_list');
  Route::post('/my_following_list', 'UsersController@my_following_list')->name('my_following_list');
  Route::post('/remove_follower', 'UsersController@remove_follower')->name('remove_follower');
  Route::post('/get_user_posts_list', 'PostController@get_user_posts_list')->name('get_user_posts_list');
  Route::post('/profile_search', 'PostController@profile_search')->name('profile_search');
  Route::post('/get_post_details', 'PostController@get_post_details')->name('get_post_details');
  Route::post('/others_following_list', 'UsersController@others_following_list')->name('others_following_list');
  Route::post('/others_followers_list', 'UsersController@others_followers_list')->name('others_followers_list');
  Route::post('/report_user', 'UsersController@report_user')->name('report_user');
  Route::post('/get_nearest_users', 'UsersController@get_nearest_users')->name('get_nearest_users');
  Route::post('/get_cross_by_users', 'UsersController@get_cross_by_users')->name('get_cross_by_users');
  Route::post('/mark_story_viewed', 'StoryController@mark_story_viewed')->name('mark_story_viewed');
  Route::post('/get_post_likes_list', 'PostController@get_post_likes_list')->name('get_post_likes_list');
  Route::post('/add_post_test', 'PostController@add_post_test')->name('add_post_test');
  Route::post('industry_types', 'StoreController@industry_types')->name('industry_types');
  Route::post('stores', 'StoreController@list')->name('store_list');
  Route::post('product_like', 'ProductController@product_like_dislike')->name('product_like');
  Route::post('store_like', 'StoreController@like_dislike')->name('store_like');
  Route::post('store_details', 'StoreController@store_details')->name('store_details');
  Route::post('products', 'ProductController@list')->name('products_list');
  Route::post('product_details', 'ProductController@details')->name('product_details');
  Route::post('check_otab_authorize_status', 'CartController@check_otab_authorize_status')->name('check_otab_authorize_status');
  Route::post('check_otab_charge_status', 'CartController@check_otab_charge_status')->name('check_otab_charge_status');
  Route::post('add_to_cart', 'CartController@add_to_cart')->name('add_to_cart');
  Route::post('get_cart', 'CartController@get_cart')->name('get_cart');
  Route::post('update_cart', 'CartController@update_cart')->name('update_cart');
  Route::post('delete_cart', 'CartController@delete_cart')->name('delete_cart');
  Route::post('reduce_cart', 'CartController@reduce_cart')->name('reduce_cart');
  Route::post('clear_cart', 'CartController@clear_cart')->name('clear_cart');
  Route::post('checkout', 'CartController@checkout')->name('checkout');
  Route::post('payment_init', 'CartController@payment_init')->name('payment_init');
  Route::get('/payment_response','CartController@payment_response');
  Route::get('/payment_cancel','CartController@payment_cancel');
  Route::post('/place_order','CartController@place_order');
  Route::post('/apply_coupon','CartController@apply_coupon');
  Route::post('/my_orders','OrderController@my_orders');
  Route::post('/my_received_orders','OrderController@my_received_orders');
  Route::post('/my_order_details','OrderController@my_order_details');
  Route::post('/received_order_details','OrderController@received_order_details');
  
  Route::post('fav_products', 'ProductController@fav_list')->name('products_fav_list');
  Route::post('clear_fav_products', 'ProductController@clear_fav_list')->name('clear_fav_products');
  Route::post('fav_stores', 'StoreController@fav_list')->name('store_fav_list');
  Route::post('clear_fav_stores', 'StoreController@clear_fav_list')->name('clear_fav_stores');
  Route::post('/cancel_order','OrderController@cancel_order');
  Route::post('/return_order_item','OrderController@return_order_item');
  Route::post('/wallet_payment_init','UsersController@wallet_payment_init');
  Route::post('/wallet_recharge','UsersController@wallet_recharge');
  Route::post('/wallet_details','UsersController@wallet_details');
  Route::post('/withdraw_ernings','UsersController@withdraw_ernings');
  Route::get('/bio_list', 'UsersController@bio_list')->name('bio_list');
  Route::post('/my_insight', 'UsersController@my_insight')->name('my_insight');
  Route::post('list_moda_products', 'ProductController@list_moda_products')->name('list_moda_products');
  Route::post('moda_categories', 'ModaController@moda_categories');
  Route::get('hair_colors', 'ModaController@hair_colors');
  Route::get('skin_colors', 'ModaController@skin_colors');
  Route::get('colors', 'ModaController@colors');
  Route::post('/comment_delete', 'PostController@comment_delete')->name('comment_delete');
  Route::post('add_product_to_moda', 'ModaController@add_product_to_moda');
  Route::post('my_moda', 'ModaController@my_moda');
  Route::post('previous_moda_list', 'ModaController@previous_moda_list');
  Route::post('/get_user_connection_details', 'UsersController@get_user_connection_details')->name('get_user_connection_details');
  Route::post('moda_fav', 'ModaController@moda_fav');
  Route::post('favourite_moda', 'ModaController@favourite_moda');
  Route::post('favourite_moda_products', 'ModaController@favourite_moda_products');
  Route::post('remove_fav_moda', 'ModaController@remove_fav_moda');
  Route::post('view_moda_products', 'ModaController@view_moda_products');
  Route::post('moda_product_fav', 'ModaController@moda_product_fav');
  Route::post('save_moda_color', 'ModaController@save_moda_color');
  Route::post('get_store_by_category', 'ModaController@get_store_by_category');
  Route::post('get_moda_store_categories', 'ModaController@get_moda_store_categories');

  Route::post('/get_user_posts_new', 'PostController@get_user_posts_list')->name('get_user_posts_list');
  Route::post('/get_saved_posts_new', 'PostController@get_saved_posts_new')->name('get_saved_posts_new');
  Route::post('/tage_post_search', 'PostController@tage_post_search')->name('tage_post_search');
  //Stories
  Route::post('add_story','StoryController@add_story');
  Route::post('get_my_own_stories','StoryController@get_my_own_stories');
  Route::post('remove_story','StoryController@remove_story');
  Route::post('get_stories','StoryController@get_stories');
  Route::post('get_user_stories','StoryController@get_user_stories');
  Route::post('get_story_details','StoryController@get_story_details');
  Route::post('get_story_another_user','StoryController@get_story_another_user');
  Route::post('/hide_unhide_story', 'StoryController@hide_unhide_story')->name('hide_unhide_story');
  Route::post('/block_unblock_user', 'StoryController@block_unblock_user')->name('block_unblock_user');
  Route::post('/get_message_privacy', 'UsersController@get_message_privacy')->name('get_message_privacy');
  Route::post('/update_message_settings', 'UsersController@update_message_settings')->name('update_message_settings');
  Route::post('/story_like_dislike', 'StoryController@like_dislike')->name('story_like_dislike');
  Route::post('/get_report_user_problems', 'UsersController@get_report_user_problems')->name('get_report_user_problems');
  Route::get('/get_public_business_infos', 'UsersController@get_public_business_infos')->name('get_public_business_infos');
  Route::post('/get_hash_tags','PostController@get_hash_tags');
  Route::post('/start_live', 'Wowza_Controller@start_live')->name('stop_recording');
  Route::post('/stop_recording', 'Wowza_Controller@stop_recording')->name('stop_recording');
  Route::post('/store_broadcast_hours', 'Wowza_Controller@store_broadcast_hours')->name('store_broadcast_hours');
  Route::post('/report_post', 'PostController@report_post')->name('report_post');
  Route::post('/fav_unfav_user', 'UsersController@fav_unfav_user')->name('fav_unfav_user');
  Route::post('/get_fav_users', 'UsersController@get_fav_users')->name('get_fav_users');
  Route::post('/report_story', 'StoryController@report_story')->name('report_story');
  Route::post('/mute_unmute_story', 'StoryController@mute_unmute_story')->name('mute_unmute_story');

  // food apis
  Route::get('/get_stores', 'FoodController@get_stores')->name('get_stores');
  Route::get('/get_store_details', 'FoodController@get_store_details')->name('get_store_details');
  Route::get('/get_food_categories', 'FoodController@get_food_categories')->name('get_food_categories');
  Route::get('/get_menus_by_category', 'FoodController@get_menus_by_category')->name('get_menus_by_category');
  Route::post('food/product_like_dislike', 'FoodController@product_like_dislike')->name('product_like_dislike');
  Route::post('food/fav_list', 'FoodController@fav_list')->name('food.fav_list');
  Route::post('/add_food_to_cart', 'FoodCartController@add_food_to_cart')->name('add_food_to_cart');
  Route::post('/food/reduce_cart', 'FoodCartController@reduce_cart')->name('reduce_cart');
  Route::get('/list_food_cart', 'FoodCartController@list_food_cart')->name('list_food_cart');
  Route::get('/list_food_cart_device', 'FoodCartController@list_food_cart_device')->name('list_food_cart_device');
  Route::post('apply_food_coupon', 'FoodCartController@apply_food_coupon')->name('apply_food_coupon');
  Route::post('food/delete_individual_cart_item', 'FoodCartController@delete_individual_cart_item')->name('delete_individual_cart_item');
  Route::post('food/empty_cart', 'FoodCartController@empty_cart')->name('empty_cart');

  //food checkout
  Route::post('/food/payment_init', 'FoodOrderController@payment_init')->name('food.payment_init');
  Route::post('/food/order_request', 'FoodOrderController@order_request')->name('order_request');
  Route::post('/food/payment_response', 'FoodOrderController@payment_response')->name('food.payment_response');
  Route::post('food/get_product_details', 'FoodController@get_product_details')->name('get_product_details');
  Route::post('/food/my_orders', 'FoodOrderController@my_orders')->name('food.my_orders');
  Route::post('/food/my_orders/seller', 'FoodOrderController@my_received_orders')->name('food.my_received_orders');
  Route::post('/food/order_details', 'FoodOrderController@order_details')->name('food.order_details');
  Route::post('/food/received_order_details', 'FoodOrderController@received_order_details')->name('food.received_order_details');
  Route::post('/food/download_receipt','FoodOrderController@download_receipt');
  Route::post('/food/accept_order', 'FoodOrderController@accept_order')->name('food.accept_order');
  Route::post('/food/cancel_order', 'FoodOrderController@cancel_order')->name('food.cancel_order');
  Route::post('/food/reject_order', 'FoodOrderController@reject_order')->name('food.reject_order');
  Route::post('/food/preparing_order', 'FoodOrderController@preparing_order')->name('food.preparing_order');
  Route::post('/food/driver_accept_order', 'FoodOrderController@driver_accept_order')->name('food.driver_accept_order');
  Route::post('/food/driver_collect_order', 'FoodOrderController@driver_collect_order')->name('food.driver_collect_order');
  Route::post('food/store_deliver_order', 'FoodOrderController@store_deliver_order')->name('food.store_deliver_order');
  Route::post('food/driver_deliver_order', 'FoodOrderController@driver_deliver_order')->name('food.driver_deliver_order');
  Route::post('food/driver_orders', 'FoodOrderController@driver_orders')->name('food.driver_orders');
  Route::post('food/driver_order_details', 'FoodOrderController@driver_order_details')->name('food.driver_order_details');
  Route::post('food/rate_driver', 'FoodOrderController@rate_driver')->name('food.rate_driver');
  Route::post('food/rate_store', 'FoodOrderController@rate_store')->name('food.rate_store');

  //HOtels
  Route::post('/get_hotels', 'HotelController@get_hotels')->name('get_hotels');
  Route::post('/get_room_list', 'HotelController@get_room_list')->name('get_room_list');
  Route::post('/get_room_details', 'HotelController@get_room_details')->name('get_room_details');

  //room bookings
  Route::post('/get_room_booking_dates', 'RoomBookingController@get_room_booking_dates')->name('get_room_booking_dates');
  Route::post('/save_booking_dates', 'RoomBookingController@save_booking_dates')->name('save_booking_dates');
  Route::post('/room/checkout', 'RoomBookingController@checkout')->name('checkout');
  Route::post('/room/delete_single_booking', 'RoomBookingController@delete_single_booking')->name('delete_single_booking');
  Route::post('/room/delete_all_booking', 'RoomBookingController@delete_all_booking')->name('delete_all_booking');

  //place order
  Route::post('/room/payment_init_hotel', 'RoomBookingController@payment_init_hotel')->name('payment_init_hotel');
  Route::post('/room/place_order', 'RoomBookingController@place_order')->name('place_order');
  Route::post('/hotel/init_payment', 'RoomBookingController@init_payment')->name('hotel.init_payment');
  Route::post('/room/payment_init_hotel_o_tab', 'RoomBookingController@payment_init_hotel_o_tab')->name('payment_init_hotel_o_tab');
  Route::post('/room/place_order_o_tab', 'RoomBookingController@place_order_o_tab')->name('place_order_o_tab');


  Route::post('/hotel/bookings', 'HotelBookingController@index')->name('hotel.bookings');
  Route::post('/hotel/booking_detail', 'HotelBookingController@show')->name('hotel.booking_show');
  Route::post('/hotel/booking_make_payment', 'HotelBookingController@booking_make_payment')->name('hotel.booking_make_payment');
  Route::post('/room/add_reviews', 'HotelBookingController@room_add_reviews')->name('hotel.room_add_reviews');
  Route::post('/hotel/add_reviews', 'HotelBookingController@hotel_add_reviews')->name('hotel.hotel_add_reviews');
  Route::post('/hotel/cancel_booking', 'HotelBookingController@cancel_booking')->name('hotel.cancel_booking');

  //seller
  Route::post('/hotel/booking_verification_code', 'HotelBookingController@booking_verification_code')->name('hotel.booking_verification_code');
  Route::post('/hotel/accept_booking', 'HotelBookingController@accept_booking')->name('hotel.accept_booking');
  Route::post('/hotel/reject_booking', 'HotelBookingController@reject_booking')->name('hotel.reject_booking');
  Route::post('/hotel/seller/bookings', 'HotelBookingController@seller_index')->name('hotel.seller.bookings');
  Route::post('/hotel/seller/booking_detail', 'HotelBookingController@seller_show')->name('hotel.seller.booking_show');

  //reservation profile
  Route::post('/reservation/seller/profile', 'ReservationSellerProfileController@index')->name('reservation.profile');
  Route::post('/reservation/seller/reviews', 'ReservationSellerProfileController@reviews')->name('reservation.reviews');

  //playground
  Route::post('/ground/get_vendors', 'PlaygroundController@get_playground_vendors')->name('get_playground_vendors');
  Route::post('/ground/get_ground_list', 'PlaygroundController@get_ground_list')->name('get_ground_list');
  Route::post('/ground/get_ground_details', 'PlaygroundController@get_ground_details')->name('get_ground_details');
  Route::post('/ground/toggle_fav', 'PlaygroundController@toggle_fav')->name('toggle_fav');
  Route::post('/ground/fav_list', 'PlaygroundController@fav_list')->name('fav_list');

  //ground bookings
  Route::post('/ground/get_booking_dates', 'PlaygroundBookingController@get_booking_dates')->name('ground.get_booking_dates');
  Route::post('/ground/save_booking_dates', 'PlaygroundBookingController@save_booking_dates')->name('ground.save_booking_dates');
  Route::post('/ground/checkout', 'PlaygroundBookingController@checkout')->name('ground.checkout');
  Route::post('/ground/place_order', 'PlaygroundBookingController@place_order')->name('ground.place_order');
  Route::post('/ground/bookings', 'PlaygroundBookingController@index')->name('ground.bookings');
  Route::post('/ground/booking_detail', 'PlaygroundBookingController@show')->name('ground.booking_show');
  Route::post('/ground/init_payment', 'PlaygroundBookingController@init_payment')->name('ground.init_payment');
  Route::post('/ground/payment_init_ground', 'PlaygroundBookingController@payment_init_ground')->name('ground.payment_init_ground');
  Route::post('/ground/booking_complete_payment', 'PlaygroundBookingController@booking_complete_payment')->name('ground.booking_complete_payment');
  Route::post('/ground/add_reviews', 'PlaygroundBookingController@ground_add_reviews')->name('ground.ground_add_reviews');
  Route::post('/ground/cancel_booking', 'PlaygroundBookingController@cancel_booking')->name('ground.cancel_booking');
  Route::post('/ground/payment_init_ground_o_tab', 'PlaygroundBookingController@payment_init_ground_o_tab')->name('ground.payment_init_ground_o_tab');
  Route::post('/ground/place_order_o_tab', 'PlaygroundBookingController@place_order_o_tab')->name('ground.place_order_o_tab');

  //playground seller
  Route::post('/ground/booking_verification_code', 'PlaygroundBookingController@booking_verification_code')->name('ground.booking_verification_code');
  Route::post('/ground/accept_booking', 'PlaygroundBookingController@accept_booking')->name('ground.accept_booking');
  Route::post('/ground/reject_booking', 'PlaygroundBookingController@reject_booking')->name('ground.reject_booking');
  Route::post('/ground/seller/bookings', 'PlaygroundBookingController@seller_index')->name('ground.seller.bookings');
  Route::post('/ground/seller/booking_detail', 'PlaygroundBookingController@seller_show')->name('ground.seller.booking_show');

  //whole sale products

  Route::post('wholesale_products', 'WholeSaleProductController@list')->name('wholesale_products_list');
  Route::post('wholesale_product_details', 'WholeSaleProductController@details')->name('wholesale_product_details');
  Route::post('place_wholesale_request', 'WholeSaleProductController@place_wholesale_request')->name('place_wholesale_request');
  Route::post('my_wholesale_requests', 'WholeSaleProductController@my_wholesale_requests')->name('my_wholesale_requests');
  Route::post('my_wholesale_request_details', 'WholeSaleProductController@my_wholesale_request_details')->name('my_wholesale_request_details');
  Route::post('store_wholesale_requests', 'WholeSaleProductController@store_wholesale_requests')->name('store_wholesale_requests');
  Route::post('store_wholesale_request_details', 'WholeSaleProductController@store_wholesale_request_details')->name('store_wholesale_request_details');
  Route::post('accept_wholesale_request', 'WholeSaleProductController@accept_wholesale_request')->name('accept_wholesale_request');
  Route::post('reject_wholesale_request', 'WholeSaleProductController@reject_wholesale_request')->name('reject_wholesale_request');
  Route::post('accept_wholesale_quote', 'WholeSaleProductController@accept_wholesale_quote')->name('accept_wholesale_quote');
  Route::post('reject_wholesale_quote', 'WholeSaleProductController@reject_wholesale_quote')->name('reject_wholesale_quote');
  Route::post('init_wholesale_strip_payment', 'WholeSaleProductController@init_wholesale_strip_payment')->name('init_wholesale_strip_payment');
  Route::post('complete_wholesale_payment', 'WholeSaleProductController@complete_wholesale_payment')->name('complete_wholesale_payment');
  Route::post('wholesale_ready_for_delivery', 'WholeSaleProductController@wholesale_ready_for_delivery')->name('wholesale_ready_for_delivery');
  Route::post('wholesale_order_delivered', 'WholeSaleProductController@wholesale_order_delivered')->name('wholesale_order_delivered');
  Route::post('rate_request', 'WholeSaleProductController@rate_request')->name('rate_request');

  Route::post('get_deligate_payment_data', 'DeligateServicesController@get_deligate_payment_data')->name('get_deligate_payment_data');
  Route::post('deligate_payment_init', 'DeligateServicesController@deligate_payment_init')->name('deligate_payment_init');
  Route::post('get_deligate_services', 'DeligateServicesController@get_deligate_services')->name('get_deligate_services');
  Route::post('place_deligate_service_request', 'DeligateServicesController@place_deligate_service_request')->name('place_deligate_service_request');
  Route::post('place_deligate_service_request_o_tab', 'DeligateServicesController@place_deligate_service_request_o_tab')->name('place_deligate_service_request_o_tab');
  Route::post('get_user_deligate_service_requests', 'DeligateServicesController@get_user_deligate_service_requests')->name('get_user_deligate_service_requests');
  Route::post('get_driver_deligate_service_requests', 'DeligateServicesController@get_driver_deligate_service_requests')->name('get_driver_deligate_service_requests');
  Route::post('get_driver_deligate_service_requests_new_order', 'DeligateServicesController@get_driver_deligate_service_requests_new_order')->name('get_driver_deligate_service_requests_new_order');
  Route::post('get_user_deligate_service_request_details', 'DeligateServicesController@get_user_deligate_service_request_details')->name('get_user_deligate_service_request_details');
  Route::post('get_driver_deligate_service_request_details', 'DeligateServicesController@get_driver_deligate_service_request_details')->name('get_driver_deligate_service_request_details');
  Route::post('driver_accept_deligate_service_request', 'DeligateServicesController@driver_accept_deligate_service_request')->name('driver_accept_deligate_service_request');
  Route::post('driver_add_bill_details', 'DeligateServicesController@driver_add_bill_details')->name('driver_add_bill_details');
  Route::post('deligate_service_init_strip_payment', 'DeligateServicesController@init_strip_payment')->name('deligate_service_init_strip_payment');
  Route::post('deligate_service_complete_payment', 'DeligateServicesController@complete_payment')->name('deligate_service_complete_payment');
  Route::post('deligate_driver_ontheway', 'DeligateServicesController@driver_onthe_way')->name('deligate_driver_ontheway');
  Route::post('driver_deliver_the_request', 'DeligateServicesController@driver_deliver_the_request')->name('driver_deliver_the_request');
  Route::post('rate_deligate_order', 'DeligateServicesController@rate_deligate_order')->name('rate_deligate_order');


  Route::post('get_aminity_list', 'SearchController@get_aminity_list')->name('get_aminity_list');
  Route::post('filter_data', 'SearchController@filter_data')->name('filter_data');
  Route::post('get_city_list', 'SearchController@get_city_list')->name('get_city_list');

  Route::post('/switch_user','UsersController@switch_user')->name('switch_user');
  Route::post('/get_table_positions','TableBookingController@get_table_positions')->name('get_table_positions');
  Route::post('/get_slots','TableBookingController@get_slots')->name('get_slots');
  Route::post('/table_booking_payment_init','TableBookingController@table_booking_payment_init')->name('table_booking_payment_init');
  Route::post('/place_booking','TableBookingController@place_booking')->name('place_booking');
  Route::post('/my_bookings','TableBookingController@my_bookings')->name('my_bookings');
  Route::post('/my_booking_details','TableBookingController@my_booking_details')->name('my_booking_details');
  Route::post('/toggle_table_booking_enable','UsersController@toggle_table_booking_enable')->name('toggle_table_booking_enable');
  Route::post('/table_booking_payment_init_o_tab','TableBookingController@table_booking_payment_init_o_tab')->name('table_booking_payment_init_o_tab');
  Route::post('/place_booking_o_tab','TableBookingController@place_booking_o_tab')->name('place_booking_o_tab');

  Route::post('/my_received_bookings','TableBookingController@my_received_bookings')->name('my_received_bookings');
  Route::post('/my_received_booking_details','TableBookingController@my_received_booking_details')->name('my_received_booking_details');
  Route::post('/accept_table_booking','TableBookingController@accept_table_booking')->name('accept_table_booking');
  Route::post('/reject_table_booking','TableBookingController@reject_table_booking')->name('reject_table_booking');
  Route::post('/complete_table_booking','TableBookingController@complete_table_booking')->name('complete_table_booking');
  Route::post('/add_table_review','TableBookingController@add_table_review')->name('add_table_review');


  Route::post('/store_tables', 'UsersController@store_tables')->name('store_tables');
  Route::post('/table_order_details', 'UsersController@table_order_details')->name('table_order_details');
  Route::post('/close_waiter_request', 'UsersController@close_waiter_request')->name('close_waiter_request');

});

Route::namespace('App\Http\Controllers\Api\v1')->prefix("v1/auth")->middleware(['language'])->name("api.v1.auth")->group(function(){
  Route::post('signup', 'AuthController@signup')->name('signup');
  Route::post('resend_code', 'AuthController@resend_code')->name('resend_code');
  Route::post('confirm_code', 'AuthController@confirm_code')->name('confirm_code');
  Route::post('email_login', 'AuthController@email_login')->name('email_login');
  Route::post('mobile_login', 'AuthController@mobile_login')->name('mobile_login');
  Route::post('social_login', 'AuthController@social_login')->name('social_login');
  Route::post('common_login', 'AuthController@common_login')->name('common_login');

  Route::post('resend_phone_code', 'AuthController@resend_phone_code')->name('resend_phone_code');
  Route::post('confirm_phone_code', 'AuthController@confirm_phone_code')->name('confirm_phone_code');
  Route::post('get_user_by_token', 'AuthController@get_user_by_token')->name('get_user_by_token');
  Route::post('/forgot_password','AuthController@forgot_password');
  Route::post('/reset_password','AuthController@reset_password');
  Route::post('/resend_forgot_password_otp','AuthController@resend_forgot_password_otp');

  Route::post('switch_account', 'AuthController@switch_account')->name('switch_account');
  Route::post('delete_account', 'AuthController@delete_account')->name('delete_account');
});


Route::namespace('App\Http\Controllers\Api\v2')->prefix("v2")->middleware(['language'])->name("api.v2.")->group(function() {

    Route::post('/create-account', 'SignupController@createAccount')->name('create-account');
    Route::post('/add-bank-details', 'SignupController@addBankDetails')->name('add-bank-details');
    Route::post('/add-bank-and-company', 'SignupController@addBankAndCompany')->name('add-bank-and-company');
    Route::post('/add-vehicle-details', 'SignupController@addVehicleDetails')->name('add-vehicle-details');
    Route::post('/add-location', 'SignupController@addLocation')->name('add-location');

    Route::post('/register-confirm', 'SignupController@userRegisterConfirm')->name('register-confirm');
    Route::post('/create-delivery-partner', 'SignupController@createDevliveryPartner')->name('create-delivery-partner');
    

}); 

Route::namespace('App\Http\Controllers\Api\v2')->prefix("v2/auth")->middleware(['language'])->name("api.v2.auth")->group(function(){
  
});
