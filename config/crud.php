<?php
return [
    'operations' => [
        'c'     => 'Create',
        'r'     => 'Read',
        'u'     => 'Update',
        'd'     => 'Delete',
    ],
    'site_modules' => [
        //dashboard
        'dashboard'           => ['name' => 'Dashboard', 'operations' => ['r']],

        //admin user
        // 'admin_users'         => ['name' => 'Admin Users', 'operations' => ['c', 'r', 'u', 'd']],
        // 'user_roles'          => ['name' => 'User Roles', 'operations' => ['c', 'r', 'u', 'd']],

        //users
        'all_users'           => ['name' => 'All Users', 'operations' => ['c', 'r', 'u', 'd']],
        'wholesale_users'     => ['name' => 'Wholesale Users', 'operations' => ['c', 'r', 'u', 'd']],
        'delivery_representative_users' => ['name' => 'Delivery Representative Users', 'operations' => ['c', 'r', 'u', 'd']],
        'service_provider_users' => ['name' => 'Service Provider Users', 'operations' => ['c', 'r', 'u', 'd']],
        'individual_users'     => ['name' => 'Indivdual Users', 'operations' => ['c', 'r', 'u', 'd']],
        'reservation_users'   => ['name' => 'Reservation Users', 'operations' => ['c', 'r', 'u', 'd']],
        'commercial_shop_users' => ['name' => 'Commercial Shop Users', 'operations' => ['c', 'r', 'u', 'd']],

        //requests
        'pending_registration_requests' => ['name' => 'Pending Registration Requests', 'operations' => ['c', 'r', 'u', 'd']],
        'profile_change_requests' => ['name' => 'Profile Change Requests', 'operations' => ['c', 'r', 'u', 'd']],

        // invetory
        'products'            => ['name' => 'Products', 'operations' => ['c', 'r', 'u', 'd']],
        'low_stock_products'  => ['name' => 'Low Stock Products', 'operations' => ['c', 'r', 'u', 'd']],
        'product_import_export' => ['name' => 'Product Import/Export', 'operations' => ['c', 'r', 'u', 'd']],
        'food_products'       => ['name' => 'Food Products', 'operations' => ['c', 'r', 'u', 'd']],
        'food_product_import_export' => ['name' => 'Food Product Import/Export', 'operations' => ['c', 'r', 'u', 'd']],
        'wholesale_products'  => ['name' => 'Wholesale Products', 'operations' => ['c', 'r', 'u', 'd']],
        'reservation_products'  => ['name' => 'Reservation Products', 'operations' => ['c', 'r', 'u', 'd']],
        'reservation_product_import_export' => ['name' => 'Reservation Product Import/Export', 'operations' => ['c', 'r', 'u', 'd']],
        'coupons'            => ['name' => 'Coupons', 'operations' => ['c', 'r', 'u', 'd']],

        //master
        'account_types'       => ['name' => 'Account Types', 'operations' => ['c', 'r', 'u', 'd']],
        'activity_types'      => ['name' => 'Activity Types', 'operations' => ['c', 'r', 'u', 'd']],
        'categories'          => ['name' => 'Categories', 'operations' => ['c', 'r', 'u', 'd']],
        'food_categories'     => ['name' => 'Food Categories', 'operations' => ['c', 'r', 'u', 'd']],
        'brands'              => ['name' => 'Brands', 'operations' => ['c', 'r', 'u', 'd']],
        'product_attributes'  => ['name' => 'Product Attributes', 'operations' => ['c', 'r', 'u', 'd']],
        'industry_types'      => ['name' => 'Industry Types', 'operations' => ['c', 'r', 'u', 'd']],
        'store_types'         => ['name' => 'Store Types', 'operations' => ['c', 'r', 'u', 'd']],
        'country'             => ['name' => 'Country', 'operations' => ['c', 'r', 'u', 'd']],
        'states'              => ['name' => 'States', 'operations' => ['c', 'r', 'u', 'd']],
        'cities'              => ['name' => 'Cities', 'operations' => ['c', 'r', 'u', 'd']],
        'deligates'           => ['name' => 'Deligates', 'operations' => ['c', 'r', 'u', 'd']],
        'provider_packages'   => ['name' => 'Provider Packages', 'operations' => ['c', 'r', 'u', 'd']],
        'gym_packages'        => ['name' => 'Gym Packages', 'operations' => ['c', 'r', 'u', 'd']],
        'facilities'          => ['name' => 'Facilities', 'operations' => ['c', 'r', 'u', 'd']],
        'banks'               => ['name' => 'Banks', 'operations' => ['c', 'r', 'u', 'd']],

        //orders
        'orders'              => ['name' => 'Orders', 'operations' => ['c', 'r', 'u', 'd']],
        'order_details'              => ['name' => 'Order Details', 'operations' => ['c', 'r', 'u', 'd']],
        'wholesale_orders'    => ['name' => 'Wholesale Orders', 'operations' => ['c', 'r', 'u', 'd']],
        'wholesale_order_details'              => ['name' => 'Wholesale Order Details', 'operations' => ['c', 'r', 'u', 'd']],
        'service_requests'    => ['name' => 'Service Requests', 'operations' => ['c', 'r', 'u', 'd']],
        'service_request_details'              => ['name' => 'Service Request Details', 'operations' => ['c', 'r', 'u', 'd']],
        'subscriptions'       => ['name' => 'Subscriptions', 'operations' => ['c', 'r', 'u', 'd']],
        'subscription_details'              => ['name' => 'Subscription Details', 'operations' => ['c', 'r', 'u', 'd']],
        'reservations'        => ['name' => 'Reservations', 'operations' => ['c', 'r', 'u', 'd']],
        'reservation_details'              => ['name' => 'Reservation Details', 'operations' => ['c', 'r', 'u', 'd']],
        'wholesale_requests'  => ['name' => 'Wholesale Requests', 'operations' => ['c', 'r', 'u', 'd']],
        'wholesale_request_details'              => ['name' => 'Wholesale Request Details', 'operations' => ['c', 'r', 'u', 'd']],

        //pages 
        'cms'                 => ['name' => 'CMS', 'operations' => ['c', 'r', 'u', 'd']],
        'faq'                 => ['name' => 'FAQ', 'operations' => ['c', 'r', 'u', 'd']],
        'help'                => ['name' => 'Help', 'operations' => ['c', 'r', 'u', 'd']],
        'contact_detail_settings' => ['name' => 'Contact Detail Settings', 'operations' => ['c', 'r', 'u', 'd']],
        'settings'            => ['name' => 'Settings', 'operations' => ['c', 'r', 'u', 'd']],

        //reports 
        'vendor_reports' => ['name' => 'Vendor Reports', 'operations' => ['c', 'r', 'u', 'd']],
        'order_commission_report' => ['name' => 'Order Commission Report', 'operations' => ['c', 'r', 'u', 'd']],
        'wholesale_commission_report' => ['name' => 'Wholesale Commission Report', 'operations' => ['c', 'r', 'u', 'd']],
        'reservation_commission_report' => ['name' => 'Reservation Commission Report', 'operations' => ['c', 'r', 'u', 'd']],
        'subscription_commission_report' => ['name' => 'Subscription Commission Report', 'operations' => ['c', 'r', 'u', 'd']],
        'service_request_commission' => ['name' => 'Service Request Commission', 'operations' => ['c', 'r', 'u', 'd']],

        //notifications
        'app_notifications' => ['name' => 'App Notifications', 'operations' => ['c', 'r', 'u', 'd']],
        'admin_notifications' => ['name' => 'Admin Notifications', 'operations' => ['c', 'r', 'u', 'd']],
    ]
];
