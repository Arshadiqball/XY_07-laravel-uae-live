<?php
// $_current_user = \Request::get('_current_user');
// $userid = Auth::user()->id;
// if ($userid > 1) {
//     $privileges = \App\Models\UserPrivileges::privilege();
//     $privileges = json_decode($privileges, true);
// }
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no">
    <title>{{ config('global.site_name') }} | Admin</title>
  <link rel="apple-touch-icon" sizes="57x57" href="{{ asset('') }}admin-assets/assets/img/favicon/apple-icon-57x57.png">
<link rel="apple-touch-icon" sizes="60x60" href="{{ asset('') }}admin-assets/assets/img/favicon/apple-icon-60x60.png">
<link rel="apple-touch-icon" sizes="72x72" href="{{ asset('') }}admin-assets/assets/img/favicon/apple-icon-72x72.png">
<link rel="apple-touch-icon" sizes="76x76" href="{{ asset('') }}admin-assets/assets/img/favicon/apple-icon-76x76.png">
<link rel="apple-touch-icon" sizes="114x114" href="{{ asset('') }}admin-assets/assets/img/favicon/apple-icon-114x114.png">
<link rel="apple-touch-icon" sizes="120x120" href="{{ asset('') }}admin-assets/assets/img/favicon/apple-icon-120x120.png">
<link rel="apple-touch-icon" sizes="144x144" href="{{ asset('') }}admin-assets/assets/img/favicon/apple-icon-144x144.png">
<link rel="apple-touch-icon" sizes="152x152" href="{{ asset('') }}admin-assets/assets/img/favicon/apple-icon-152x152.png">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('') }}admin-assets/assets/img/favicon/apple-icon-180x180.png">
<link rel="icon" type="image/png" sizes="192x192"  href="{{ asset('') }}admin-assets/assets/img/favicon/android-icon-192x192.png">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('') }}admin-assets/assets/img/favicon/favicon-32x32.png">
<link rel="icon" type="image/png" sizes="96x96" href="{{ asset('') }}admin-assets/assets/img/favicon/favicon-96x96.png">
<link rel="icon" type="image/png" sizes="16x16" href="{{ asset('') }}admin-assets/assets/img/favicon/favicon-16x16.png">
<link rel="manifest" href="{{ asset('') }}admin-assets/assets/img/favicon/manifest.json">
<meta name="msapplication-TileColor" content="#ffffff">
<meta name="msapplication-TileImage" content="{{ asset('') }}admin-assets/assets/img/favicon/ms-icon-144x144.png">
<meta name="theme-color" content="#ffffff">
    <!-- BEGIN GLOBAL MANDATORY STYLES -->
    <!-- <link href='https://fonts.googleapis.com/css?family=Open+Sans:400,600,700' rel='stylesheet' type='text/css'> -->
    <link href="{{ asset('') }}admin-assets/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css" />
    <link href="https://unpkg.com/bootstrap-datepicker@1.9.0/dist/css/bootstrap-datepicker3.min.css" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css' rel='stylesheet'>
    <link href="{{ asset('') }}admin-assets/assets/css/sidebar.css" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.2/css/all.min.css"
        integrity="sha512-1sCRPdkRXhBV2PBLUdRb4tMg1w2YPf37qatUFeS7zlBy7jJI8Lf4VHwWfZZfpXtYSLy85pkm9GaYVYMfw5BC1A=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.2/css/solid.min.css"
        integrity="sha512-EvFBzDO3WBynQTyPJI+wLCiV0DFXzOazn6aoy/bGjuIhGCZFh8ObhV/nVgDgL0HZYC34D89REh6DOfeJEWMwgg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.css"
        integrity="sha512-MQXduO8IQnJVq1qmySpN87QQkiR1bZHtorbJBD0tzy7/0U9+YIC93QWHeGTEoojMVHWWNkoCp8V6OzVSYrX0oQ=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="{{ asset('') }}admin-assets/assets/css/custom.css" rel="stylesheet" type="text/css" />
    <link href="{{ asset('') }}admin-assets/assets/css/plugins.css" rel="stylesheet" type="text/css" />
    <link href="{{ asset('') }}admin-assets/assets/css/parsley.css" rel="stylesheet" type="text/css" />
    
    <style>
        .custom-dropdown .dropdown-menu{
            max-height: 250px;
            overflow-y: auto;
            overflow-x: hidden;
        }
        .custom-dropdown .dropdown-menu:before{
            display: none;
        }
        .card.mb-5, .mb-5 .card, .order-detail-page .card{
            overflow: visible;
        }
    </style>
    <!-- END GLOBAL MANDATORY STYLES -->

    <!-- BEGIN PAGE LEVEL PLUGINS/CUSTOM STYLES -->
    @yield('header')
    <!-- END PAGE LEVEL PLUGINS/CUSTOM STYLES -->
    <meta name="csrf-token" content="{{ csrf_token() }}" />

</head>

<!-- <body class="default-sidebar"> -->

<!--<body class="dark"-->
<!--    style="background: url('{{ asset('') }}admin-assets/assets/img/bg-1920x1080.jpg'); background-size: cover; background-position: center; background-repeat: inherit;">-->
    <body class="">

    <!-- Tab Mobile View Header -->
    <header class="tabMobileView header navbar fixed-top d-lg-none d-none">
        <div class="nav-toggle">
            <a href="javascript:void(0);" class="nav-link sidebarCollapse" data-placement="bottom">
                <i class="flaticon-menu-line-2"></i>
            </a>
            <a href="{{ url('/') }}" class=""> <img
                    src="{{ asset('') }}admin-assets/assets/img/tapgo.png" class="img-fluid" alt="logo"></a>
        </div>
        <ul class="nav navbar-nav">
            <li class="nav-item d-lg-none">
                <form class="form-inline justify-content-end" role="search">
                    <input type="text" class="form-control search-form-control mr-3">
                </form>
            </li>
        </ul>
    </header>
    <!-- Tab Mobile View Header -->

    <!--  BEGIN NAVBAR  -->
    <header class="header navbar fixed-top navbar-expand-sm d-none">

        <ul class="navbar-nav flex-row ml-lg-auto">

            <li class="nav-item dropdown user-profile-dropdown ml-lg-0 mr-lg-2 ml-3 order-lg-0 order-1">
                <a href="javascript:void(0);" class="nav-link dropdown-toggle user" id="userProfileDropdown"
                    data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <span class="flaticon-user-12"></span>
                </a>
                <div class="dropdown-menu  position-absolute" aria-labelledby="userProfileDropdown">
                    {{-- <a class="dropdown-item" href="#">
                        <i class="mr-1 flaticon-user-6"></i> <span>My Profile</span>
                    </a> --}}
                    <a class="dropdown-item" href="{{ url('admin/change_password') }}">
                        <i class="mr-1 flaticon-key-2"></i> <span>Change Password</span>
                    </a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" href="{{ url('admin/logout') }}">
                        <i class="mr-1 flaticon-power-button"></i> <span>Log Out</span>
                    </a>
                </div>
            </li>

            <li class="nav-item dropdown cs-toggle order-lg-0 order-3" style="display:none;">
                <a href="#" class="nav-link toggle-control-sidebar suffle">
                    <span class="flaticon-menu-dot-fill d-lg-inline-block d-none"></span>
                    <span class="flaticon-dots d-lg-none"></span>
                </a>
            </li>
        </ul>
    </header>
    <!--  END NAVBAR  -->




    <div class="sidebar close">
        <div class="logo-details mt-2">
            <a href="#">
                <i class='bx bx-menu'></i>
            </a>
            <!-- <i class='bx bxl-c-plus-plus'></i> -->
            <!-- <img src="{{ asset('') }}admin-assets/assets/img/moda-icon.png" class="img-fluid" alt="">
            <span class="logo_name">MODA</span> -->
        </div>
        <ul class="nav-links">
            @if(get_user_permission('dashboard','r'))
            <li>
                <a href="{{ url('admin/dashboard') }}">
                    <i class='bx bx-grid-alt'></i>
                    <span class="link_name">Dashboard</span>
                </a>
                <ul class="sub-menu blank">
                    <li>
                        <a class="link_name" href="{{ url('admin/dashboard') }}">Dashboard</a>
                    </li>
                </ul>
            </li>
            @endif
            @if(get_user_permission('admin_users','r') || get_user_permission('user_roles','r'))
            {{--<li>

                <div class="iocn-link">
                    <a href="#">
                        <i class='bx bx-user'></i>
                        <span class="link_name">Admin Users</span>
                    </a>
                    <i class='bx bxs-chevron-down arrow'></i>
                </div>
                <ul class="sub-menu">
                    <li>
                        <a class="link_name" href="#">Admin Users</a>
                    </li>
                    @if(get_user_permission('admin_users','r'))
                        <li>
                            <a href="{{ url('admin/admin_users') }}">Admin User</a>
                        </li>
                    @endif
                    @if(get_user_permission('user_roles','r'))
                        <li>
                            <a href="{{ url('admin/user_roles/list') }}"> User Roles </a>
                        </li>
                        @endif
                </ul>
            </li>--}}
            @endif


            @if(get_user_permission('all_users','r') || get_user_permission('wholesale_users','r') || get_user_permission('delivery_representative_users','r') || get_user_permission('service_provider_users','r') || get_user_permission('individual_users','r') || get_user_permission('reservation_users','r') || get_user_permission('commercial_shop_users','r'))
            <li>
                <div class="iocn-link">
                    <a href="#">
                        <i class='bx bx-user-circle'></i>
                        <span class="link_name">Users</span>
                    </a>
                    <i class='bx bxs-chevron-down arrow'></i>
                </div>
                <ul class="sub-menu">

                    <!-- <li>
                        <a class="link_name" href="#">Users</a>
                    </li> -->

                    @if(get_user_permission('all_users','r'))

                    <!--<li>-->
                    <!--    <a href="{{ url('admin/all') }}">All Users </a>-->
                    <!--</li>-->

                    @endif

                    @if(get_user_permission('wholesale_users','r'))
                    {{--<li>
                        <a href="{{ url('admin/wholeSellers') }}">WholeSellers </a>
                    </li>--}}
                    @endif

                    @if(get_user_permission('delivery_representative_users','r'))
                    {{--<li>
                        <a href="{{ url('admin/delivery_representative') }}">Delivery Representative </a>
                    </li>--}}
                    @endif

                    @if(get_user_permission('service_provider_users','r'))
                    {{--<li>
                        <a href="{{ url('admin/services_providers') }}"> Services Providers </a>
                    </li>--}}
                    @endif

                      @if(get_user_permission('individual_users','r'))
                   {{-- <li>
                        <a href="{{ url('admin/individuals') }}">	Individuals  </a>
                    </li>--}}
                    @endif

                    @if(get_user_permission('reservation_users','r'))
                    {{--<li>
                        <a href="{{ url('admin/reservations') }}">	Reservations  </a>
                    </li>--}}
                    @endif
                    @if(get_user_permission('commercial_shop_users','r'))
                    <li>
                        <a href="{{ url('admin/commercial_centers') }}">Dining type  </a>
                    </li>
                    @endif
                    {{-- @if(get_user_permission('room','r'))
                    <li>
                        <a href="{{ url('admin/room') }}">Hotel Rooms</a>
                    </li>
                    <li>
                        <a href="{{ url('admin/vendors') }}"> Vendors </a>
                    </li>
                    @endif --}}

                </ul>
            </li>
            @endif

            @if (get_user_permission('pending_registration_requests','r') || get_user_permission('profile_change_requests','r'))
            <li class="">
                <div class="iocn-link">
                    <a href="#">
                        <i><img src="{{ asset('') }}admin-assets/assets/img/pending-registration.png" width="18"></i>
                        
                        <span class="link_name">Requests</span>
                    </a>
                    <i class='bx bxs-chevron-down arrow'></i>
                </div>
                <ul class="sub-menu">
                    @if(get_user_permission('pending_registration_requests','r'))
                    <li>
                        <a href="{{ url('admin/pending/registrations') }}">User Pending Registrations</a>
                    </li>
                    @endif

                    @if(get_user_permission('profile_change_requests','r'))
                    <!-- <li>
                        <a href="{{ url('admin/vendor/change-requests') }}">Change Requests</a>
                    </li> -->
                    @endif
                </ul>
            </li>
            @endif

            @if(get_user_permission('products','r') || get_user_permission('low_stock_products','r') || get_user_permission('product_import_export','r') || get_user_permission('food_products','ImportExport') || get_user_permission('wholesale_products','r') ||get_user_permission('coupon','r'))
            <li>
                <div class="iocn-link">
                    <a href="#">
                        <!--<i class='bx bx-box'></i>-->
                        <i><img src="{{ asset('') }}admin-assets/assets/img/Food-product.png" width="18"></i>
                        <span class="link_name">Inventory</span>
                    </a>
                    <i class='bx bxs-chevron-down arrow'></i>
                </div>
                <ul class="sub-menu">
                    <!-- <li>
                        <a class="link_name" href="#">Inventory</a>
                    </li> -->

                    @if(get_user_permission('products','r'))
                   {{-- <li>
                        <a href="{{ url('admin/products') }}"> Products </a>
                    </li>--}}
                    @endif
                    @if(get_user_permission('low_stock_products','r'))
                   {{-- <li>
                        <a href="{{ url('admin/products?low_stock=true') }}"> Low Stock Products </a>
                    </li>--}}
                    @endif
                    @if(get_user_permission('product_import_export','r'))
                   {{-- <li>
                        <a href="{{ url('admin/import_export') }}"> Product Import/Export </a>
                    </li>--}}
                    @endif
                    @if(get_user_permission('food_products','r'))
                    <li>
                        <a href="{{ url('admin/food_products') }}"> Food Products </a>
                    </li>
                    @endif
                    @if(get_user_permission('wholesale_products','r'))
                    {{--<li>
                        <a href="{{ url('admin/wholesale_products') }}"> Wholesale Products </a>
                    </li>--}}
                    @endif
                    @if(get_user_permission('coupons','r'))
                    <!-- <li>
                        <a href="{{ url('admin/coupons') }}"> Coupons </a>
                    </li> -->
                    @endif
                </ul>
            </li>
            @endif

            @if(get_user_permission('account_types','r') || get_user_permission('activity_types','r') || get_user_permission('categories','r') || get_user_permission('food_categories','r') || get_user_permission('brands','r') || get_user_permission('product_attributes','r') || get_user_permission('industry_types','r') || get_user_permission('store_types','r') || get_user_permission('country','r') || get_user_permission('states','r') || get_user_permission('cities','r') || get_user_permission('deligates','r') || get_user_permission('provider_packages','r') || get_user_permission('gym_packages','r') || get_user_permission('facilities','r') || get_user_permission('banks','r'))
                <li>
                    <div class="iocn-link">
                        <a href="#">
                            <i class='bx bx-cube'></i>
                            <span class="link_name">Masters</span>
                        </a>
                        <i class='bx bxs-chevron-down arrow'></i>
                    </div>
                    <ul class="sub-menu">
                        <li>
                            <a class="link_name" href="#">Masters</a>
                        </li>
                        @if(get_user_permission('activity_types','r'))
                        <li>
                            <a href="{{ url('admin/activity_type') }}">Activity Type </a>
                        </li>
                        @endif
                        @if(get_user_permission('account_types','r'))
                         <!-- <li>
                            <a href="{{ url('admin/account_type') }}">Account Type </a>
                        </li> -->
                      
                        @endif
                         @if(get_user_permission('categories','r'))
                        {{--<li>
                            <a href="{{ url('admin/category') }}">Category </a>
                        </li>--}}
                        @endif
                         @if(get_user_permission('food_categories','r'))
                        <li class="d-none">
                            <a href="{{ url('admin/food_category') }}">Food Category </a>
                        </li>
                        @endif
                        @if(get_user_permission('brands','r'))
                        {{--<li>
                            <a href="{{ url('admin/brand') }}">Brand </a>
                        </li>--}}
                        @endif
                        @if(get_user_permission('product_attributes','r'))
                        {{--<li>
                            <a href="{{ url('admin/product_attribute') }}">Product Attribute </a>
                        </li>
                        @endif
                        @if(get_user_permission('industry_types','r'))
                        {{--<li>
                            <a href="{{ url('admin/industry_type') }}">Industry Types </a>
                        </li>--}}
                        @endif
                        @if(get_user_permission('store_types','r'))
                        {{--<li>
                            <a href="{{ url('admin/store_type') }}">Store Types </a>
                        </li>--}}
                        @endif
                        @if(get_user_permission('country','r'))
                        <li>
                            <a href="{{ url('admin/country') }}"> Country </a>
                        </li>
                        @endif
                        @if(get_user_permission('states','r'))
                        <!-- <li>
                            <a href="{{ url('admin/states') }}"> Emirates </a>
                        </li> -->
                        @endif
                        @if(get_user_permission('cities','r'))
                        <li>
                            <a href="{{ url('admin/cities') }}"> Cities </a>
                        </li>
                        @endif
                        @if(get_user_permission('deligates','r'))
                       {{-- <li>
                            <a href="{{ url('admin/deligates') }}"> Deligates </a>
                        </li>
                            <li>
                            <a href="{{ url('admin/deligate-services') }}"> Deligate Services </a>
                        </li>--}}
                        @endif
                        @if(get_user_permission('provider_packages','r'))
                       {{-- <li>
                            <a href="{{ url('admin/packages') }}"> Provider Packages </a>
                        </li>--}}
                        @endif
                        @if(get_user_permission('gym_packages','r'))
                        {{--<li>
                            <a href="{{ url('admin/gym_packages') }}"> Gym Packages </a>
                        </li>--}}
                        @endif
                        @if(get_user_permission('facilities','r'))
                        {{--<li>
                            <a href="{{ url('admin/facilities') }}"> Facilities </a>
                        </li>--}}
                        @endif
                        @if(get_user_permission('banks','r'))
                        {{--<li>
                            <a href="{{ url('admin/bank') }}"> Banks </a>
                        </li>--}}
                        @endif
                        {{-- @if(get_user_permission('moda_categories','r'))

                        <li>
                            <a href="{{ url('admin/moda_category') }}">Moda Categories </a>
                        </li>
                        @endif
                        @if(get_user_permission('skin_colors','r'))
                        <li>
                            <a href="{{ url('admin/skin_color') }}"> Skin Colors </a>
                        </li>
                        @endif
                        @if(get_user_permission('hair_colors','r'))
                        <li>
                            <a href="{{ url('admin/hair_color') }}"> Hair Colors </a>
                        </li>
                        @endif
                        @if(get_user_permission('public_business_info','r'))
                        <li>
                            <a href="{{ url('admin/public_business_infos') }}"> Public Business Infos </a>
                        </li>
                        @endif
                        @if(get_user_permission('hash_tags','r'))
                        <li>
                            <a href="{{ url('admin/hash_tags') }}"> Hash Tags </a>
                        </li>
                        @endif --}}
                        {{-- @if(get_user_permission('room_attribute','r'))
                        <li>
                            <a href="{{ url('admin/room_attribute') }}"> Room Attributes </a>
                        </li>
                        @endif --}}
                        {{--<li>
                            <a href="{{ url('admin/bad_words/list') }}"> Bad Words </a>
                        </li>--}}
                    </ul>
                </li>
            @endif

            @if(get_user_permission('orders','r') || get_user_permission('wholesale_orders','r') || get_user_permission('service_requests','r') || get_user_permission('subscriptions','r') || get_user_permission('reservations','r') || get_user_permission('wholesale_requests','r'))
                <li>
                    <div class="iocn-link">
                        <a href="#">
                            <i class='bx bx-cart-alt'></i>
                            <span class="link_name">Orders</span>
                        </a>
                        <i class='bx bxs-chevron-down arrow'></i>
                    </div>
                    @php    
                        $tableOrderCount = DB::table('orders')
                            
                            ->where("order_from", 1)
                            ->count();

                        $driveOrderCount = DB::table('orders')
                            
                            ->where("order_from", 2)
                            ->count();

                        $walkinOrderCount = DB::table('orders')
                            
                            ->where("order_from", 3)
                            ->count();
                    @endphp
                    <ul class="sub-menu">
                        @if (get_user_permission('orders','r'))
                        <li>
                            <a href="{{ url('admin/orders') }}">Table Orders ({{ $tableOrderCount }})</a>
                        </li>
                        @endif

                        <li>
                            <a href="{{ route("admin.orders.drive-through") }}">Drive Through Orders ({{ $driveOrderCount }})</a>
                        </li>



                        @if (get_user_permission('reservations','r'))
                        {{--<li>
                            <a href="{{ route('admin.reservation.orders') }}">Reservation</a>
                        </li>--}}
                        @endif

                        <!-- <li>
                            <a href="{{ url('admin/table_bookings') }}">Table Bookings</a>
                        </li> -->

                            <li>
                                <a href="{{ url('admin/orders/walk-in') }}">Walk-in Orders ({{ $walkinOrderCount }})</a>
                            </li>

                    </ul>
                </li>

                <li>
                    <div class="iocn-link">
                        <a href="#">
                            <!--<i class='bx bx-cart-alt'></i>-->
                            <i><img src="{{ asset('') }}admin-assets/assets/img/table-bookings.png" width="18"></i>
                            <span class="link_name">Table Bookings</span>
                        </a>
                        <i class='bx bxs-chevron-down arrow'></i>
                    </div>
                    <ul class="sub-menu">
                    @php  
                    $user_table_bookings = DB::table('user_table_bookings')
                            ->count();
                            @endphp

                        <li>
                            <a href="{{ url('admin/table_bookings') }}">Table Bookings ({{ $user_table_bookings }})</a>
                        </li>

                           

                    </ul>
                </li>
            @endif
               <li class="d-none">
                    <div class="iocn-link">
                        <a href="#">
                            <i class='bx bx-file'></i>
                            <span class="link_name">Withdraw</span>
                        </a>
                        <i class='bx bxs-chevron-down arrow'></i>
                    </div>
                    <ul class="sub-menu">
                            <li>
                                <a href="{{ url('admin/withdraw-list') }}">Withdraw Requests</a>
                            </li>
                    </ul>
                </li>
         

            @if(get_user_permission('orders','r') || get_user_permission('wholesale_orders','r') || get_user_permission('service_requests','r') || get_user_permission('subscriptions','r') || get_user_permission('reservations','r') || get_user_permission('wholesale_requests','r'))
                <li>
                    <div class="iocn-link">
                        <a href="#">
                            <i><img src="{{ asset('') }}admin-assets/assets/img/order-review.png" width="18"></i>
                            <span class="link_name">Reviews</span>
                        </a>
                        <i class='bx bxs-chevron-down arrow'></i>
                    </div>
                    <ul class="sub-menu">
                        @if (get_user_permission('orders','r'))
                        <li>
                            <a href="{{ url('admin/order_reviews') }}">Orders Reviews</a>
                        </li>
                        @endif

                        @if (get_user_permission('service_requests','r'))
                        {{--<li>
                            <a href="{{ url('admin/service_requests_reviews') }}">Service Requests Reviews</a>
                        </li>--}}
                        @endif
                        @if (get_user_permission('subscriptions','r'))
                        {{--<li>
                            <a href="{{ url('admin/subscriptions_list_reviews') }}">Subscriptions Reviews</a>
                        </li>--}}
                        @endif
                        @if (get_user_permission('reservations','r'))
                        {{--<li>
                            <a href="{{ url('admin/reservation/order_reviews') }}">Reservation Reviews</a>
                        </li>--}}
                        @endif
                        @if (get_user_permission('wholesale_requests','r'))
                        {{--<li>
                            <a href="{{ url('admin/wholesale_requests_reviews') }}">Wholesale Requests Reviews</a>
                        </li>
                        <li>
                            <a href="{{ url('admin/deligate-service/reviews') }}">Deligate Services Reviews</a>
                        </li>--}}
                        @endif
                        <!-- <li>
                            <a href="{{ url('admin/table_booking_reviews') }}">Table Booking Reviews</a>
                        </li> -->
                    </ul>
                </li>
            @endif

            


                {{--<li>
                    <div class="iocn-link">
                        <a href="#">
                            <i class='bx bx-file'></i>
                            <span class="link_name">Restaurant Tables</span>
                        </a>
                        <i class='bx bxs-chevron-down arrow'></i>
                    </div>
                    <ul class="sub-menu">
                        <li>
                            <a class="" href="{{ route("admin.restaurant.tables") }}">Restaurant Tables</a>
                        </li>
                    </ul>




                </li>--}}

                @if(get_user_permission('settings','u'))
                    {{--<li>
                        <div class="iocn-link">
                            <a href="#">
                                <i class='bx bx-wrench'></i>
                                <span class="link_name">Commission Settings</span>
                            </a>
                            <i class='bx bxs-chevron-down arrow'></i>
                        </div>
                        <ul class="sub-menu">
                            <li>
                                <a href="{{ route("admin.commissions.index") }}"> Commission </a>
                            </li>
                        </ul>
                    </li>--}}
                @endif


            @if(get_user_permission('vendor_reports','r') || get_user_permission('order_commission_report','r') || get_user_permission('wholesale_commission_report','r') || get_user_permission('reservation_commission_report','r') || get_user_permission('subscription_commission_report','r') || get_user_permission('service_request_commission','r'))
                    <li>
                        <div class="iocn-link">
                            <a href="#">
                                <i class='bx bxs-report'></i>
                                <span class="link_name">Reports</span>
                            </a>
                            <i class='bx bxs-chevron-down arrow'></i>
                        </div>
                        <ul class="sub-menu">
                            <li>
                                <a class="link_name" href="#">Reports</a>
                            </li>

                            @if(get_user_permission('vendor_reports','r'))
                                <li>
                                    <a  href="{{ url('admin/report/vendors') }}">Dining type</a>
                                </li>
                            @endif

                            <li>
                                <a  href="{{ route('admin.reports.food') }}">Foods</a>
                            </li>

                            <li>
                                <a  href="{{ route('admin.reports.table-order') }}">Table Order</a>
                            </li>

                            <li>
                                <a  href="{{ route('admin.reports.drive-through') }}">Drive Through</a>
                            </li>

                            <li>
                                <a  href="{{ route('admin.reports.walk-in') }}">Walk In</a>
                            </li>

                            <li>
                                <a  href="{{ route('admin.reports.table-booking') }}">Table Booking</a>
                            </li>

                            @if(get_user_permission('order_commission_report','r'))
                                <li>
                                    <a  href="{{ url('admin/report/orders/commission') }}">Admin Commission</a>
                                </li>
                            @endif

                            <li>
                                <a  href="{{ route("admin.reports.restaurant-commission") }}">Restaurant Commission</a>
                            </li>

                            <li>
                                <a  href="{{ route("admin.reports.gateway-commission") }}">Gateway Commission</a>
                            </li>

                            


                            @if(get_user_permission('wholesale_commission_report','r'))
                                {{--<li>
                                    <a href="{{ url('admin/report/wholesale/commission') }}">Wholesale Commission</a>
                                </li>--}}
                            @endif
                            @if(get_user_permission('reservation_commission_report','r'))
                                {{-- <li>
                                     <a href="{{ url('admin/report/reservation/commission') }}">Reservation Commission</a>
                                 </li>--}}
                            @endif
                            @if(get_user_permission('subscription_commission_report','r'))
                                {{--<li>
                                    <a href="{{ url('admin/report/subscription/commission') }}">Subscription Commission</a>
                                </li>--}}
                            @endif
                            @if(get_user_permission('service_request_commission','r'))
                                {{--<li>
                                    <a href="{{ url('admin/report/service/commission') }}">Service Request Commission</a>
                                </li>--}}
                                {{--<li>
                                    <a href="{{ url('admin/withdraw-list') }}">Withdraw Requests</a>
                                </li>--}}
                            @endif
                            {{-- @if(get_user_permission('store_rep','r'))
                            <li>
                                <a href="{{ url('admin/report/stores') }}">Store</a>
                            </li>
                            @endif
                            @if(get_user_permission('order_rep','r'))
                            <li>
                                <a href="{{ url('admin/report/orders') }}">Order report</a>
                            </li>
                            @endif --}}
                            {{--<li>
                                <a href="{{ url('admin/withdraw-list-driver') }}">Driver Withdraw Requests</a>
                            </li>--}}
                        </ul>
                    </li>
            @endif
            
            @if(get_user_permission('cms','r') || get_user_permission('faq','r') || get_user_permission('help','r') || get_user_permission('contact_detail_settings','Edit') || get_user_permission('settings','Edit'))
            <li class="">
                <div class="iocn-link">
                    <a href="#">
                        <i class='bx bx-file'></i>
                        <span class="link_name">Pages</span>
                    </a>
                    <i class='bx bxs-chevron-down arrow'></i>
                </div>
                <ul class="sub-menu">
                    <li>
                        <a class="link_name" href="#">Pages</a>
                    </li>

                    @if(get_user_permission('cms','r'))
                    <li>
                        <a href="{{ url('admin/cms_pages') }}"> CMS Pages </a>
                    </li>
                    @endif
                    @if(get_user_permission('faq','r'))
                    <li>
                        <a href="{{ url('admin/faq') }}"> FAQ </a>
                    </li>
                    @endif
                    <li>
                        <a href="{{ url('admin/contact_details') }}"> Contact Details </a>
                    </li>

                    
                </ul>
            </li>
            @endif
            
            <li class="d-none">
                <a href="{{ url('admin/customers/reported_posts') }}">
                    <i class='bx bx-file'></i>
                    <span class="link_name">Reported Posts</span>
                </a>
                <ul class="sub-menu blank">
                    <li>
                        <a class="link_name" href="{{ url('admin/customers/reported_posts') }}">Reported Posts</a>
                    </li>
                </ul>
            </li>
            @if(get_user_permission('app_notifications','r'))
            {{--<li>
                <a href="{{ url('admin/notifications') }}">
                    <i class='bx bx-bell'></i>
                    <span class="link_name">Notification</span>
                </a>
                <ul class="sub-menu blank">
                    <li>
                        <a class="link_name" href="{{ url('admin/notifications') }}">Notification</a>
                    </li>
                </ul>
            </li>--}}
            @endif
            
            <li class="d-none">
                <a href="{{ url('admin/profile_image_requests') }}">
                    <i class='bx bx-file'></i>
                    <span class="link_name">Driver Image Change Request</span>
                </a>
                <ul class="sub-menu blank">
                    <li>
                        <a class="link_name" href="{{ url('admin/profile_image_requests') }}">Driver Image Change Request</a>
                    </li>
                </ul>
            </li>
            <li class="d-none">
                <a href="{{ url('admin/close_requests') }}">
                    <i class='bx bx-file'></i>
                    <span class="link_name">Driver Order Close Requests</span>
                </a>
                <ul class="sub-menu blank">
                    <li>
                        <a class="link_name" href="{{ url('admin/close_requests') }}">Driver Order Close Requests</a>
                    </li>
                </ul>
            </li>
            <li class="d-none">
                <a href="{{ url('admin/tga_import_export') }}">
                    <i class='bx bx-file'></i>
                    <span class="link_name">TGA Import/Export</span>
                </a>
                <ul class="sub-menu blank">
                    <li>
                        <a class="link_name" href="{{ url('admin/tga_import_export') }}">TGA Import/Export</a>
                    </li>
                </ul>
            </li>

                {{-- <li>
                <a href="{{url('admin/banners')}}">
                    <i class='bx bx-images'></i>
                    <span class="link_name">App Banners</span>
                </a>
                <ul class="sub-menu blank">
                    <li>
                    <a class="link_name" href="{{url('admin/banners')}}">App Banners</a>
                    </li>
                </ul>
            </li> --}}

            <li class="mode d-none">
                <div class="sun-moon">
                    <i class='bx bx-moon icon moon'></i>
                    <i class='bx bx-sun icon sun'></i>
                </div>
                <!-- <span class="mode-text text">Dark mode</span> -->
                <div class="toggle-switch">
                    <span class="switch"></span>
                </div>
            </li>
        </ul>
    </div>


    <section class="home-section">
        <!-- <div class="home-content"> -->
        <!-- <div class="container-fluid">
        <i class='bx bx-menu' ></i>

      </div> -->
        <div class="p-3 mb-2 container custom-header mt-4">
            <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <!-- <div class="home-content">
                    <i class='bx bx-menu'></i>
                  </div> -->
                    <a href="{{ url('admin/dashboard') }}"
                        class="d-flex align-items-center mb-2 mb-lg-0 text-dark text-decoration-none">
                        <img src="{{ asset('') }}admin-assets/assets/img/tapgo.png" class="img-fluid brand-logo"
                            alt="">
                    </a>
                </div>

                <div class="text-end d-flex align-items-center header-end">
                    <!-- <div class="dropdown">
                    <a href="#" class="d-flex align-items-center link-dark text-decoration-none dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="profile-name">Hi, Adam</span>
                    <img src="assets/img/profile-icon.png" alt="mdo" width="32" height="32" class="rounded-circle">
                    </a>
                    <ul class="dropdown-menu text-small">
                    <li><a class="dropdown-item" href="#">Dashboard</a></li>
                    <li><a class="dropdown-item" href="#">Settings</a></li>
                    <li><a class="dropdown-item" href="#">Profile</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="#">Log out</a></li>
                    </ul>
                </div> -->

                @if (get_user_permission('admin_notifications','r'))
                    <div class="dropdown mr-3 d-none">
                        <button class="dropdown-toggle" type="button" id="dropdownMenuButton"
                            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fa-solid fa-bell fa-2xl"></i><p style="display: inline-block; vertical-align: text-bottom;">
                                @if (request()->is('admin/notifications'))
                                    0
                                @else
                                    {{ $notification_list['count'] }}
                                @endif

                                </p>
                        </button>
                        <div class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                            @foreach ($notification_list['data'] as $item)
                                <a class="dropdown-item" href="{{ url('admin/read/notification') . '?id=' . $item->id }}">
                                {{ $item->message }}
                                </a>
                            @endforeach
                            <a class="dropdown-item" href="{{ route('admin.account-notifications') }}">View All</a>

                        </div>
                    </div>
                @endif

                    <div class="dropdown">
                        <button class="dropdown-toggle" type="button" id="dropdownMenuButton"
                            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <span class="profile-name">Hi, Admin</span>
                            <img src="{{ asset('') }}admin-assets/assets/img/profile-icon.svg" alt="mdo"
                                width="32" height="32" class="rounded-circle">
                        </button>
                        <div class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                            <a class="dropdown-item" href="{{ url('admin/dashboard') }}"><i
                                    class='bx bx-grid-alt'></i> Dashboard</a>
                            <a class="dropdown-item" href="{{ url('admin/change_password') }}"><i
                                    class='bx bxs-key'></i> Change Password</a>
                            <a class="dropdown-item" href="{{ url('admin/logout') }}"><i class='bx bx-log-out'></i>
                                Log Out</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>

        <div class="container">
            <div class="page-header">
                <div class="page-title">
                    <h3>{{ $page_heading ?? '' }}</h3>
                    <div class="crumbs">
                        <ul id="breadcrumbs" class="breadcrumb">
                            <li><a href="{{ url('admin/dashboard') }}"><i class="flaticon-home-fill"></i></a>
                            </li>
                            <li><a onclick="window.history.back()" href="#">{{ $page_heading ?? '' }}</a>
                            </li>
                            <?php if(isset($mode)) { ?>
                            <li class="active"><a href="#">{{ $mode ?? '' }}</a></li>
                            <?php } ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="container">
            @yield('content')
        </div>

        <footer class="container-fluid text-center">
            <!-- Copyright -->
            <div class="text-center p-3">
                <p class="bottom-footer mb-0 text-white">&#xA9; {{ date('Y') }} <a target="_blank"
                        class="text-white" href="#">{{ config('global.site_name') }}</a></p>
            </div>

            <!-- Copyright -->
        </footer>

        @yield('footer')
    </section>






    <!--  BEGIN MAIN CONTAINER  -->
    
    <!-- END MAIN CONTAINER -->

    <!--  BEGIN FOOTER  -->
    <footer class="footer-section theme-footer d-none">

        <div class="footer-section-1  sidebar-theme">

        </div>

        <div class="footer-section-2 container-fluid">
            <div class="row">
                <div id="toggle-grid" class="col-xl-7 col-md-6 col-sm-6 col-12 text-sm-left text-center">
                    <ul class="list-inline links ml-sm-5">

                    </ul>
                </div>
                <div class="col-xl-5 col-md-6 col-sm-6 col-12">
                    <ul
                        class="list-inline mb-0 d-flex justify-content-sm-end justify-content-center mr-sm-3 ml-sm-0 mx-3">
                        <li class="list-inline-item  mr-3">
                            <p class="bottom-footer">&#xA9; {{ date('Y') }} <a target="_blank"
                                    href="#">{{ config('global.site_name') }}</a></p>
                        </li>
                        <li class="list-inline-item align-self-center">
                            <div class="scrollTop"><i class="flaticon-up-arrow-fill-1"></i></div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </footer>
    @yield('footer')
    <!--  END FOOTER  -->

    <!--  BEGIN CONTROL SIDEBAR  -->

    <!--  END CONTROL SIDEBAR  -->
    <div class="modal_loader">
        <!-- Place at bottom of page -->
    </div>
    <!-- Modal -->
    <div class="modal fade" id="changepassword" role="dialog">
        <div class="modal-dialog">

            <!-- Modal content-->
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Change password</h4>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>

                </div>
                <div class="modal-body">
                    <form method="post" id="admin-form" action="{{ url('admin/change_user_password') }}"
                        enctype="multipart/form-data" data-parsley-validate="true">
                        @csrf()
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Password</label>
                                    <input type="hidden" name="id" value="" id="userid">
                                    <div class="input-group mb-3">

                                        <input id="password" type="password" class="form-control jqv-input" data-jqv-required="true" data-parsley-required-message="Enter Password" data-parsley-minlength="8" required autocomplete="off" name="password">

                                        <div class="input-group-append" style="cursor: pointer;position: relative;box-sizing: border-box;height: auto;color: #fff;font-size: 16px;border: none;background: transparent;">
                        <span class="input-group-text" onclick="password_show_hide();">
                          <i class="fas fa-eye d-none" id="show_eye"></i>
                          <i class="fas fa-eye-slash" id="hide_eye"></i>
                        </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Re-enter Password</label>
                                    <div class="input-group mb-3">

                                        <input id="new_password" type="password" class="form-control jqv-input" data-parsley-minlength="8" data-parsley-equalto="#password" data-parsley-required-message="Please re-enter password." autocomplete="off" required name="new_pswd" data-parsley-trigger="keyup" data-parsley-equalto-message="Both passwords should be the same">

                                        <div class="input-group-append" style="cursor: pointer;position: relative;box-sizing: border-box;height: auto;color: #fff;font-size: 16px;border: none;background: transparent;">
                        <span class="input-group-text" onclick="new_password_show_hide();">
                          <i class="fas fa-eye d-none" id="show_eye_new"></i>
                          <i class="fas fa-eye-slash" id="hide_eye_new"></i>
                        </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <button type="submit" class="btn btn-primary">Change</button>
                                </div>
                            </div>
                        </div>





                    </form>
                </div>

            </div>

        </div>
    </div>
    <style>
        .modal_loader {
            display: none;
            position: fixed;
            z-index: 1000;
            top: 0;
            left: 0;
            height: 100%;
            width: 100%;
            background: rgba(255, 255, 255, .8) url('https://i.stack.imgur.com/FhHRx.gif') 50% 50% no-repeat;
        }

        /* When the body has the loading class, we turn
    the scrollbar off with overflow:hidden */
        body.my-loading .modal_loader {
            overflow: hidden;
        }

        /* Anytime the body has the loading class, our
    modal element will be visible */
        body.my-loading .modal_loader {
            display: block;
        }

        .custom-file-label {
            overflow: hidden;
            white-space: nowrap;
            padding-right: 6em;
            text-overflow: ellipsis;
        }

        #image_crop_section {
            max-width: 100% !important;
        }
    </style>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.3/jquery.validate.min.js"></script>

    <!-- BEGIN GLOBAL MANDATORY SCRIPTS -->
    <script src="{{ asset('') }}admin-assets/assets/js/libs/jquery-3.1.1.min.js"></script>
    <script src="{{ asset('') }}admin-assets/bootstrap/js/popper.min.js"></script>
    <script src="{{ asset('') }}admin-assets/bootstrap/js/bootstrap.min.js"></script>
    <script src="{{ asset('') }}admin-assets/plugins/scrollbar/jquery.mCustomScrollbar.concat.min.js"></script>
    <script src="https://unpkg.com/bootstrap-datepicker@1.9.0/dist/js/bootstrap-datepicker.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    {{-- <script src="{{asset('custom_js/')}}/jquery-validation/jquery.validate.min.js"></script> --}}
    <script src="{{ asset('admin-assets/assets/js/app.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.2/js/all.min.js"
        integrity="sha512-8pHNiqTlsrRjVD4A/3va++W1sMbUHwWxxRPWNyVlql3T+Hgfd81Qc6FC5WMXDC+tSauxxzp1tgiAvSKFu1qIlA=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.2/js/solid.min.js"
        integrity="sha512-LKdDHe5ZhpmiH6Kd6crBCESKkS6ryNpGRoBjGeh5mM/BW3NRN4WH8pyd7lHgQTTHQm5nhu0M+UQclYQalQzJnw=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/parsley.js/2.9.2/parsley.min.js"
        integrity="sha512-eyHL1atYNycXNXZMDndxrDhNAegH2BDWt1TmkXJPoGf1WLlNYt08CSjkqF5lnCRmdm3IrkHid8s2jOUY4NIZVQ=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.js"
        integrity="sha512-K/oyQtMXpxI4+K0W7H25UopjM8pzq0yrVdFdG21Fh5dBe91I40pDd9A4lzNlHPHBIP2cwZuoxaUSX0GJSObvGA=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>


    <script type="text/javascript">
        today = "<?php echo date('Y-m-d'); ?>";
        jQuery(function() {
            App2.init();
            App.init({
                site_url: '{{ url('/') }}',
                base_url: '{{ url('/') }}',
                site_name: '{{ config('global.site_name') }}',
            });
            App.toast([]);

            App.initTreeView();
        });
        $('.date').datepicker({
            orientation: "bottom auto",
            todayHighlight: true,
            format: "yyyy-mm-dd",
            autoclose: true,
        });

        window.Parsley.addValidator('fileextension', {
            validateString: function(value, requirement) {
                var fileExtension = value.split('.').pop();
                extns = requirement.split(',');
                if (extns.indexOf(fileExtension.toLowerCase()) == -1) {
                    return fileExtension === requirement;
                }
            },
        });
        window.Parsley.addValidator('maxFileSize', {
            validateString: function(_value, maxSize, parsleyInstance) {
                var files = parsleyInstance.$element[0].files;
                return files.length != 1 || files[0].size <= maxSize * 1024;
            },
            requirementType: 'integer',
        });

        window.Parsley.addValidator('lt', {
            validateString: function(value, requirement) {
                return parseFloat(value) < parseRequirement(requirement);
            },
            priority: 32
        });
        var parseRequirement = function(requirement) {
            if (isNaN(+requirement))
                return parseFloat(jQuery(requirement).val());
            else
                return +requirement;
        };

        window.Parsley.addValidator('lte', {
            validateString: function(value, requirement) {
                return parseFloat(value) <= parseRequirement(requirement);
            },
            priority: 32
        });
        window.Parsley.addValidator('imagedimensions', {
            requirementType: 'string',
            validateString: function(value, requirement, parsleyInstance) {
                let file = parsleyInstance.$element[0].files[0];
                let [width, height] = requirement.split('x');
                let image = new Image();
                let deferred = $.Deferred();

                image.src = window.URL.createObjectURL(file);
                image.onload = function() {
                    if (image.width == width && image.height == height) {
                        deferred.resolve();
                    } else {
                        deferred.reject();
                    }
                };

                return deferred.promise();
            },
            messages: {
                en: 'Image dimensions should be  %spx'
            }
        });

        window.Parsley.addValidator('dategttoday', {
            validateString: function (value) {
                if (value !== '') {
                    return Date.parse(value) >= Date.parse(today);
                }
                return true;
            },
            messages: {
                en: 'Date should be equal or greater than today'
            }
        });


        // Handle record delete
        $('body').off('click', '[data-role="unlink"]');
        $('body').on('click', '[data-role="unlink"]', function(e) {
            e.preventDefault();
            var msg = $(this).data('message') || 'Are you sure that you want to delete this record?';
            var href = $(this).attr('href');

            App.confirm('Confirm Delete', msg, function() {
                var ajxReq = $.ajax({
                    url: href,
                    type: 'DELETE',
                    dataType: 'json',
                    data: {
                        "_token": "{{ csrf_token() }}",
                    },
                    success: function(res) {
                        if (res['status'] == 1) {
                            App.alert(res['message'] || 'Deleted successfully', 'Success!');
                            setTimeout(function() {
                                window.location.reload();
                            }, 1500);

                        } else {
                            App.alert(res['message'] || 'Unable to delete the record.',
                                'Failed!');
                        }
                    },
                    error: function(jqXhr, textStatus, errorMessage) {

                    }
                });
            });

        });

        $('body').off('click', '[data-role="approve"]');
        $('body').on('click', '[data-role="approve"]', function(e) {
            e.preventDefault();
            var msg = $(this).data('message') || 'Are you sure that you want to approve this record?';
            var href = $(this).attr('href');
            var title = $(this).data('title') || 'Confirm Approve';

            App.confirm(title, msg, function() {
                var ajxReq = $.ajax({
                    url: href,
                    type: 'GET',
                    dataType: 'json',
                    data: {
                        "_token": "{{ csrf_token() }}",
                    },
                    success: function(res) {
                        if (res['status'] == 1) {
                            App.alert(res['message'] || 'Approved successfully', 'Success!');
                            setTimeout(function() {
                                window.location.reload();
                            }, 1500);

                        } else {
                            App.alert(res['message'] || 'Unable to approve the record.',
                                'Failed!');
                        }
                    },
                    error: function(jqXhr, textStatus, errorMessage) {

                    }
                });
            });

        });
        $('body').off('click', '[data-role="reject"]');
        $('body').on('click', '[data-role="reject"]', function(e) {
            e.preventDefault();
            var msg = $(this).data('message') || 'Are you sure that you want to reject this record?';
            var href = $(this).attr('href');
            var title = $(this).data('title') || 'Confirm Reject';

            App.confirm(title, msg, function() {
                var ajxReq = $.ajax({
                    url: href,
                    type: 'GET',
                    dataType: 'json',
                    data: {
                        "_token": "{{ csrf_token() }}",
                    },
                    success: function(res) {
                        if (res['status'] == 1) {
                            App.alert(res['message'] || 'Rejected successfully', 'Success!');
                            setTimeout(function() {
                                window.location.reload();
                            }, 1500);

                        } else {
                            App.alert(res['message'] || 'Unable to reject the record.',
                                'Failed!');
                        }
                    },
                    error: function(jqXhr, textStatus, errorMessage) {

                    }
                });
            });

        });

        $(document).on('change', '.custom-file-input', function() {
            var file = $(this)[0].files[0].name;
            $(this).next('.custom-file-label').html(file);
        });

        $('body').off('click', '[data-role="verify"]');
        $('body').on('click', '[data-role="verify"]', function(e) {
            e.preventDefault();
            var href = $(this).attr('url');

            $.ajax({
                url: href,
                type: 'POST',
                dataType: 'json',
                data: {
                    "_token": "{{ csrf_token() }}",
                },
                success: function(res) {
                    if (res['status'] == 1) {
                        App.alert(res['message'] || 'Verified successfully', 'Success!');
                        setTimeout(function() {
                            window.location.reload();
                        }, 1500);

                    } else {
                        App.alert(res['message'] || 'Unable to verify the record.', 'Failed!');
                    }
                },
                error: function(jqXhr, textStatus, errorMessage) {

                }
            });

        });
        $(".change_status").change(function() {
            status = 0;
            if (this.checked) {
                status = 1;
            }

            $.ajax({
                type: "POST",
                enctype: 'multipart/form-data',
                url: $(this).data('url'),
                data: {
                    "id": $(this).data('id'),
                    'status': status,
                    "_token": "{{ csrf_token() }}"
                },
                timeout: 600000,
                dataType: 'json',
                success: function(res) {
                    App.loading(false);

                    if (res['status'] == 0) {
                        var m = res['message']
                        App.alert(m, 'Oops!');
                        setTimeout(function() {
                            window.location.reload();
                        }, 1500);
                    } else {
                        App.alert(res['message']);
                    }
                },
                error: function(e) {
                    App.alert(e.responseText, 'Oops!');
                }
            });
        });
        $(document).on('keyup', 'input[type="text"],textarea', function() {
            _name = $(this).attr("name");
            _type = $(this).attr("type");
            if (_name == "email" || _name == "r_email" || _name == "password" || _type == "email" || _type ==
                "password" || $(this).hasClass("no-caps")) {
                return false;
            }
            txt = $(this).val();
            //$(this).val(txt.substr(0,1).toUpperCase()+txt.substr(1));
        });
        // Load Provinces on Country Change
        $('body').off('change', '[data-role="country-change"]');
        $('body').on('change', '[data-role="country-change"]', function() {
            var $t = $(this);
            var $dialcode = $('#' + $t.data('input-dial-code'));
            var $state = $('#' + $t.data('input-state'));

            if ($dialcode.length > 0) {
                var code = $t.find('option:selected').data('phone-code');
                console.log(code)
                if (code == '') {
                    $dialcode.val('');
                } else {
                    $dialcode.val(code);
                }
            }

            if ($state.length > 0) {

                var id = $t.val();
                var html = '<option value="">Select</option>';
                $state.html(html);
                $state.trigger('change');

                if (id != '') {
                    $.ajax({
                        type: "POST",
                        enctype: 'multipart/form-data',
                        url: "{{ url('admin/states/get_by_country') }}",
                        data: {
                            "id": id,
                            "_token": "{{ csrf_token() }}"
                        },
                        timeout: 600000,
                        dataType: 'json',
                        success: function(res) {
                            for (var i = 0; i < res['states'].length; i++) {
                                html += '<option value="' + res['states'][i]['id'] + '">' + res[
                                    'states'][i]['name'] + '</option>';
                                if (i == res['states'].length - 1) {
                                    $state.html(html);
                                    // $('.selectpicker').selectpicker('refresh')
                                }
                            }
                        }
                    });
                }
            }
        });
        $('body').off('change', '[data-role="state-change"]');
        $('body').on('change', '[data-role="state-change"]', function() {
            var $t = $(this);
            var $city = $('#' + $t.data('input-city'));

            if ($city.length > 0) {
                var id = $t.val();
                var html = '<option value="">Select</option>';

                $city.html(html);
                if (id != '') {
                    $.ajax({
                        type: "POST",
                        enctype: 'multipart/form-data',
                        url: "{{ url('admin/cities/get_by_state') }}",
                        data: {
                            "id": id,
                            "_token": "{{ csrf_token() }}"
                        },
                        timeout: 600000,
                        dataType: 'json',
                        success: function(res) {
                            for (var i = 0; i < res['cities'].length; i++) {
                                html += '<option value="' + res['cities'][i]['id'] + '">' + res[
                                    'cities'][i]['name'] + '</option>';
                                if (i == res['cities'].length - 1) {
                                    $city.html(html);
                                    // $('.selectpicker').selectpicker('refresh')
                                }
                            }
                        }
                    });
                }

            }
        });
        $('body').off('change', '[data-role="vendor-change"]');
        $('body').on('change', '[data-role="vendor-change"]', function() {
            var $t = $(this);
            var $city = $('#' + $t.data('input-store'));

            if ($city.length > 0) {
                var id = $t.val();
                var html = '<option value="">Select</option>';

                $city.html(html);
                if (id != '') {
                    $.ajax({
                        type: "POST",
                        enctype: 'multipart/form-data',
                        url: "{{ url('admin/store/get_by_vendor') }}",
                        data: {
                            "id": id,
                            "_token": "{{ csrf_token() }}"
                        },
                        timeout: 600000,
                        dataType: 'json',
                        success: function(res) {
                            for (var i = 0; i < res['stores'].length; i++) {
                                html += '<option value="' + res['stores'][i]['id'] + '">' + res[
                                    'stores'][i]['store_name'] + '</option>';
                                if (i == res['stores'].length - 1) {
                                    $city.html(html);
                                    // $('.selectpicker').selectpicker('refresh')
                                }
                            }
                        }
                    });
                }

            }
        });
        $('body').off('click', '[data-role="change_password"]');
        $('body').on('click', '[data-role="change_password"]', function(e) {
            var userid = $(this).attr('userid');
            $('#userid').val(userid);
            $('#changepassword').modal('show');
        });





        $(".flatpickr-input").flatpickr({
            enableTime: false,
            dateFormat: "Y-m-d"
        });

        let arrow = document.querySelectorAll(".arrow");
        for (var i = 0; i < arrow.length; i++) {
            arrow[i].addEventListener("click", (e) => {
                let arrowParent = e.target.parentElement.parentElement; //selecting main parent of arrow
                arrowParent.classList.toggle("showMenu");
            });
        }

        let sidebar = document.querySelector(".sidebar");
        let sidebarBtn = document.querySelector(".bx-menu");
        console.log(sidebarBtn);
        sidebarBtn.addEventListener("click", () => {
            sidebar.classList.toggle("close");
        });

        $(".progress-bar-1").css('width', '30%');
        $(".progress-bar-2").css('width', '70%');


        const body = document.querySelector("body"),
            modeSwitch = body.querySelector(".toggle-switch"),
            modeText = body.querySelector(".mode-text");
        modeSwitch.addEventListener("click", () => {
            body.classList.toggle("dark");

            if (body.classList.contains("dark")) {
                modeText.innerText = "Light mode";
            } else {
                modeText.innerText = "Dark mode";

            }
        });
    </script>
<script>
    function password_show_hide() {
        var x = document.getElementById("password");
        var show_eye = document.getElementById("show_eye");
        var hide_eye = document.getElementById("hide_eye");
        show_eye.classList.remove("d-none");
        if (x.type === "password") {
            x.type = "text";
            hide_eye.style.display = "none";
            show_eye.style.display = "block";
        } else {
            x.type = "password";
            hide_eye.style.display = "block";
            show_eye.style.display = "none";
        }
    }
</script>
    <script>
        function new_password_show_hide() {
            var x = document.getElementById("new_password");
            var show_eye = document.getElementById("show_eye_new");
            var hide_eye = document.getElementById("hide_eye_new");
            show_eye.classList.remove("d-none");
            if (x.type === "password") {
                x.type = "text";
                hide_eye.style.display = "none";
                show_eye.style.display = "block";
            } else {
                x.type = "password";
                hide_eye.style.display = "block";
                show_eye.style.display = "none";
            }
        }
    </script>
    <!-- END GLOBAL MANDATORY SCRIPTS -->

    <!-- BEGIN PAGE LEVEL PLUGINS/CUSTOM SCRIPTS -->
    @yield('script')
    <!-- BEGIN PAGE LEVEL PLUGINS/CUSTOM SCRIPTS -->
    
    <script>
        $('.table-responsive').on('show.bs.dropdown', function () {
             $('.table-responsive').css( "overflow", "inherit" );
        });
        
        $('.table-responsive').on('hide.bs.dropdown', function () {
             $('.table-responsive').css( "overflow", "auto" );
        })
    </script>
</body>

</html>
