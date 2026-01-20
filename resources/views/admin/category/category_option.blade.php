@foreach($categories as $key => $val)

    @if($val->sub->count() > 0)
        <optgroup label="<?php echo $val->name; ?>">
                @foreach($val->sub as $sub)
                        <option data-style="background-color: #ff0000;" value="<?php echo $sub->id; ?>">
                                <?php echo str_repeat('&nbsp;', 4) . $sub->name; ?>
                        </option>
                @endforeach
        </optgroup>
    @else
    <option value="<?php echo $val->id; ?>"><?php echo $val->name; ?></option>
    @endif
@endforeach
