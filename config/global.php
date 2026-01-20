<?php

$config['server_mode']                  = 'live'; //live

$config['site_name']                                    = env("APP_NAME",'LIveMarket');
$config['date_timezone']								= 'Asia/Dubai';
$config['datetime_format']								= 'M d, Y h:i A';
$config['date_format']									= 'M d, Y';
$config['date_format_excel']							= 'd/m/Y';
$config['default_currency_code']						= 'AED';

$config['upload_bucket']						        = 'public';//'s3';//s3
$config['upload_path']              					= 'storage/';
$config['user_image_upload_dir']    					= 'users/';
$config['company']    					                = 'company/';
$config['category_image_upload_dir']    				= 'category/';
$config['food_category_image_upload_dir']    				= 'food_category/';
$config['deligates_upload_dir']                         = 'deligates/';
$config['facilities_upload_dir']                        = 'facilities/';
$config['product_image_upload_dir']    				    = 'products/';
$config['reservation_product_upload_dir']               = 'reservation_products/';
$config['post_image_upload_dir']    				    = 'posts/';
$config['banner_image_upload_dir']                      = 'banner_images/';
$config['service_image_upload_dir']                      = 'service_requests/';


//activity type
$config['activity_image_upload_dir']    				    = 'activity_type';

//order status
$config['order_status_pending']                                 = 0;
$config['order_status_accepted']                                = 1;
$config['order_payment_completed']                              = 2;


$config['order_status_ready_for_delivery']                      = 3;
$config['order_status_driver_accepted']                         = 4;
$config['order_status_dispatched']                              = 5;
$config['order_status_delivered']                               = 6;
$config['order_status_cancelled']                               = 10;
$config['order_status_returned']                               = 11;
$config['order_status_rejected']                               = 12;

//service status
$config['service_status_pending']                               = 0;
$config['service_status_rejected']                              = 11;
$config['service_quote_added']                                  = 1;
$config['service_quote_accepted']                               = 2;
$config['service_quote_rejected']                               = 10;
$config['service_location_added']                               = 3;
$config['service_on_the_way']                                   = 4;
$config['service_work_started']                                 = 5;
$config['service_work_completed']                               = 6;
$config['service_payment_completed']                            = 7;
$config['service_service_completed']                            = 8;

//wholesale status
$config['wholesale_status_pending']                               = 0;
$config['wholesale_status_rejected']                              = 11;
$config['wholesale_quote_added']                                  = 1;
$config['wholesale_quote_accepted']                               = 2;
$config['wholesale_quote_rejected']                               = 10;
$config['wholesale_on_the_way']                                   = 4;
$config['wholesale_completed']                                    = 5;
$config['wholesale_payment_completed']                            = 3;

//gym status
$config['gym_status_pending']                               = 0;
$config['gym_status_cancelled']                             = 10;
$config['gym_status_rejected']                              = 11;
$config['gym_status_completed']                             = 1;


//Chalet Status
$config['booking_status_waiting_for_confirmation']             = 0;
$config['booking_status_booking_confirmed']                    = 1;
$config['booking_status_wait_for_schedule']                    = 2;
$config['booking_status_reserved']                             = 3;
$config['booking_status_completed']                            = 4;
$config['booking_status_rejected']                             = 5;
$config['reservation_status_cancelled']                        = 6;

//deligate service status
$config['deligate_status_waiting_for_confirmation']             = 0;
$config['deligate_status_booking_confirmed']                    = 1;
$config['deligate_status_waiting_for_payment']                    = 2;
$config['deligate_status_payment_completed']                             = 3;
$config['deligate_status_on_the_way']                             = 4;
$config['deligate_status_delivered']                             = 5;
$config['deligate_status_cancelled']                             = 6;
$config['deligate_status_rejected']                             = 7;
$config['deligate_status_auto_rejected']                             = 11;
//table booking status
$config['table_booking_status_pending']                               = 0;
$config['table_booking_status_accepted']                              = 1;
$config['table_booking_status_rejected']                              = 11;
$config['table_booking_status_completed']                             = 4;

$config['driver_alloted_order_status_pending']             = 0;
$config['driver_alloted_order_status_accepted']            = 1;
$config['driver_alloted_order_status_rejected']            = 2;
$config['driver_alloted_order_status_no_response']         = 3;
$config['driver_alloted_order_status_completed']           = 4;

$config['order_prefix']                                 = 'TG-';
$config['table_booking_prefix']                                 = 'TG-TB-';

$config['product_image_width']              			= '7680';
$config['product_image_height']              			= '4320';

$config['wowza_key']                              = 'eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9.eyJhdWQiOiI5NTU3NzEwZS0yYzhlLTQ1MDgtOTEwOS1hZWMxNTEwODAxY2UiLCJqdGkiOiI1N2M3ZDk5MDRhMDYwY2ZlNGQ0NjBjYmI3ZTI2NGE3NTAwYzU1Y2FjMzdkNWI0MDI0YTg0Njk5NzQxYzAyMjZjYjY1ODlmZDc4YmJhZTczYyIsImlhdCI6MTY2MzA0MDA3MywibmJmIjoxNjYzMDQwMDczLCJleHAiOjIyOTQxOTIwNzMsInN1YiI6Ik9VLTRmMjQzYTM2LThjZTItNDcyYS04MDhlLWE3Njg2NDE4MzViOCJ9.s4TXFbAO1J-MqfxxT7Bw3x8Ohjm6tmPvcZemcs6whQIP1LHPb4BPcDVlqt8HnsGnpWgI0DMARmxpOHR1d43nOYAxgBekIgPZn59BHB8gb-ovKvdOkqXYu7u1olvxPfs0tpJ1w_ey-3oxaeVdLIbYtSiyvB8KALN90Xpy1ueSyhcAdtulfRlcwUj5cXZkaeMJleCujpU7X_NSvAHG1xjAKk0yd3Tt9bt4a71VpP7B8wpkaSsf1vQ_PQphfFgEG0xqPOeTxPPIUUIHLfC46vVDySh8Kgo0Hxm1ZXRB0futXf8h6bCvB3HPIOzmdmUUtrmK_XRfkARPYRF5yserjX7vJ8674fqMyusroIBRfErlw5aDHnh4VKlLuZAIlizYlnoTWdF1cFCntTnsTo_tso0LjAFP-eAShitrSAzsAnJvymsXjslIBQdPixtNY32f8srowxnFqXY52UHEfae1jmZk-6F5TjxU7n6dCjaIukVJ_uOmpIq9crhE2wB5jQVkgQHJWEQpSsQ2q1Mob4OWhTPHT6xCsce3R0vS4dnHfreLMF5jRFnugH9vUurwNul3miDMFjzSVhU788xudLAmCcIFnfbozms2KjeijstpiH77BCD8-NNZzXAlcJLAfpYZxyacQaEAseEPnCCxiZPTrB7ccxStVh6DXLMo8ewnXjEWWp8';
$config['wowza_token_name']                       ='api_token_v1';

$config['message_privacy']                        = [
    '1'     =>  '24 Hours',
    '7'     =>  '7 Days',
    '90'    =>  '90 Days',
    '999999' =>  'Off'
];

$config['report_user_problems']                        = [
    '1'    =>  'Nudity or sexual activity',
    '2'    =>  'Hate speach or symbols',
    '3'    =>  'Scam or fraud',
    '4'    =>  'Violence or dangerous organisations',
    '5'    =>  'Sale of illegal or regulated goods',
    '6'    =>  'Bullying or harassment',
    '7'    =>  'Pretending to be someone else',
];

if (!defined('OWN_DELIGATE_ID')) {
    define('OWN_DELIGATE_ID', 2);
}

if (!defined('COMERCIAL_CENTER_USER_TYPE_ID')) {
    define('COMERCIAL_CENTER_USER_TYPE_ID', 1);
}
if (!defined('SERIVICE_PROVIDER_USER_TYPE_ID')) {
    define('SERIVICE_PROVIDER_USER_TYPE_ID', 4);
}
if (!defined('RESERVATION_USER_TYPE_ID')) {
    define('RESERVATION_USER_TYPE_ID', 2);
}
if (!defined('INDIVIDUAL_USER_TYPE_ID')) {
    define('INDIVIDUAL_USER_TYPE_ID', 3);
}

if (!defined('WHOLESALER_USER_TYPE_ID')) {
    define('WHOLESALER_USER_TYPE_ID', 5);
}

if (!defined('DRIVER_USER_TYPE_ID')) {
    define('DRIVER_USER_TYPE_ID', 6);
}

if (!defined('GYM_ACTIVITY_TYPE_ID')) {
    define('GYM_ACTIVITY_TYPE_ID', 16);
}






$config['limit_distance'] = 60; //km
$config['limit_distance_crossby'] = 20; //km

$config['paytab_profile_id'] = 104462;
$config['paytab_auth_key'] = 'SZJN6NDLGW-JHBZHHKWKG-BMRJZHTTT2';

 //$config['o_tab_sk_key']='sk_test_j9PWsbBvtFVxzy2fm4cSA8Y0';
// $config['o_tab_pk_key']='pk_test_76VkTrIPj1sLwEaAB2yXQp4l';
$config['o_tab_sk_key']='sk_live_Wj5wF3LbkasAMCr1BvhYZQS4';
$config['o_tab_pk_key']='pk_live_fjnvJVy8H5oPOC13NAuqYlI2';
$config['o_tab_marchent_id']='36815999';

if (!defined('PAYMENT_TYPE_CARD')) {
    define('PAYMENT_TYPE_CARD', 1);
}

if (!defined('PAYMENT_TYPE_CASH')) {
    define('PAYMENT_TYPE_CASH', 2);
}

if (!defined('PAYMENT_TYPE_WALLET')) {
    define('PAYMENT_TYPE_WALLET', 3);
}

if (!defined('PAYMENT_TYPE_APPLE_PAY')) {
    define('PAYMENT_TYPE_APPLE_PAY', 4);
}







$config['order_reject_count'] = 5;
$config['order_reject_time_second'] = 180;

$config['delivery_integration'] = [
        "company_name"=> "SOOUQ-LIVE",
        "password"=>"AmrBO2Plzn25NTQs86apRC6QVFdjIXGkt5cinaFoftQfZMLbbwtnLcrhlD5XSx8u",// "uY0soEX7qCfZXvK4JD1OOtOODPADGlTrS7hHrnmqKK3DdqDUSm5Dj352NnHT7dSF",
        "api_base_url" => "https://tawseelapi.ecloud.sa",//"https://demo-apitawseel.naql.sa", //https://tawseelapi.ecloud.sa
    ];
// $config['delivery_integration'] = [
//         "company_name"=> "SOOUQ-LIVE",
//         "password"=>"uY0soEX7qCfZXvK4JD1OOtOODPADGlTrS7hHrnmqKK3DdqDUSm5Dj352NnHT7dSF",
//         "api_base_url" => "https://demo-apitawseel.naql.sa", //https://tawseelapi.ecloud.sa
//     ];


if (!defined('DELIVERY_MIN_DISTANCE')) {
    define('DELIVERY_MIN_DISTANCE', 10);
}

if (!defined('DELIVERY_MIN_DISTANCE_CHARGE')) {
    define('DELIVERY_MIN_DISTANCE_CHARGE', 20);
}

if (!defined('DELIVERY_MAX_DISTANCE')) {
    define('DELIVERY_MAX_DISTANCE', 40);
}


$config['google_map_api_key']='AIzaSyCj5K2-cJ_P4_4d2Iufmau-BFl3Wjv0CuA';//'AIzaSyAe6wQIZ-yG68RYVtiu_u0zLsVPIRW7_Ws';

$config['default_admin_commission'] = 5;



//FIrebase admin notifcaitons
$config['apiKey']               =   'AIzaSyCr6HxMTIg12Tn4LHeHcfNkjUxq0AnSkp4';
$config['authDomain']           =   "dxtestapp-7ce42.firebaseapp.com";
$config['databaseURL']          =   'https://dxtestapp-7ce42-default-rtdb.firebaseio.com';
$config['projectId']            =   "dxtestapp-7ce42";
$config['storageBucket']         =    "dxtestapp-7ce42.firebasestorage.app";
$config['messagingSenderId']    =    "932655220927";
$config['appId']                 =  '1:932655220927:web:c4ae40d0bee23a09fa9e0a';

$config['payment_gatway_mode'] = 'live';//live
$config['fatootah_auth_token_test'] = 'gs01svnfhulLbrhdScVadovs_rjNFy0xgJ0xCNMKExxruL_QpfgHBY3gROIrSrs2AfpRVMUVgZ6_h9our8RPkOFVIBw6hqHtQsQpUVWgSM1dPZ7GXKFDZXAUeNPHY0goad-qljPZClDWsvQmfTFXF5Fdc5dzWmqaWaD2NmVIN_CCuws-L_NSQpKha-1IVYABqHzbjYw6Weny-mEfxavh2VBKgV5oqB-IvIy7gT2yZEMGpMKh0ykf8m7GXfAcrS7r5Gjif9DxrmkF85cWn0BKETW5Kb_cUfRXKKQsHBYI5ta7D4dDY9n1cu_WisjQE0N2vFh1i1i7uI9xpGnU9DjWaMx9ZwF0a-h7R4pq8l_3ZVvRNcQn-R6RelgveJL6WKcHR8m_hd2NNeAIMtomX0mJGQgjLWQZtzQCFik_or0oweQqheyHkodSz6ENyVEULtFexJ8DWeVfbgF2huxlDhkpwJl40uon6gOPbKBYSx01hucEsdZeuIQWGes1-qY-VP2EONFAtVP6pBFMJY5eV6SZB62JPn-gX1E246MWc3X4hHmyZAdYNs_kqODezgOsdUyX9HgIvjp9OkE04UqTsyhyj3hQNmt4PoTnXVdJziH4PbGKqVB3fRK_vaCypYzYl5H9jyKHhWFQ1XPJTwB8vPcaSpEYphn0fg0fYS3rvvDh0aE4lPtViKNeoOJcQ65luiJqlyP8_g';
$config['fatootah_auth_token'] = '16JpxWRWZCHltoPoXBE_TVOh0rEtTyNocEy_7suw7Y_dgvQv6Rv33UjTeOzpefTU_SmW0sYT_HvDQMDua4EogMpYBjA41EJ91q4H2-eipbYA-h2IWkIAWOHXbGsv3fRHLDTSH6kYflFxAOh7Kn928YRz-9NLEBz5jvrnuHwuQa3OlTE9EjAF4KHs9eAKlHMmk3SSlSV3nDySyCOPSjxr4zjVLHXk2mlS_Y-SDd85QkUF30NzxV-pO3RogqB1sIbJIg1QZ9ouawasCMhmlpKcXoBtGS1BuZVXdEVuSLc_sepmyzXmzpKYtNwlu-3kNFEoLwvfuDFoGWcwUS0qwgS4d1i7LfdxH9pvsWplel1y-5iZEtLxsX5L-P5X0c9O-ydpHMAOlx01wDFKXL06DrVCQJqHrXU8gq_CSsKSh_eoiur_A8BL5CC6eNyfbQZ0nv4H091YBRoEEWUlNsy5VrmQBPk616VIecuN99VqF6kJpkVmv3UjSj6O5pEUV0515I0m_0GBK9w6Y3Yq6yLkcX6iNOTkSDT5m2rWsM2KOq5JYzr-5y09MGcnBdn21UwJdyWdbHoIUzCieJaxk-UiQJZXuL4AzOXluQy411-fj5haye08OjCybJk_VfGGC68iI5ziDzMPYuisP3_hCS45LBoCr_2s_1g0LbaPPWYWhu6qHWK93e_8xaFD0c6sOh50q2FkFppCgA';
return $config;
?>
