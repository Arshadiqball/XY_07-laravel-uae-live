<option value=""> Select Brand </option>
@foreach ($brands as $cnt)
<?php if (!empty($product->brand)) { ?>
        <option  {{$product->brand == $cnt->id ? 'selected' : '' }}  value="{{ $cnt->id }}">
                {{ $cnt->name }}
        </option>
<?php }
else if (!empty($activity_type_id)) { ?>
        <option  {{ $cnt->industry_type == $activity_type_id ? 'selected' : '' }}  value="{{ $cnt->id }}">
                {{ $cnt->name }}
        </option>
<?php }
else { ?>
        <option value="{{ $cnt->id }}">
                {{ $cnt->name }}
        </option>
<?php } ?>

@endforeach;