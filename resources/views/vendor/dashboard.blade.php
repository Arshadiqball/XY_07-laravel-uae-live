@extends('vendor.template.layout')
@php use Illuminate\Support\Facades\DB; @endphp
@section('header')
    <link href="{{ asset('') }}admin-assets/assets/css/support-chat.css" rel="stylesheet" type="text/css" />
    <link href="{{ asset('') }}admin-assets/plugins/maps/vector/jvector/jquery-jvectormap-2.0.3.css" rel="stylesheet"
        type="text/css" />
    <link href="{{ asset('') }}admin-assets/plugins/charts/chartist/chartist.css" rel="stylesheet" type="text/css">
    <link href="{{ asset('') }}admin-assets/assets/css/default-dashboard/style.css" rel="stylesheet" type="text/css" />
@stop

<?php
$role = Auth::user()->role;

if($role == 4) //store manager
{
    $privileges = \App\Models\UserPrivileges::privilege();
    $privileges = json_decode($privileges, true);
} ?>



@section('content')

<style>
   
    .custom_card{
            background: #fff;
            /*background-image: linear-gradient(rgba(215, 208, 200, 0.2) 1.3px, transparent 1.3px), linear-gradient(to right, rgba(215, 208, 200, 0.2) 1.3px, transparent 1.3px);*/
            background-size: 45px 45px;
            position: relative;
            overflow: hidden;
            border-radius: 1.02rem;
    }
    .custom_card h2{
        font-weight: 600;
        font-size: 2.2rem;
    }
    .custom_card h5{
        font-size: 1.0rem;
            text-transform: capitalize;
    }
    .table thead.thead-light th, .table thead.thead-light td{
        color: #000 !important;
    }
</style>

<div class="row">
    <div class="col-lg-3 col-md-3 mb-3">
        <a href="{{ get_orders_route() }}" class="card custom_card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <span>
                    <h2 class="text-black">{{ $todayOrderCount }}</h2>
                    <h5 class="mb-0">Total Orders Today</h5>
                </span>
                <!--<i class='bx bx-cart-alt text-black' style="font-size: 40px"></i>-->
                <i ><img src="https://cdn-icons-png.flaticon.com/128/15737/15737380.png" width="40px"></i>
            </div>
        </a>
    </div>
    <div class="col-lg-3 col-md-3 mb-3">
        <a href="{{ get_orders_route() }}" class="card custom_card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <span>
                    <h2 class="text-black">{{ $todayTablebookingCount }}</h2>
                    <h5 class="mb-0">Today Table Bookings </h5>
                </span>
                <i ><img src="{{ asset('') }}admin-assets/assets/img/table-bookings.png" width="40px"></i>
            </div>
        </a>
    </div>
    <div class="col-lg-3 col-md-3 mb-3">
        <a href="#!" class="card custom_card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <span>
                    <h2 class="text-black notification-count">{{ $callWaiterCount }}</h2>
                    <h5 class="mb-0">Waiter Requests</h5>
                </span>
                <img src="https://images.emojiterra.com/google/noto-emoji/animated-emoji/1f514.gif" width="40" class="img-fluid">
            </div>
        </a>
    </div>
    <div class="col-lg-3 col-md-3 mb-3">
        <a href="#!" class="card custom_card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <span>
                    <h2 class="text-black">AED {{number_format($total_earnings,2)}}</h2>
                    <h5 class="mb-0">Earnings Today</h5>
                </span>
                <img src="https://cdn-icons-png.flaticon.com/128/2685/2685027.png" width="40" class="img-fluid">
                
            </div>
        </a>
    </div>
</div>

<div class="row mb-2 d-none">
        <div class="col-lg-12 mb-4">
            <ul class="nav nav-pills mb-3 custom-pills justify-content-around" id="pills-tab" role="tablist">

                <li class="nav-item">
                    <a class="nav-link active" id="pills-stores-tab" href="{{ get_orders_route() }}" role="tab" aria-controls="pills-stores" aria-selected="false">
                        <i class='bx bx-cart-alt' ></i> <span>Orders</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" id="pills-stores-tab" href="{{ get_orders_route('pending') }}" role="tab" aria-controls="pills-stores" aria-selected="false">
                        <i class='bx bx-cart-alt' ></i> <span>Pending Orders</span>
                    </a>
                </li>

{{--                <li class="nav-item">--}}
{{--                    <a class="nav-link" id="pills-product-tab" href="{{ get_products_route() }}" role="tab"--}}
{{--                       aria-controls="pills-product" aria-selected="false">--}}
{{--                    <i class='bx bx-list-check'></i> <span>Inventory</span>--}}
{{--                    </a>--}}
{{--                 </li>--}}

                                <li class="nav-item">
                                    <a class="nav-link" id="pills-product-tab" href="#" role="tab"
                                       aria-controls="pills-product" aria-selected="false">
                                    <i class='bx bx-wallet'></i> <span>Earning {{number_format(Auth()->user()->balance,2)}}</span>
                                    </a>
                                 </li>
                                <li class="nav-item d-none">
                                    <a class="nav-link" id="pills-product-tab" href="#" role="tab"
                                       aria-controls="pills-product" aria-selected="false">
                                    <i class='bx bx-box'></i> <span>Pending {{number_format(Auth()->user()->pending_balance,2)}}</span>
                                    </a>
                                 </li>
                                 <li class="nav-item d-none">
                                    <a class="nav-link" id="pills-product-tab" href="#" role="tab"
                                       aria-controls="pills-product" aria-selected="false">
                                    <i class='bx bx-box'></i> <span>Withdrawl {{number_format(Auth()->user()->withdrawl,2)}}</span>
                                    </a>
                                 </li>


            </ul>
        </div>
    </div>



    <div id="call-waiter" class="row">
    @foreach($waiterRequests as $item)
        <div class="col-lg-4 mb-4">
            <div style="display: flex; align-items: center; justify-content: flex-start; gap: 10px;"
                 class="alert alert-warning mb-0 alert-dismissible fade show w-100" role="alert">
                <img width="30px" src="https://images.emojiterra.com/google/noto-emoji/animated-emoji/1f514.gif" alt="">
                <p class="mb-0">Table: <strong>{{ $item->table_name }}</strong> has requested a waiter.</p>
               
                    
                    <input type="hidden" name="call_waiter_id" value="{{ $item->id }}">
                    <button type="submit" class="close" style="position: relative; padding: 5px 8px; font-size: 20px;" onclick="handleNotificationClick({{$item->id}})">
                        <i class="bx bx-x"></i>
                    </button>
                
            </div>
        </div>
    @endforeach
    </div>
<div class="row  mb-4">
    <div class="col-12">
        <div class="card custom-card">
            <div class="card-header d-flex  justify-content-between">
                <b style="color: black;">Activities</b>
                <div>
                    <span class="badge badge-success" id="table-order-count"> Table Order ({{ $tableOrderCount }})</span>
                    <span class="badge badge-info" id="drive-through-count"> Drive Through ({{ $driveOrderCount }})</span>
                    <span class="badge badge-primary" id="walk-in-count"> Walk-In ({{ $walkinOrderCount }})</span>
                </div>
            </div>

            <div class="row" id="notifications">

                    <div class="col-12" id="no-order" @if($activeOrders->count() == 0) style="display: block;" @else style="display: none;" @endif">
                        <p class="text-center alert alert-danger mt-3 my-2 card">No Active Orders</p>
                    </div>

                    @foreach($activeOrders as $order)
                          
                        <div class="col-lg-6 col-xl-4 col-6 col-12 orders {{ ($order->order_from==1) ? 'table-order' : (($order->order_from==2) ? 'drive-through' : 'walk-in' )}}" id="order-{{ $order->order_id }}" {{ ($order->order_from==1) ? 'data-id="table-order-'.$order->order_id.'"' : (($order->order_from==2) ? 'data-id="drive-'.$order->order_id.'"' : 'data-id="walk-in-'.$order->order_id.'"' )}}>
                            <div class="card my-2 border {{ ($order->order_from==1) ? 'border-success' : (($order->order_from==2) ? 'border-info' : 'border-primary' )}}">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <!-- <img class="img-fluid mb-3 mt-3" src="https://dx.co.ae/restaurant-scanner/test/504504578003.png" alt=""> -->
                                        <div class="">
                                            <h6 class="text-left mb-1">ID: <span class="text-left font-bold text-dark">#{{$order->invoice_id}}</span></h6>
                                            @if($order->order_from ==1)
                                                <p class="text-left mb-1">Table: <span class="font-weight-bold text-dark">{{ $order->restaurantTable->name }}</span></p>
                                            @elseif($order->order_from == 2 and $order->drive)
                                                <p class="text-left  mb-1">Vehicle: <span class="font-weight-bold text-dark">{{ $order->drive->brand->name }}, {{$order->drive->category}} {{ $order->drive->plate_number }}</span></p>
                                                <p class="text-left  mb-1">Country: <span class="font-weight-bold text-dark">{{ $order->drive->country->name }}</span></p>
                                            @endif

                                            <p class="mb-1"><i class="bx bxs-user me-2"></i> Name <span class="font-weight-bold text-dark">{{ $order->customer_name }}</span></p>
                                            <p class="mb-1"><i class="bx bxs-mobile me-2"></i> Mobile <span class="font-weight-bold text-dark">{{ $order->customer_phone }}</span></p>
                                            <p>Date and Time: {{ web_date_in_timezone($order->created_at,'d M Y h:i A') }}</p>
                                        </div>
                                        <div class="d-flex flex-column">
                                            @if($order->order_from==1)
                                                <span class="badge badge-success mb-2">Table Order</span>
                                            @elseif($order->order_from ==2)
                                                <span class="badge badge-info mb-2">Drive Through</span>
                                            @elseif($order->order_from ==3)
                                                <span class="badge badge-primary mb-2">Walk-in</span>
                                            @endif
                                            <span class="badge badge-dark">Paid</span>
                                            <a href="{{ route('download.receipt', $order->order_id) }}" class="badge  mb-2">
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
                                        @foreach($order->products as $datavalue)
                                      
                                            <tr>
                                                <td>{{ $datavalue->product->product_name }}</td>
                                                <td>{{ $datavalue->quantity }}</td>
                                                <th class="text-end text-right">AED {{ number_format($datavalue->quantity * $datavalue->product->sale_price??'', 2)}}</th>
                                            </tr>
                                            @if(isset($datavalue->combo_items) && !empty($datavalue->combo_items))
                                                @foreach($datavalue->combo_items as $combo)
                                                    <tr class="opacity-50">
                                                        <td class=" ps-3" scope="row"><strong>Add-on: </strong>{{$combo->product_item->product_name ?? ''}}</td>
                                                        <td scope="row">{{$combo->combo_quantity}}</td>
                                                        <td class="text-end text-right">AED {{ number_format($combo->combo_quantity * $combo->combo_unit_price, 2)}}</td>
                                                    </tr>
                                                @endforeach
                                            @endif
                                        @endforeach
                                        </tbody>
                                    </table>
                                    <table class="table table-borderless w-100 border-0 mt-3">
                                        <tbody>
                                        <tr>
                                            <td></td>
                                            <td class="text-right p-0">Service Fee</td>
                                            <th class="text-end text-right p-0">{{number_format($order->application_fee, 2, '.', '')}}</th>
                                        </tr>
                                        
                                            <tr>
                                                <td></td>
                                                <td class="text-right p-0">Waiter Tip</td>
                                                <th class="text-end text-right p-0">AED {{ number_format($order->tip_amount, 2) }}</th>
                                            </tr>
                                        

                                        <tr>
                                            <td></td>
                                            <td class="text-right p-0">Subtotal</td>
                                            <th class="text-end text-right p-0">AED {{number_format($order->grand_total - $order->tip_amount - $order->application_fee , 2, '.', '')}}</th>
                                        </tr>
                                        <tr>
                                            <td></td>
                                            <td class="text-right p-0">Total</td>
                                            <th class="text-end text-right p-0">AED {{number_format($order->total, 2, '.', '')}}</th>
                                        </tr>
                                        @if(!empty($order->special_request))
                                            <tr>
                                                <th colspan="12" class=" p-2 w-100" style="font-weight: bold; border-radius: 5px;">
                                                    Special Request: 
                                                </th>
                                            </tr>
                                            <tr>
                                                <td colspan="12" class="text-center p-2 w-100" style="background-color: #FFFACD; color: #333; max-width: 300px; word-wrap: break-word;  white-space: normal; overflow-wrap: break-word; padding: 10px; border-radius: 5px; ">
                                                    {{ $order->special_request }}
                                                </td>
                                            </tr>
                                        @endif

                                        </tbody>
                                    </table>
                                    <button type="button" class="btn btn-sm btn-primary w-100 mb-md-2" onclick="deliverFood({{ $order->order_id }})">Deliver</button>
                                    
                                </div>
                            </div>
                        </div>
                    @endforeach

            </div>
        </div>
    </div>

</div>



    {{--<div class="row  mb-4">
        <div class="col-6">
           <div class="card custom-card">
              <div class="card-header "> <b style="color: black;">Latest Orders</b></div>
              <table class="table table-responsive recent-orders-table mb-0"
                 style="height: 330px; overflow-y: scroll;">
                 <thead>
                    <tr>
                       <th scope="col" width="10%">Order ID</th>
                       <th scope="col" width="25%">Customer</th>
                       <th scope="col" width="25%">Order Date</th>
                       <th scope="col" width="15%">Total</th>
                       <th scope="col" width="15%">Status</th>
                       <th scope="col" width="10%">View</th>
                    </tr>
                 </thead>
                 <tbody>
                    @if($latest_orders->isEmpty())
                    <tr>
                       <td colspan="6"> No Data</td>
                    </tr>
                    @endif
                    @foreach ($latest_orders as $item)
                    <tr>
                       <td><?php echo config('global.sale_order_prefix') . date(date('Ymd', strtotime($item->created_at))) . $item->order_id; ?></td>
                       <td>{{ $item->name ?? $item->customer_name }}</td>
                       <td>{{ web_date_in_timezone($item->booking_date ?? $item->created_at, 'M d h:i A') }}</td>
                       <td>{{ $currency_code }} {{ number_format($item->grand_total,2) }}</td>
                       <td><span class="badge badge-info"> {{ $item->getStatusText() }}</span></td>
                       <td><a href="{{ $order_detail_route . '/' . $item->id }}"><span
                          class="badge badge-success"> Details</span></a></td>
                    </tr>
                    @endforeach
                 </tbody>
              </table>
           </div>
        </div>
        <div class="col-lg-6">
            <div class="card custom-card">
                <div class="card-header "> <b style="color: black;">Order Statistics</b></div>
               <div class="chart" style="position: relative; height: 35vh; overflow: hidden; height:330px">
                  --}}{{-- <canvas id="orderschart"></canvas> --}}{{--
                     @if(count($st_count) > 0)
                        <canvas id="orderschart"></canvas>
                     @else
                        <div id="no-data">Nothing to display</div>
                     @endif
               </div>
            </div>
         </div>
     </div>--}}


@stop

@section('footer')
<{{--script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js" integrity="sha512-ElRFoEQdI5Ht6kZvyzXhYG9NqjtkmlkfYk0wr6wHxU9JEHakS7UJZNeml5ALk+8IKlU6jDgMabC3vkumRokgJA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>--}}

    <!-- <script src='https://cdnjs.cloudflare.com/ajax/libs/Chart.js/1.0.2/Chart.min.js'></script> -->

@stop

@section('script')
    <script language="javascript">

        /*var orderschartctx = document.getElementById("orderschart");

        const backgroundColor = [
                   'rgba(202, 153, 67, 0.8)',
                   'rgba(0, 0, 0, 0.8)',
                   'rgba(235, 192, 94, 0.8)',
                   'rgba(73, 0, 0, 0.8)',
                   'rgba(156, 210, 57, 0.8)',
                   'rgba(99, 68, 94, 0.8)',
                   'rgba(189, 100, 24, 0.8)',
                   'rgba(45, 28, 85, 0.8)',
                   'rgba(55, 222, 1, 0.8)',
                   'rgba(202, 253, 67, 0.8)',
               ];
        const borderColor = [
                   'rgba(202, 153, 67, 0.8)',
                   'rgba(0, 0, 0, 0.8)',
                   'rgba(235, 192, 94, 0.8)',
                   'rgba(73, 0, 0, 0.8)',
                   'rgba(156, 210, 57, 0.8)',
                   'rgba(99, 68, 94, 0.8)',
                   'rgba(189, 100, 24, 0.8)',
                   'rgba(45, 28, 85, 0.8)',
                   'rgba(55, 222, 1, 0.8)',
                  'rgba(202, 253, 67, 0.8)',

               ];
        const labels = {!! json_encode(array_values($labels)) !!};
        const data = {!! json_encode(array_values($st_count )) !!};
        const bgcolors = backgroundColor.slice(0, {!! count($st_count) ?? 0 !!});
        const brcolors = borderColor.slice(0, {!! count($st_count) ?? 0 !!});
        var myChart = new Chart(orderschartctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    label: '',
                    data:data,
                    backgroundColor: bgcolors,
                    borderColor: brcolors,
                    borderWidth: 2
                }]
            },
            options: {
                cutout: 60,
                centerPercentage: 80,
                responsive: true,
                maintainAspectRatio: false,
               tooltips: {
                   enabled: true
               },
               interaction: {
                   intersect: false
               },
               plugins: {
                   legend: {
                       display: true,
                       position: 'bottom',

                       labels: {
                           font: {
                               size: 10
                           },
                           boxWidth: 10
                       }
                   }
               },
            }
        });*/
    </script>
@stop
