<?php

namespace App\Providers;

use App\Models\AccountNotification;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        $notification_list = [];

        try {
            $notification_list['count'] = AccountNotification::with('user')->where('is_read', 0)->count();
            $notification_list['data'] = AccountNotification::with('user')
                ->where('is_read', 0)
                ->orderBy('id', 'desc')
                ->limit(5)->get();
        } catch (\Throwable $th) {
            info($th->getMessage());
        }
        view()->share('notification_list', $notification_list);
    }
}
