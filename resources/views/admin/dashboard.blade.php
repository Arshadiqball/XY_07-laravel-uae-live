@extends('admin.template.layout')
@section('header')
<link href="{{ asset('') }}admin-assets/assets/css/support-chat.css" rel="stylesheet" type="text/css" />
<link href="{{ asset('') }}admin-assets/plugins/maps/vector/jvector/jquery-jvectormap-2.0.3.css" rel="stylesheet"
   type="text/css" />
<link href="{{ asset('') }}admin-assets/plugins/charts/chartist/chartist.css" rel="stylesheet" type="text/css">
<link href="{{ asset('') }}admin-assets/assets/css/default-dashboard/style.css" rel="stylesheet" type="text/css" />

@stop
@section('content')
<style>
   .home-section footer {
   bottom: auto !important;
   }
   .table > tbody > tr > td {
        white-space: nowrap;
    }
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
<form method="GET" action="{{ route('admin.dashboard') }}">
<div class="row align-items-end">

                        <div class="col-lg-4 mb-4 form-group">
                            <label class="text-white">Date From</label>
                            <input type="text" name="from" class="form-control flatpickr-input" placeholder="Select Date" autocomplete="off" value="{{ $from ?? '' }}">
                        </div>
                        <div class="col-lg-4 mb-4 form-group">
                            <label class="text-white">Date To</label>
                            <input type="text" name="to" class="form-control flatpickr-input" placeholder="Select Date" autocomplete="off" value="{{ $to ?? '' }}">
                        </div>
                        <div class="col-lg-4  mb-4 form-group">
                            <button type="submit" class="btn btn-warning ml-2 btn-rounded">Search</button>
                            <a href="{{ route('admin.dashboard') }}" class="btn btn-primary ml-2 btn-rounded">Clear</a>
                        </div>
                        
</div>
</form>

<div class="row">
    
    <div class="col-lg-4 col-md-6 mb-4">
        <div class="card custom_card">
            <div class="card-body">
                <h2 class="text-black">{{$todayOrderCount}}</h2>
                <h5 class="mb-0">Order Today</h5>
            </div>
        </div>
    </div>
    <div class="col-lg-4 col-md-6 mb-4">
        <div class="card custom_card">
            <div class="card-body">
                <h2 class="text-black">AED {{ number_format($todayTotalAmount,2)}}</h2>
                <h5 class="mb-0">total order amount today</h5>
            </div>
        </div>
    </div>
    <div class="col-lg-4 col-md-6 mb-4">
        <div class="card custom_card">
            <div class="card-body">
                <h2 class="text-black">AED {{ number_format($todayAdminCommission,2) }}</h2>
                <h5 class="mb-0">Total admin commsission Today</h5>
            </div>
        </div>
    </div>
    <div class="col-lg-4 col-md-6 mb-4">
        <div class="card custom_card">
            <div class="card-body">
                <h2 class="text-black">{{ $todayTableBookingCount }}</h2>
                <h5 class="mb-0">Table Bookings Today</h5>
            </div>
        </div>
    </div>
    <div class="col-lg-4 col-md-6 mb-4">
        <div class="card custom_card">
            <div class="card-body">
                <h2 class="text-black">{{$activevendors}}</h2>
                <h5 class="mb-0">Active Restaurants</h5>
            </div>
        </div>
    </div>
    <div class="col-lg-4 col-md-6 mb-4">
        <div class="card custom_card">
            <div class="card-body">
                <h2 class="text-black">AED {{ number_format($todayVendorCommission,2) }}</h2>
                <h5 class="mb-0">Restaurant Earnings</h5>
            </div>
        </div>
    </div>
    <div class="col-lg-6 mb-4">
      <div class="card custom-card p-0">
         <div class="card-header "> <b style="color: black;">Order By Type</b></div>
         
         <div class="chart card-body">
                
                <canvas id="orderbytype"></canvas>
            </div>
      </div>
   </div>
   <div class="col-lg-6 mb-4">
        <div class="card custom-card p-0">
            <div class="card-header d-flex justify-content-between">
                <b style="color: black;">Commission</b>
                <!--<select onchange="updateGraph(this.value)"  id="bar_filter">-->
                <!--    <option value="">All</option>-->
                <!--</select>-->
            </div>
            <!--<div class="chart card-body" style="position: relative; height: 285px; overflow-y: scroll">-->
            <div class="chart card-body">
                <canvas id="horizontalBarChartCanvas"></canvas>
                <!--<canvas id="ordersbarchart"></canvas>-->
            </div>
        </div>
    </div>
</div>

<div class="row  mb-4">
   <div class="col-12 mb-4">
      <div class="card custom-card p-0">
         <div class="card-header "> <b style="color: black;">Top 5 Restaurant/Cafe</b></div>
         <div class="card-body">
             <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                 <table class="table table-bordered recent-orders-table mb-0">
                    <thead class="thead-light">
                       <tr>
                          <th scope="col" width="20%" style="color: #000 !important">Name</th>
                          <th scope="col" width="20%" style="color: #000 !important">Status</th>
                          <th scope="col" width="20%" style="color: #000 !important">Dinning Type</th>
                          <th scope="col" width="15%" style="color: #000 !important">Total Earnings</th>
                          <th scope="col" width="15%" style="color: #000 !important">Email</th>
                          <th scope="col" width="10%" style="color: #000 !important">Mobile Number</th>
                          <th scope="col" width="10%" style="color: #000 !important">Created At</th>
                       </tr>
                    </thead>
                    <tbody>
                    @foreach($topvendors as $datarow)
                      <tr>
                          <td>{{$datarow->name}}</td>
                          <td>@if($datarow->active == 1)
                                    Active
                                @else
                                    Inactive
                                @endif</td>
                          <td>{{$datarow->activityType->name}}</td>
                          <td>AED {{ number_format($datarow->total_vendor_commission,2)}}</td>
                          <td>{{$datarow->email}}</td>
                          <td>{{'+'.str_replace("+","",$datarow->dial_code.' '.$datarow->phone)}}</td>
                          <td>{{web_date_in_timezone($datarow->created_at,'d-M-Y h:i A')}}</td>
                       </tr>
                       @endforeach
                      
                   
                    </tbody>
                 </table>
             </div>
         </div>
      </div>
   </div>
   
   <div class="col-12 mb-4">
      <div class="card custom-card p-0">
         <div class="card-header "> <b style="color: black;">Latest Orders</b></div>
         <div class="card-body">
             <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                 <table class="table table-bordered recent-orders-table mb-0">
                    <!--style="max-height: 330px; overflow-y: scroll;">-->
                    <thead class="thead-light">
                       <tr>
                          <th scope="col" width="10%" style="color: #000 !important">Order ID</th>
                          <th scope="col" width="25%" style="color: #000 !important">Order Type</th>
                          <th scope="col" width="25%" style="color: #000 !important">Order Date</th>
                          <th scope="col" width="20%" style="color: #000 !important">Total</th>
                          <th scope="col" width="20%" style="color: #000 !important">Status</th>
                          <th scope="col" width="20%" style="color: #000 !important">Dinning Type</th>
                          <th scope="col" width="20%" style="color: #000 !important">Customer Name</th>
                          <th scope="col" width="20%" style="color: #000 !important">Customer Phone</th>
                          {{--<th scope="col" width="10%">View</th>--}}
                       </tr>
                    </thead>
                    <tbody>
                       @if($latest_orders->isEmpty())
                       <tr>
                          <td colspan="6"> No Data</td>
                       </tr>
                       @endif
                       @foreach ($latest_orders as $item)
                       <!--<tr>-->
                       <!--   <td><a href="{{ url('admin/food/order_details/' . $item->order_id) }}"><span-->
                       <!--                   class="badge badge-success">{{ $item->invoice_id }}</span></a></td>-->
                       <!--   <td>{{ $item->order_from==1 ?'Table Order': ($item->order_from ==2 ?'Drive Through Order':'Walk-In Order') }}</td>-->
                       <!--   <td>{{ web_date_in_timezone($item->booking_date ?? $item->created_at, 'M d h:i A') }}</td>-->
                       <!--   <td>{{ config('global.default_currency_code') }} {{ $item->grand_total }}</td>-->
                       <!--   <td><span class="badge badge-info"> {{ order_status($item->status) }}</span></td>-->
                       <!--   {{--<td><a href="{{ url('admin/order_details/' . $item->order_id) }}"><span-->
                       <!--      class="badge badge-success"> Details</span></a></td>--}}-->
                       <!--</tr>-->
                       
                       <tr>
                          <td><a href="{{ url('admin/food/order_details/' . $item->order_id) }}"><span>{{ $item->invoice_id }}</span></a></td>
                          <td>{{ $item->order_from==1 ?'Table Order': ($item->order_from ==2 ?'Drive Through Order':'Walk-In Order') }}</td>
                          <td>{{ web_date_in_timezone($item->booking_date ?? $item->created_at, 'M d h:i A') }}</td>
                          <td>{{ config('global.default_currency_code') }} {{ $item->grand_total }}</td>
                          <td><span> {{ order_status($item->status) }}</span></td>
                          @php
                            $store = \App\Models\User::find($item->store_id); 
                            @endphp
                            <td>{{ $store ? $store->name : 'N/A' }}</td>
                          <td> {{ $item->customer_name ?? '' }}</td>
                          <td> {{ $item->customer_phone ?? '' }}</td>
                          {{--<td><a href="{{ url('admin/order_details/' . $item->order_id) }}"><span
                             class="badge badge-success"> Details</span></a></td>--}}
                       </tr>
                       @endforeach
                    </tbody>
                 </table>
             </div>
         </div>
      </div>
   </div>
   <div class="col-6 d-none mb-4">
      <div class="card custom-card">
         <div class="card-header "> <b style="color: black;">Latest Bookings (Reservations)</b></div>
         <table class="table table-responsive recent-orders-table mb-0"
            style="max-height: 330px; overflow-y: scroll;">
            <thead>
               <tr>
                  <th scope="col" width="10%">Order ID</th>
                  <th scope="col" width="40%">Name</th>
                  <th scope="col" width="40%">Total Amount</th>
                  <th scope="col" width="25%">Start Date</th>
                  <th scope="col" width="25%">End Date</th>
                  <th scope="col" width="15%">Booking Date</th>
                  <th scope="col" width="10%">View</th>
               </tr>
            </thead>
            <tbody>
               @if($latestbook_res->isEmpty())
               <tr>
                  <td colspan="6"> No Data</td>
               </tr>
               @endif
               @foreach ($latestbook_res as $item)
               <tr>
                  <td><?php echo config('global.sale_order_prefix') . date(date('Ymd', strtotime($item->created_at))) . $item->id; ?></td>
                  <td>{{ $item->name }}</td>

                  <td>{{ config('global.default_currency_code') }} {{ $item->total_amount }}</td>
                  <td>{{ web_date_in_timezone($item->start_date_time, 'M d h:i A') }}</td>
                  <td>{{ web_date_in_timezone($item->end_date_time, 'M d h:i A') }}</td>
                  <td>{{ web_date_in_timezone($item->created_at, 'M d h:i A') }}</td>
                  <td>
                              <a href="{{ url('admin/reservation/order_details/' . $item->id) }}" class="btn btn-info btn-sm"></i> Details</a>
                     </td>
               </tr>
               @endforeach
            </tbody>
         </table>
      </div>
   </div>

    
</div>
<div class="row mb-4 d-none">
   <div class="col-6 d-none">
      <div class="card custom-card">
         <div class="card-header "> <b style="color: black;">Latest Orders ( Driver)</b></div>
         <table class="table table-responsive recent-orders-table mb-0"
            style="max-height: 330px; overflow-y: scroll;">
            <thead>
               <tr>
                  <th scope="col" width="10%">Order ID</th>
                  <th scope="col" width="25%">Driver</th>
                  <th scope="col" width="25%">Customer</th>
                  <th scope="col" width="25%">Order Date</th>
                  <th scope="col" width="15%">Total</th>
                  
                  <th scope="col" width="10%">View</th>
               </tr>
            </thead>
            <tbody>
               @if($latest_driver_orders->isEmpty())
               <tr>
                  <td colspan="6"> No Data</td>
               </tr>
               @endif
               @foreach ($latest_driver_orders as $item)
               <tr>
                  <td><?php echo config('global.sale_order_prefix') . date(date('Ymd', strtotime($item->created_at))) . $item->order_id; ?></td>
                  <td>{{ $item->driver->name ?? ''}}</td>
                  <td>{{ $item->user->name ?? ''}}</td>
                  <td>{{ web_date_in_timezone($item->booking_date, 'M d h:i A') }}</td>
                  <td>{{ config('global.default_currency_code') }} {{ $item->grand_total }}</td>
                  
                  <td><a href="{{ url('admin/order_details/' . $item->order_id) }}"><span
                     class="badge badge-success"> Details</span></a></td>
               </tr>
               @endforeach
            </tbody>
         </table>
      </div>
   </div>
   <div class="col-6">
      <div class="card custom-card">
         <div class="card-header "> <b style="color: black;">Latest Deligate Orders</b></div>
         <table class="table table-responsive recent-orders-table mb-0"
            style="max-height: 330px; overflow-y: scroll;">
            <thead>
               <tr>
                  <th scope="col" width="10%">Order ID</th>
                  <th scope="col" width="25%">Driver</th>
                  <th scope="col" width="25%">Customer</th>
                  <th scope="col" width="25%">Order Date</th>
                  <th scope="col" width="15%">Total</th>
                  
                  <th scope="col" width="10%">View</th>
               </tr>
            </thead>
            <tbody>
               @if($latest_deligate_orders->isEmpty())
               <tr>
                  <td colspan="6"> No Data</td>
               </tr>
               @endif
               @foreach ($latest_deligate_orders as $item1)
               <tr>
                  <td><?php echo  $item1->service_invoice_id; ?></td>
                  <td>{{ $item1->driver->name ?? ''}}</td>
                  <td>{{ $item1->user->name ?? ''}}</td>
                  <td>{{ web_date_in_timezone($item1->created_at, 'M d h:i A') }}</td>
                  <td>{{ config('global.default_currency_code') }} {{ $item1->grand_total }}</td>
                  
                  <td><a href="{{ url('admin/deligate_service_order/' . $item1->id) }}"><span
                     class="badge badge-success"> Details</span></a></td>
               </tr>
               @endforeach
            </tbody>
         </table>
      </div>
   </div>
   <div class="col-6">
      <div class="card custom-card">
         <div class="card-header "> <b style="color: black;">Latest Bookings (Service Providers)</b></div>
         <table class="table table-responsive recent-orders-table mb-0"
            style="max-height: 330px; overflow-y: scroll;">
            <thead>
               <tr>
                  <th scope="col" width="10%">ID</th>
                  <th scope="col" width="25%">name</th>
                  <th scope="col" width="25%">Location Name</th>
                  <th scope="col" width="15%">Service Date</th>
                  <th scope="col" width="15%">Complete Note</th>
                  <th scope="col" width="10%">View</th>
               </tr>
            </thead>
            <tbody>
               @if($latestbook_sp->isEmpty())
               <tr>
                  <td colspan="6"> No Data</td>
               </tr>
               @endif
               @foreach ($latestbook_sp as $item)
               <tr>
                  <td><?php echo config('global.sale_order_prefix') . date(date('Ymd', strtotime($item->created_at))) . $item->id; ?></td>
                  <td>{{ $item->name ?? $item->customer_name }}</td>
                  <td>{{ $item->location_name }}</td>
                  <td>{{ web_date_in_timezone($item->service_date, 'M d h:i A') }}</td>
                  <td>{{ $item->complete_note }}</td>
                  <td><a href="{{ url('admin/service_details/' . $item->id) }}" class="btn btn-info btn-sm"></i> Details</a></td>
               </tr>
               @endforeach
            </tbody>
         </table>
      </div>
   </div>

</div>
<div class="row mb-4 d-none">
   <div class="col-lg-12">
      <div class="row">
         <div class="col-12">
            <div class="row">
               <div class="col-lg-6">
                  <div class="card custom-card">
                     <b style="color: black;">Order Product Statistics</b>
                     <div class="chart" style="position: relative; height: 35vh; overflow: hidden;">
                        {{-- <canvas id="orderschart"></canvas> --}}
                           @if(count($st_count) > 0)
                              <canvas id="orderschart"></canvas>
                           @else
                              <div id="no-data">Nothing to display</div>
                           @endif
                     </div>
                  </div>
               </div>

               <div class="col-lg-6">
                  <div class="card custom-card">
                     <b style="color: black;">Order Statistics</b>
                     <div class="chart" style="position: relative; height: 35vh; overflow-y: scroll">
                                <select onchange="updateGraph(this.value)"  id="bar_filter">
                                 <option value="">All</option>
                                </select>
                        <canvas id="ordersbarchart"></canvas>
                     </div>
                  </div>
               </div>
               {{--
               --}}
            </div>
            <div class="row mt-4 d-none">
               <div class="col-lg-12">
                  <div class="card custom-card">
                     <div class="col-lg-12">
                        <b style="color: black;">Vendor Registration</b>
                        <ul class="nav justify-content-sm-end justify-content-center monthly-chart-tab nav-pills"
                           id="monthly-chart" role="tablist">
                           <li class="nav-item">
                              <a class="nav-link active" id="monthly-chart-weekly-tab" data-toggle="pill"
                                 href="#monthly-chart-weekly" role="tab"
                                 aria-controls="monthly-chart-weekly" aria-selected="true">Last 7 Days</a>
                           </li>
                           <li class="nav-item">
                              <a class="nav-link" id="monthly-chart-monthly-tab" data-toggle="pill"
                                 href="#monthly-chart-monthly" role="tab"
                                 aria-controls="monthly-chart-monthly" aria-selected="true">Monthly</a>
                           </li>
                           <li class="nav-item">
                              <a class="nav-link" id="monthly-chart-yearly-tab" data-toggle="pill"
                                 href="#monthly-chart-yearly" role="tab"
                                 aria-controls="monthly-chart-yearly" aria-selected="false">Yearly</a>
                           </li>
                        </ul>
                     </div>
                     <div class="tab-content" id="monthly-chartContent">
                        <div class="tab-pane fade show active" id="monthly-chart-weekly" role="tabpanel"
                           aria-labelledby="monthly-chart-weekly-tab">
                           <div class="v-pv-weekly" style="height: 300px; width: 100%; margin-top: 30px;">
                           </div>
                        </div>
                        <div class="tab-pane fade" id="monthly-chart-monthly" role="tabpanel"
                           aria-labelledby="monthly-chart-monthly-tab">
                           <div class="v-pv-monthly" style="height: 300px; width: 100%; margin-top: 30px;">
                           </div>

                        </div>
                        <div class="tab-pane fade" id="monthly-chart-yearly" role="tabpanel"
                           aria-labelledby="monthly-chart-yearly-tab">
                           <div class="v-pv-yearly" style="height: 300px; width: 100%; margin-top: 30px;">
                           </div>

                        </div>
                     </div>
                  </div>
               </div>
            </div>

         </div>
      </div>
   </div>
</div>
</div>
@stop
@section('footer')
<script src="{{asset('')}}admin-assets/plugins/charts/chartist/chartist.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"
   integrity="sha512-ElRFoEQdI5Ht6kZvyzXhYG9NqjtkmlkfYk0wr6wHxU9JEHakS7UJZNeml5ALk+8IKlU6jDgMabC3vkumRokgJA=="
   crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0-rc"></script>
@stop
@section('script')
<script>
   var orderschartctx = document.getElementById("orderschart");
   var myChart = new Chart(orderschartctx, {
       type: 'doughnut',
       data: {
           labels: ['Latest Orders Restaurants & Cafes',
               // 'Return Pending', 'Returned', 'Return Rejected'
           ],
           datasets: [{
               label: '',
               data: [
                   {{ $st_count['latestorders_comm'] }},
                   {{ $st_count['latestorders_ws'] }},
                   {{ $st_count['latestbook_res'] }},
                   {{ $st_count['latestbook_sp'] }}
               ],
               backgroundColor: [
                   'rgba(202, 153, 67, 0.8)',
                   'rgba(0, 0, 0, 0.8)',
                   'rgba(235, 192, 94, 0.8)',
                   'rgba(73, 0, 0, 0.8)',
               ],
               borderColor: [
                   'rgba(202, 153, 67, 0.8)',
                   'rgba(0, 0, 0, 0.8)',
                   'rgba(235, 192, 94, 0.8)',
                   'rgba(73, 0, 0, 0.8)',

               ],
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
   });


</script>
<script>


// setup

    jQuery("#bar_filter").html(""+
            "<option value=''>All</option>"+
            "<option value=' {{ $BarArray['month_6'] }} '>{{ $BarArray['month_6'] }}</option>"+
            "<option value=' {{ $BarArray['month_5'] }} '>{{ $BarArray['month_5'] }}</option>"+
            "<option value=' {{ $BarArray['month_4'] }} '>{{ $BarArray['month_4'] }}</option>"+
            "<option value=' {{ $BarArray['month_3'] }} '>{{ $BarArray['month_3'] }}</option>"+
            "<option value=' {{ $BarArray['month_2'] }} '>{{ $BarArray['month_2'] }}</option>"+
            "<option value=' {{ $BarArray['month_1'] }} '>{{ $BarArray['month_1'] }}</option>"
            );


    const data = {

    labels : [
          "{{ $BarArray['month_6'] }}",
          "{{ $BarArray['month_5'] }}",
          "{{ $BarArray['month_4'] }}",
          "{{ $BarArray['month_3'] }}",
          "{{ $BarArray['month_2'] }}",
          "{{ $BarArray['month_1'] }}",
    ],

datasets: [{
        label: 'Latest Orders Restaurants & Cafes',
        data: [
            {{ $BarArray['bar_latestorders_comm_6'] }},
            {{ $BarArray['bar_latestorders_comm_5'] }},
            {{ $BarArray['bar_latestorders_comm_4'] }},
            {{ $BarArray['bar_latestorders_comm_3'] }},
            {{ $BarArray['bar_latestorders_comm_2'] }},
            {{ $BarArray['bar_latestorders_comm_1'] }},
        ],
        borderWidth: 1,
        backgroundColor: [
                   '#7B56AA',
               ],
      }/*, {
        label: 'Latest Orders (Wholesalers)',
        data: [
            {{ $BarArray['bar_latestorders_ws_6'] }},
            {{ $BarArray['bar_latestorders_ws_5'] }},
            {{ $BarArray['bar_latestorders_ws_4'] }},
            {{ $BarArray['bar_latestorders_ws_3'] }},
            {{ $BarArray['bar_latestorders_ws_2'] }},
            {{ $BarArray['bar_latestorders_ws_1'] }},
        ],
        borderWidth: 1,
        backgroundColor: [
                   '#60BFE3',
               ],
      }, {
        label: 'Latest Bookings (Reservations)',
        data: [
            {{ $BarArray['latestbook_res_6'] }},
            {{ $BarArray['latestbook_res_5'] }},
            {{ $BarArray['latestbook_res_4'] }},
            {{ $BarArray['latestbook_res_3'] }},
            {{ $BarArray['latestbook_res_2'] }},
            {{ $BarArray['latestbook_res_1'] }},
        ],
        borderWidth: 1,
        backgroundColor: [
                   '#E34987',
               ],

      }, {
        label: 'Latest Bookings (Service Providers)',
        data: [
            {{ $BarArray['latestbook_sp_6'] }},
            {{ $BarArray['latestbook_sp_5'] }},
            {{ $BarArray['latestbook_sp_4'] }},
            {{ $BarArray['latestbook_sp_3'] }},
            {{ $BarArray['latestbook_sp_2'] }},
            {{ $BarArray['latestbook_sp_1'] }},
        ],        borderWidth: 1,
        backgroundColor: [
                   '#F4AE23'
               ],

      }*/]
    };
    // config
    const config = {
      type: 'bar',
      data,
      options: {
          responsive: true,
            maintainAspectRatio: false,
//        parsing:{
//            yAxisKey: labelsdata
//        },
        scales: {
          y: {
            beginAtZero: true
          }
        }
      }
    };

     const mynewchart = new Chart(
      document.getElementById('ordersbarchart'),
      config
    );


function updateGraph(value){

    if(value==""){
    const labelsdata = [
          "{{ $BarArray['month_6'] }}",
          "{{ $BarArray['month_5'] }}",
          "{{ $BarArray['month_4'] }}",
          "{{ $BarArray['month_3'] }}",
          "{{ $BarArray['month_2'] }}",
          "{{ $BarArray['month_1'] }}",
    ];

        mynewchart.data.labels = labelsdata;
    } else {
    mynewchart.data.labels = [value];

    }
    mynewchart.update();
    //document.getElementById('bar_chart'),
}

//function CallBarGraph(isFirst=0, myVal=""){
//    const ctx = document.getElementById('ordersbarchart');
//
//    const labelsdata = [
//          "{{ $BarArray['month_6'] }}",
//          "{{ $BarArray['month_5'] }}",
//          "{{ $BarArray['month_4'] }}",
//          "{{ $BarArray['month_3'] }}",
//          "{{ $BarArray['month_2'] }}",
//          "{{ $BarArray['month_1'] }}",
//    ];
//
//      //Object.filter = (object, objectItems)=>Object.fromEntries(Object.entries(object).filter(objectItems));
//      //const filteredlabels = Object.filter(labelsdata, ([month, value]) =>month > 2);
//      //console.table(filteredlabels);
//      if(isFirst==0){
//    jQuery("#bar_filter").html(""+
//            "<option value=''>All</option>"+
//            "<option value=' {{ $BarArray['month_6'] }} '>{{ $BarArray['month_6'] }}</option>"+
//            "<option value=' {{ $BarArray['month_5'] }} '>{{ $BarArray['month_5'] }}</option>"+
//            "<option value=' {{ $BarArray['month_4'] }} '>{{ $BarArray['month_4'] }}</option>"+
//            "<option value=' {{ $BarArray['month_3'] }} '>{{ $BarArray['month_3'] }}</option>"+
//            "<option value=' {{ $BarArray['month_2'] }} '>{{ $BarArray['month_2'] }}</option>"+
//            "<option value=' {{ $BarArray['month_1'] }} '>{{ $BarArray['month_1'] }}</option>"
//            );
//    }
//  new Chart(ctx, {
//    type: 'bar',
////    options:{
////        parsing:{
////            yAxisKey: labelsdata
////        },
////        scales:{
////            y: {
////                beginAtZero:true
////            }
////        }
////    },
//    data: {
//      labels: labelsdata,
//
//      datasets: [{
//        label: 'Latest Orders (Commercial Centers)',
//        data: [
//            {{ $BarArray['bar_latestorders_comm_6'] }},
//            {{ $BarArray['bar_latestorders_comm_5'] }},
//            {{ $BarArray['bar_latestorders_comm_4'] }},
//            {{ $BarArray['bar_latestorders_comm_3'] }},
//            {{ $BarArray['bar_latestorders_comm_2'] }},
//            {{ $BarArray['bar_latestorders_comm_1'] }},
//        ],
//        borderWidth: 1,
//        backgroundColor: [
//                   '#7B56AA',
//               ],
//      }, {
//        label: 'Latest Orders (Wholesalers)',
//        data: [
//            {{ $BarArray['bar_latestorders_ws_6'] }},
//            {{ $BarArray['bar_latestorders_ws_5'] }},
//            {{ $BarArray['bar_latestorders_ws_4'] }},
//            {{ $BarArray['bar_latestorders_ws_3'] }},
//            {{ $BarArray['bar_latestorders_ws_2'] }},
//            {{ $BarArray['bar_latestorders_ws_1'] }},
//        ],
//        borderWidth: 1,
//        backgroundColor: [
//                   '#60BFE3',
//               ],
//      }, {
//        label: 'Latest Bookings (Reservations)',
//        data: [
//            {{ $BarArray['latestbook_res_6'] }},
//            {{ $BarArray['latestbook_res_5'] }},
//            {{ $BarArray['latestbook_res_4'] }},
//            {{ $BarArray['latestbook_res_3'] }},
//            {{ $BarArray['latestbook_res_2'] }},
//            {{ $BarArray['latestbook_res_1'] }},
//        ],
//        borderWidth: 1,
//        backgroundColor: [
//                   '#E34987',
//               ],
//
//      }, {
//        label: 'Latest Bookings (Service Providers)',
//        data: [
//            {{ $BarArray['latestbook_sp_6'] }},
//            {{ $BarArray['latestbook_sp_5'] }},
//            {{ $BarArray['latestbook_sp_4'] }},
//            {{ $BarArray['latestbook_sp_3'] }},
//            {{ $BarArray['latestbook_sp_2'] }},
//            {{ $BarArray['latestbook_sp_1'] }},
//        ],        borderWidth: 1,
//        backgroundColor: [
//                   '#F4AE23'
//               ],
//
//      }]
//    },
//    options: {
//        parsing:{
//            yAxisKey: 0
//        },
//        scales: {
//            y: {
//                beginAtZero: true
//            }
//        }
//    }
//  });
//}
//CallBarGraph();
</script>
<script>
   var data1 = {
       labels: <?php print_r(json_encode(array_values($last_7_days_name))) ?>,
       series: [


           <?php print_r(json_encode(array_values($weeklyVendr))) ?>,
       ]
   };

   var options = {
       seriesBarDistance: 10,
       axisY: {
           labelInterpolationFnc: function(value) {
               return value + '';
           },
           onlyInteger: true,
       }
   };

   var responsiveOptions = [
       ['screen and (max-width: 575px)', {
           seriesBarDistance: 5,
           axisX: {
               labelInterpolationFnc: function(value) {
                   return value[0];
               }
           }
       }]
   ];
   new Chartist.Bar('.v-pv-weekly', data1, options, responsiveOptions);
   $('.monthly-chart-tab li a').on('shown.bs.tab', function(event) {
       var responsiveOptionsMonthly = [
           ['screen and (max-width: 575px)', {
               axisX: {
                   labelInterpolationFnc: function(value) {
                       return value[0];
                   }
               }
           }]
       ];

       new Chartist.Line('.v-pv-monthly', {
           labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov',
               'Dec'],
           series: [
               <?php print_r(json_encode(array_values($monthlyVendr))) ?>,
           ]
       }, {
           fullWidth: true,
           axisY: {
               onlyInteger: true,
               offset: 20,
               labelInterpolationFnc: function(value) {
                   return value + '';
               },
           }
       }, responsiveOptionsMonthly);


       var responsiveOptionsYearly = [
           ['screen and (max-width: 575px)', {
               axisX: {
                   labelInterpolationFnc: function(value) {
                       return value[2] + value[3];
                   }
               }
           }]
       ];

       new Chartist.Line('.v-pv-yearly', {
           labels: [2016, 2017, 2018, 2019, 2020, 2021, 2022],
           series: [
            <?php print_r(json_encode(array_values($yearlyVendr))) ?>,
           ]
       }, {
           low: 0,
           showArea: true,
           axisY: {
               onlyInteger: true,
               offset: 20,
               labelInterpolationFnc: function(value) {
                   return value + '';
               },
           }
       }, responsiveOptionsYearly);

   })


</script>



<script>
    var orderbytypeCanvas = document.getElementById("orderbytype");

var orderbytypeData = {
    labels: [
        "Table Order",
        "Drive Through",
        "Walking",
        "Table Booking"
    ],
    datasets: [
        {
            data: [
                {{ $tableOrderPercentage }},
                {{ $driveOrderPercentage }},
                {{ $walkinOrderPercentage }},
                {{ $tableBookingPercentage }}
            ],
            backgroundColor: [
                "#324ba6",
                "#6b98eb",
                "#3f63e5",
                "#5473a9"
            ],
            hoverOffset: 4,
            
        }],
        
        
};

var pieChart = new Chart(orderbytypeCanvas, {
  type: 'pie',
  data: orderbytypeData,
  options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    tooltip: {
                        callbacks: {
                            label: function (tooltipItem) {
                                let value = tooltipItem.raw; // Get value
                                return value + "%"; // Append % sign
                            }
                        }
                    }
                }
            }
});
</script>

<script>


var horizontalBarChartx = document.getElementById("horizontalBarChartCanvas");
var horizontalBarChartCanvas = new Chart(horizontalBarChartx, {
  data: {
    labels: ["Total Customer Paid", "Gateway Commission", "Restaurant Commission", "Admin Commission"],
    datasets: [
      {
        label: "Commission Breakdown",
        backgroundColor: [
          "#324ba6",
          "#6b98eb",
          "#3f63e5",
          "#5473a9"
        ],
        data: [{{$todayTotalAmount}}, {{$todayGatewayCommission}}, {{$todayVendorCommission}}, {{$todayAdminCommission}}]
      }
    ]
  },
  type: 'bar',
  options: {
    indexAxis: 'y',
    elements: {
      bar: {
        borderWidth: 0,
      }
    },
    responsive: true,
    plugins: {
      legend: {
        display: false,
      },
      title: {
        display: false,
        text: 'Commission Breakdown'
      }
    },
    scales: {
      x: {
        grid: {
          display: false,
          color: '#ffffff'
        },
        ticks: {
          display: false
        }
      },
      y: {
        grid: {
          display: false
        }
      }
    }
  }
});

</script>
@stop
