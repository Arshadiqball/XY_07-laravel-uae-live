<?php

namespace App\Http\Controllers\Admin;

use App\Models\Room;
use App\Models\User;
use App\Models\Facility;
use App\Models\FoodProduct;
use Illuminate\Http\Request;
use App\Models\RoomAttribute;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;

class RoomController extends Controller
{
    public function index(Request $request)
    {
        if (!check_permission('room', 'View')) {
            abort(404);
        }

        $page_heading = "Room List";
        $sortby = "rooms.id";
        $sort_order = "desc";
        $filter = [];
        $hotel_id = $request->hotel_id;

        if (isset($_GET['sort_type']) && $_GET['sort_type'] != "") {
            if ($_GET['sort_type'] == 1) {
                $sortby = "rooms.title";
                $sort_order = "asc";
            } else if ($_GET['sort_type'] == 2) {
                $sortby = "rooms.title";
                $sort_order = "desc";
            } else if ($_GET['sort_type'] == 3) {
                $sortby = "rooms.id";
                $sort_order = "asc";
            } else if ($_GET['sort_type'] == 4) {
                $sortby = "rooms.id";
                $sort_order = "desc";
            } else if ($_GET['sort_type'] == 5) {
                $sortby = "rooms.updated_at";
                $sort_order = "asc";
            } else if ($_GET['sort_type'] == 6) {
                $sortby = "rooms.updated_at";
                $sort_order = "desc";
            }
        }

        $search_key = $request->search_key;
        // $from = isset($_GET['from']) ? $_GET['from'] : '';
        // $to = isset($_GET['to']) ? $_GET['to'] : '';
        // $category_ids[0] = $request->category;
        // $category = $request->category;

        $rooms = Room::with('hotel');

        if ($request->filled('hotel_id')) {
            $rooms->where('hotel_id', $hotel_id);
        }

        if ($request->filled('price_from')) {
            $rooms->where('sale_price', '>=', $request->price_from);
        }

        if ($request->filled('price_to')) {
            $rooms->where('sale_price', '<=', $request->price_to);
        }

        if ($request->filled('search_key')) {
            $rooms->where('title', 'ilike', '%' . $request->search_key . '%');
        }

        $list = $rooms->orderBy($sortby, $sort_order)->paginate(10);
        $hotels = User::select('id', 'name as hotel_name')->Where(['deleted' => 0, 'active' => 1, 'role' => 2])->get();

        return view("admin.room.index", compact("page_heading", "list", "search_key", 'hotel_id', 'filter', 'hotels'));
    }

    public function create(Request $request)
    {
        $id = $request->id;

        if ($id != "" && $id > 0) {
            if (!check_permission('room', 'Edit')) {
                abort(404);
            }
        } else {
            if (!check_permission('room', 'Create')) {
                abort(404);
            }
        }

        $page_heading = "Create Room";

        $hotels = User::select('id', 'name as hotel_name')->Where(['deleted' => 0, 'active' => 1, 'role' => 2])->get();
        $room_attributes = RoomAttribute::where(['deleted' => 0, 'active' => 1])->get();

        $room_images = [];
        $existing_facilities = [];

        $mode = 'create';

        if ($id != "" && $id > 0) {
            $room = Room::find($id);
            $room_images = $room->room_images;
            $mode = 'edit';
            $existing_facilities = $room->facilities->pluck('id')->toArray();
        } else {
            $room = new Room();
        }

        $readonly = false;

        $facilities = Facility::all();

        return view('admin.room.create', compact('mode', 'page_heading', 'id', 'room', 'hotels', 'readonly', 'facilities', 'existing_facilities', 'room_images'));
    }

    public function store(Request $request)
    {

        $status  = "0";
        $message = "";
        $errors  = [];
        $id      = $request->id;

        $rules = [
            'hotel_id' => 'required|exists:users,id',
            'title' => 'required|string|max:255',
            'regular_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0|lte:regular_price',
            'description' => 'required|string|max:1000',
            'facility_ids' => 'required|array',
            'service_charges' => 'nullable|numeric|min:0',

            'image_counter' => 'nullable',
        ];

        $validator = Validator::make(
            $request->all(),
            $rules
        );

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

            echo json_encode(['status' => $status, 'message' => $message, 'errors' => $errors]);
            return;
        }

        $validatedData = $validator->validated();

        DB::beginTransaction();

        try {
            $res = Room::manageRoom($validatedData, $id, $request);
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            $res = ['status' => 0, 'message' => $th->getMessage(), 'errors' => []];
        }

        echo json_encode($res);
    }

    function change_status(Request $request)
    {
        $status  = "0";
        $message = "";
        if (Room::where('id', $request->id)->update(['status' => $request->status])) {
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

    public function delete_room($id = '')
    {
        $check = false;
        $status = 0;
        if ($check != 1) {
            Room::where('id', $id)->update(['deleted' => 1]);
            $status = "1";
            $message = "Room Deleted successfully";
        } else {
            $message = "Unable to delete, reservations exist";
        }

        echo json_encode(['status' => $status, 'message' => $message]);
    }

    public function remove_image(Request $request)
    {
        $status = 0;
        $message = "";
        $room_id = (int)$request->room_id;
        $image = (string)$request->image;
        if ($room_id != "" && $image != "") {
            $room = Room::findOrFail($room_id);
            if (is_null($room)) {
                echo json_encode(compact('status', 'message'));
                return;
            }
            $imageArr = $room->images;
            $arValues  = array_values($imageArr);
            $k = array_search($image, $imageArr);

            unset($imageArr[$k]);
            $imageArr = array_unique(array_filter($imageArr));
            $arValues  = array_values($imageArr);
            $room->update(['images' => $arValues]);
            $status = 1;
            $message = "Deleted ";
        }
        echo json_encode(compact('status', 'message'));
    }
}
