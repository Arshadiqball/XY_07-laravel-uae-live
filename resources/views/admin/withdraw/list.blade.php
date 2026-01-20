@extends('admin.template.layout')
@section('content')
    <div class="card">
        <div class="card-body">
            <div class="dataTables_wrapper container-fluid dt-bootstrap4">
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
                            <label>Status</label>
                            <select name="status" class="form-control">
                                <option value="">Select Option</option>
                                <option value="0">Requested</option>
                                <option value="1">Paid</option>
                                <option value="2">Rejected</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Vendor Name</label>
                            <input type="text" name="vendor_name" value="{{request()->get('vendor_name')}}" class="form-control">
                        </div>
                        {{-- <div class="col-md-3 form-group">
                            <label>Account Type</label>
                            <select name="account_name" class="form-control" id="account_id">
                                <option value="">Select Option</option>
                                @foreach($account_types as $i)
                                    <option value="{{$i->id}}">{{$i->account_name}}</option>
                                @endforeach
                            </select>
                        </div> --}}
						{{-- <div class="col-md-3 form-group">
                            <label>Activity Type</label>
                            <select name="activity_name" class="form-control" id="activity_id">
                                <option value="">Select Option</option>
                            </select>
                        </div> --}}
                        <div class="col-md-5 form-group mt-4">
                            <button type="submit" class="btn btn-warning mb-4 ml-2 btn-rounded">Search</button>
                            <a href="{{url('admin/withdraw-list')}}" class="btn btn-primary mb-4 ml-2 btn-rounded">Clear</a>
                        </div>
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
                            <th>Vendor Name</th>
                            <th>Beneficiary</th>
                            <th>Account Holder</th>
                            <th>Account No</th>
                            <th>IFSC</th>
                            <th>Status</th>
                            <th>Requested Date</th>
                            <th>Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @if ($list->total() > 0)


                            <?php $i = $list->perPage() * ($list->currentPage() - 1); ?>
                            @foreach ($list as $item)
                                <?php   $i++; ?>
                                <tr>
                                    <td>{{ $i }}</td>
									
									<td>{{number_format($item->amount)}}</td>
                                    <td>{{$item->user->name}}</td>
                                    <td>{{$item->fullname ?? '-'}}</td>
                                    <td>{{$item->account_holder_name ?? '-'}}</td>
                                    <td>{{$item->account_no ?? '-'}}</td>
                                    <td>{{$item->ifsc ?? '-'}}</td>
                                    <td>
                                        {{$item->status}}
                                    </td>
                                    <td>{{web_date_in_timezone($item->created_at,'d-M-Y h:i A')}}</td>
                                    <td>
                                        @if($item->status == "PENDING")
                                        <select class="form-control myselect" name="status" data-id="{{$item->id}}">
                                            <option value="0" disabled selected>Select..</option>
                                            <option value="1">Make Payment</option>
                                            <option value="2">Deny Payment</option>
                                        </select>
                                    @else
                                        {{ $item->status == 'ACCEPTED' ? 'PAID' : 'DENIED' }}
                                    @endif

                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr><td colspan="12" align="center" class="pt-2 p-0">

                                    <div class="alert alert-warning">
                                        <p>No withdraw request found</p>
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
    <div class="modal fade" id="selectModal" role="dialog" data-bs-backdrop="static" tabindex="-1" data-bs-keyboard="false" aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-md">
            <div class="modal-content card">
                <div class="modal-body card-body">
                </div>
            </div>
        </div>
@endsection
@section('script')
    {{-- <script>
        $(document).ready(function(){
            $('.myselect').change(function() {
                var id = $(this).data('id');
                var opval = $(this).val();
                if(opval==2){
                    var html = '';
                    html+= '<form method="post" action="{{url("admin/withdraw-request-update")}}">\n' +
                        '                                    @csrf<div class="d-flex select-date">\n' +
                        '                                        <div class="d-flex flex-grow-1">\n' +
                        '                                            <div class="mb-3 w-100">\n' +
                        '<input type="hidden" name="withdraw_request_id" value="'+id+'">\n' +
                        '<label>Reason</label>\n' +
                        '<input type="text" name="reason" required class="form-control">\n' +
                    '                                    </div>\n' +
                    '                                    </div>\n' +
                    '                                    </div>\n' +
                        '                                    <div class="mb-3 d-flex justify-content-end ">\n' +
                        '                                        <button type="submit" class="btn btn-modal">Save</button>\n' +
                        '                                    </div>\n' +
                        '                                </form>';
                    $('.modal-body.card-body').html(html);
                    $('#selectModal').modal("show");
                }
                else{
                    let url = "{{url('admin/approve-withdraw-request')}}/"+id;
                    document.location.href=url;

                }
            });
        });
        $('#selectModal').on('hide.bs.modal', function (e) {$('.myselect').val('');
            $('.myselect').prop('selectedIndex',0);
        });
    </script> --}}
    <script>
        $(document).ready(function(){
            $('.myselect').change(function() {
                var id = $(this).data('id');
                var opval = $(this).val();
    
                // Show confirmation box
                var confirmAction = confirm("Are you sure you want to proceed?");
                if (!confirmAction) {
                    $(this).val(''); // Reset the select box if canceled
                    return;
                }
    
                if(opval == 2){
                    var html = '';
                    html+= '<form method="post" action="{{url("admin/withdraw-request-update")}}">\n' +
                        '    @csrf<div class="d-flex select-date">\n' +
                        '        <div class="d-flex flex-grow-1">\n' +
                        '            <div class="mb-3 w-100">\n' +
                        '                <input type="hidden" name="withdraw_request_id" value="'+id+'">\n' +
                        '                <label>Reason</label>\n' +
                        '                <input type="text" name="reason" required class="form-control">\n' +
                        '            </div>\n' +
                        '        </div>\n' +
                        '    </div>\n' +
                        '    <div class="mb-3 d-flex justify-content-end ">\n' +
                        '        <button type="submit" class="btn btn-modal">Save</button>\n' +
                        '    </div>\n' +
                        '</form>';
                    
                    $('.modal-body.card-body').html(html);
                    $('#selectModal').modal("show");
                } else {
                    let url = "{{url('admin/approve-withdraw-request')}}/"+id;
                    document.location.href = url;
                }
            });
        });
    
        $('#selectModal').on('hide.bs.modal', function () {
            $('.myselect').val('');
            $('.myselect').prop('selectedIndex', 0);
        });
    </script>
    
	<script>
        $('#account_id').on('change', function () {
            var activity_id = $(this).val();
            $.ajax({
                url:"{{ url('admin/get-account-activities') }}",
                type:'POST',
                data:{'_token':"{{ csrf_token() }}",account_id:activity_id},
                success:function(res){
                    $('#activity_id').html(res.html)
                }

            })

        });
	</script>
@endsection
