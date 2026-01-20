<div class="row slot-row">
    <div class="col-12 d-flex justify-content-between">
        <h5 class="d-inline-block">Slots</h5>
        <button type="button" class="btn btn-primary text-right add-slot-btn">+</button>
    </div>
    @forelse ($time_slots as $slot)
        <div class="slot-div" style="width: 100%; display: flex">
    <div class="col-md-6 form-group hotel__inputs">
        <label>Start Time<b class="text-danger">*</b></label>
        <select name="start_time[]" id="start_time" class="form-control" required>
            <option {{ $slot->start_time == '0' ? 'selected' : '' }} value="0">00:00</option>
            <option {{ $slot->start_time == '1' ? 'selected' : '' }} value="1">01:00</option>
            <option {{ $slot->start_time == '2' ? 'selected' : '' }} value="2">02:00</option>
            <option {{ $slot->start_time == '3' ? 'selected' : '' }} value="3">03:00</option>
            <option {{ $slot->start_time == '4' ? 'selected' : '' }} value="4">04:00</option>
            <option {{ $slot->start_time == '5' ? 'selected' : '' }} value="5">05:00</option>
            <option {{ $slot->start_time == '6' ? 'selected' : '' }} value="6">06:00</option>
            <option {{ $slot->start_time == '7' ? 'selected' : '' }} value="7">07:00</option>
            <option {{ $slot->start_time == '8' ? 'selected' : '' }} value="8">08:00</option>
            <option {{ $slot->start_time == '9' ? 'selected' : '' }} value="9">09:00</option>
            <option {{ $slot->start_time == '10' ? 'selected' : '' }} value="10">10:00</option>
            <option {{ $slot->start_time == '11' ? 'selected' : '' }} value="11">11:00</option>
            <option {{ $slot->start_time == '12' ? 'selected' : '' }} value="12">12:00</option>
            <option {{ $slot->start_time == '13' ? 'selected' : '' }} value="13">13:00</option>
            <option {{ $slot->start_time == '14' ? 'selected' : '' }} value="14">14:00</option>
            <option {{ $slot->start_time == '15' ? 'selected' : '' }} value="15">15:00</option>
            <option {{ $slot->start_time == '16' ? 'selected' : '' }} value="16">16:00</option>
            <option {{ $slot->start_time == '17' ? 'selected' : '' }} value="17">17:00</option>
            <option {{ $slot->start_time == '18' ? 'selected' : '' }} value="18">18:00</option>
            <option {{ $slot->start_time == '19' ? 'selected' : '' }} value="19">19:00</option>
            <option {{ $slot->start_time == '20' ? 'selected' : '' }} value="20">20:00</option>
            <option {{ $slot->start_time == '21' ? 'selected' : '' }} value="21">21:00</option>
            <option {{ $slot->start_time == '22' ? 'selected' : '' }} value="22">22:00</option>
            <option {{ $slot->start_time == '23' ? 'selected' : '' }} value="23">23:00</option>
        </select>
    </div>

    <div class="col-md-6 form-group hotel__inputs">
        <label>End Time<b class="text-danger">*</b></label>
        <select name="end_time[]" id="end_time" class="form-control">
            <option {{ $slot->end_time == '1' ? 'selected' : '' }} value="1">01:00</option>
            <option {{ $slot->end_time == '2' ? 'selected' : '' }} value="2">02:00</option>
            <option {{ $slot->end_time == '3' ? 'selected' : '' }} value="3">03:00</option>
            <option {{ $slot->end_time == '4' ? 'selected' : '' }} value="4">04:00</option>
            <option {{ $slot->end_time == '5' ? 'selected' : '' }} value="5">05:00</option>
            <option {{ $slot->end_time == '6' ? 'selected' : '' }} value="6">06:00</option>
            <option {{ $slot->end_time == '7' ? 'selected' : '' }} value="7">07:00</option>
            <option {{ $slot->end_time == '8' ? 'selected' : '' }} value="8">08:00</option>
            <option {{ $slot->end_time == '9' ? 'selected' : '' }} value="9">09:00</option>
            <option {{ $slot->end_time == '10' ? 'selected' : '' }} value="10">10:00</option>
            <option {{ $slot->end_time == '11' ? 'selected' : '' }} value="11">11:00</option>
            <option {{ $slot->end_time == '12' ? 'selected' : '' }} value="12">12:00</option>
            <option {{ $slot->end_time == '13' ? 'selected' : '' }} value="13">13:00</option>
            <option {{ $slot->end_time == '14' ? 'selected' : '' }} value="14">14:00</option>
            <option {{ $slot->end_time == '15' ? 'selected' : '' }} value="15">15:00</option>
            <option {{ $slot->end_time == '16' ? 'selected' : '' }} value="16">16:00</option>
            <option {{ $slot->end_time == '17' ? 'selected' : '' }} value="17">17:00</option>
            <option {{ $slot->end_time == '18' ? 'selected' : '' }} value="18">18:00</option>
            <option {{ $slot->end_time == '19' ? 'selected' : '' }} value="19">19:00</option>
            <option {{ $slot->end_time == '20' ? 'selected' : '' }} value="20">20:00</option>
            <option {{ $slot->end_time == '21' ? 'selected' : '' }} value="21">21:00</option>
            <option {{ $slot->end_time == '22' ? 'selected' : '' }} value="22">22:00</option>
            <option {{ $slot->end_time == '23' ? 'selected' : '' }} value="23">23:00</option>
            <option {{ $slot->end_time == '24' ? 'selected' : '' }} value="24">24:00</option>
        </select>
    </div>
        </div>
    @empty
        <div class="slot-div" style="width: 100%; display: flex">
    <div class="col-md-6 form-group hotel__inputs">
        <label>Start Time<b class="text-danger">*</b></label>
        <select name="start_time[]" id="start_time" class="form-control" required>
            <option value="0">00:00</option>
            <option value="1">01:00</option>
            <option value="2">02:00</option>
            <option value="3">03:00</option>
            <option value="4">04:00</option>
            <option value="5">05:00</option>
            <option value="6">06:00</option>
            <option value="7">07:00</option>
            <option value="8">08:00</option>
            <option value="9">09:00</option>
            <option value="10">10:00</option>
            <option value="11">11:00</option>
            <option value="12">12:00</option>
            <option value="13">13:00</option>
            <option value="14">14:00</option>
            <option value="15">15:00</option>
            <option value="16">16:00</option>
            <option value="17">17:00</option>
            <option value="18">18:00</option>
            <option value="19">19:00</option>
            <option value="20">20:00</option>
            <option value="21">21:00</option>
            <option value="22">22:00</option>
            <option value="23">23:00</option>
        </select>
    </div>

    <div class="col-md-6 form-group hotel__inputs">
        <label>End Time<b class="text-danger">*</b></label>
        <select name="end_time[]" id="end_time" class="form-control">
            <option value="1">01:00</option>
            <option value="2">02:00</option>
            <option value="3">03:00</option>
            <option value="4">04:00</option>
            <option value="5">05:00</option>
            <option value="6">06:00</option>
            <option value="7">07:00</option>
            <option value="8">08:00</option>
            <option value="9">09:00</option>
            <option value="10">10:00</option>
            <option value="11">11:00</option>
            <option value="12">12:00</option>
            <option value="13">13:00</option>
            <option value="14">14:00</option>
            <option value="15">15:00</option>
            <option value="16">16:00</option>
            <option value="17">17:00</option>
            <option value="18">18:00</option>
            <option value="19">19:00</option>
            <option value="20">20:00</option>
            <option value="21">21:00</option>
            <option value="22">22:00</option>
            <option value="23">23:00</option>
            <option value="24">24:00</option>
        </select>
    </div>
        </div>
    @endforelse
</div>
<div class="row">
    <div class="col-md-6 form-group hotel__inputs">
        <label for="">Area (sqft)</label>
        <input type="number" name="area" id="area" class="form-control" value="{{ $product->area ?? '' }}">
    </div>
</div>
