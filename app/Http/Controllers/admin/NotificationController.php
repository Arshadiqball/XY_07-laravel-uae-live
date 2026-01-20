<?php

namespace App\Http\Controllers\admin;

use App\Models\User;
use App\Models\AccountType;
use App\Models\VendorModel;
use Illuminate\Http\Request;
use App\Models\Notifications;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Kreait\Firebase\Contract\Database;
use Illuminate\Support\Facades\Validator;
use App\Models\AccountNotification;

class NotificationController extends Controller
{
    public function __construct(Database $database)
    {
        $this->database = $database;
    }

    public function notifications(Request $request)
    {
        if (!get_user_permission('app_notifications','r')) {
            return redirect()->route('admin.restricted_page');
        }
        $noti = AccountNotification::where('is_read',0)->get();
        foreach($noti as $i){
            $i->is_read = 1;
            $i->save();
        }
        $page_heading = 'Notifications List';
        $notification_item = Notifications::orderBy('id', 'desc')->get();
        return view('admin.notifications.index', compact('page_heading', 'notification_item'));
    }

    public function create(Request $request)
    {
        if (!get_user_permission('app_notifications','c')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Add New Notifications";
        $account_types = AccountType::where('deleted', '0')->get();

        return view('admin.notifications.form', compact('page_heading', 'account_types'));
    }

    public function save(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title'         => 'required',
            'description'   => 'required',
            'user_type_ids' => 'required|array',
            'user_type_ids.*' => 'required|integer|exists:account_type,id',
            'user_ids'      => 'nullable|array',
            'user_ids.*'    => 'nullable|integer|exists:users,id',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message =  $validator->errors()->first();
            $errors = $validator->messages();
        } else {
            $notifications = new Notifications();

            $notifications->title       = $request->title;
            $notifications->description = $request->description;
            $notifications->created_at = gmdate('Y-m-d H:i:00');
            $file_name = "";
            if ($file = $request->file("image")) {
                $file_name = time() . $file->getClientOriginalName();
                $dir = config('global.upload_path') . 'notifications/';
                $res =  $file->move($dir, $file_name);
            }

            $notifications->image = $file_name;
            if ($notifications->save()) {
                $providersList = [];
                $image = $notifications->image;

                if (!empty($file_name))
                    $file_name = $image;

                $user_type_ids = $request->user_type_ids;
                $user_ids = $request->user_ids;

                $usersListQry = User::where(['active' => 1, 'users.deleted' => '0'])
                    ->whereIn('user_type_id', $user_type_ids)
                    ->when($user_ids, function ($query, $user_ids) {
                        return $query->whereIn('id', $user_ids);
                    })
                    ->whereNotNull('firebase_user_key')
                    ->select('id', 'name', 'user_device_token', 'firebase_user_key')
                    ->get();

                if (!empty($usersListQry)) {
                    foreach ($usersListQry as $user) {
                        if (!empty($user->user_device_token)) {
                            $providersList[] = [
                                'user_id' => $user->id,
                                'user_device_token' => $user->user_device_token,
                                'firebase_user_key' => $user->firebase_user_key,
                            ];
                        }
                    }
                }


                if (!empty($providersList)) {
                    $bd_data = [];
                    $push_dat = [];
                    $title          = $request->title;
                    $description    = $request->description;
                    $ntype          = 'public-notification';
                    $notification_id = time();
                    //print_r($providersList);

                    foreach ($providersList as $seller) {

                        $in_data = [
                            "title" => $title,
                            "description" => $description,
                            "notificationType" => $ntype,
                            "createdAt" => gmdate("d-m-Y H:i:s", $notification_id),
                            "url" => "",
                            "imageURL" => (string)$file_name,
                            "read" => "0",
                            "seen" => "0"
                        ];
                        if ($seller['user_device_token'] != "") {
                            $push_dat[] = $seller['user_device_token'];
                        }
                        if ($seller['firebase_user_key'] != "") {
                            $bd_data["Nottifications/" . $seller['firebase_user_key'] . "/" . $notification_id] = $in_data;
                        }
                    }

                    if (!empty($push_dat)) {

                        $res = send_multicast_notification(
                            $push_dat,
                            [
                                "title" => $title,
                                "body" => $description,
                                "icon" => 'myicon',
                                "sound" => 'default',
                                "click_action" => "EcomNotification",
                            ],
                            [
                                "type" => $ntype,
                                "notificationID" => $notification_id,
                                "imageURL" => (string)$file_name,
                            ]
                        );
                        //echo "<pre>sss";
                        //print_r($push_dat); exit;
                    }
                    if (!empty($bd_data)) {
                        $this->database->getReference()->update($bd_data);
                    }
                }

                $status = "1";
                $message = "Notification sent successfully";
            }
        }

        return redirect()->route('admin.notifications')->with('message', $message);
    }

    public function delete(Request $request)
    {
        $status = "0";
        $message = "Something went wrong.";
        $record = Notifications::find($request->id);
        if ($record) {
            $record->delete();
            $status = "1";
            $message = "Record has been delete successfully";
        }
        echo json_encode(['status' => $status, 'message' => $message]);
    }

    public function fetch_users(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_type_ids' => 'required|array',
            'user_type_ids.*' => 'required|integer|exists:account_type,id',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message =  $validator->messages()->first();
            $errors = $validator->messages();
            $data = [];
        } else {
            $status = "1";
            $message = "Success";
            $user_type_ids = $request->user_type_ids;
            $data = User::whereIn('user_type_id', $user_type_ids)
                ->select('id', 'name')
                ->whereNotNull('firebase_user_key')
                ->where([
                    'deleted' => '0',
                    'active' => '1',
                ])->get();
        }

        return response()->json(compact('status', 'message', 'data'));
    }
}
