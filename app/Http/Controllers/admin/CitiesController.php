<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cities;
use App\Models\CountryModel;
use App\Models\States;
use Illuminate\Http\Request;
use Validator;

class CitiesController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
     public function ind(){
         $ar = [
            "Abha", "Ad-Dilam", "Al-Abwa", "Al Artaweeiyah", "Al Bukayriyah", "Badr", "Baljurashi", "Bisha", "Bareq", 
            "Buraydah", "Al Bahah", "Arar", "Dammam", "Dhahran", "Dhurma", "Dahaban", "Diriyah", "Duba", "Dumat Al-Jandal", 
            "Dawadmi", "Farasan", "Gatgat", "Gerrha", "Ghawiyah", "Al-Gwei iyyah", "Hautat Sudair", "Habaala", "Hajrah", 
            "Haql", "Al-Hareeq", "Harmah", "Ha il", "Hotat Bani Tamim", "Hofuf-Al-Mubarraz", "Huraymila", "Hafr Al-Batin", 
            "Jabal Umm al Ruus", "Jalajil", "Jeddah", "Jizan", "Jazan Economic City", "Jubail", "Al Jafr", "Irqah", "Khafji", 
            "Khaybar", "King Abdullah Economic City", "Khamis Mushait", "King Khalid Military City", "Al-Saih", 
            "Knowledge Economic City, Medina", "Khobar", "Al-Khutt", "Layla", "Lihyan", "Al Lith", "Al Majma ah", 
            "Mastoorah", "Al Mikhwah", "Al Mawain", "Medina", "Mecca", "Muzahmiyya", "Najran", "Al-Namas", "Neom", "Umluj", 
            "Al-Omran", "Al-Oyoon", "Qadeimah", "Qatif", "Qaisumah", "Al Qadeeh", "Al Qunfudhah", "Qurayyat", "Rabigh", 
            "Rafha", "Ar Rass", "Ras Tanura", "Rumah", "Raghbah", "Ranyah", "Riyadh", "Riyadh Al-Khabra", "Rumailah", 
            "Sabt Al Alaya", "Sabya", "Sarat Abidah", "Saihat", "Safwa city", "Sakakah", "Sharurah", "Shaqra", "Shaybah", 
            "As Sulayyil", "Taif", "Tabuk", "Tanomah", "Tarout", "Tayma", "Thadiq", "Thuwal", "Thuqbah", "Turaif", 
            "Tabarjal", "Udhailiyah", "Al-Ula", "Um Al-Sahek", "Unaizah", "Uqair", "Uyayna", "Uyun AlJiwa", 
            "Wadi Al-Dawasir", "Al Wajh", "Yanbu", "Az Zaimah", "Zulfi"
        ];
        
        foreach($ar as $c){
            $check_exist = Cities::where(['deleted' => 0, 'name' => $c, 'country_id' => 191])->get()->toArray();
            if (empty($check_exist)) {
                $ins = [
                    'name' => $c,
                    'country_id' => 191,
                    'state_id' => 0,
                    'active' => 1,
                ];
                
                $ins['created_uid'] = 1;
                $ins['created_at'] = gmdate('Y-m-d H:i:s');
                Cities::create($ins);
            }
            
        }
     }
    public function index()
    {
        if (!get_user_permission('cities','r')) {
             return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Cities";
        $cities = Cities::where(['deleted' => 0])->get();
        return view('admin.cities.list', compact('page_heading', 'cities'));
    }
    public function get_by_state(Request $request)
    {
        $cities = Cities::select('id', 'name')->where(['deleted' => 0, 'active' => 1, 'state_id' => $request->id])->get();
        echo json_encode(['cities' => $cities]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (!get_user_permission('cities','c')) {
             return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Cities";
        $mode = "create";
        $id = "";
        $name = "";
        $country_id = "";
        $state_id = "";
        $active = "1";
        $plate_image ="";
        $states = [];
        $countries = CountryModel::where(['deleted' => 0, 'active' => 1])->orderBy('name', 'asc')->get();
        return view("admin.cities.create", compact('page_heading','plate_image', 'countries', 'mode', 'id', 'name', 'active', 'country_id', 'state_id','states'));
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
        $errors = [];

        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'country_id' => 'required',
           // 'state_id' => 'required',
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $check_exist = Cities::where(['deleted' => 0, 'name' => $request->name, 'country_id' => $request->country_id, 'state_id' => $request->state_id])->where('id', '!=', $request->id)->get()->toArray();
            if (empty($check_exist)) {
                $ins = [
                    'name' => $request->name,
                    'country_id' => $request->country_id,
                  //  'state_id' => $request->state_id,
                    'active' => $request->active,
                ];
                if ($request->file("plate_image")) {
                    $response = image_upload($request, 'cities', 'plate_image');
                    if ($response['status']) {
                        $ins['plate_image'] = $response['link'];
                    }
                }

                if ($request->id != "") {
                    $ins['updated_uid'] = session("user_id");
                    $ins['updated_at'] = gmdate('Y-m-d H:i:s');
                    $cities = Cities::find($request->id);
                    $cities->update($ins);
                    $status = "1";
                    $message = "City updated succesfully";
                } else {
                    $ins['created_uid'] = session("user_id");
                    $ins['created_at'] = gmdate('Y-m-d H:i:s');
                    Cities::create($ins);
                    $status = "1";
                    $message = "City added successfully";
                }
            } else {
                $status = "0";
                $message = "City added already";
                $errors['name'] = $request->name . " already added";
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
        if (!get_user_permission('cities','u')) {
            return redirect()->route('admin.restricted_page');
        }
        $cities = Cities::find($id);
        
        if ($cities) {
            $page_heading = "Cities";
            $mode = "edit";
            $id = $cities->id;
            $name = $cities->name;
            $active = $cities->active;
            $country_id = $cities->country_id;
            $plate_image =$cities->plate_image;
            $state_id = $cities->state_id;
            $countries = CountryModel::where(['deleted' => 0, 'active' => 1])->orderBy('name', 'asc')->get();
            $states = States::where(['deleted' => 0, 'active' => 1, 'country_id' => $country_id])->orderBy('name', 'asc')->get();

            return view("admin.cities.create", compact('page_heading','plate_image', 'mode', 'id', 'name', 'active', 'country_id', 'countries', 'states', 'state_id'));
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
        $cities = Cities::find($id);
        if ($cities) {
            $cities->deleted = 1;
            $cities->active = 0;
            $cities->updated_at = gmdate('Y-m-d H:i:s');
            $cities->updated_uid = session("user_id");
            $cities->save();
            $status = "1";
            $message = "City removed successfully";
        } else {
            $message = "Sorry!.. You cant do this?";
        }

        echo json_encode(['status' => $status, 'message' => $message, 'o_data' => $o_data]);

    }
    public function change_status(Request $request)
    {
        $status = "0";
        $message = "";
        if (Cities::where('id', $request->id)->update(['active' => $request->status])) {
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
}
