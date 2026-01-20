<?php

namespace App\Http\Controllers\admin;

use Illuminate\Http\Request;
use App\Models\RoomAttribute;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;

class RoomAttributeController extends Controller
{
    public function index()
    {
        if (!check_permission('room_attribute', 'View')) {
            abort(404);
        }
        $page_heading = "Room Attribute";
        $room_attributes = RoomAttribute::where(['deleted' => 0])->orderBy('id', 'desc')->get();

        return view('admin.room_attribute.list', compact('page_heading', 'room_attributes'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!check_permission('room_attribute', 'Create')) {
            abort(404);
        }
        $page_heading = "Room Attribute";
        $mode = "create";
        $id = "";
        $title = "";
        $image = "";
        $active = "1";
        $banner_image = "";
        $room_attribute = [];
        $room_attributes = RoomAttribute::where(['deleted' => 0, 'active' => 1])->get();
        return view("admin.room_attribute.create", compact('page_heading', 'mode', 'id', 'title', 'image', 'active', 'room_attributes', 'banner_image'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $redirectUrl = '';

        $validator = Validator::make($request->all(), [
            'title' => 'required',
            'image' => 'nullable'
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $check_exist = RoomAttribute::where(['deleted' => 0, 'title' => $request->title])->where('id', '!=', $request->id)->get()->toArray();
            if (empty($check_exist)) {
                $ins = [
                    'title' => $request->title,
                    'updated_at' => gmdate('Y-m-d H:i:s'),
                    'updated_uid' => session("user_id"),
                    'parent_id' => $request->parent_id ?? 0,
                    'active' => $request->active,
                ];

                if ($request->file("image")) {
                    $response = image_upload($request, 'room_attributes', 'image');
                    if ($response['status']) {
                        $ins['image'] = $response['link'];
                    }
                }
                if ($request->id != "") {
                    $room_attribute = RoomAttribute::find($request->id);
                    $room_attribute->update($ins);
                    $status = "1";
                    $message = "Room Attribute updated succesfully";
                } else {
                    $ins['created_uid'] = session("user_id");
                    $ins['created_at'] = gmdate('Y-m-d H:i:s');
                    RoomAttribute::create($ins);
                    $status = "1";
                    $message = "Room Attribute added successfully";
                }
            } else {
                $status = "0";
                $message = "Title should be unique";
                $errors['title'] = $request->title . " already added";
            }
        }
        echo json_encode(['status' => $status, 'message' => $message, 'errors' => $errors]);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        if (!check_permission('room_attribute', 'Edit')) {
            abort(404);
        }
        $room_attribute = RoomAttribute::find($id);
        if ($room_attribute) {
            $page_heading = "Room Attribute";
            $mode = "edit";
            $id = $room_attribute->id;
            $title = $room_attribute->title;
            $image = $room_attribute->image;
            $active = $room_attribute->active;
            return view("admin.room_attribute.create", compact('page_heading', 'mode', 'id', 'title', 'image', 'active'));
        } else {
            abort(404);
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $status = "0";
        $message = "";
        $o_data = [];

        $room_attribute = RoomAttribute::find($id);

        if ($room_attribute->rooms->count() > 0) {
            $message = "Sorry!.. You can't delete this attribute. There are rooms under this attribute";
            echo json_encode(['status' => $status, 'message' => $message, 'o_data' => $o_data]);
            die();
        }

        $room_attribute = RoomAttribute::find($id);
        if ($room_attribute) {
            $room_attribute->deleted = 1;
            $room_attribute->active = 0;
            $room_attribute->updated_at = gmdate('Y-m-d H:i:s');
            $room_attribute->updated_uid = session("user_id");
            $room_attribute->save();
            $status = "1";
            $message = "Room Attribute removed successfully";
        } else {
            $message = "Sorry!.. You cant do this?";
        }

        echo json_encode(['status' => $status, 'message' => $message, 'o_data' => $o_data]);
    }
    public function change_status(Request $request)
    {
        $status = "0";
        $message = "";
        if (RoomAttribute::where('id', $request->id)->update(['active' => $request->status])) {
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
    public function sort(Request $request)
    {
        if ($request->ajax()) {
            $status = 0;
            $message = '';

            $items = $request->items;
            $items = explode(",", $items);
            $sorted = RoomAttribute::sort_item($items);
            if ($sorted) {
                $status = 1;
            }

            echo json_encode(['status' => $status, 'message' => $message]);
        } else {
            $page_heading = "Sort Food Categories";

            $list = RoomAttribute::where(['deleted' => 0])->orderBy('sort_order', 'asc')->get();
            $back = url("admin/room_attribute");
            return view("admin.sort", compact('page_heading', 'list', 'back'));
        }
    }
}
