<?php

namespace App\Http\Controllers\admin;

use App\Models\AccountType;
use App\Models\VendorModel;
use App\Models\ActivityType;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\GymSubscriptionPackages;
use Illuminate\Support\Facades\Validator;

class ReservationsGymPackageController extends Controller
{
    public function list($vendor_id = null)
    {
        if (!get_user_permission('gym_packages', 'r')) {
            return redirect()->route('admin.restricted_page');
        }

        $isPlayground = false;
        $page_heading = "Gym Packages";
        $params = [];
        $params['search_key'] = $_GET['search_key'] ?? '';
        $from = isset($_GET['from']) ? $_GET['from'] : '';
        $to = isset($_GET['to']) ? $_GET['to'] : '';
        $params['from'] = $from;
        $params['to'] = $to;
        $params['vendor'] = $vendor_id;

        $search_key = $params['search_key'];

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

        $list = GymSubscriptionPackages::with('store')
            ->where(function ($query) use ($params) {
                if (!empty($params)) {
                    if (isset($params['search_key']) && $params['search_key'] != '') {
                        $query->whereRaw("(package_name like '%" . $params['search_key'] . "%')");
                    }
                    if (isset($params['vendor']) && $params['vendor'] != '') {
                        $query->where('store_id', $params['vendor']);
                    }
                    if (isset($params['from']) && $params['from'] != '') {
                        $from = gmdate(date('Y-m-d 00:00:00', strtotime($params['from'])));
                        $query->where('created_at', '>=', $from);
                    }
                    if (isset($params['to']) && $params['to'] != '') {
                        $to = gmdate(date('Y-m-d 23:59:59', strtotime($params['to'])));
                        $query->where('created_at', '<=', $to);
                    }
                }
            })->paginate(10);

        $vendor_permission = false;

        return view('admin.gym_packages.list', compact('list', 'vendor_id', 'from', 'to', 'search_key', 'page_heading', 'vendor_permission'));
    }

    public function create($id = "")
    {
        $stores = VendorModel::select('id', 'name as store_name')->Where(['deleted' => 0, 'active' => 1, 'user_type_id' => AccountType::RESERVATIONS, 'activity_type_id' => ActivityType::GYM])->get();

        $mode = 'create';

        $product = new VendorModel();

        if ($id != "" && $id > 0) {
            if (!get_user_permission('gym_packages', 'u')) {
                return redirect()->route('admin.restricted_page');
            }
            $product = GymSubscriptionPackages::find($id);
            $mode = 'edit';
        } else {
            if (!get_user_permission('gym_packages', 'c')) {
                return redirect()->route('admin.restricted_page');
            }
        }

        $page_heading = "Create Gym Package";
        $store_id = $product->id ?? 0;
       
        return view('admin.gym_packages.create', compact('mode', 'id', 'product', 'stores', 'page_heading', 'store_id'));
    }

    public function store(Request $request)
    {
        $id = $request->id;
        $store_id = $request->store_id;
        $package_name = $request->package_name;
        $price = $request->price;
        $no_of_days = $request->no_of_days;
        $service_charge = $request->service_charge;
        $package_description = $request->package_description;

        $rules = [
            'store_id' => 'required',
            'package_name' => 'required',
            'price' => 'required',
            'no_of_days' => 'required',
            'service_charge' => 'required',
            'package_description' => 'required',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

            echo json_encode(['status' => $status, 'message' => $message, 'errors' => $errors]);
            return;
        }

        $product = GymSubscriptionPackages::find($id);
        if ($product == null) {
            $product = new GymSubscriptionPackages();
        }

        $product->store_id = $store_id;
        $product->package_name = $package_name;
        $product->price = $price;
        $product->no_of_days = $no_of_days;
        $product->service_charge = $service_charge;
        $product->package_description = $package_description;
        $product->save();

        $status = "1";
        $message = "Gym Package saved successfully";

        echo json_encode(['status' => $status, 'message' => $message]);
        return;
    }

    public function delete($id)
    {
        GymSubscriptionPackages::where('id', $id)->delete();
        $status = "1";
        $message = "Product removed successfully";


        echo json_encode(['status' => $status, 'message' => $message]);
    }
}
