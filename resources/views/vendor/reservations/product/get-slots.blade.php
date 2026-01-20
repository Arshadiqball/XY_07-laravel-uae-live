<table class="table">
    <thead>
        <tr>
            {{-- <th>Start Time</th>
            <th>End Time</th> --}}
            <th>Slot</th>
            <th>Is Available</th>
        </tr>
    </thead>
    <tbody>
        <input type="hidden" name="ids" value="{{ json_encode($ids) }}">
        @foreach ($Slots as $slot)
        <tr>
            {{-- <td>{{ $slot['start_time'] }}</td>
            <td>{{ $slot['end_time'] }}</td> --}}
            <td>{{ $slot['slot_value'] }}</td>
            <td>
                <input type="checkbox" name="available[{{ $slot['id'] }}]" {{ $slot['is_available'] ? 'checked' : '' }}>
            </td>
        </tr>
        @endforeach
    </tbody>
</table>