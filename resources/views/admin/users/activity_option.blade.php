@foreach ($activity_types as $item)
            <option value="{{ $item->id }}" {{ request()->get('activity_id') == $item->id ? 'selected' : '' }}>
                {{ $item->name }}
            </option>
@endforeach
