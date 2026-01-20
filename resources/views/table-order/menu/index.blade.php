<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <!-- <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1"> -->
    <!-- <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0"/> -->
    <meta name="viewport" content="user-scalable=no, initial-scale=1, maximum-scale=1, minimum-scale=1, width=device-width, height=device-height, target-densitydpi=device-dpi" />
    <title>TapGo</title>
    <link rel="apple-touch-icon" sizes="57x57" href="{{ asset('table/img/favicon/apple-icon-57x57.png') }}">
    <link rel="apple-touch-icon" sizes="60x60" href="{{ asset('table/img/favicon/apple-icon-60x60.png') }}">
    <link rel="apple-touch-icon" sizes="72x72" href="{{ asset('table/img/favicon/apple-icon-72x72.png') }}">
    <link rel="apple-touch-icon" sizes="76x76" href="{{ asset('table/img/favicon/apple-icon-76x76.png') }}">
    <link rel="apple-touch-icon" sizes="114x114" href="{{ asset('table/img/favicon/apple-icon-114x114.png') }}">
    <link rel="apple-touch-icon" sizes="120x120" href="{{ asset('table/img/favicon/apple-icon-120x120.png') }}">
    <link rel="apple-touch-icon" sizes="144x144" href="{{ asset('table/img/favicon/apple-icon-144x144.png') }}">
    <link rel="apple-touch-icon" sizes="152x152" href="{{ asset('table/img/favicon/apple-icon-152x152.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('table/img/favicon/apple-icon-180x180.png') }}">
    <link rel="icon" type="image/png" sizes="192x192"  href="{{ asset('table/img/favicon/android-icon-192x192.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('table/img/favicon/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('table/img/favicon/favicon-96x96.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('table/img/favicon/favicon-16x16.png') }}">
    <link rel="manifest" href="{{ asset('table/img/favicon/manifest.json') }}">
    <meta name="msapplication-TileColor" content="#ffffff">
    <meta name="msapplication-TileImage" content="{{ asset('table/img/favicon/ms-icon-144x144.png') }}">
    <meta name="theme-color" content="#ffffff">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="{{ asset('table/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('table/css/custom.css') }}" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        .error{
            color:red;
        }
    </style>
</head>
<body>
<!--<header>-->
<!--    <nav class="navbar navbar-expand-lg bg-body-tertiary">-->
<!--        <div class="container-fluid">-->
<!--            <a onclick="window.history.back()" class="btn btn-primary rounded-circle"><i class="bi bi-arrow-left"></i></a>-->
<!--            <div>-->
<!--                {{--<button type="button" class="btn btn-primary rounded-circle"><i class="bi bi-search"></i></button>-->
<!--                <button type="button" class="btn btn-primary rounded-circle"><i class="bi bi-chat-left-dots"></i></button>-->
<!--                <button type="button" data-bs-toggle="modal" data-bs-target="#langModal" class="btn btn-primary rounded-circle"><i class="bi bi-globe"></i></button>--}}-->
<!--                <a href="{{ route('about.us') }}" class="btn btn-primary rounded-circle"><i class="bi bi-info-circle"></i></a>-->
<!--            </div>-->
<!--        </div>-->
<!--    </nav>-->
<!--</header>-->
<section>
        <div class="banner-area">
            <img style="height: 160px;"  src="{{ asset($banner) }}" class="w-100 img-fluid object-fit-cover" alt="...">
        </div>
        <div class="container-fluid">
               @if($order_type == "table")
              <!--<div class="instore-table-details d-flex justify-content-between bg-white position-relative" style="top: -20px;">-->
              <!--  <span class="table-name">{{ $table->name }}</span>-->
                <!-- <a class="change-link link-dark link-underline-opacity-0" onclick="window.history.back()">Change</a> -->
              <!--</div>-->
              @endif 
              <div class="text-center text-lg-start" style="margin-top: -30px;">
                  <img src="{{ asset($logo_banner) }}" width="80" height="80" class="mb-2 rounded-circle" style=" background: #fff; " alt="">
                </div>
                <h4 class="resto-name"> {{$restaurant->name}} </h4>
                <div class="timings mb-2">
                  <span class="trigger-timing" data-bs-toggle="collapse" data-bs-target="#collapseExample" aria-expanded="false" aria-controls="collapseExample">
                    Open until {{ $closingTime ?? 'N/A' }}<i class="bi bi-chevron-down"></i>
                  </span>
                  <div class="collapse" id="collapseExample">
                    <table class="table table-borderless mt-2">
                    <tbody>
                        @php
                            $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                        @endphp
                        @foreach($days as $day)
                            @php
                                $openTime = $restaurantTimings ? \Carbon\Carbon::parse($restaurantTimings->{strtolower($day) . '_open'})->format('h:i A') : 'N/A';
                                $closeTime = $restaurantTimings ? \Carbon\Carbon::parse($restaurantTimings->{strtolower($day) . '_close'})->format('h:i A') : 'N/A';
                            @endphp
                            <tr>
                                <td> {{ $day }} </td>
                                <td class="text-end"> {{ $openTime }} - {{ $closeTime }} </td>
                            </tr>
                        @endforeach
                    </tbody>
                    </table>
                  </div>
                </div>

                <p class="resto-desc"> {{$restaurant->about_me}} </p>
            </div>
</section>
<section class="menu-area">
    <!-- <div class="container"> -->
        <nav id="navbar-example2" class="navbar bg-white px-3 fix-menu-cate flex-nowrap">
        <!-- <a class="navbar-brand" href="#">Navbar</a> -->
        <!--<button type="button" class="btn btn-primary me-2"  data-bs-toggle="modal" data-bs-target="#categoryModal"><i class="bi bi-list"></i></button>-->
        <ul class="nav nav-pills flex-nowrap overflow-hidden horizontal-scroll">
            @foreach ($categories as $category)
                @if ($category->allChildren->isNotEmpty())
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle {{ $loop->first ? 'active' : '' }}" data-bs-toggle="dropdown" href="#" role="button" aria-expanded="false">
                            {{ $category->name }}
                        </a>
                        <ul class="dropdown-menu">
                            @foreach ($category->allChildren as $childCategory)
                                <li>
                                    <a class="dropdown-item" href="#category{{ $childCategory->id }}">
                                        {{ $childCategory->name }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @else
                    <li class="nav-item">
                        <a class="nav-link text-nowrap {{ $loop->first ? 'active' : '' }}" href="#category{{ $category->id }}">{{ $category->name }}</a>
                    </li>
                @endif
            @endforeach
        </ul>
        
        <div>
            <div class="d-flex search-bar bg-white align-items-center">
                <button class="btn fs-5" type="button" onclick="openSearchBar()">
                    <i class="bi bi-search"></i>
                </button>
                <input id="search-menu"  class="form-control border-0" placeholder="Search the menu" type="text">
                <button class="btn" type="button" onclick="closeSearch()">Cancel</button>
            </div>
        </div>
    </nav>

            <script>
                function openSearchBar() {
                  const searchBar = document.querySelector('.search-bar');
                  searchBar.classList.add('show');
                }

                function closeSearch() {
                  const searchBar = document.querySelector('.search-bar');
                  const searchInput = document.getElementById('search-menu');
                  searchInput.value = '';
                  searchBar.classList.remove('show');
                  searchInput.dispatchEvent(new Event('keyup')); 
                }

              </script>
               @php
                $timezone = 'Asia/Dubai';
                $currentTime = now()->setTimezone($timezone); 
                $closingTime = $closingTimecheck;
                $openingTime = $openingTimecheck
                
              
            @endphp
              
    <!--<div class="scrollspy-example bg-body-tertiary p-3 rounded-2" tabindex="0">-->
    <div data-bs-spy="scroll" data-bs-target="#navbar-example2" data-bs-root-margin="0px 0px -40%" data-bs-smooth-scroll="true" class="scrollspy-example bg-body-tertiary p-3 rounded-2" tabindex="0">
    {{-- @foreach ($products as $category) --}}
        @foreach ($categories  as $category)
            <div id="category{{ $category->id }}">
            <h4 class="cate-title fw-bold mb-3">{{ $category->name }}</h4>

            <!-- Products Under Category -->
            <div class="row g-2 mb-3">
           
                @forelse ($category->products as $product)

                    <div class="col-12">
                        <div id="hd-{{$product->id}}" class="card-already-selected card custom-card-shadow border border-0 rounded-top-1 rounded-bottom-1 overflow-hidden h-100 @if(in_array($product->id,$cartItems)) card-selected @endif" data-title="{{ $product->product_name }}" data-description="{{ $product->description }}" data-image="{{ $product->processed_default_image }}" data-price="{{ $product->sale_price }}" data-category="{{ ['Non-Vegetarian', 'Vegetarian', 'Egg'][$product->is_veg] ?? 'Unknown' }}"
                             data-id="{{ $product->id }}">

                            <!--<div class="position-absolute" style="left: 10px; top: 10px;">-->
                                
                            <!--</div>-->
                            
                            <div class="row">
                                <div class="col-7">
                                    <div class="card-body pe-0 @if($product->sold_out!=true)  @endif " data-title="{{ $product->product_name }}" data-description="{{ $product->description }}" data-image="{{ $product->processed_default_image }}" data-price="{{ $product->sale_price }}" data-category="{{ ['Non-Vegetarian', 'Vegetarian', 'Egg'][$product->is_veg] ?? 'Unknown' }}"
                                        data-id="{{ $product->id }}">
                                        <!-- Product Name -->
                                        <h5 class="card-title pro-title mb-2  @if($product->sold_out!=true) p-details @endif " data-title="{{ $product->product_name }}" data-description="{{ $product->description }}" data-image="{{ $product->processed_default_image }}" data-price="{{ $product->sale_price }}" data-category="{{ ['Non-Vegetarian', 'Vegetarian', 'Egg'][$product->is_veg] ?? 'Unknown' }}"
                                        data-id="{{ $product->id }}">{{ $product->product_name }}</h5>
                                        <!-- Product Tags (e.g., Vegetarian) -->
                                        <!--<span class="smll-rec fst-italic">{{ ['Non-Vegetarian', 'Vegetarian', 'Egg'][$product->is_veg] ?? 'Unknown' }}</span>-->
                                        <!-- Product Description -->
                                        <p class="card-text smll-descrp @if($product->sold_out!=true) p-details @endif" data-id="{{ $product->id }}" data-title="{{ $product->product_name }}" data-description="{{ $product->description }}" data-image="{{ $product->processed_default_image }}" data-price="{{ $product->sale_price }}" data-category="{{ ['Non-Vegetarian', 'Vegetarian', 'Egg'][$product->is_veg] ?? 'Unknown' }}">{{ Str::words($product->description, 8, '...') }} </p>
                                        <div class="d-flex align-items-center mt-2">
                                            <!-- Product Price -->
                                            <p class="price me-2 @if($product->sold_out!=true) p-details @endif" data-id="{{ $product->id }}" data-title="{{ $product->product_name }}" data-description="{{ $product->description }}" data-image="{{ $product->processed_default_image }}" data-price="{{ $product->sale_price }}" data-category="{{ ['Non-Vegetarian', 'Vegetarian', 'Egg'][$product->is_veg] ?? 'Unknown' }}">AED {{ $product->sale_price }}</p>
                                            
                                            @if ($product->sold_out == true)
                                                <span class="text-danger"><i class="bi bi-sticky-fill"></i> Sold out</span>
                                            @endif
                                            @if ($product->new_product == true)
                                                <span class="text-primary"><i class="bi bi-tag-fill"></i> New</span>
                                            @endif
                                            @if($product->bestseller == true)
                                                <span class="label-badge"><i class="bi bi-star-fill"></i> Popular</span>
                                            @endif
                                            @if (!empty($closingTime) && !empty($openingTime) && $currentTime->lessThan($closingTime) && $currentTime->greaterThan($openingTime))
                                                @if ($product->sold_out != true)
                                                <!-- <a style="bottom:10px;right: calc(50% - 23%);" class="bg-primary text-white py-0 px-1 fs-3 rounded me-2 position-absolute z-1 @if($product->sold_out!=true) p-details @endif" data-title="{{ $product->product_name }}" data-description="{{ $product->description }}" data-image="{{ $product->processed_default_image }}" data-price="{{ $product->sale_price }}" data-category="{{ ['Non-Vegetarian', 'Vegetarian', 'Egg'][$product->is_veg] ?? 'Unknown' }}"
                                                data-id="{{ $product->id }}" ><i class="bi bi-dash"></i></a> -->
                                                
                                                    <!-- If product is in cart, show the 'Remove from Cart' button -->
                                                    <a id="removeFromCartBtn-{{ $product->id }}"  style="bottom:10px;right: calc(50% - 23%); {{ in_array($product->id, $cartItems) ? '' : 'display: none;' }}" class="bg-primary text-white py-0 px-1 fs-3 rounded me-2 position-absolute z-1" data-id="{{ $product->id }}" onclick="removeFromCart(event,{{ $product->id }})"><i class="bi bi-dash"></i></a>
                                               
                                                <!-- <a style="bottom:10px;" class="bg-primary text-white py-0 px-1 fs-3 rounded me-2 position-absolute end-0 z-1 @if($product->foodProductCombo->count() > 0) p-details @endif" data-title="{{ $product->product_name }}" data-description="{{ $product->description }}" data-image="{{ $product->processed_default_image }}" data-price="{{ $product->sale_price }}" data-category="{{ ['Non-Vegetarian', 'Vegetarian', 'Egg'][$product->is_veg] ?? 'Unknown' }}"
                                                data-id="{{ $product->id }}" @if($product->sold_out!=true and $product->foodProductCombo->count() == 0) onclick="singleProductToCart({{ $product->id }})" @endif><i class="bi bi-plus"></i></a> -->
                                                <a style="bottom:10px;" class="bg-primary text-white py-0 px-1 fs-3 rounded me-2 position-absolute end-0 z-1 add_btn_new @if($product->sold_out!=true) p-details @endif" data-title="{{ $product->product_name }}" data-description="{{ $product->description }}" data-image="{{ $product->processed_default_image }}" data-price="{{ $product->sale_price }}" data-category="{{ ['Non-Vegetarian', 'Vegetarian', 'Egg'][$product->is_veg] ?? 'Unknown' }}"
                                                data-id="{{ $product->id }}" ><i class="bi bi-plus"></i></a>
                                                @endif
                                                @else
                                                <a class=" bg-primary text-white py-0 px-1 fs-3 rounded me-2 position-absolute end-0 z-1 add_btn_new" onclick="showClosedAlert()"><i class="bi bi-plus"></i></a>
                                            @endif

                                        </div>
                                        <!--<div class="mt-2">-->
                                        <!--    <div class="cart-item">-->
                                        <!--        <div class="quantity-changer d-flex align-items-center">-->
                                        <!--            <button class="btn btn-outline-secondary minus me-1" onclick="updateQuantityonlistipage({{ $product->id }}, -1)"    @if ($product->sold_out == true) disabled @endif><i class="bi bi-dash" ></i></button>-->
                                        <!--            <input type="hidden" id="quantityup-{{ $product->id }}" value="0">-->
                                        <!--            <input id="qty-{{$product->id}}" style="max-width: 45px;" type="number" value="1" min="1" class="form-control quantity text-center" @if ($product->sold_out == true) readonly @endif>-->
                                        <!--            <button class="btn btn-outline-secondary plus ms-1" onclick="updateQuantityonlistipage({{ $product->id }}, 1)" @if ($product->sold_out == true) disabled @endif><i class="bi bi-plus"></i></button>-->
                                        <!--        </div>-->
                                        <!--    </div>-->
                                        <!--</div>-->
                                    </div>
                                </div>
                                <div class="col-5 ps-0 @if($product->sold_out!=true) p-details @endif " data-title="{{ $product->product_name }}" data-description="{{ $product->description }}" data-image="{{ $product->processed_default_image }}" data-price="{{ $product->sale_price }}" data-category="{{ ['Non-Vegetarian', 'Vegetarian', 'Egg'][$product->is_veg] ?? 'Unknown' }}"
                                        data-id="{{ $product->id }}">
                                    <!-- Product Image -->
                                    <img src="{{ $product->processed_default_image }}" class="card-img-top bo img-fluid rounded-0" alt="{{ $product->product_name }}">
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-muted">No foods available in this category.</p>
                @endforelse
            </div>
            </div>
        @endforeach
    </div>

    <!-- </div> -->
    <div class="text-center my-3 footer-bottom-img">
        <img style="height: 28px;    margin-bottom: 15px; " src="{{ asset('table/img/tapgo.png') }}" alt="">
    </div>
</section>

<form method="post" id="cart-form">
    @csrf
    <input type="hidden" name="table_id" value="{{ $id }}">
<div class="offcanvas offcanvas-bottom offcanvas-dishes-detail" tabindex="-1" id="offcanvasBottom" aria-labelledby="offcanvasBottomLabel">

    

</div>
                </form>

<div class="footer-blurred footer-blurred bg-white w-100  position-fixed bottom-0 end-0 align-items-center d-flex py-2 px-3 z-3">
    <button id="viewCartButton" class="view-cart-btn btn btn-primary rounded-1 w-100  {{ $cartCount>0?'d-flex':'' }} justify-content-between align-items-center {{ $cartCount>0?'d-flex':'' }}" aria-controls="offcanvasBottomCart">
        <!--<i class="bi bi-cart-check me-2"></i> View in Cart (<span class="cart-count">{{ $cartCount }}</span>&nbsp;items)-->
        <span class="d-block w-100 text-start"><b style="-webkit-filter: brightness(90%); filter: brightness(90%); background: #292a31; padding: 5px 8px; border-radius: 2px; text-align: center;" class="cart-count">{{ $cartCount }}</b></span> 
        <span class="d-block w-100 text-center">View Order</span> 
        <span class="d-block w-100 text-end total-text">AED {{$total}}</span>
    </button>
</div>




{{--<div class="offcanvas offcanvas-bottom" tabindex="-1" id="offcanvasBottomCart" aria-labelledby="offcanvasBottomCartLabel">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="offcanvasBottomCartLabel">Cart </h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">

    </div>
    <div class="offcanvas-header offcanvas-footer">
        <div class="d-flex justify-content-between align-items-center w-100">
        </div>
    </div>
</div>--}}



<!-- Categories Modal -->
<div class="modal fade" id="checkoutModal" tabindex="-1" aria-labelledby="checkoutModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <!-- <div class="modal-header">
              <h1 class="modal-title fs-5" id="checkoutModalLabel">Categories</h1>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div> -->
            <div class="modal-body text-center">
                <i class="bi bi-check-circle-fill display-1" style="color: #324ba6;"></i>
                <h4 class="mb-4 mt-3">Your request sent to kitchen!</h4>
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal"> Close</button>
            </div>
        </div>
    </div>
</div>


<!-- Categories Modal -->
<div class="modal fade" id="categoryModal" tabindex="-1" aria-labelledby="categoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title fs-5" id="categoryModalLabel">Categories</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-pills list-group">

                    @foreach ($categories as $category)

                        @if ($category->allChildren->isNotEmpty())
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#" role="button" aria-expanded="false">
                                    {{ $category->name }}
                                </a>
                                <ul class="dropdown-menu">
                                    @foreach ($category->allChildren as $childCategory)
                                        <li data-bs-dismiss="modal">
                                            <a class="dropdown-item" href="#category{{ $childCategory->id }}">
                                                {{ $childCategory->name }}
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </li>
                        @else
                            <li class="nav-item" data-bs-dismiss="modal">
                                <a class="nav-link" href="#category{{ $category->id }}">{{ $category->name }}</a>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>



<!-- Categories Modal -->
<div class="modal fade" id="langModal" tabindex="-1" aria-labelledby="langModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h1 class="modal-title fs-5" id="langModalLabel">Language</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="list-group">
                    <a href="#" class="list-group-item list-group-item-action active" aria-current="true">English</a>
                    <a href="#" class="list-group-item list-group-item-action">Arabic</a>
                    <!-- <a href="menu.html" class="list-group-item list-group-item-action">Spanish</a> -->
                </div>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('table/js/jquery-3.7.1.min.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" integrity="sha384-I7E8VVD/ismYTF4hNIPjVp/Zjvgyol6VFvRkX/vR+Vc4jQkC+hVqc2pM8ODewa9r" crossorigin="anonymous"></script>
<script src="{{ asset('table/js/bootstrap.bundle.min.js') }}"></script>

<script src="{{ asset('table/js/jquery.validate.min.js') }}"></script>

<script language="javascript" type="text/javascript">
    let bsOffcanvas = '';
    let tableID = "{{ $id }}";
    let URL     = "{{ url('/') }}";
    /*document.getElementById('confrimButton').addEventListener('click', function () {
        // Show the modal
        const modal = new bootstrap.Modal(document.getElementById('checkoutModal'));
        modal.show();

        // Redirect after 2 seconds
        setTimeout(() => {
            window.location.href = 'after-order.html'; // Replace with your desired URL
        }, 2000);
    });*/

    $('body').off('click','.sub-div');
    $('body').on('click','.sub-div',function(e){
        e.preventDefault();
        let id = $(this).attr("data-id");
        let head_id = $(this).attr("data-head-id");
        $('.sub-div-close-'+head_id).hide();
        $('.sub-div-'+id).show();
    })

    $('body').off('click','.p-details');
    $('body').on('click','.p-details',function(e){
        e.preventDefault();
        
        
        let food_id = $(this).attr("data-id");
         $.ajax( 
            {
                type:"get",
                url: "{{url('food/details/')}}/"+food_id,
                dataType: "json",
                success: function (data) {
                    if(data.status == 1){
                        $('#offcanvasBottom').html(data.oData.html);
                        //$('#offcanvasBottom').modal("toggle");
                        bsOffcanvas = new bootstrap.Offcanvas('#offcanvasBottom')
                        bsOffcanvas.show();
                        cartItemQuantityChange();
                    }
                }
             
            }
        );

    });



    // document.addEventListener('DOMContentLoaded', () => {
    //     const navbar = document.getElementById('navbar-example2');

    //     // Listen for changes in the active nav-link
    //     document.addEventListener('activate.bs.scrollspy', () => {
    //         const activeLink = navbar.querySelector('.nav-link.active');
    //         if (activeLink) {
    //             activeLink.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
    //         }
    //     });
    // });

    //   document.addEventListener('DOMContentLoaded', () => {
    //     const addToCartButton = document.getElementById('addToCart');
    //     const quantityControls = document.getElementById('quantityControls');
    //     const quantityDisplay = document.getElementById('quantity');
    //     const decreaseButton = document.getElementById('decrease');
    //     const increaseButton = document.getElementById('increase');
    //     let quantity = 1;

    //     // Show quantity controls and hide Add to Cart button
    //     addToCartButton.addEventListener('click', () => {
    //         addToCartButton.style.display = 'none';
    //         quantityControls.style.display = 'flex';
    //     });

    //     // Increase quantity
    //     increaseButton.addEventListener('click', () => {
    //         quantity++;
    //         quantityDisplay.value = quantity;
    //     });

    //     // Decrease quantity
    //     decreaseButton.addEventListener('click', () => {
    //         if (quantity > 1) {
    //             quantity--;
    //             quantityDisplay.value = quantity;
    //         } else {
    //             // Reset to initial state when quantity is 1
    //             quantity = 1;
    //             quantityDisplay.value = quantity;
    //             quantityControls.style.display = 'none';
    //             addToCartButton.style.display = 'block';
    //         }
    //     });
    // });
    
    // $(document).ready(function () {
        
    //     $(document).on('change', '.min-max-item', function (e) {
    //         // Optional: just to confirm it’s firing
    //         console.log("Checkbox changed");
    
    //         let checkbox = $(this);
    //         let group = checkbox.closest('.min-max-selector');
    //         let minSelect = parseInt(group.data('min-select'));
    //         let maxSelect = parseInt(group.data('max-select'));
    //         let addonId = group.data('addon-id');
            
    
    //         let checkedItems = group.find(`input[data-group="${addonId}"]:checked`).length;
    //         let minErrorElement = $(`#min-error-${addonId}`);
    //         let maxErrorElement = $(`#max-error-${addonId}`);
    
    //         // Min check
    //         if (checkedItems < minSelect) {
                
                
    //             minErrorElement.removeClass('d-none').addClass('mv_top');
                 
    //             //$(this).closest('label').find('.checkmark').addClass('hide-checkmark');

    //         } else {
                
    //             minErrorElement.addClass('d-none').removeClass('mv_top');
    //             //$(this).closest('label').find('.checkmark').removeClass('hide-checkmark');
    //         }
    
    //         // Max check
    //         if (checkedItems > maxSelect) {
                
                
    //             maxErrorElement.removeClass('d-none').addClass('mv_top');
    //             group.find(`input[data-group="${addonId}"]:not(:checked)`).prop('disabled', true);
                
    //              checkbox.closest('label').find('.checkmark').addClass('hide-checkmark');

    //         } else {
                
    //             maxErrorElement.addClass('d-none').removeClass('mv_top');
    //              group.find(`input[data-group="${addonId}"]`).prop('disabled', false);
                
    //             checkbox.closest('label').find('.checkmark').removeClass('hide-checkmark');

    //         }
    //     });
    // });





    $('#cart-form').submit(function(e){
        e.preventDefault();
        let valid = true;

        document.querySelectorAll(".min-max-selector").forEach(function (group) {
            let minSelect = parseInt(group.dataset.minSelect);
            let maxSelect = parseInt(group.dataset.maxSelect);
            let is_requried = parseInt(group.dataset.addonRequired);
            
            let addonId = group.dataset.addonId;
            let checkedItems = group.querySelectorAll(`input[data-group="${addonId}"]:checked`).length;
            let minErrorElement = document.getElementById(`min-error-${addonId}`);
            let maxErrorElement = document.getElementById(`max-error-${addonId}`);
            let requredErrorElement = document.getElementById(`req-error-${addonId}`);
            
            // if(checkedItems == 0){
            //     valid = false;
            //     if (requredErrorElement) requredErrorElement.classList.remove("d-none");
            // }
            // Check for minimum selection
            if (minSelect > 0 && checkedItems < minSelect) {
                valid = false;
                if (minErrorElement) minErrorElement.classList.remove("d-none"); minErrorElement.classList.add("mv_top");
            } else {
                if (minErrorElement) minErrorElement.classList.add("d-none"); minErrorElement.classList.remove("mv_top");
            }

            // Check for maximum selection
            if (maxSelect > 0 && checkedItems > maxSelect) {
                valid = false;
                if (maxErrorElement) maxErrorElement.classList.remove("d-none"); maxErrorElement.classList.add("mv_top");
                $(this).closest('label').find('.checkmark').addClass('hide-checkmark');
            } else {
                if (maxErrorElement) maxErrorElement.classList.add("d-none"); maxErrorElement.classList.remove("mv_top");
                $(this).closest('label').find('.checkmark').removeClass('hide-checkmark');
            }
        });

        if (!valid) {
            const errorElement = document.querySelector(".mv_top");

            if (errorElement) {
                // Scroll to the error element smoothly
                errorElement.scrollIntoView({ behavior: "smooth", block: "center" });
            }
           return false;
           
        }
          
        var quantity = parseInt($('.quantity').val());

        
        if (quantity <= 0) {
            toast('Quantity should not be zero');
            return; 
        }
        $.ajax({
             url:"{{route('cart.add_food_to_cart')}}",
             type:"post",
             data:new FormData(this),
             processData:false,
             contentType:false,
             cache:false,
             dataType: "json",
             async:false,
              success: function(data){
                $('.cart-count').html(data.oData.cart_count);
                
                bsOffcanvas.hide();
                  $(".view-cart-btn").addClass("d-flex");
                  $(".view-cart-btn").show();
                  $(".total-text").text(data.total);
                  $('.card-already-selected').removeClass("card-selected");
                  $.each(data.oData.list, function(index, item) {
                        $("#hd-" + item.product_id).addClass("card-selected");
                        const removeBtn = document.querySelector(`#removeFromCartBtn-${item.product_id}`);
                        if (removeBtn) removeBtn.style.display = "block";
                    });

              }
         });

    });
    function updateQuantityonlistipage(e,productId, increment) {
        e.preventDefault();

        const qtyInputshow = document.getElementById(`qty-${productId}`);
        const qtyInput = document.getElementById(`quantityup-${productId}`);
        
        
        let currentQuantity = parseInt(qtyInput.value);
        currentQuantity += increment;
        if (currentQuantity < 1) {
            currentQuantity = 1;
        }

        qtyInput.value = currentQuantity;
        
        qtyInputshow.value = currentQuantity;

        singleProductToCart(productId);
    }

    function singleProductToCart(id){
        let quantity = $("#qty-" + id).val() || 1;
        $.ajax({
            url:"{{route('cart.add_food_to_cart')}}",
            type:"post",
            data: JSON.stringify({
                product_id  : id,
                quantity    : quantity,
            }),
            headers: {
                "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
                "Content-Type": "application/json",
            },
            contentType: "application/json", // Ensure content type is JSON
            processData:false,
            cache:false,
            dataType: "json",
            async:false,
            success: function(data){
                if(data.status == 1){
                    $('.cart-count').html(data.oData.cart_count);
                    // bsOffcanvas.hide();

                    $(".view-cart-btn").addClass("d-flex");
                    $(".view-cart-btn").show();
                    $(".total-text").text(data.total);
                }
            }
        });
    }

    $(document).ready(function () {
        $("#search-menu").on("keyup", function () {
            let value = $(this).val().toLowerCase(); 

            $(".custom-card-shadow").filter(function () {
                
                let productTitle = $(this).find(".card-title").text().toLowerCase();
                let productDescription = $(this).find(".card-text").text().toLowerCase();

                
                $(this).toggle(productTitle.includes(value) || productDescription.includes(value));
            });

            
            $(".cate-title").each(function () {
                let category = $(this).next(".row");
                let visibleProducts = category.find(".custom-card-shadow:visible").length;

                if (visibleProducts > 0) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });
    });



</script>
<style>
  .horizontal-scroll {
      display: flex;
      overflow-x: auto;
      white-space: nowrap;
      scrollbar-width: none; /* Hide scrollbar for Firefox */
      -ms-overflow-style: none; /* Hide scrollbar for IE/Edge */
      padding-right: 35px;
  }

  .horizontal-scroll::-webkit-scrollbar {
      display: none; /* Hide scrollbar for Chrome/Safari */
  }
</style>
  <script>
    //   document.addEventListener("DOMContentLoaded", function () {
    //       const scrollContainer = document.querySelector(".horizontal-scroll");
  
    //       let isDown = false;
    //       let startX;
    //       let scrollLeft;
  
    //       scrollContainer.addEventListener("mousedown", (e) => {
    //           isDown = true;
    //           scrollContainer.classList.add("active");
    //           startX = e.pageX - scrollContainer.offsetLeft;
    //           scrollLeft = scrollContainer.scrollLeft;
    //       });
  
    //       scrollContainer.addEventListener("mouseleave", () => {
    //           isDown = false;
    //           scrollContainer.classList.remove("active");
    //       });
  
    //       scrollContainer.addEventListener("mouseup", () => {
    //           isDown = false;
    //           scrollContainer.classList.remove("active");
    //       });
  
    //       scrollContainer.addEventListener("mousemove", (e) => {
    //           if (!isDown) return;
    //           e.preventDefault();
    //           const x = e.pageX - scrollContainer.offsetLeft;
    //           const walk = (x - startX) * 2; // Adjust the scroll speed
    //           scrollContainer.scrollLeft = scrollLeft - walk;
    //       });
  
    //       // Enable touch-based scrolling
    //       let touchStartX = 0;
    //       let touchScrollLeft = 0;
  
    //       scrollContainer.addEventListener("touchstart", (e) => {
    //           touchStartX = e.touches[0].pageX - scrollContainer.offsetLeft;
    //           touchScrollLeft = scrollContainer.scrollLeft;
    //       });
  
    //       scrollContainer.addEventListener("touchmove", (e) => {
    //           const x = e.touches[0].pageX - scrollContainer.offsetLeft;
    //           const walk = (x - touchStartX) * 2; // Adjust speed
    //           scrollContainer.scrollLeft = touchScrollLeft - walk;
    //       });
          
    //   });
  </script>
  <script>
document.addEventListener("DOMContentLoaded", function() {
    // Get all navigation items and sections
    const navItems = document.querySelectorAll('.nav-link:not(.dropdown-toggle), .dropdown-item');
    const sections = document.querySelectorAll('[id^="category"]');
    const scrollContainer = document.querySelector(".horizontal-scroll");
    
    // Remove Bootstrap scrollspy attributes if they exist
    const scrollExample = document.querySelector('.scrollspy-example');
    if (scrollExample) {
        scrollExample.removeAttribute('data-bs-spy');
        scrollExample.removeAttribute('data-bs-target');
        scrollExample.removeAttribute('data-bs-root-margin');
        scrollExample.removeAttribute('data-bs-smooth-scroll');
    }

    // Initialize - set first item as active
    function setInitialActive() {
        // Remove active class from all items first
        navItems.forEach(item => item.classList.remove('active'));
        document.querySelectorAll('.dropdown-toggle').forEach(toggle => toggle.classList.remove('active'));
        
        // Set first section as active
        if (sections.length > 0) {
            const firstSectionId = sections[0].id;
            const correspondingNavItem = document.querySelector(`[href="#${firstSectionId}"]`);
            if (correspondingNavItem) {
                correspondingNavItem.classList.add('active');
                
                // If it's a dropdown item, activate parent too
                if (correspondingNavItem.classList.contains('dropdown-item')) {
                    const parentToggle = correspondingNavItem.closest('.dropdown').querySelector('.dropdown-toggle');
                    if (parentToggle) parentToggle.classList.add('active');
                }
            }
        }
    }

    // Update active state based on scroll position
   let lastActiveSectionId = null; // Track the last active section
const visibilityThreshold = 0.5; // 50% of the section should be visible

function updateActiveState() {
    let currentSection = null;
    const scrollPosition = window.scrollY + 100; // Adjust offset as needed
    const viewportHeight = window.innerHeight;

    for (let i = 0; i < sections.length; i++) {
        const section = sections[i];
        const sectionTop = section.offsetTop;
        const sectionBottom = sectionTop + section.offsetHeight;

        // Calculate visible portion
        const visibleTop = Math.max(sectionTop, scrollPosition);
        const visibleBottom = Math.min(sectionBottom, scrollPosition + viewportHeight);
        const visibleHeight = visibleBottom - visibleTop;

        // Check if at least 50% of the section is visible
        if (visibleHeight >= section.offsetHeight * visibilityThreshold) {
            currentSection = section;
            break;
        }
    }

    // If no section found and we're at top, use first section
    if (!currentSection && window.scrollY === 0 && sections.length > 0) {
        currentSection = sections[0];
    }

    // Update active classes only if the section has changed
    if (currentSection) {
        const currentSectionId = currentSection.id;

        if (lastActiveSectionId !== currentSectionId) {
            navItems.forEach(item => item.classList.remove('active'));
            document.querySelectorAll('.dropdown-toggle').forEach(toggle => toggle.classList.remove('active'));

            const activeNavItem = document.querySelector(`[href="#${currentSectionId}"]`);
            if (activeNavItem) {
                activeNavItem.classList.add('active');

                if (activeNavItem.classList.contains('dropdown-item')) {
                    const parentToggle = activeNavItem.closest('.dropdown').querySelector('.dropdown-toggle');
                    if (parentToggle) parentToggle.classList.add('active');
                }
            }

            lastActiveSectionId = currentSectionId;
        }
    } else {
        lastActiveSectionId = null;
    }
}


    // Smooth scroll to section when clicking nav items
    function setupSmoothScrolling() {
        navItems.forEach(item => {
            item.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('href');
                const targetSection = document.querySelector(targetId);
                
                if (targetSection) {
                    window.scrollTo({
                        top: targetSection.offsetTop - 20,
                        behavior: 'smooth'
                    });
                    
                    // Update URL without reload
                    history.pushState(null, null, targetId);
                    
                    // Update active state after scroll completes
                    setTimeout(updateActiveState, 500);
                }
            });
        });
    }

    // Initialize everything
    setInitialActive();
    setupSmoothScrolling();
    
    // Update on scroll with debounce
    let isScrolling;
    window.addEventListener('scroll', () => {
        clearTimeout(isScrolling);
        isScrolling = setTimeout(() => {
            updateActiveState();
        }, 50);
    }, false);

    // Also check on initial load in case of hash in URL
    if (window.location.hash) {
        setTimeout(updateActiveState, 100);
    }
});
</script>
<script type="text/javascript" src="{{ asset("table/js/script.js") }}"></script>
<script>
function showClosedAlert() {
    
    toast("We’re currently closed and unable to take orders at this time.");
}
function removeFromCart(event, productId) {
    event.preventDefault(); // Prevents the default action (e.g., link navigation)

    $.ajax({
        url: '{{route('cart.removefromcart')}}',  // Endpoint for removing product from the cart
        type: 'POST',
        data: {
            _token: $('meta[name="csrf-token"]').attr('content'),
            product_id: productId  // Send the product ID instead of cart_id
        },
        success: function(response) {
            // Handle the success
            if (response.status === 'success') {
                //toast(response.message);
                const removeBtn = document.querySelector(`#removeFromCartBtn-${productId}`);
                if (removeBtn) removeBtn.style.display = "none";
                // Update the cart view or refresh
                location.reload();  // Refresh the page to reflect cart changes
            } else {
                toast('Error removing from cart');
            }
        },
        error: function() {
            alert('Error occurred while trying to remove the product.');
        }
    });
}

</script>


</body>
</html>