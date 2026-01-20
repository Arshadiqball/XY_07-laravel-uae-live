@extends('vendor.template.layout')
@section('content')
    <div class="card">
        <div class="card-body">
            <div class="dataTables_wrapper container-fluid dt-bootstrap4">
                <form action="" method="get">
                    <div class="row">
                        <!-- Filters Section -->
                        <div class="col-md-12">
                            <div class="row align-items-end">
                                <!-- Date From -->
                                <div class="col-md-3 form-group">
                                    <label>Date From</label>
                                    <input type="text" name="from" class="form-control flatpickr-input" autocomplete="off" value="{{ $from??'' }}">
                                </div>
                            
                                <!-- Date To -->
                                <div class="col-md-3 form-group">
                                    <label>Date To</label>
                                    <input type="text" name="to" class="form-control flatpickr-input" autocomplete="off" value="{{ $to??'' }}">
                                </div>
                            
                                <!-- Status -->
                                <div class="col-md-3 form-group">
                                    <label>Status</label>
                                    <select name="status" class="form-control">
                                        <option value="">Select Option</option>
                                        <option value="0">Pending</option>
                                        <option value="1">Accepted</option>
                                        <option value="2">Rejected</option>
                                    </select>
                                </div>
                            
                                <!-- Buttons Section -->
                                <div class="col-md-3 form-group d-flex">
                                    <button type="submit" class="btn btn-warning btn-rounded">Search</button>
                                    <a href="{{url('vendor/withdraw-list')}}" class="btn btn-primary btn-rounded">Clear</a>
                                 
                                </div>
                            </div>

                            
                        </div>
                        {{-- <div class="col-md-12 form-group d-flex">
                           
                            <button type="button" class="btn btn-primary btn-rounded" data-toggle="modal" data-target="#withdraw">
                                Withdraw Request
                            </button>
                        </div> --}}
                    
                   
                    </div>
                    
   

                </form>
                <div class="row mt-3 d-none">
                    <div class="col-sm-12 col-md-6">
                        <div class="dataTables_length" id="column-filter_length">
                        </div>
                    </div>


                </div>

                <div class="table-responsive">
                    <table class="table table-condensed table-striped">
                        <thead>
                        <tr>
                            <th>#</th>
                            <th>Amount</th>
                            {{-- <th>Beneficiary</th>
                            <th>Account Holder</th>
                            <th>Account No</th>
                            <th>IFSC</th> --}}
                            <th>Status</th>
                            <th>Requested Date</th>
                            {{-- <th>Reject Reason</th> --}}
                        </tr>
                        </thead>
                        <tbody>
                        @if ($list->total() > 0)


                            <?php $i = $list->perPage() * ($list->currentPage() - 1); ?>
                            @foreach ($list as $item)
                                <?php   $i++; ?>
                                <tr>
                                    <td>{{ $i }}</td>
                                    <td>{{number_format($item->amount)}} AED</td>
                                    {{-- <td>{{$item->fullname ?? '-'}}</td>
                                    <td>{{$item->account_holder_name ?? '-'}}</td>
                                    <td>{{$item->account_no ?? '-'}}</td>
                                    <td>{{$item->ifsc ?? '-'}}</td> --}}

                                    <td>{{$item->status}}</td>
                                    <td>{{ \Carbon\Carbon::parse($item->created_at)->timezone('Asia/Riyadh')->format('d-M-Y h:i A') }}</td>
                                    {{-- <td>{{$item->reason}}</td> --}}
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
            </div>
        </div>
    </div>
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
                    <form action="{{url('vendor/submit-withdraw')}}" method="post">
                        @csrf
                        <input type="number" name="amount" class="form-control">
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
