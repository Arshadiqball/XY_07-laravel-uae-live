@if($stores != null)
    <div class="col-md-3 form-group">
    <label>Store/Seller</label>
    <select name="selected_store" class="form-control jqv-input product_cat select2 store_id" data-jqv-required="true"
            name="category" data-role="select2" data-placeholder="Select Seller"
            data-allow-clear="true">
            <option value=""> Select Store </option>
        @foreach($stores as $item)
            <option {{ Request::get('selected_store') == $item->id ? 'selected' : ''}} value="{{$item->id}}">
                {{$item->name ?? $item->store_name}}
            </option>
        @endforeach
    </select>
    </div>
@endif
