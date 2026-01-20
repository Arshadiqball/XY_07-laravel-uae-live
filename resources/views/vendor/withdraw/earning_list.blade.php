@extends('vendor.template.layout')
@section('content')
<style>
    .icon-card {
        display: block;
        padding: 20px;
        display: flex;
        align-items: center;
        background: #fff;
        border: 1px solid #e2e8f0;
        box-shadow: 0px 10px 20px rgba(200, 208, 216, 0.3);
        border-radius: 10px;
        transition: 0.3s all ease-in-out;
         position: relative;
    }
    .icon-card .icon {
        max-width: 56px;
        width: 100%;
        height: 56px;
        border-radius: 10px;
        display: flex;
        justify-content: center;
        align-items: center;
        font-size: 24px;
        margin-right: 20px;
        background: #fcb81345;
        color: #c52026;
        transition: 0.3s all ease-in-out;
        font-weight: 700;
    }
    .icon-card:hover .icon {
      background-color: #c52026;
      color: #fff;
    }
     .icon-card .content h6 {
        font-size: 16px;
        font-weight: 400;
        color: grey;
        margin-bottom: 10px !important;
    }
    .icon-card .content h3 {
        margin-bottom: 0px;
        color: #000;
        font-size: 40px;
    }
</style>
    <div class="card">
        <div class="card-body">
            <div class="dataTables_wrapper container-fluid dt-bootstrap4">
                <div class="earning">
                    <div class="row align-items-center">
                        <div class="col-md-4 mb-4">
                            <div class="icon-card height-100 text-center orange">
                                <div class="icon">
                                    <i class='bx bx-money'></i>
                                </div>
                                <div class="content m-0 text-left">
                                    <h6 class="mb-0 text-left">Total Earning</h6>
                                    <h3>AED {{number_format($total_earnings,2)}}</h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <div class="icon-card height-100 text-center orange">
                                <div class="icon">
                                <i><img src="{{ asset('') }}admin-assets/assets/img/earning.png" width="18"></i>
                                </div>
                                <div class="content m-0 text-left">
                                    <h6 class="mb-0 text-left">Total Tips</h6>
                                    <h3>AED {{number_format($total_tips,2)}}</h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <div class="icon-card height-100 text-center orange">
                                <div class="icon">
                                    <i class='bx bx-dollar' ></i>
                                </div>
                                <div class="content m-0 text-left">
                                    <h6 class="mb-0 text-left">Total Restaurant Value </h6>
                                    <h3>AED {{number_format($total_vendor_commission,2)}}</h3>
                                </div>
                            </div>
                        </div> 
                       
                    </div>
                </div>
                <form action="" method="get">
                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label>Date From</label>
                            <input type="text" name="from" class="form-control flatpickr-input" autocomplete="off" value="{{ $from??'' }}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Date To</label>
                            <input type="text" name="to" class="form-control flatpickr-input" autocomplete="off" value="{{ $to??'' }}">
                        </div>
                        
                        <div class="col-md-3 form-group">
                            <label>Customer Name</label>
                            <input type="text" name="name" class="form-control" autocomplete="off" value="{{$name}}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Cutomer Phone</label>
                            <input type="text" name="phone" class="form-control" autocomplete="off" value="{{ $phone }}">
                        </div>
                        <div class="col-md-6 form-group mt-4">
                            <button type="submit" class="btn btn-warning mb-4 ml-2 btn-rounded">Search</button>
                            <a href="{{url('vendor/earning')}}" class="btn btn-primary mb-4 ml-2 btn-rounded">Clear</a>
                            <a href="javascript:void(0);" class="btn btn-warning mb-4 ml-2 btn-rounded d-none" name="submit" onclick="document.getElementById('earning_export').submit();" id="export_button" value="export">Export</a>
                                <!-- <button style="float: right;display: inline-block" type="button" class="btn btn-primary" data-toggle="modal" data-target="#withdraw">
                                    Withdraw Request
                                </button> -->
                        </div>
                    </div>
                </form>

                <div class="filter-buttons">
                    <a href="{{ route('vendor.earning.list', ['filter' => 'today']) }}" class="btn btn-primary">Today</a>
                    <a href="{{ route('vendor.earning.list', ['filter' => 'last7days']) }}" class="btn btn-primary">Last 7 Days</a>
                    <a href="{{ route('vendor.earning.list', ['filter' => 'last30days']) }}" class="btn btn-primary">Last 30 Days</a>
                    <a href="{{ route('vendor.earning.list', ['filter' => 'last6months']) }}" class="btn btn-primary">Last 6 Months</a>
                    <a href="{{ route('vendor.earning.list', ['filter' => 'lastyear']) }}" class="btn btn-primary">Last Year</a>
                </div>
                
                <div class="row mt-3 d-none">
                    <div class="col-sm-12 col-md-6">
                        <div class="dataTables_length" id="column-filter_length">
                        </div>
                    </div>


                </div>

                <div class="table-responsive">
                    <table class="table table-condensed table-striped">
                        <thead>
                        @if ($list->total() > 0)
                        <tr>
                            <th>#</th>
                            <th>Order Date</th>
                            <th>Order No</th>
                            <th>Invoice ID</th>
                            <th>Customer Name</th>
                            <th>Customer Phone</th>
                            <th>Earnings</th>
                            <th>Tip</th>
                            <th>Total Value</th>
                            <th>Type</th>
                            <th>Payment Mode</th>
                        </tr>
                        @endif
                            
                        </thead>
                        <tbody>
                        @if ($list->total() > 0)


                            <?php $i = $list->perPage() * ($list->currentPage() - 1); ?>
                            @foreach ($list as $item)
                                <?php   $i++; ?>
                                <tr>
                                    <td>{{ $i }}</td>
                                    <td> {{web_date_in_timezone($item->created_at,'d-M-Y h:i A')}}</td>
                                    <td> <?php echo config('global.order_prefix').date(date('Ymd', strtotime($item->created_at))).$item->id; ?></td>
                                        <td>{{ $item->invoice_id }}</td>
                                        <td>{{ $item->customer_name??'Not Available' }}</td>
                                        <td>{{ $item->customer_phone??'Not Available' }}</td>
                                        <td>{{ number_format(($item->vendor_commission-$item->tip_amount),2) }}</td>
                                        <td>{{ number_format($item->tip_amount, 2) }}</td>
                                        <td>{{ number_format($item->vendor_commission, 2) }}</td>
                                        <td>
                                            {{ $item->order_from ==1?'Table Order':($item->order_from==2?'Drive Through':'Walk-In') }}
                                        </td>
                                        <td>
                                            {{ getPaymentMode($item->payment_mode) }}
                                        </td>
                                    
                                </tr>
                            @endforeach
                        
                        @else
                            <tr><td colspan="12" align="center" class="pt-2 p-0">

                                    <div class="alert alert-warning">
                                        <p>No Orders found</p>
                                    </div>
                                </td>
                            </tr>
                        @endif
                        </tbody>
                    </table>
                </div>

                <div class="col-sm-12 col-md-12 pull-right">
                    <div class="dataTables_paginate paging_simple_numbers" id="example2_paginate">
                       
                        {!! $list->appends(request()->all())->links('admin.template.pagination') !!}
                        
                    </div>
                </div>

            </div>
        </div>
    </div>
    {{-- <div class="modal" tabindex="-1" role="dialog" id="withdraw">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Withdraw Request</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form action="{{url('vendor/submit-withdraw')}}" method="post">
                        @csrf
                        <input type="number" name="amount" class="form-control" min="100" max="{{$pending_amount}}">
                        <p>Total: {{$pending_amount}}</p>
                        <button type="submit" class="mt-2 btn btn-primary">Send</button>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="modal-dismiss" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div> --}}
    <div class="modal" tabindex="-1" role="dialog" id="withdraw">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Withdraw Request</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form action="{{url('vendor/submit-withdraw')}}" method="post" >
                        @csrf
    
                        <!-- Amount (Full Width) -->
                        <div class="form-group">
                            <label>Amount</label>
                            <input type="number" name="amount" class="form-control" min="100" max="{{ auth()->user()->pending_balance }}" required>
                            <p>Total Balance: <strong>{{ auth()->user()->pending_balance }}</strong></p>
                        </div>
    
                        <!-- Two Fields in One Row -->
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>Beneficiary Name</label>
                                <input type="text" name="beneficiary_name" class="form-control" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Account Holder Name</label>
                                <input type="text" name="account_holder_name" class="form-control" required>
                            </div>
                        </div>
    
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>Account No</label>
                                <input type="text" name="account_no" class="form-control" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Bank Name</label>
                                <input type="text" name="bank_name" class="form-control" required>
                            </div>
                        </div>
    
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>IFSC Code</label>
                                <input type="text" name="ifsc" class="form-control" required>
                            </div>
                        </div>
    
                        <!-- Terms and Conditions (Full Width) -->
                        <div class="form-group form-check">
                            <input type="checkbox" id="terms" class="form-check-input" required>
                            <label class="form-check-label" for="terms">I accept the <a href="#">Terms and Conditions</a></label>
                        </div>
    
                        <button type="submit" class="mt-2 btn btn-primary">Send</button>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="modal-dismiss" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('script')
   <!--  <script type="text/javascript">
        var form = document.getElementById("earning_export");

            document.getElementById("export_button").addEventListener("click", function () {
                    form.submit();
            });
    </script> -->
@endsection
