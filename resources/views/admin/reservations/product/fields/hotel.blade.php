<div class="row">
    <div class="col-md-6 form-group hotel__inputs">
        <label>Room Count<b class="text-danger">*</b></label>
        <input type="number" name="room_count" class="form-control jqv-input" required
            data-parsley-required-message="Enter Available Room Count" value="{{ $room_count }}">
    </div>

    <div class="col-md-6 form-group hotel__inputs">
        <label>Max Adults<b class="text-danger">*</b></label>
        <input type="number" name="max_adults" class="form-control jqv-input" required
            data-parsley-required-message="Enter Maximum adults" value="{{ $max_adults }}">
    </div>

    <div class="col-md-6 form-group hotel__inputs">
        <label>Children <small>(Above 2)</small><b class="text-danger">*</b></label>
        <input type="number" name="max_children_above_two" class="form-control jqv-input" required
            data-parsley-required-message="Enter maximum children above age of 2 years" value="{{ $max_children_above_two }}">
    </div>

    <div class="col-md-6 form-group hotel__inputs">
        <label>Children <small>(Below 2)</small><b class="text-danger">*</b></label>
        <input type="number" name="max_children_below_two" class="form-control jqv-input" required
            data-parsley-required-message="Enter maximum children below age of 2 years" value="{{ $max_children_below_two }}">
    </div>
</div>