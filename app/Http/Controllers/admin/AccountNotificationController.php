<?php

namespace App\Http\Controllers\admin;

use Illuminate\Http\Request;
use App\Models\AccountNotification;
use App\Http\Controllers\Controller;

class AccountNotificationController extends Controller
{
    public function all(Request $request)
    {
        if (!get_user_permission('admin_notifications', 'r')) {
            return redirect()->route('admin.restricted_page');
        }

        $notification_list_data = AccountNotification::with('user')
            // ->where('is_read', 0)
            ->orderBy('id', 'desc')
            ->get();

        $page_heading = 'Account Notifications';

        return view('admin.notifications.account_notifications', compact('notification_list_data', 'page_heading'));
    }

    public function read_notification(Request $request)
    {
         $notification = AccountNotification::find($request->id);
         if ($notification) {
             $notification->is_read = 1;
             $notification->save();
         }
         if($notification->title == 'New Withdraw Request'){
             return redirect(url('admin/withdraw-list'));
         }
        if($notification->title == 'New Change Request'){
            return redirect(url('admin/vendor/change-requests'));
        }
        return redirect(url('admin/pending/registrations'));
    }

    public function delete($id)
    {
        $notification = AccountNotification::find($id);
        if ($notification) {
            $notification->delete();
        }

        echo json_encode(['status' => '1', 'message' => 'Notification deleted successfully.']);
    }
}
