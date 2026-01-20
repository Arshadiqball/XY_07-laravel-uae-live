<form action="" method="get">
    <div class="row">
        <div class="col-md-3 form-group">
            <label>Name</label>
            <input type="search" name="name" class="form-control form-control-sm" placeholder=""
                aria-controls="column-filter" value="{{ request()->get('name') }}">
        </div>
        @if (isset($account_types))
        <div class="col-md-3 form-group">
            <label>Account Type</label>
            <select name="account_id" class="form-control form-control-sm" id="account_id">
                <option value="">All</option>
                @foreach ($account_types as $item)
                <option value="{{ $item->id }}" {{ request()->get('account_id') == $item->id ? 'selected' : '' }}>
                    {{ $item->name }}
                </option>
                @endforeach
            </select>
        </div>
        @endif
        @if (isset($activity_types) && Illuminate\Support\Facades\Route::currentRouteName() != 'admin.commercial_centers.index')
        <div class="col-md-3 form-group">
            <label>Activity Type</label>
            <select name="activity_id" class="form-control form-control-sm" id="activity_id">
                <option value="">All</option>
                @foreach ($activity_types as $item)
                <option value="{{ $item->id }}" {{ request()->get('activity_id') == $item->id ? 'selected' : '' }}>
                    {{ $item->name }}
                </option>
                @endforeach
            </select>
        </div>
        @endif
        @if (isset($vehicles))
        <div class="col-md-3 form-group">
            <label>Vehicles</label>
            <select name="vehicle_id" class="form-control form-control-sm">
                <option value="">All</option>
                @foreach ($vehicles as $item)
                <option value="{{ $item->id }}" {{ request()->get('vehicle_id') == $item->id ? 'selected' : '' }}>
                    {{ $item->deligate_name }}
                </option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="col-md-3 form-group">
            <label>Status</label>
            <select name="status" class="form-control form-control-sm">
                <option value="">All</option>
                <option value="1" {{ request()->get('status') === '1' ? 'selected' : '' }}>Active</option>
                <option value="0" {{ request()->get('status') === '0' ? 'selected' : '' }}>InActive</option>
            </select>
        </div>
        <div class="{{ $col ?? 'col-md-3' }} mt-4">
            @if(isset($_GET['name']) || isset($_GET['status']) || isset($_GET['activity_id']))
            <a type="button" href="{{ $url }}" class="btn btn-primary float-right ml-2">Clear</a>
            @else
            <button type="reset" class="btn btn-primary float-right ml-2">Clear</button>
            @endif
            <button type="submit" class="btn btn-primary float-right">Search</button>
        </div>
    </div>
</form>
