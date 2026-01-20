<form action="" method="get">
    <div class="row">
        <div class="col-md-2 form-group">
            <label>Hotel</label>
            <select class="form-control jqv-input product_cat" data-jqv-required="true" name="hotel_id"
                data-role="select2" data-placeholder="Select Filter" data-allow-clear="true" >
                <option value="">Select an option</option>
                @foreach($hotels as $hotel)
                <option {{ isset($_GET['hotel_id']) && $_GET['hotel_id'] == $hotel->id ? 'selected' : '' }} value="{{$hotel->id}}">{{$hotel->hotel_name}}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 form-group">
            <label>Name</label>
            <input type="search" name="search_key" class="form-control form-control-sm" placeholder=""
                aria-controls="column-filter" value="{{ $search_key }}">
        </div>
        <div class="col-md-2 form-group">
            <label>Price From</label>
            <input type="text" name="price_from" class="form-control" value="{{ Request::get('price_from') }}">
        </div>
        <div class="col-md-2 form-group">
            <label>Price To</label>
            <input type="text" name="price_to" class="form-control" value="{{ Request::get('price_to') }}">
        </div>
        <div class="col-md-2 form-group">
            <label>Sort Rooms</label>
            <?php
            $filters = [
                        '1'=>'Room Title A-Z',
                        '2'=>'Room Title Z-A',
                        '3'=>'Created (Oldest First)',
                        '4'=> 'Created (Newest First)',
                        '5'=>'Updated (Oldest First)',
                        '6'=> 'Updated (Newest First)'
                         ]; 
             ?>
            <select class="form-control jqv-input product_cat" data-jqv-required="true" name="sort_type"
                data-role="select2" data-placeholder="Select Filter" data-allow-clear="true">
                <option value="">Select an option</option>
                @foreach($filters as $key=>$val)
                @if(isset($_GET['sort_type']) && $_GET['sort_type'] == $key)
                <?php  $selected = "selected"; ?>
                @else
                <?php $selected  = "";  ?>
                @endif
                <option value="{{$key}}" {{$selected }}>{{$val}}</option>
                @endforeach

            </select>
        </div>
        <div class="col-md-12">
            <button type="submit" class="btn btn-primary ">Filter</button>
            @if( isset($_GET['search_key']) || $hotel_id)
            <a type="button" href="{{url('admin/room')}}" class="btn btn-primary  ">Reset</a>
            @else
            <button type="reset" class="btn btn-primary  ">Reset</button>
            @endif
        </div>
    </div>
</form>