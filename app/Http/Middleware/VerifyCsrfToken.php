<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        //
        'admin/Excel/*',
        'Excel/upload_file',
        'update_location',
        '/update_location',
        '/web_rtc_hook',
        'o_tab_post_ecom',
        '/o_tab_post_ecom',
        'o_tab_post_playground',
        '/o_tab_post_playground',
        'o_tab_deligate_service_success',
        '/o_tab_deligate_service_success',
        'o_tab_food_post',
        '/o_tab_food_post',
        'o_tab_deligate_post',
        '/o_tab_deligate_post',
        '/o_tab_sevice_post',
        '/o_tab_table_post',
        'o_tab_sevice_post',
        'o_tab_table_post',
        '/o_tab_hotel_post',
        'o_tab_hotel_post',
        'o_tab_chalet_post',
        '/o_tab_chalet_post',
        'payment_web_hook',
        'fat_payment_callback'
    ];
}
