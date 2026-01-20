@extends('admin.template.layout')

@section('header')
    <link rel="stylesheet" type="text/css" href="{{ asset('') }}admin-assets/plugins/table/datatable/datatables.css">
    <link rel="stylesheet" type="text/css"
        href="{{ asset('') }}admin-assets/plugins/table/datatable/custom_dt_customer.css">
@stop

@section('content')
    <div class="card mb-5">
        
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <h2>Export Data</h2>
                    <form method="post" action="{{route('admin.download_order')}}" id="export-form">
                        @csrf
                        <div class="form-group">
                            <label>Order Type</label>
                            <select name="type" class="form-control">
                                <option value="ecomerce">Ecomerce Order</option>
                                <option value="food">Food Order</option>
                                <option value="deligate">Deligate Order</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">Export</button>
                        </div>
                    </form>
                </div>
                <div class="col-md-6">
                    <h2>Upload Data</h2>
                    <form method="post" action="{{route('admin.upload_order')}}" id="export-form" enctype="multipart/form-data">
                        @csrf
                        <div class="form-group">
                            <label>Select File</label>
                            <input type="file" name="file" class="form-control">
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">Export</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@stop

@section('script')
    
@stop
