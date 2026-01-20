<?php

namespace App\Http\Controllers\vendor;

use App\Models\SettingsModel;
use Carbon\Carbon;
use App\Models\Facility;
use Carbon\CarbonPeriod;
use App\Models\AccountType;
use App\Models\VendorModel;
use App\Models\ActivityType;
use Illuminate\Http\Request;
use App\Models\ReservationProduct;
use App\Http\Controllers\Controller;
use App\Models\ReservationProductContent;
use Illuminate\Support\Facades\Validator;
use App\Models\ReservationProductTimeSlot;
use App\Models\ReservationProductHotelDetail;

class ReservationsProductController extends Controller
{
    public function list()
    {
        $vendor_id = auth()->id();
        $isPlayground = false;
        $page_heading = get_products_title();
        $params = [];
        $params['search_key'] = $_GET['search_key'] ?? '';
        $from = isset($_GET['from']) ? $_GET['from'] : '';
        $to = isset($_GET['to']) ? $_GET['to'] : '';
        $params['from'] = $from;
        $params['to'] = $to;
        $params['vendor'] = $vendor_id;

        $search_key = $params['search_key'];

        if (!empty($vendor_id)) {
            $vendor = VendorModel::select('id', 'activity_type_id')
                ->where('activity_type_id', ActivityType::PLAYGROUND)
                ->where('id', $vendor_id)
                ->first();

            if (!is_null($vendor)) {
                $isPlayground = true;
            }
        }

        $sortby = "id";
        $sort_order = "desc";
        if (isset($_GET['sort_type']) && $_GET['sort_type'] != "") {
            if ($_GET['sort_type'] == 1) {
                $sortby = "name";
                $sort_order = "asc";
            } else if ($_GET['sort_type'] == 2) {
                $sortby = "name";
                $sort_order = "desc";
            } else if ($_GET['sort_type'] == 3) {
                $sortby = "id";
                $sort_order = "asc";
            } else if ($_GET['sort_type'] == 4) {
                $sortby = "id";
                $sort_order = "desc";
            } else if ($_GET['sort_type'] == 5) {
                $sortby = "updated_at";
                $sort_order = "asc";
            } else if ($_GET['sort_type'] == 6) {
                $sortby = "updated_at";
                $sort_order = "desc";
            }
        }

        $products = ReservationProduct::where('account_type_id', AccountType::RESERVATIONS)
            ->where(function ($query) use ($params) {
                if (!empty($params)) {
                    if (isset($params['search_key']) && $params['search_key'] != '') {
                        $query->whereRaw("(reservation_products.name ilike '%" . $params['search_key'] . "%')");
                    }
                    if (isset($params['vendor']) && $params['vendor'] != '') {

                        $query->where('reservation_products.vendor_id', $params['vendor']);
                    }
                    if (isset($params['from']) && $params['from'] != '') {
                        $from = gmdate(date('Y-m-d 00:00:00', strtotime($params['from'])));
                        $query->where('reservation_products.created_at', '>=', $from);
                    }
                    if (isset($params['to']) && $params['to'] != '') {
                        $to = gmdate(date('Y-m-d 23:59:59', strtotime($params['to'])));
                        $query->where('reservation_products.created_at', '<=', $to);
                    }
                }
            })
            ->orderBy($sortby, $sort_order)
            ->paginate(10);

        $extends = 'vendor.template.layout';
        $vendor_permission = true;

        return view('vendor.reservations.product.list', compact('vendor_permission', 'extends', 'products', 'vendor_id', 'from', 'to', 'search_key', 'page_heading', 'isPlayground'));
    }

    public function create()
    {
        $vendor_id = auth()->id();
        $page_heading = get_products_title();
        $mode = 'Create';
        $account_id = AccountType::RESERVATIONS;
        $hotel_activity_id = ActivityType::HOTEL;
        $account_types = AccountType::where('deleted', 0)->get();
        $activity_types = ActivityType::where('account_id', AccountType::RESERVATIONS)->where('deleted', 0)->get();
        $facilities = Facility::all();
        $vendors = VendorModel::select('users.id', 'name')->where('user_type_id', AccountType::RESERVATIONS)->get();

        $extends = 'vendor.template.layout';
        $vendor_permission = true;
        $vendor_activity_type = auth()->user()->activity_type_id;

        return view('vendor.reservations.product.create', compact('vendor_activity_type', 'hotel_activity_id', 'account_id', 'activity_types', 'account_types', 'facilities', 'vendors', 'vendor_id', 'page_heading', 'mode', 'extends', 'vendor_permission'));
    }

    public function store(Request $request)
    {
        $vendor_id = auth()->id();
        $activity_id = auth()->user()->activity_type_id;

        $status  = "0";
        $message = "";
        $o_data  = [];
        $errors  = [];
        $redirectUrl = '';
        //$id      = $request->id;

        $rules   = [
            'name'          => 'required',
            'price_type'    => 'required',
            'price'         => 'required',
            'service_charges'         => 'required',
            //'tax_charges'         => 'required',
            'account_type'    => 'required',
            //'activity_type'    => 'required',
            'facilities'    => 'nullable',
            'status'    => 'required',
            //'txt_location'    => 'required',
            'primary_image'    => 'required',
            'cover_image'    => 'required',
            'description'    => 'required',
        ];

        if ($request->activity_type == ActivityType::HOTEL) {
            $rules['room_count'] = 'required|min:1';
            $rules['max_adults'] = 'required|min:1';
            $rules['max_children_above_two'] = 'nullable|min:0';
            $rules['max_children_below_two'] = 'nullable|min:0';
        }

        if ($request->activity_type == ActivityType::PLAYGROUND) {
            $rules['start_time'] = 'required|array';
            $rules['end_time'] = 'required|array';
            $rules['area'] = 'required|integer';
        }


        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $tax_perc = SettingsModel::select('tax_percentage')->first();
            $tax_charges = 15; //$request->service_charges;
            $tax = ($tax_charges/100) * $tax_perc->tax_percentage;
            $product = new ReservationProduct();
            $product->name = $request->name;
            $product->price_type = $request->price_type;
            $product->price = $request->price;
            $product->service_charges = 15; //$request->service_charges;
            $product->tax_charges = $tax;
            $product->account_type_id = $request->account_type;
            $product->activity_type_id = $activity_id;
            $product->vendor_id = $vendor_id;
            $product->address = $request->txt_location;
            $product->status = 0;
            $product->facilities = json_encode($request->facilities ?? []);
            $product->description = $request->description;
            $product->area = $request->area ?? null;
            $product->created_at = gmdate('Y-m-d H:i:s');

            if (!empty($request->location)) {
                $location = explode(',', $request->location);
                $product->latitude = $location[0] ?? null;
                $product->longitude = $location[1] ?? null;
            }

            $product->save();

            if (!empty($product)) {

                if ($product->activity_type_id == ActivityType::HOTEL) {
                    $detail = new ReservationProductHotelDetail();
                    $detail->reservation_product_id = $product->id;
                    $detail->count = $request->room_count;
                    $detail->adults = $request->max_adults;
                    $detail->children_above_two = $request->max_children_above_two;
                    $detail->children_below_two = $request->max_children_below_two;
                    $detail->vendor_id = $product->vendor_id;
                    $detail->save();
                }

                if ($product->activity_type_id == ActivityType::PLAYGROUND && $request->filled('start_time') && is_array($request->start_time)) {
                    foreach ($request->start_time as $key => $value) {
                        $detail = new ReservationProductTimeSlot();
                        $detail->reservation_product_id = $product->id;
                        $detail->start_time = $request->start_time[$key];
                        $detail->end_time = $request->end_time[$key];
                        $detail->type = ReservationProductTimeSlot::TYPE_AVAILABLE;
                        $detail->vendor_id = $product->vendor_id;
                        $detail->save();
                    }
                }

                //uploading primary image
                if ($request->file("primary_image")) {
                    $response = image_upload($request, 'reservation_products', 'primary_image');
                    if ($response['status']) {
                        $product->primary_image = $response['link'];
                        $product->status = $request->status;
                    }
                }

                //uploading cover image
                if ($request->file("cover_image")) {
                    $response = image_upload($request, 'reservation_products', 'cover_image');
                    if ($response['status']) {
                        $product->cover_image = $response['link'];
                    }
                }

                $product->save();

                //uploading other images or videos
                if ($request->has('images')) {
                    $contents = $request->images;

                    foreach ($contents as $content) {
                        $other_content = new ReservationProductContent();

                        if (substr($content->getMimeType(), 0, 5) == 'image') {
                            $other_content->content_type = 'image';
                        } else {
                            $other_content->content_type = 'video';
                        }

                        $dir = config('global.upload_path') . "/" . config('global.reservation_product_upload_dir');
                        $file_name = time() . $content->getClientOriginalName();
                        $content->storeAs(config('global.reservation_product_upload_dir'), $file_name, config('global.upload_bucket'));
                        $other_content->content = $file_name;
                        $other_content->reservation_product_id = $product->id;
                        $other_content->save();
                    }
                }

                if ($product) {
                    $status = "1";
                    $message = get_products_title()." Added Successfully!";
                    if($product->activity_type_id == ActivityType::HOTEL){
                        $message = "Suite Added Successfully!";
                    }
                    
                    $redirectUrl = route('vendor.reservation.products', ['vendor_id' => $vendor_id]);
                } else {
                    $message = "Something went wrong please try again";
                }
            }
        }

        echo json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'redirectUrl' => $redirectUrl]);
    }


    public function edit($id)
    {
        $vendor_id = auth()->id();
        $page_heading = "Reservation Products";
        $mode = 'Edit';
        $account_id = AccountType::RESERVATIONS;
        $hotel_activity_id = ActivityType::HOTEL;
        $account_types = AccountType::where('deleted', 0)->get();
        $activity_types = ActivityType::where('account_id', $account_id)->where('deleted', 0)->get();
        $facilities = Facility::all();
        $vendors = VendorModel::select('users.id', 'name')->where('user_type_id', AccountType::RESERVATIONS)->get();

        $product = ReservationProduct::where('vendor_id', $vendor_id)->find($id);

        if (empty($product)) {
            abort(404);
        }

        $extends = 'vendor.template.layout';
        $vendor_permission = true;

        return view('vendor.reservations.product.edit', compact('hotel_activity_id', 'account_id', 'activity_types', 'account_types', 'facilities', 'vendors', 'page_heading', 'mode', 'product', 'extends', 'vendor_permission', 'vendor_id'));
    }


    public function update(Request $request)
    {
        $vendor_id = auth()->id();
        $status  = "0";
        $message = "";
        $o_data  = [];
        $errors  = [];
        $redirectUrl = '';
        $id      = $request->id;

        $rules   = [
            'name'          => 'required',
            'price_type'    => 'required',
            'price'         => 'required',
            'service_charges'         => 'required',
            'tax_charges'         => 'required',
            'account_type'    => 'required',
            'activity_type'    => 'required',
            'facilities'    => 'nullable',
            'status'    => 'required',
//            'txt_location'    => 'required',
            'description'    => 'required',
        ];

        if ($request->activity_type == ActivityType::HOTEL) {
            $rules['room_count'] = 'required|min:1';
            $rules['max_adults'] = 'required|min:1';
            $rules['max_children_above_two'] = 'nullable|min:0';
            $rules['max_children_below_two'] = 'nullable|min:0';
        }

        if ($request->activity_type == ActivityType::PLAYGROUND) {
            $rules['start_time'] = 'required|array';
            $rules['end_time'] = 'required|array';
            $rules['area'] = 'required|integer';
        }


        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $product = ReservationProduct::where('vendor_id', $vendor_id)->find($id);
            if (empty($product)) {
                abort(404);
            }
            $tax_perc = SettingsModel::select('tax_percentage')->first();
            $tax_charges = 15;//$request->service_charges;
            $tax = ($tax_charges/100) * $tax_perc->tax_percentage;
            
            $product->name = $request->name;
            $product->price_type = $request->price_type;
            $product->price = $request->price;
            $product->service_charges = 15; //$request->service_charges;
            $product->tax_charges = $tax;
            $product->account_type_id = $request->account_type;
            $product->activity_type_id = $request->activity_type;
            $product->vendor_id = $vendor_id;
            $product->address = $request->txt_location;
            $product->status = $request->status;
            $product->facilities = json_encode($request->facilities ?? []);
            $product->description = $request->description;
            $product->area = $request->area ?? null;

            if (!empty($request->location)) {
                $location = explode(',', $request->location);
                $product->latitude = $location[0] ?? null;
                $product->longitude = $location[1] ?? null;
            }

            $product->save();

            if (!empty($product)) {

                if ($product->activity_type_id == ActivityType::HOTEL) {
                    $product->hotel_detail->delete();
                    $detail = new ReservationProductHotelDetail();
                    $detail->reservation_product_id = $product->id;
                    $detail->count = $request->room_count;
                    $detail->adults = $request->max_adults;
                    $detail->children_above_two = $request->max_children_above_two;
                    $detail->children_below_two = $request->max_children_below_two;
                    $detail->vendor_id = $product->vendor_id;
                    $detail->save();
                }

                if ($product->activity_type_id == ActivityType::PLAYGROUND && $request->filled('start_time') && is_array($request->start_time)) {
                    $slots = $product->time_slots->where('type', ReservationProductTimeSlot::TYPE_AVAILABLE);

                    foreach ($slots as $slot) {
                        $slot->delete();
                    }

                    foreach ($request->start_time as $key => $value) {
                        $detail = new ReservationProductTimeSlot();
                        $detail->reservation_product_id = $product->id;
                        $detail->start_time = $request->start_time[$key];
                        $detail->end_time = $request->end_time[$key];
                        $detail->type = ReservationProductTimeSlot::TYPE_AVAILABLE;
                        $detail->vendor_id = $product->vendor_id;
                        $detail->save();
                    }
                }

                //uploading primary image
                if ($request->file("primary_image")) {
                    $response = image_upload($request, 'reservation_products', 'primary_image');
                    if ($response['status']) {
                        $product->primary_image = $response['link'];
                    }
                }

                //uploading cover image
                if ($request->file("cover_image")) {
                    $response = image_upload($request, 'reservation_products', 'cover_image');
                    if ($response['status']) {
                        $product->cover_image = $response['link'];
                    }
                }

                $product->save();

                //uploading other images or videos
                if ($request->has('images')) {
                    $contents = $request->images;

                    foreach ($contents as $content) {
                        $other_content = new ReservationProductContent();

                        if (substr($content->getMimeType(), 0, 5) == 'image') {
                            $other_content->content_type = 'image';
                        } else {
                            $other_content->content_type = 'video';
                        }

                        $dir = config('global.upload_path') . "/" . config('global.reservation_product_upload_dir');
                        $file_name = time() . $content->getClientOriginalName();
                        $content->storeAs(config('global.reservation_product_upload_dir'), $file_name, config('global.upload_bucket'));
                        $other_content->content = $file_name;
                        $other_content->reservation_product_id = $product->id;
                        $other_content->save();
                    }
                }

                if ($product) {
                    $status = "1";
                    $message = "Product Updated Successfully!";
                    $redirectUrl = route('vendor.reservation.products', ['vendor_id' => $vendor_id]);
                } else {
                    $message = "Something went wrong please try again";
                }
            }
        }

        echo json_encode(['status' => $status, 'message' => $message, 'errors' => $errors, 'redirectUrl' => $redirectUrl]);
    }


    public function remove_content(Request $request)
    {

        $content = ReservationProductContent::find($request->id);
        if (!empty($content)) {
            $bool = $content->delete();
        } else {
            $bool = false;
        }
        echo json_encode($bool);
    }

    public function status(Request $request)
    {
        $vendor_id = auth()->id();
        $status  = "0";
        $message = "";
        $product = ReservationProduct::where('vendor_id', $vendor_id)->find($request->id);
        if (!empty($product)) {
            $product->status = $request->status;
            $product->save();

            $status = "1";
            $msg = "Successfully activated";
            if (!$request->status) {
                $msg = "Successfully deactivated";
            }
            $message = $msg;
        } else {
            $message = "Something went wrong";
        }

        echo json_encode(['status' => $status, 'message' => $message]);
    }

    public function delete($id = '')
    {
        $vendor_id = auth()->id();
        $status  = "0";
        $message = "";
        $product = ReservationProduct::where('vendor_id', $vendor_id)->find($id);
        if (!empty($product)) {
            $product->delete();
            $status = "1";
            $message = "Product removed successfully";
        } else {
            $message = "Something went wrong";
        }

        echo json_encode(['status' => $status, 'message' => $message]);
    }

    public function product_fields(Request $request)
    {
        if ($request->activity_id == 6) {
            return view('vendor.reservations.product.fields.chalets');
        }

        if ($request->activity_id == ActivityType::HOTEL) {
            $max_adults = 0;
            $max_children_above_two = 0;
            $max_children_below_two = 0;
            $room_count = 0;

            if ($request->filled('product_id')) {
                $product = ReservationProduct::with('hotel_detail')->find($request->product_id);

                if (!is_null($product)) {
                    $max_adults = $product->hotel_detail->adults;
                    $max_children_above_two = $product->hotel_detail->children_above_two;
                    $max_children_below_two = $product->hotel_detail->children_below_two;
                    $room_count = $product->hotel_detail->count;
                }
            }

            return view('vendor.reservations.product.fields.hotel', compact('max_adults', 'max_children_above_two', 'max_children_below_two', 'room_count'));
        }

        if ($request->activity_id == ActivityType::PLAYGROUND) {
            $time_slots = [];

            $product = new ReservationProduct();

            if ($request->filled('product_id')) {
                $product = ReservationProduct::with('time_slots')->find($request->product_id);
                if (!is_null($product)) {
                    $time_slots = $product->time_slots->where('type', ReservationProductTimeSlot::TYPE_AVAILABLE);
                } else {
                    $product = new ReservationProduct();
                }
            }

            return view('vendor.reservations.product.fields.playground', compact('time_slots', 'product'));
        }
    }

    public function update_slots(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'product_id' => 'required',
                'date' => 'required|date',
                'available' => 'nullable|array',
            ]
        );

        if ($validator->fails()) {
            return response()->json(['status' => 0, 'message' => 'Validation error occured', 'errors' => $validator->messages()]);
        }

        $availableIds = array_keys($request->available ?? []);

        $ids = json_decode($request->ids ?? [], false);

        foreach ($ids as $id) {
            $slot = ReservationProductTimeSlot::find($id);

            if (!is_null($slot)) {

                if (in_array($id, $availableIds)) {
                    $unavailableDates = $slot->unavailable_dates ?? [];
                    $unavailableDates = array_values(array_diff($unavailableDates, [$request->date]));
                    $slot->unavailable_dates = $unavailableDates;
                    $slot->save();
                } else {
                    $unavailableDates = $slot->unavailable_dates ?? [];
                    $unavailableDates[] = $request->date;
                    $unavailableDates = array_values(array_unique($unavailableDates));
                    $slot->unavailable_dates = $unavailableDates;
                    $slot->save();
                }
            }
        }

        return response()->json(['status' => 1, 'message' => 'Slots updated successfully']);
    }

    public function getSlots(Request $request)
    {
        $page = $request->input('page', 1);
        $limit = $request->input('limit', 1);
        $DATE = $request->input('date', null);
        $ground_id = $request->input('product_id', null);
        $slots = ReservationProductTimeSlot::where('reservation_product_id', $ground_id)->orderBy('id', 'asc')->get();
        $modifiedSlots = [];

        $startDate = Carbon::parse($DATE)->addDays(($page - 1) * $limit)->startOfDay();
        $endDate = $startDate->copy()->addDays($limit);

        $period = CarbonPeriod::create($startDate, $endDate, CarbonPeriod::EXCLUDE_END_DATE);

        foreach ($period as $date) {
            $date = $date->format('Y-m-d');
            $formattedSlots = [];
            foreach ($slots as $slot) {
                $unavailableDates = $slot->unavailable_dates;
                $isAvailable = true;

                if (is_array($unavailableDates) && count($unavailableDates) > 0) {
                    if (in_array($date, $unavailableDates)) {
                        $isAvailable = false;
                    }
                }

                $formattedSlots[] = [
                    'id' => $slot->id,
                    // 'reservation_product_id' => $slot->reservation_product_id,
                    'start_time' => $slot->start_time,
                    'end_time' => $slot->end_time,
                    'slot_value' => $slot->getSlotValue(),
                    // 'type' => $slot->type,
                    // 'unavailable_date' => $slot->unavailable_date,
                    // 'vendor_id' => $slot->vendor_id,
                    // 'created_at' => $slot->created_at,
                    // 'updated_at' => $slot->updated_at,
                    'is_available' => $isAvailable,
                ];
            }

            $formattedDate = Carbon::parse($date)->format('d');
            $formattedFullDate = Carbon::parse($date)->format('d F Y');
            $formattedDay = Carbon::parse($date)->format('D');
            $formattedMonthYear = Carbon::parse($date)->format('F Y');

            $modifiedSlots[] = [
                'month_year' => $formattedMonthYear,
                'date' => $formattedDate,
                'day' => $formattedDay,
                'full_date' => $formattedFullDate,
                'slots' => $formattedSlots,
            ];
        }
        $Slots = $modifiedSlots[0]['slots'] ?? [];
        $ids = array_column($Slots, 'id');

        return view('vendor.reservations.product.get-slots', compact('Slots', 'ids'));
    }
}
