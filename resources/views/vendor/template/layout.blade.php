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
    <title>{{ config('global.site_name') }} | Vendor</title>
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
            <a href="{{ url('vendor/dashboard') }}" class=""> <img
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
                    <a class="dropdown-item" href="{{ url('vendor/change_password') }}">
                        <i class="mr-1 flaticon-key-2"></i> <span>Change Password</span>
                    </a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" href="{{ url('vendor/logout') }}">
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
            <li>
                <a href="{{ url('vendor/dashboard') }}">
                    <i class='bx bx-grid-alt'></i>
                    <span class="link_name">Dashboard</span>
                </a>
                <ul class="sub-menu blank">
                    <li>
                        <a class="link_name" href="{{ url('vendor/dashboard') }}">Dashboard</a>
                    </li>
                </ul>
            </li>
            <li>
                <a href="{{ url('vendor/edit_profile') }}">
                    <!--<i class='bx bx-user-circle'></i>-->
                    <i><img src="{{ asset('') }}admin-assets/assets/img/Profile.png" width="18"></i>
                    <span class="link_name">{{Auth::user()->name}} Profile</span>
                </a>
                <ul class="sub-menu blank">
                    <li>
                        <a class="link_name" href="{{ url('vendor/edit_profile') }}">{{Auth::user()->name}} Profile</a>
                    </li>
                </ul>
            </li>


            <li>
                <a href="{{ route('vendor.food_category') }}">
                    <!--<i class='bx bx-box'></i>-->
                    <i><img src="{{ asset('') }}admin-assets/assets/img/Categories.png" width="18"></i>
                    <span class="link_name">Categories</span>
                </a>
                <ul class="sub-menu blank">
                    <li>
                        <a class="link_name" href="{{ route('vendor.food_category') }}">Categories</a>
                    </li>
                </ul>
            </li>

            @if (canViewProducts())
            @if (auth()->user()->user_type_id != \App\Models\AccountType::INDIVIDUALS)
            <li>
                <a href="{{ get_products_route() }}">
                    <!--<i class='bx bx-box'></i>-->
                    <i><img src="{{ asset('') }}admin-assets/assets/img/Food-product.png" width="18"></i>
                    <span class="link_name">{{ get_products_title() }}</span>
                </a>
                <ul class="sub-menu blank">
                    <li>
                        <a class="link_name" href="{{ get_products_route() }}">{{ get_products_title() }}</a>
                    </li>
                </ul>
            </li>
            @endif

         

            @endif
            @if (auth()->user()->user_type_id != \App\Models\AccountType::INDIVIDUALS)
            <li>
                <a href="#">
                    <i class='bx bx-cart-alt'></i>
                    <span class="link_name">Orders</span>
                </a>
                @php
                    
                    
                    $tableOrderCount = DB::table('orders')
                        ->where('store_id', auth()->user()->id)
                        
                        ->where("order_from", 1)
                        ->count();

                    $driveOrderCount = DB::table('orders')
                        ->where('store_id', auth()->user()->id)
                        
                        ->where("order_from", 2)
                        ->count();

                    $walkinOrderCount = DB::table('orders')
                        ->where('store_id', auth()->user()->id)
                        
                        ->where("order_from", 3)
                        ->count();
                @endphp
                <ul class="sub-menu">
                    <li>
                        <a class="link_name" href="{{ get_orders_route() }}">Table Orders ({{ $tableOrderCount }})</a>
                    </li>
                    
                    <li>
                        <a class="link_name" href="{{ route('vendor.food.orders.drive-through') }}">Drive Through Orders ({{ $driveOrderCount }})</a>
                    </li>
                    <li>
                        <a class="link_name" href="{{ route('vendor.food.orders.walk-in') }}">Walk-in Orders ({{ $walkinOrderCount }})</a>
                    </li>

                </ul>
            </li>

            <li>
                <a href="#">
                    <!--<i class='bx bx-cart-alt'></i>-->
                    <i><img src="{{ asset('') }}admin-assets/assets/img/table-bookings.png" width="18"></i>
                    <span class="link_name">Table Bookings</span>
                </a>
                <ul class="sub-menu">
                @php 
                $user_table_bookings = DB::table('user_table_bookings')
                        ->where('store_id', auth()->user()->id)
                        ->count();
                        @endphp
                    <li><a class="link_name" href="{{ route('vendor.table_bookings') }}">Table Bookings ({{$user_table_bookings}})</a></li>
                    

                </ul>
            </li>


            @endif
            @php
                $usr_type = 0;
                $usr_data = \DB::table('users')->where(['id'=>auth()->user()->id])->get();
                if($usr_data->count() > 0){
                    $usr_type = $usr_data->first()->user_type_id??0;
                }
            @endphp
         
                <li>
                <a href="{{ route('vendor.table_settings') }}">
                    <!--<i class="bx">-->
                    <!--    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"><path fill="currentColor" d="M13 17a.999.999 0 1 0-1.998 0a.999.999 0 0 0 1.997 0Zm-.26-7.853a.75.75 0 0 0-1.493.103l.004 4.501l.007.102a.75.75 0 0 0 1.493-.103l-.004-4.502l-.007-.101Zm1.23-5.488c-.857-1.548-3.082-1.548-3.938 0L2.286 17.66c-.83 1.5.255 3.34 1.97 3.34h15.49c1.714 0 2.799-1.84 1.969-3.34l-7.746-14Zm-2.626.726a.75.75 0 0 1 1.313 0l7.745 14.002a.75.75 0 0 1-.656 1.113H4.256a.75.75 0 0 1-.657-1.113l7.745-14.002Z"/></svg>-->
                    <!--</i>-->
                    <i><img src="{{ asset('') }}admin-assets/assets/img/table-settings.png" width="18"></i>
                    <span class="link_name">Table Booking Settings</span>
                </a>
                <ul class="sub-menu">
                    <li>
                        <a class="link_name" href="{{ route('vendor.table_settings') }}">Table Booking Settings</a>
                    </li>
                </ul>
            </li>
            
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
                    <li>
                        <a  href="{{ route('vendor.reports.food') }}">Foods</a>
                    </li>

                    <li>
                        <a  href="{{ route('vendor.reports.table-order') }}">Table Order</a>
                    </li>

                    <li>
                        <a  href="{{ route('vendor.reports.drive-through') }}">Drive Through</a>
                    </li>

                    <li>
                        <a  href="{{ route('vendor.reports.walk-in') }}">Walk In</a>
                    </li>

                    <li>
                        <a  href="{{ route('vendor.reports.table-booking') }}">Table Booking</a>
                    </li>

                    <!-- <li>
                        <a href="{{ route("vendor.reports.restaurant-commission") }}">Restaurant Commission</a>
                    </li> -->
                </ul>
            </li>
            
            <li class="d-none">
                <a href="{{ route('vendor.table_bookings') }}">
                    <i class="bx">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"><path fill="currentColor" d="M13 17a.999.999 0 1 0-1.998 0a.999.999 0 0 0 1.997 0Zm-.26-7.853a.75.75 0 0 0-1.493.103l.004 4.501l.007.102a.75.75 0 0 0 1.493-.103l-.004-4.502l-.007-.101Zm1.23-5.488c-.857-1.548-3.082-1.548-3.938 0L2.286 17.66c-.83 1.5.255 3.34 1.97 3.34h15.49c1.714 0 2.799-1.84 1.969-3.34l-7.746-14Zm-2.626.726a.75.75 0 0 1 1.313 0l7.745 14.002a.75.75 0 0 1-.656 1.113H4.256a.75.75 0 0 1-.657-1.113l7.745-14.002Z"/></svg>
                    </i>
                    <span class="link_name">Table Bookings</span>
                </a>
                <ul class="sub-menu">
                    <li>
                        <a class="link_name" href="{{ route('vendor.table_bookings') }}">Table Bookings</a>
                    </li>
                </ul>
            </li>
            <li>
                    <div class="iocn-link">
                        <a href="#">
                            <i><img src="{{ asset('') }}admin-assets/assets/img/order-review.png" width="18"></i>
                            <span class="link_name">Reviews</span>
                        </a>
                        <i class='bx bxs-chevron-down arrow'></i>
                    </div>
                    <ul class="sub-menu">
                        
                        <li>
                            <a href="{{ route('vendor.order_reviews') }}">Orders Reviews</a>
                        </li>
                       

                       
                        
                        
                        <!-- <li>
                            <a href="{{ url('admin/table_booking_reviews') }}">Table Booking Reviews</a>
                        </li> -->
                    </ul>
                </li>
              
            <li>
                <a href="{{ url('vendor/earning')  }}">
                    <!--<i class='bx bx-wallet-alt'></i>-->
                    <i><img src="{{ asset('') }}admin-assets/assets/img/earning.png" width="18"></i>
                    <span class="link_name">Earning</span>
                </a>
                <ul class="sub-menu">
                    <li>
                        <a class="link_name" href="{{ url('vendor/earning') }}">Earning</a>
                    </li>
                </ul>
            </li>
            <li class="d-none">
                <a href="{{ url('vendor/withdraw-list') }}">
                    <iconify-icon style="margin-left: 17px;" icon="vaadin:money-withdraw"></iconify-icon>
                    <span class="link_name">Withdraw Requests</span>
                </a>
                <ul class="sub-menu">
                    <li>
                        <a class="link_name" href="{{ url('vendor/withdraw-list') }}">Withdraw Requests</a>
                    </li>
                </ul>
            </li>
            
            


            <li>
                <a href="{{ route('vendor.restaurant.tables') }}">
                    <i class='bx bx-table'></i>
                    <span class="link_name">Tables</span>
                </a>
                <ul class="sub-menu">
                    <li>
                        <a class="link_name" href="{{ route('vendor.restaurant.tables') }}">All Tables</a>
                    </li>
                </ul>
            </li>


            
            
            

            {{-- <li>
                <a href="{{ url('vendor/videos') }}">
                    <i class='bx bx-video'></i>
                    <span class="link_name">Videos</span>
                </a>
                <ul class="sub-menu blank">
                    <li>
                        <a class="link_name" href="{{ url('vendor/videos') }}">Videos</a>
                    </li>
                </ul>
            </li>

            <li>
                <a href="{{ url('vendor/pictures') }}">
                    <i class='bx bx-image-alt'></i>
                    <span class="link_name">Pictures</span>
                </a>
                <ul class="sub-menu blank">
                    <li>
                        <a class="link_name" href="{{ url('vendor/pictures') }}">Pictures</a>
                    </li>
                </ul>
            </li>
             --}}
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
                    <a href="{{ url('vendor/dashboard') }}"
                        class="d-flex align-items-center mb-2 mb-lg-0 text-dark text-decoration-none">
                        <img src="{{ asset('') }}admin-assets/assets/img/tapgo.png" class="img-fluid brand-logo"
                            alt="">
                    </a>
                </div>

                <div class="text-end d-flex align-items-center header-end">

                    <div class="dropdown">
                        <button class="dropdown-toggle" type="button" id="dropdownMenuButton"
                            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <span class="profile-name">Hi, {{Auth::user()->name}}</span>
                            @if(Auth::user()->user_image == null)
                            <img src="{{ asset('') }}admin-assets/assets/img/profile-icon.svg" alt="mdo"
                                width="32" height="32" class="rounded-circle">
                                @else
                                <img src="{{ Auth::user()->user_image }}" alt="mdo"
                                     width="32" height="32" class="rounded-circle">
                            @endif
                        </button>
                        <div class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                            <a class="dropdown-item" href="{{ url('vendor/dashboard') }}"><i
                                    class='bx bx-grid-alt'></i> Dashboard</a>
                            <!-- <a class="dropdown-item" href="{{ url('vendor/edit_profile') }}"><i
                                    class='bx bx-user'></i> Edit Profile</a> -->
                                    <a href="{{ route("vendor.restaurant.tables.download.all.qr.pdf") }}" class="dropdown-item"><i class="bx bx-download"></i> Download All QR Codes</a>
                            <a class="dropdown-item" href="{{ route('vendor.qr.download.booking') }}"><i class='bx bx-download'></i> Booking Table QR Download</a>
                            <a class="dropdown-item" href="{{ route('vendor.qr.download.drive.through') }}"><i class='bx bx-download'></i> Drive Through QR Download</a>
                            <a class="dropdown-item" href="{{ route('vendor.qr.download.walk-in') }}"><i class='bx bx-download'></i> Walk-in QR Download</a>
                            <a class="dropdown-item" href="{{ url('vendor/change_password') }}"><i
                                    class='bx bxs-key'></i> Change Password</a>
                            <a class="dropdown-item" href="{{ url('vendor/logout') }}"><i class='bx bx-log-out'></i>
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
                            <li><a href="{{ url('vendor/dashboard') }}"><i class="flaticon-home-fill"></i></a>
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
                    <form method="post" id="admin-form" action="{{ url('vendor/change_user_password') }}"
                        enctype="multipart/form-data" data-parsley-validate="true">
                        @csrf()
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Password</label>
                                    <input type="hidden" name="id" value="" id="userid">
                                    <input type="password" name="password" id="password"
                                        class="form-control jqv-input" data-jqv-required="true" required
                                        data-parsley-required-message="Enter Password" data-parsley-minlength="8"
                                        autocomplete="off">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Re-enter Password</label>
                                    <input type="password" name="new_pswd" class="form-control jqv-input"
                                        data-parsley-minlength="8" data-parsley-equalto="#password"
                                        autocomplete="off" required
                                        data-parsley-required-message="Please re-enter password."
                                         data-parsley-trigger="keyup" data-parsley-equalto-message="Both passwords should be the same">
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
        iconify-icon:hover {color:#fff;}
        iconify-icon {font-size: 20px;
            margin-right: 20px;
        }
    </style>
    <!-- BEGIN GLOBAL MANDATORY SCRIPTS -->

    <script src="{{ asset('') }}admin-assets/assets/js/libs/jquery-3.1.1.min.js"></script>


    <script src="{{ asset('') }}admin-assets/bootstrap/js/popper.min.js"></script>
    <script src="{{ asset('') }}admin-assets/bootstrap/js/bootstrap.min.js"></script>


    <script src="{{ asset('') }}admin-assets/plugins/scrollbar/jquery.mCustomScrollbar.concat.min.js"></script>
    <script src="https://unpkg.com/bootstrap-datepicker@1.9.0/dist/js/bootstrap-datepicker.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    {{-- <script src="{{asset('custom_js/')}}/jquery-validation/jquery.validate.min.js"></script> --}}
    <script src="{{ asset('admin-assets/assets/js/app.js') }}" defer></script>
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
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
    <script src="{{ asset('js/app.js') }}"></script>
    <script type="text/javascript">
        today = "<?php echo date('Y-m-d'); ?>";
        let orderTableCount        = 0;
        let walkinOrderCount       = 0;
        let driveThroughOrderCount = 0;
        let audio;

        jQuery.noConflict();
        (function($) {

            App.init({
                site_url: '{{ url('/') }}',
                base_url: '{{ url('/') }}',
                site_name: '{{ config('global.site_name') }}',
            });
            App.toast([]);

            App.initTreeView();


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
            jQuery('body').off('click', '[data-role="unlink"]');
            jQuery('body').on('click', '[data-role="unlink"]', function(e) {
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

            jQuery('body').off('click', '[data-role="approve"]');
            jQuery('body').on('click', '[data-role="approve"]', function(e) {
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
            jQuery('body').off('click', '[data-role="reject"]');
            jQuery('body').on('click', '[data-role="reject"]', function(e) {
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

            jQuery(document).on('change', '.custom-file-input', function() {
                var file = $(this)[0].files[0].name;
                $(this).next('.custom-file-label').html(file);
            });

            jQuery('body').off('click', '[data-role="verify"]');
            jQuery('body').on('click', '[data-role="verify"]', function(e) {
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
            jQuery(".change_status").change(function() {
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
            jQuery(document).on('keyup', 'input[type="text"],textarea', function() {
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
            jQuery('body').off('change', '[data-role="country-change"]');
            jQuery('body').on('change', '[data-role="country-change"]', function() {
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
                            url: "{{ url('vendor/states/get_by_country') }}",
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
            jQuery('body').off('change', '[data-role="state-change"]');
            jQuery('body').on('change', '[data-role="state-change"]', function() {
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
                            url: "{{ url('vendor/cities/get_by_state') }}",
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
            jQuery('body').off('change', '[data-role="vendor-change"]');
            jQuery('body').on('change', '[data-role="vendor-change"]', function() {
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
                            url: "{{ url('vendor/store/get_by_vendor') }}",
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
            jQuery('body').off('click', '[data-role="change_password"]');
            jQuery('body').on('click', '[data-role="change_password"]', function(e) {
                var userid = $(this).attr('userid');
                $('#userid').val(userid);
                $('#changepassword').modal('show');
            });

        })(jQuery);








        jQuery(".flatpickr-input").flatpickr({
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

        jQuery(".progress-bar-1").css('width', '30%');
        jQuery(".progress-bar-2").css('width', '70%');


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

        function playNotificationSound() {
            audio = new Audio('{{ asset('table/notification.mp3') }}');
            audio.loop = false; // Loop the audio until the user closes the popup
            audio.play();
        }
        function handleNotificationClick(tableId) {
            
            jQuery.ajax({
                url: '{{route('vendor.updateNotificationRead')}}', 
                method: 'POST',
                data: {
                    table_id: tableId,
                    _token: '{{ csrf_token() }}' // Add CSRF token for Laravel
                },
                success: function(response) {
                    if (response.status === 'success') {
                        // Successfully updated, now update the unread notification count
                        updateUnreadNotificationCount();
                    }
                },
                error: function(error) {
                    console.error('Error updating notification:', error);
                }
            });
        }
        function handleNotificationClickdashboard(tableId) {
            const vendorDashboardUrl = "{{ route('vendor.dashboard') }}";
             window.location.href = vendorDashboardUrl;
            // jQuery.ajax({
            //     url: '{{route('vendor.updateNotificationRead')}}', 
            //     method: 'POST',
            //     data: {
            //         table_id: tableId,
            //         _token: '{{ csrf_token() }}' // Add CSRF token for Laravel
            //     },
            //     success: function(response) {
            //         if (response.status === 'success') {
            //             // Successfully updated, now update the unread notification count
            //             location.reload();
            //         }
            //     },
            //     error: function(error) {
            //         console.error('Error updating notification:', error);
            //     }
            // });
        }

        function updateUnreadNotificationCount() {
            jQuery.ajax({
                url: '{{ route('vendor.getUnreadNotificationCount') }}', // Replace with your route
                method: 'GET',
                success: function(response) {
                    if (response.status === 'success') {
                        // Update the notification count displayed on the dashboard
                        jQuery('.notification-count').text(response.unreadCount);
                        location.reload();
                        
                    }
                },
                error: function(error) {
                    console.error('Error fetching notification count:', error);
                }
            });
        }

        
        function updateUnreadNotificationCountdashboard() {
            jQuery.ajax({
                url: '{{ route('vendor.getUnreadNotificationCount') }}', // Replace with your route
                method: 'GET',
                success: function(response) {
                    if (response.status === 'success') {
                        // Update the notification count displayed on the dashboard
                        jQuery('.notification-count').text(response.unreadCount);
                        //location.reload();
                    }
                },
                error: function(error) {
                    console.error('Error fetching notification count:', error);
                }
            });
        }


        function deliverFood(orderId) {
            App.confirm('Confirmation?', 'Are you sure you want to deliver this order?', function() {
                jQuery.ajax({
                    url:'{{ url('vendor/food/order/change_status') }}',
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        "_token": "{{ csrf_token() }}",
                        "status_id": 1,
                        "order_id": orderId
                    },
                    success: function(res) {
                        if (res['status'] == 1) {
                            App.alert(res['message'] || 'Status changed successfully', 'Success!');
                            /*$("body").on("click", ".btn-primary", function () {
                                console.log("Clicked");
                                const div = document.getElementById("order-"+String(orderId));
                                if (div) {
                                    div.style = "display: none;";
                                    div.remove(); // Removes the element from the DOM
                                } else {
                                    console.log("Div not found!");
                                }
                            });*/

                            document.body.addEventListener("click", function (event) {
                                // Check if the clicked element has the class "btn-primary"
                                if (event.target && event.target.classList.contains("btn-primary")) {
                                    console.log("Clicked");

                                    // Assuming `orderId` is defined somewhere


                                    // Find the corresponding div
                                    const div = document.getElementById("order-" + String(orderId));
                                    if (div) {
                                        div.style.display = "none"; // Hide the element
                                        div.remove(); // Remove the element from the DOM
                                        if(document.querySelectorAll('.orders').length == 0){
                                            jQuery('#no-orders').show();
                                        }
                                    } else {
                                        console.log("Div not found!");
                                    }
                                    if(document.querySelectorAll('.orders').length == 0){
                                        document.getElementById('no-order').style.display = "block";
                                    }

                                    document.getElementById('walk-in-count').innerHTML = "Walk-In (" + document.querySelectorAll('.walk-in').length + ")";
                                    document.getElementById('drive-through-count').innerHTML = "Drive Through (" + document.querySelectorAll('.drive-through').length + ")";
                                    document.getElementById('table-order-count').innerHTML = "Table Order (" + document.querySelectorAll('.table-order').length + ")";
                                }
                            });

                        } else {
                            App.alert(res['message'] || 'Unable to change the record.',
                                'Failed!');
                        }
                    },
                    error: function(jqXhr, textStatus, errorMessage) {

                    }
                });

            });
        }


        
        function manageOrderReceivedEvent(data) {
            const processedOrderIds = new Set();
            if (processedOrderIds.has(data.orderId)) {
                console.log("Duplicate order detected, skipping:", data.orderId);
                return; // Skip duplicate
            }
            processedOrderIds.add(data.orderId);
            playNotificationSound();
            jQuery.ajax({
                url: '{{ url('vendor/food/order') }}/'+data.orderId,
                type: 'GET',
                dataType: 'json',
                data: {
                    "_token": "{{ csrf_token() }}",
                },
                success: function(response) {
                    if(response.status == 'success') {
                        if(data.order_from == 1) {
                            showTableOrder(response.order);
                        } else if(data.order_from == 2) {
                            showDriveOrder(response.order);
                        } else if(data.order_from == 3) {
                            showWalkInOrder(response.order);
                        }
                    }
                }
            });
        }


        function showWalkInOrder(data) {
            let downloadUrl = `{{ route('download.receipt', ':id') }}`.replace(':id', data.id);
            let notificationHtml = `
                <div class="col-lg-6 col-xl-4 col-6 col-12 walk-in orders" data-id="walk-in-${data.id}" id="order-${data.id}">
                    <div class="card my-2 border border-primary">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <!-- <img class="img-fluid mb-3 mt-3" src="https://dx.co.ae/restaurant-scanner/test/504504578003.png" alt=""> -->
                                <div class="">
                                    <h6 class="text-left mb-1">ID: <span class="text-left font-bold text-dark">#${data.invoice_id}</span></h6>
                                    <p class="mb-1"><i class="bx bxs-user me-2"></i> Name <span class="font-weight-bold text-dark">${data.name}</span></p>
                                    <p class="mb-1"><i class="bx bxs-mobile me-2"></i> Mobile <span class="font-weight-bold text-dark">${data.phone}</span></p>
                                    <p>Date and Time: ${data.created_at}</p>
                                </div>
                                <div class="d-flex flex-column">
                                    <span class="badge badge-primary mb-2">Walk-In</span>
                                    <span class="badge badge-dark">Paid</span>
                                     <a href="${downloadUrl}" class="badge mb-2">
                                        <img src="{{ asset('admin-assets/assets/img/print-icn-blue.png') }}" 
                                            alt="Print" 
                                            style="width: 20px; cursor: pointer;">
                                    </a>
                                </div>
                            </div>
                            <table class="table table-striped mt-2 mb-0 py-2">
                                <thead class="thead-light">
                                <tr><th>Dish</th>
                                    <th>Qty</th>
                                    <th class="text-right">Price</th>
                                </tr></thead>
                                <tbody>
            `;
            for(let i = 0; i < data.productsOrdered.length; i++) {
                notificationHtml += `
                    <tr>
                        <td>${data.productsOrdered[i].name}</td>
                        <td>${data.productsOrdered[i].quantity}</td>
                        <th class="text-end text-right">AED ${data.productsOrdered[i].price}</th>
                    </tr>
                `;
                if (data.productsOrdered[i].combo_items.length > 0) {
                    for (let j = 0; j < data.productsOrdered[i].combo_items.length; j++) {
                        notificationHtml += `<tr class="opacity-50">
                                    <td class=" ps-3" scope="row"><strong>Add-on: </strong>${data.productsOrdered[i].combo_items[j].product_name}</td>
                                    <td scope="row">${data.productsOrdered[i].combo_items[j].quantity}</td>
                                    <td class="text-end text-right">AED ${data.productsOrdered[i].combo_items[j].price}</td>
                                </tr>`;
                    }
                }
            }

            notificationHtml+=`
                                </tbody>
                            </table>
                            <table class="table table-borderless w-100 border-0 mt-3">
                                <tbody>
                                <tr>
                                    <td></td>
                                    <td class="text-right p-0">Service Fee</td>
                                    <th class="text-end text-right p-0">AED ${data.service_charge}</th>
                                </tr>
                                 <tr>
                                    <td></td>
                                    <td class="text-right p-0">Waiter Tip</td>
                                    <th class="text-end text-right p-0">AED ${data.tip_amount}</th>
                                </tr>

                                 <tr>
                                     <td></td>
                                     <td class="text-right p-0">Subtotal</td>
                                     <th class="text-end text-right p-0">AED ${data.grand_total - data.service_charge - data.tip_amount}</th>
                                 </tr>
                                <tr>
                                    <td></td>
                                    <td class="text-right p-0">Total</td>
                                    <th class="text-end text-right p-0">AED ${data.total}</th>
                                </tr>
                                ${data.special_request ? `
                                    <tr>
                                        <th colspan="12" class=" p-2 w-100" style=" color: #333; font-weight: bold; border-radius: 5px;">
                                            Special Request
                                        </th>
                                    </tr>
                                    <tr>
                                        <td colspan="12" class="w-100 text-center p-2" style="background-color: #FFFACD; color: #333; max-width: 300px; word-wrap: break-word;  white-space: normal; overflow-wrap: break-word; padding: 10px; border-radius: 5px;">
                                            ${data.special_request}
                                        </td>
                                    </tr>
                                ` : ''}

                                </tbody>
                            </table>
                            <button type="button" class="btn btn-sm btn-primary w-100 mb-md-2" onclick="deliverFood(${data.id})">Deliver</button>
                            
                        </div>
                    </div>
                </div>
            `;

            document.querySelector('#notifications').insertAdjacentHTML('afterbegin', notificationHtml);

            document.getElementById('walk-in-count').innerHTML = "Walk-In (" + document.querySelectorAll('.walk-in').length + ")";

        }



        function showDriveOrder(data){
            let downloadUrl = `{{ route('download.receipt', ':id') }}`.replace(':id', data.id);
            let notificationHtml = `
                <div class="col-lg-6 col-xl-4 col-6 col-12 drive-through orders" data-id="drive-${data.id}" id="order-${data.id}">
                    <div class="card my-2 border border-info">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <!-- <img class="img-fluid mb-3 mt-3" src="https://dx.co.ae/restaurant-scanner/test/504504578003.png" alt=""> -->
                                <div class="">
                                    <h6 class="text-left mb-1">ID: <span class="text-left font-bold text-dark">#${data.invoice_id}</span></h6>
                                    <p class="text-left  mb-1">Vehicle: <span class="font-weight-bold text-dark">${data.vehicle.brand}, ${data.vehicle.category} ${data.vehicle.plate_number}</span></p>
                                    <p class="mb-1"><i class="bx bxs-user me-2"></i> Name <span class="font-weight-bold text-dark">${data.name}</span></p>
                                    <p class="mb-1"><i class="bx bxs-mobile me-2"></i> Mobile <span class="font-weight-bold text-dark">${data.phone}</span></p>
                                    <p>Date and Time: ${data.created_at}</p>
                                </div>
                                <div class="d-flex flex-column">
                                    <span class="badge badge-info mb-2">Drive Through</span>
                                    <span class="badge badge-dark">Paid</span>
                                    <a href="${downloadUrl}" class="badge mb-2">
                                        <img src="{{ asset('admin-assets/assets/img/print-icn-blue.png') }}" 
                                            alt="Print" 
                                            style="width: 20px; cursor: pointer;">
                                    </a>
                                </div>
                            </div>
                            <table class="table table-striped mt-2 mb-0 py-2">
                                <thead class="thead-light">
                                <tr><th>Dish</th>
                                    <th>Qty</th>
                                    <th class="text-right">Price</th>
                                </tr></thead>
                                <tbody>
            `;
            for(let i = 0; i < data.productsOrdered.length; i++) {
                notificationHtml += `
                    <tr>
                        <td>${data.productsOrdered[i].name}</td>
                        <td>${data.productsOrdered[i].quantity}</td>
                        <th class="text-end text-right">AED ${data.productsOrdered[i].quantity * data.productsOrdered[i].price}</th>
                    </tr>
                `;
                if (data.productsOrdered[i].combo_items.length > 0) {
                    for (let j = 0; j < data.productsOrdered[i].combo_items.length; j++) {
                        notificationHtml += `<tr class="opacity-50">
                                    <td class=" ps-3" scope="row"><strong>Add-on: </strong>${data.productsOrdered[i].combo_items[j].product_name}</td>
                                    <td scope="row">${data.productsOrdered[i].combo_items[j].quantity}</td>
                                    <td class="text-end text-right">AED ${data.productsOrdered[i].combo_items[j].quantity * data.productsOrdered[i].combo_items[j].price}</td>
                                </tr>`;
                    }
                }
            }

            notificationHtml+=`
                                </tbody>
                            </table>
                            <table class="table table-borderless w-100 border-0 mt-3">
                                <tbody>
                                <tr>
                                    <td></td>
                                    <td class="text-right p-0">Service Fee</td>
                                    <th class="text-end text-right p-0">AED ${data.service_charge}</th>
                                </tr>
                                 <tr>
                                    <td></td>
                                    <td class="text-right p-0">Waiter Tip</td>
                                    <th class="text-end text-right p-0">AED ${data.tip_amount}</th>
                                </tr>
                                <tr>
                                    <td></td>
                                    <td class="text-right p-0">Subtotal</td>
                                    <th class="text-end text-right p-0">AED ${data.grand_total - data.service_charge - data.tip_amount}</th>
                                </tr>
                                <tr>
                                    <td></td>
                                    <td class="text-right p-0">Total</td>
                                    <th class="text-end text-right p-0">AED ${data.total}</th>
                                </tr>
                                ${data.special_request ? `
                                    <tr>
                                        <th colspan="12" class=" p-2 w-100" style=" color: #333; font-weight: bold; border-radius: 5px;">
                                            Special Request
                                        </th>
                                    </tr>
                                    <tr>
                                        <td colspan="12" class="text-center p-2 w-100" style="background-color: #FFFACD; color: #333; border-radius: 5px;">
                                            ${data.special_request}
                                        </td>
                                    </tr>
                                ` : ''}

                                </tbody>
                            </table>
                            <button type="button" class="btn btn-sm btn-primary w-100 mb-md-2" onclick="deliverFood(${data.id})">Deliver</button>
                            
                        </div>
                    </div>
                </div>
            `;

            document.querySelector('#notifications').insertAdjacentHTML('afterbegin', notificationHtml);
            document.getElementById('drive-through-count').innerHTML = "Drive Through (" + document.querySelectorAll('.drive-through').length + ")";
        }

        function showTableOrder(data){
            let downloadUrl = `{{ route('download.receipt', ':id') }}`.replace(':id', data.id);
            let notificationHtml = `
                <div class="col-lg-6 col-xl-4 col-6 col-12 table-order orders" data-id="table-order-${data.id}" id="order-${data.id}">
                    <div class="card my-2 border border-success">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <!-- <img class="img-fluid mb-3 mt-3" src="https://dx.co.ae/restaurant-scanner/test/504504578003.png" alt=""> -->
                                <div class="">
                                    <h6 class="text-left mb-1">ID: <span class="text-left font-bold text-dark">#${data.invoice_id}</span></h6>
                                    <p class="text-left mb-1">Table: <span class="font-weight-bold text-dark">${data.table_name}</span></p>
                                    <p class="mb-1"><i class="bx bxs-user me-2"></i> Name <span class="font-weight-bold text-dark">${data.name}</span></p>
                                    <p class="mb-1"><i class="bx bxs-mobile me-2"></i> Mobile <span class="font-weight-bold text-dark">${data.phone}</span></p>
                                    <p>Date and Time: ${data.created_at}</p>
                                </div>
                                <div class="d-flex flex-column">
                                    <span class="badge badge-success mb-2">Table Order</span>
                                    <span class="badge badge-dark">Paid</span>
                                    <a href="${downloadUrl}" class="badge mb-2">
                                        <img src="{{ asset('admin-assets/assets/img/print-icn-blue.png') }}" 
                                            alt="Print" 
                                            style="width: 20px; cursor: pointer;">
                                    </a>
                                </div>
                            </div>
                            <table class="table table-striped mt-2 mb-0 py-2">
                                <thead class="thead-light">
                                <tr><th>Dish</th>
                                    <th>Qty</th>
                                    <th class="text-right">Price</th>
                                </tr></thead>
                                <tbody>
            `;
            for(let i = 0; i < data.productsOrdered.length; i++) {
                notificationHtml += `
                    <tr>
                        <td>${data.productsOrdered[i].name}</td>
                        <td>${data.productsOrdered[i].quantity}</td>
                        <th class="text-end text-right">AED ${data.productsOrdered[i].quantity * data.productsOrdered[i].price}</th>
                    </tr>
                `;
                if (data.productsOrdered[i].combo_items.length > 0) {
                    for (let j = 0; j < data.productsOrdered[i].combo_items.length; j++) {
                        notificationHtml += `<tr class="opacity-50">
                                    <td class=" ps-3" scope="row"><strong>Add-on: </strong>${data.productsOrdered[i].combo_items[j].product_name}</td>
                                    <td scope="row">${data.productsOrdered[i].combo_items[j].quantity}</td>
                                    <td class="text-end text-right">AED ${data.productsOrdered[i].combo_items[j].quantity * data.productsOrdered[i].combo_items[j].price}</td>
                                </tr>`;
                    }
                }
            }

            notificationHtml+=`
                                </tbody>
                            </table>
                            <table class="table table-borderless w-100 border-0 mt-3">
                                <tbody>
                                <tr>
                                    <td></td>
                                    <td class="text-right p-0">Service Fee</td>
                                    <th class="text-end text-right p-0">AED ${data.service_charge}</th>
                                </tr>
                                <tr>
                                    <td></td>
                                    <td class="text-right p-0">Waiter Tip</td>
                                    <th class="text-end text-right p-0">AED ${data.tip_amount}</th>
                                </tr>
                                <tr>
                                    <td></td>
                                    <td class="text-right p-0">Subtotal</td>
                                    <th class="text-end text-right p-0">AED ${data.grand_total - data.service_charge - data.tip_amount}</th>
                                </tr>
                                <tr>
                                    <td></td>
                                    <td class="text-right p-0">Total</td>
                                    <th class="text-end text-right p-0">AED ${data.total}</th>
                                </tr>
                                ${data.special_request ? `
                                    <tr>
                                        <th colspan="12" class=" p-2 w-100" style=" color: #333; font-weight: bold; border-radius: 5px;">
                                            Special Request
                                        </th>
                                    </tr>
                                    <tr>
                                        <td colspan="12" class="text-center p-2 w-100" style="background-color: #FFFACD; color: #333; max-width: 300px; word-wrap: break-word;  white-space: normal; overflow-wrap: break-word; padding: 10px; border-radius: 5px;">
                                            ${data.special_request}
                                        </td>
                                    </tr>
                                ` : ''}

                                </tbody>
                            </table>
                            <button type="button" class="btn btn-sm btn-primary w-100 mb-md-2" onclick="deliverFood(${data.id})">Deliver</button>
                            
                        </div>
                    </div>
                </div>
            `;

            document.querySelector('#notifications').insertAdjacentHTML('afterbegin', notificationHtml);
            document.getElementById('table-order-count').innerHTML = "Table Order (" + document.querySelectorAll('.table-order').length + ")";
        }

        function showTableBooking(data) {
            console.log(data);

            const notificationHtml = `
                <div class="col-lg-6 col-xl-4 col-6 col-12 table-book" data-id="table-booking-${data.id}">
                    <div class="card my-2 border border-info">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div class="">
                                    <h6 class="text-left  mb-1">ID: <span class="text-left font-bold text-dark">${data.invoice_id}</span></h6>
                                    <p class="text-left  mb-1">Slot: <span class="font-weight-bold text-dark">${data.booking_date}, ${data.booking_from} - ${data.booking_to}</span></p>
                                    <p class="text-left  mb-1">Position: <span class="font-weight-bold text-dark">${data.position}</span></p>
                                    <p class="text-left  mb-1">Persons: <span class="font-weight-bold text-dark">${data.persons}</span></p>
                                    <p class="mb-1"><i class="bx bxs-user me-2"></i> Name <span class="font-weight-bold text-dark">${data.name}</span></p>
                                    <p class="mb-1"><i class="bx bxs-mobile me-2"></i> Mobile <span class="font-weight-bold text-dark">${data.phone}</span></p>
                                    <p class="mb-1"><i class='bx bxs-envelope me-2' ></i> Email <span class="font-weight-bold text-dark">${data.email}</span></p>
                                    <p>Booked On: ${data.created_at}</p>
                                </div>
                                <div class="d-flex flex-column">
                                    <span class="badge badge-info mb-2">Table Pre Booking</span>
                                    <span class="badge badge-dark d-none">${data.status}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            document.querySelector('#notifications').insertAdjacentHTML('afterbegin', notificationHtml);
        }




    </script>

   


    <script type="module">
        // Import the functions you need from the SDKs you need
        import { initializeApp } from "https://www.gstatic.com/firebasejs/9.6.10/firebase-app.js";
        import { getDatabase, ref, onValue, query, limitToLast } from "https://www.gstatic.com/firebasejs/9.6.10/firebase-database.js";

        // Your web app's Firebase configuration
        const firebaseConfig = {
            apiKey:'{{config("global.apiKey")}}',
            authDomain:'{{config("global.authDomain")}}',
            databaseURL:'{{config("global.databaseURL")}}',
            projectId:'{{config("global.projectId")}}',
            storageBucket:'{{config("global.storageBucket")}}',
            messagingSenderId:'{{config("global.messagingSenderId")}}',
            appId:'{{config("global.appId")}}',
        };

        // Initialize Firebase
        const app = initializeApp(firebaseConfig);
        const database = getDatabase(app);

        // Reference to your database path
        const dbRef = query(ref(database, 'Nottifications/'+'{{ auth()->user()->firebase_user_key }}'), limitToLast(5));
        const unreadCountElement = document.getElementById('unread-count');
        // Track the last known entry
        let lastKnownEntryTimestamp = null;
        let initialLoadCompleted = false;

        // Function to show Bootstrap toast notification
        function showToast(message,title='Notification',order_id=0) {
            const toastContainer = document.getElementById('toast-container');
            const toast = document.createElement('a');
            toast.href = `{{url('admin/appointments/view')}}/${order_id}`;
            toast.classList.add('toast');
            toast.classList.add('show');
            toast.setAttribute('role', 'alert');
            toast.setAttribute('aria-live', 'assertive');
            toast.setAttribute('aria-atomic', 'true');
            toast.innerHTML = `
                <div class="toast-header" style="background-color:#89124b;color:#fff;">
                    <strong class="mr-auto" >${title}</strong>


                </div>
                <div class="toast-body"  style="background-color:#89124b;color:#fff;">
                    ${message}
                </div>
            `;
            toastContainer.appendChild(toast);
            const bsToast = new bootstrap.Toast(toast);
            bsToast.show();
        }


        // Listen for real-time updates
        onValue(dbRef, (snapshot) => {
            const data = snapshot.val();
            //console.log(data);
            //const container = document.getElementById('firebase-data');
           // container.innerHTML = '';  // Clear existing content

            // Convert the data object to an array
            const dataArray = Object.values(data);
            // Filter the array to get only unread notifications
            let unreadArray = dataArray.filter(item => item.read == 0);
           // console.log(unreadArray);
           // console.log(unreadArray[0].description);
            // Get the count of unread notifications
            let unreadCount = unreadArray.length;
           // console.log(unreadCount);


            // Reverse the array to display the most recent records first

            dataArray.reverse();

            dataArray.forEach((item) => {
                console.log("Seperate Notification");
                console.log(item);
                const timestamp = parseAndFormatDate(item.createdAt);
                if (lastKnownEntryTimestamp === null || timestamp > lastKnownEntryTimestamp) {
                    console.log('New entry');
                    if (initialLoadCompleted) {
                        console.log('Adding new entry');
                        console.log(item.notificationType);
                        if (window.location.href.includes("dashboard") && item.notificationType == "food_store_order_delivered") {
                            window.location.reload();
                        }
                        if(item.notificationType == "waiter_request") {
                            let event = {
                                message: item.description,
                                call_waiter_id : item.call_waiter_id
                            };
                            /*showToast(`${item.description}`,`${item.title}`,`${item.order_id}`);*/

                            playNotificationSound();
                            @if (Route::currentRouteName() == 'vendor.dashboard')
                            updateUnreadNotificationCountdashboard();
                                const notificationHtml = `
                                    <div class="col-lg-4 mb-4">
                                    <div style="display: flex;align-items: center;justify-content: flex-start;gap: 10px;" class="alert alert-warning mb-0 alert-dismissible fade show w-100" role="alert">
                                        <img width="30px" src="https://images.emojiterra.com/google/noto-emoji/animated-emoji/1f514.gif" alt="">
                                        <p class="mb-0">${item.description}</p>
                                        <button type="button" class="close" data-dismiss="alert" aria-label="Close" onclick="handleNotificationClick(${item.call_waiter_id})" style="position: relative; padding: 5px 8px; font-size: 20px;">
                                            <i class="bx bx-x"></i>
                                        </button>
                                    </div>
                                </div>
                                `;
                                document.querySelector('#call-waiter').insertAdjacentHTML('afterbegin', notificationHtml);
                            @else
                                showNotification(event);
                            @endif
                        } else if(item.notificationType == "food_store_order_payment_completed") {
                            jQuery("#no-order").hide();
                            console.log('New order received:', item);
                            playNotificationSound();
                            @if (Route::currentRouteName() == 'vendor.dashboard')
                                manageOrderReceivedEvent(item);
                            @else

                                let data = {
                                    id: item.orderId,
                                };
                                let type = 'table';
                                if(item.order_from ==1 ) {
                                    data.table_name = item.table_name;
                                } else if(item.order_from == 2 ) {
                                    type = 'drive';
                                } else if(item.order_from == 3 ) {
                                    type = 'walk-in';
                                }

                                showNotification(data, type);

                            @endif
                        }else if (item.notificationType === "table_booking") {
                            console.log('New table booking received:', item);
                            playNotificationSound();

                            @if (Route::currentRouteName() == 'vendor.dashboard')
                            let event = { message: item.description };
                            showNotification(event,'table_booking');
                                 manageOrderReceivedEvent(item);
                                // const bookingNotificationHtml = `
                                //     <div class="row" style="margin-top: 12px">
                                //         <div class="alert alert-info mb-0 alert-dismissible fade show" role="alert" style="width: 100%; top: 50%; left: 50%; transform: translateX(-50%) translateY(-50%);">
                                //             <img width="30px" src="https://images.emojiterra.com/google/noto-emoji/animated-emoji/1f4e3.gif" alt="">
                                //             <p>📅 New Booking: ${item.description}</p>
                                //             <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                //                 <span aria-hidden="true">×</span>
                                //             </button>
                                //         </div>
                                //     </div>
                                // `;
                                // document.querySelector('#call-waiter').insertAdjacentHTML('afterbegin', bookingNotificationHtml);
                            @else
                                let event = { message: item.description };
                                showNotification(event,'table_booking');
                            @endif
                        }
                    }
                    lastKnownEntryTimestamp = timestamp; // Update last known entry timestamp
                }


            });
            // Mark initial load as completed
            initialLoadCompleted = true;
        });
        function parseAndFormatDate(dateString) {
            
            const parts = dateString.split(' '); // Split date and time
            const datePart = parts[0];
            const timePart = parts[1];

            const [day, month, year] = datePart.split('-');
            const [hours, minutes, seconds] = timePart.split(':');

            // JavaScript months are 0-indexed, so we need to subtract 1 from month
            const jsMonth = parseInt(month, 10) - 1;

            // Create a new Date object with parsed values
            const parsedDate = new Date(year, jsMonth, day, hours, minutes, seconds);

            return parsedDate;
        }

        function timeAgo(timestamp) {
            const dateTimeString = timestamp;
            const [dd, MM, yyyy, hh, mm, ss] = dateTimeString.split(/[ :\-]/);
            const dateObj = new Date(Date.UTC(yyyy, MM - 1, dd, hh, mm, ss));

            const parsedDate = dateObj.getTime(); // This gives you the timestamp in milliseconds

            // const parsedDate = parseAndFormatDate(timestamp); // Assuming parseAndFormatDate correctly parses the timestamp

            // Get current GMT time in milliseconds since Unix epoch
            const lnow = Date.now();

            const gmtTime = new Date(lnow).toUTCString();

            const now = Date.parse(gmtTime);

            // Calculate the difference in seconds between now (GMT) and the parsed date
            const seconds = Math.floor((now - parsedDate) / 1000);

            let interval = Math.floor(seconds / 31536000); // Year interval
            if (interval >= 1) {
                return interval + " year" + (interval > 1 ? "s" : "") + " ago";
            }

            interval = Math.floor(seconds / 2592000); // Month interval
            if (interval >= 1) {
                return interval + " month" + (interval > 1 ? "s" : "") + " ago";
            }

            interval = Math.floor(seconds / 86400); // Day interval
            if (interval >= 1) {
                return interval + " day" + (interval > 1 ? "s" : "") + " ago";
            }

            interval = Math.floor(seconds / 3600); // Hour interval
            if (interval >= 1) {
                return interval + " hour" + (interval > 1 ? "s" : "") + " ago";
            }

            interval = Math.floor(seconds / 60); // Minute interval
            if (interval >= 1) {
                return interval + " minute" + (interval > 1 ? "s" : "") + " ago";
            }
            if(seconds < 1){
                return 'justnow';
            }
            return Math.floor(seconds) + " second" + (seconds > 1 ? "s" : "") + " ago";
        }

        function playNotificationSound() {
            audio = new Audio('{{ asset('table/notification.mp3') }}');
            audio.loop = false; // Loop the audio until the user closes the popup
            audio.play();
        }
       



        function showNotification(event, type = 'waiter') {
            console.log(event);
            console.log(type);
            const existingModal = document.getElementById('exampleModal');


            //jQuery('.close-modal').trigger('click');

            if (existingModal) existingModal.remove();
            let buttons = `<button type="button" class="btn btn-light w-100 mx-2 close-modal"  data-dismiss="modal" onclick="handleNotificationClickdashboard('${event.call_waiter_id}')">Okay</button>`;
            let message = '';
            if(type == 'waiter') {
                message = event.message;
            } else if(type == 'table') {
                message = 'There is a new order received from table: '+"<b>"+event.table_name+"</b>";
                buttons = `<button type="button" class="btn btn-dark w-100 mx-2 close-modal" data-dismiss="modal">Close</button>` +
                    `<a class="btn btn-primary w-100 mx-2" href="{{ url('/') }}/vendor/food/order_details/${event.id}">View Order</a>`;
            } else if(type == 'walk-in') {
                message = 'There is a new Walk-In order received';
                buttons = '<button type="button" class="btn btn-dark w-100 mx-2 close-modal" data-dismiss="modal">Close</button>' +
                    `<a class="btn btn-primary w-100 mx-2" href="{{ url('/') }}/vendor/food/order_details/${event.id}">View Order</a>`;
            } else if(type == 'drive') {
                message = 'There is a new Drive Through order received';
                buttons = '<button type="button" class="btn btn-dark w-100 mx-2 close-modal" data-dismiss="modal">Close</button>' +
                    `<a class="btn btn-primary w-100 mx-2" href="{{ url('/') }}/vendor/food/order_details/${event.id}">View Order</a>`;
            } else if(type == 'table_booking') {
                message = 'There is a new Table booking received';
                buttons = '<button type="button" class="btn btn-dark w-100 mx-2 close-modal" data-dismiss="modal">Close</button>' +
                    `<a class="btn btn-primary w-100 mx-2" href="{{ url('/') }}/vendor/table_bookings">View booking</a>`;
            }
            // Dynamically create modal content
            let modalContent = `
                <div class="modal fade bd-example-modal-sm" id="exampleModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
                        <div class="modal-content ${type === 'table_booking' ? 'alert-success' : 'alert-warning'}">
                            <div class="modal-body text-center">
                                <img class="mb-2" width="50px" src="https://images.emojiterra.com/google/noto-emoji/animated-emoji/1f514.gif" alt="">
                                <h5>`+message+`</h5>
                                <div class="d-flex justify-content-between mt-3">
                                    `+buttons+`
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            // Append modal to body
            document.body.insertAdjacentHTML('beforeend', modalContent);

            // Show the modal using Bootstrap's modal API with options
            const myModal = new bootstrap.Modal(document.getElementById('exampleModal'), {
                backdrop: 'static', // Disable closing on outside click
                keyboard: false     // Disable closing on Esc key
            });
            myModal.show();
        }

        
      

    </script>

    <!-- END GLOBAL MANDATORY SCRIPTS -->

    <!-- BEGIN PAGE LEVEL PLUGINS/CUSTOM SCRIPTS -->
    @yield('script')
    <!-- BEGIN PAGE LEVEL PLUGINS/CUSTOM SCRIPTS -->
</body>

</html>
