<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class TempUsers extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('temp_users', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('dial_code')->nullable();
            $table->string('phone');
            $table->integer('phone_verified')->default(0);
            $table->string('password');
            $table->timestamp('email_verified_at')->nullable();
            $table->string('role')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('user_image')->nullable();
            $table->string('user_phone_otp')->nullable();
            $table->string('user_device_token')->nullable();
            $table->string('user_device_type')->nullable();
            $table->string('user_access_token')->nullable();
            $table->string('firebase_user_key')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->integer('country_id')->nullable()->default(0);
            $table->integer('state_id')->default(0);
            $table->integer('city_id')->default(0);
            $table->integer('area')->default(0);
            $table->integer('active')->default(0);
            $table->integer('deleted')->default(0);
            $table->string('display_name', 600)->nullable();
            $table->string('business_name', 600)->nullable();
            $table->integer('email_verified')->default(0);
            $table->string('user_email_otp')->nullable();
            $table->date('dob')->nullable();
            $table->integer('vendor')->default(0);
            $table->integer('store')->default(0);
            $table->integer('previllege')->default(0);
            $table->text('about_me')->nullable();
            $table->integer('verified')->default(0);
            $table->bigInteger('designation_id')->nullable();//->index('designation_id');
            $table->integer('is_private_profile')->default(0);
            $table->string('user_name', 150)->nullable();
            $table->integer('gender')->default(1);
            $table->string('website', 2500)->nullable();
            $table->float('wallet_amount', 0, 0)->default(0);
            $table->string('password_reset_code', 600)->nullable();
            $table->string('password_reset_time', 600)->nullable();
            $table->integer('password_reset_otp')->nullable();
            $table->integer('privacy_id')->default(999999);
            $table->integer('send_notification')->default(1);
            $table->integer('mute_message')->default(0);
            $table->float('commission', 0, 0)->nullable();
            $table->integer('public_business_info')->default(0);
            $table->string('facebook_url', 600)->nullable();
            $table->string('instagram_url', 600)->nullable();
            $table->string('linkedin_url', 600)->nullable();
            $table->integer('is_social')->default(0);
            $table->string('twitter_url', 600)->nullable();
            $table->string('tiktok_url', 600)->nullable();
            $table->integer('user_type_id')->nullable();
            $table->integer('activity_type_id')->nullable();
            $table->text('commercial_license')->nullable();
            $table->string('commercial_reg_no', 600)->nullable();
            $table->text('associated_license')->nullable();
            $table->integer('res_dial_code')->nullable();
            $table->string('res_phone', 30)->nullable();
            $table->string('address', 600)->nullable();
            $table->bigInteger('business_type_id')->nullable();
            $table->float('admin_commission_perc', 0, 0)->default(0);
            $table->string('residence_no', 600)->nullable();
            $table->string('nationality', 600)->nullable();
            $table->float('rating', 0, 0)->default(0);
            $table->integer('rated_users')->default(0);
            $table->text('banner_image')->nullable();
            $table->integer('hide_profile')->default(0);
            $table->integer('active_package_id')->default(0);
            $table->date('pacakge_end_date')->nullable();
            $table->integer('active_gym_package_id')->default(0);
            $table->date('gym_end_date')->nullable();
            $table->string('login_type')->default('normal');
            $table->bigInteger('role_id')->nullable();//->index();
            $table->boolean('is_admin')->default(false);
            $table->integer('is_notifiable')->default(1);
            $table->integer('default_post_id')->default(0);
            $table->string('my_refereal_code')->nullable();
            $table->integer('refered_by')->default(0);
            $table->integer('is_table_booking_available')->default(0);
            $table->float('slot_gap', 0, 0)->default(30);
            $table->integer('driver_verified')->nullable()->default(0);
            $table->integer('profile_once_updated')->nullable()->default(0);
            $table->float('total_driver_ernings', 0, 0)->default(0);
            $table->float('total_driver_withdrowals', 0, 0)->default(0);
            $table->float('driver_lattitude', 0, 0)->nullable();
            $table->float('driver_longitude', 0, 0)->nullable();
            $table->integer('push_counter')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('temp_users');
    }
}
