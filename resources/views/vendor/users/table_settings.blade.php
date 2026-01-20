@extends("vendor.template.layout")
@section('header')
<link rel="stylesheet" href="//cdnjs.cloudflare.com/ajax/libs/timepicker/1.3.5/jquery.timepicker.min.css">
@stop
@section("content")
<div class="card mb-5">
    <div class="card-body">
        <form method="post" id="admin-form" action="{{url('vendor/update_table_settings')}}" enctype="multipart/form-data">
            @csrf()
            <div class="row">
                <div class="form-group col-md-6">
                    <label>Table Booking Available</label>
                    <div class="input-group mb-3">
                        <select name="table_booking_available" class="form-control">
                            <option @if(Auth::user()->is_table_booking_available==0) selected @endif value="0">No</option>
                            <option @if(Auth::user()->is_table_booking_available==1) selected @endif value="1">Yes</option>
                            
                        </select>
                    </div>
                </div>
                <div class="form-group col-md-6">
                    <label>No of Tables</label>
                    <div class="input-group mb-3">
                        <input type="text" name="no_of_seats" class="form-control jqv-input numberonly" value="{{Auth::user()->no_of_seats}}" data-jqv-required="true" required>
                    </div>
                </div>
                <div class="form-group col-md-6">
                    <label>Slot Duration (in minute)</label>
                    <div class="input-group mb-3">
                        <input type="text" name="slot_gap" class="form-control jqv-input numberonly" value="{{Auth::user()->slot_gap}}" data-jqv-required="true" required>
                    </div>
                </div>
                <div class="form-group col-md-6">
                    <label>Slot Gap (in minute)</label>
                    <div class="input-group mb-3">
                        <input type="text" name="slot_difference" class="form-control jqv-input numberonly" value="{{Auth::user()->slot_difference}}" data-jqv-required="true" required>
                    </div>
                </div>
                <div class="form-group col-md-12">
                    <table class="table table-stripped table-condensed" autocomplete="off">
                        <tr>
                            <th>Is Avaiable</th>
                            <th>Day</th>
                            <th>Opening From</th>
                            <th>To</th>
                        </tr>
                        @if($settings->count() > 0)
                            @foreach($settings as $key)
                            <tr>
                                <td><input class="avl-check" @if($key->is_available == 1) checked @endif type="checkbox" name="{{$key->day}}[available]" value="1"></td>
                                <td>{{$key->day}}</td>
                                <td>
                                    <input type="text" class="time" name="{{$key->day}}[opening_from]" autocomplete="off" value="{{$key->time_from}}">
                                </td>
                                <td>
                                    <input type="text" class="time2" name="{{$key->day}}[opening_to]" autocomplete="off" value="{{$key->time_to}}">
                                </td>
                            </tr>
                            @endforeach
                        @else
                        <tr>
                            <td><input class="avl-check" type="checkbox" name="sun[available]" value="1"></td>
                            <td>Sun</td>
                            <td>
                                <input type="text" class="time" name="sun[opening_from]" autocomplete="off">
                            </td>
                            <td>
                                <input type="text" class="time2" name="sun[opening_to]" autocomplete="off">
                            </td>
                        </tr>
                        <tr>
                            <td><input class="avl-check" type="checkbox" name="mon[available]" value="1"></td>
                            <td>Mon</td>
                            <td>
                                <input type="text" class="time" name="mon[opening_from]" autocomplete="off">
                            </td>
                            <td>
                                <input type="text" class="time2" name="mon[opening_to]" autocomplete="off">
                            </td>
                        </tr>
                        <tr>
                            <td><input class="avl-check" type="checkbox" name="tue[available]"  value="1"></td>
                            <td>Tue</td>
                            <td>
                                <input type="text" class="time" name="tue[opening_from]" autocomplete="off">
                            </td>
                            <td>
                                <input type="text" class="time2" name="tue[opening_to]" autocomplete="off">
                            </td>
                        </tr>
                        <tr>
                            <td><input class="avl-check" type="checkbox" name="wed[available]"  value="1"></td>
                            <td>Wed</td>
                            <td>
                                <input type="text" class="time" name="wed[opening_from]" autocomplete="off">
                            </td>
                            <td>
                                <input type="text" class="time2" name="wed[opening_to]" autocomplete="off">
                            </td>
                        </tr>
                        <tr>
                            <td><input class="avl-check" type="checkbox" name="thu[available]"  value="1"></td>
                            <td>Thu</td>
                            <td>
                                <input type="text" class="time" name="thu[opening_from]" autocomplete="off">
                            </td>
                            <td>
                                <input type="text" class="time2" name="thu[opening_to]" autocomplete="off">
                            </td>
                        </tr>
                        <tr>
                            <td><input class="avl-check" type="checkbox" name="fri[available]"  value="1"></td>
                            <td>Fri</td>
                            <td>
                                <input type="text" class="time" name="fri[opening_from]" autocomplete="off">
                            </td>
                            <td>
                                <input type="text" class="time2" name="fri[opening_to]" autocomplete="off">
                            </td>
                        </tr>
                        <tr>
                            <td><input class="avl-check" type="checkbox" name="sat[available]"  value="1"></td>
                            <td>Sat</td>
                            <td>
                                <input type="text" class="time" name="sat[opening_from]" autocomplete="off">
                            </td>
                            <td>
                                <input type="text" class="time2" name="sat[opening_to]" autocomplete="off">
                            </td>
                        </tr>
                        @endif
                    </table>
                </div>

                <div class="col-md-12 mt-2">
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">Save</button>
                    </div>
                </div>
            </div>
        </form>
        <div class="col-xs-12 col-sm-6">

        </div>
    </div>
</div>
@stop

@section("script")
<script src="//cdnjs.cloudflare.com/ajax/libs/timepicker/1.3.5/jquery.timepicker.min.js"></script>
<script>
    jQuery.noConflict();
    (function($) {
        $('.avl-check').each(function () {
            if(this.checked){
                $(this).parent().parent().find(".time").prop('disabled',false);
                $(this).parent().parent().find(".time2").prop('disabled',false);
            }else{
                $(this).parent().parent().find(".time").prop('disabled',true);
                $(this).parent().parent().find(".time2").prop('disabled',true);
            }
        });
        $('.avl-check').click(function(){
            if(this.checked){
                $(this).parent().parent().find(".time").prop('disabled',false);
                $(this).parent().parent().find(".time2").prop('disabled',false);
            }else{
                $(this).parent().parent().find(".time").prop('disabled',true);
                $(this).parent().parent().find(".time2").prop('disabled',true);
            }
        })
        $(".time2").change(function(){
            alert();
            let t2 = $(this).val();
            let t1 = $(this).parent().parent().find(".time").val();
            if(t1 >= t2){
                App.alert("Time to should be greater than Opening Time");
                $(this).val("23:00");
            }

        });
        function checkTiming(){

            let t2 = $(this).val();
            let t1 = $(this).parent().parent().find(".time").val();
            if(parseFloat(t1) >= parseFloat(t2)){
                App.alert("Time to should be greater than Opening Time");
                $(this).val("23:00");
            }
        }
        $(".numberonly").keypress(function (e) {
            //if the letter is not digit then display error and don't type anything
            if (e.which != 8 && e.which != 0 && (e.which < 48 || e.which > 57)) {

                return false;
            }
        });

        $('.time').timepicker({
            timeFormat: 'H:mm ',
            interval: 30,

            dynamic: false,
            dropdown: true,
            scrollbar: true
        });
        $('.time2').timepicker({
            timeFormat: 'H:mm ',
            interval: 30,

            dynamic: false,
            dropdown: true,
            scrollbar: true,
            change: checkTiming
        });
        App.initFormView();
        $('body').off('submit', '#admin-form');
        $('body').on('submit', '#admin-form', function(e) {
            e.preventDefault();
            var $form = $(this);
            var formData = new FormData(this);
            $(".invalid-feedback").remove();

            App.loading(true);
            $form.find('button[type="submit"]')
                .text('Saving')
                .attr('disabled', true);

            $.ajax({
                type: "POST",
                enctype: 'multipart/form-data',
                url: $form.attr('action'),
                data: formData,
                processData: false,
                contentType: false,
                cache: false,
                dataType: 'json',
                timeout: 600000,
                success: function(res) {
                    App.loading(false);

                    if (res['status'] == 0) {
                        if (typeof res['errors'] !== 'undefined' &&  res['errors'].length) {
                            var error_def = $.Deferred();
                            var error_index = 0;
                            jQuery.each(res['errors'], function(e_field, e_message) {
                                if (e_message != '') {
                                    $('[name="' + e_field + '"]').eq(0).addClass('is-invalid');
                                    $('<div class="invalid-feedback">' + e_message + '</div>')
                                        .insertAfter($('[name="' + e_field + '"]').eq(0));
                                    if (error_index == 0) {
                                        error_def.resolve();
                                    }
                                    error_index++;
                                }
                            });
                            error_def.done(function() {
                                var error = $form.find('.is-invalid').eq(0);
                                $('html, body').animate({
                                    scrollTop: (error.offset().top - 100),
                                }, 500);
                            });
                        } else {
                            var m = res['message'];
                            App.alert(m, 'Oops!');
                        }
                    } else {
                        App.alert(res['message']);

                    }

                    $form.find('button[type="submit"]')
                        .text('Save')
                        .attr('disabled', false);
                },
                error: function(e) {
                    App.loading(false);
                    $form.find('button[type="submit"]')
                        .text('Save')
                        .attr('disabled', false);
                    App.alert(e.responseText, 'Oops!');
                }
            });
        });
    })(jQuery);

</script>
@stop