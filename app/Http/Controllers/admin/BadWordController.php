<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\BadWords;
use Validator;
use App\Imports\ProductImport;
use Maatwebsite\Excel\Facades\Excel;

class BadWordController extends Controller
{
    //
    public function index(){
       

        $search_key = $_GET['search_key'] ?? '';
        $page_heading = "Bad Words";
        $list = BadWords::orderBy('id','desc');;
        if($search_key){
            $search_text = strtolower($search_key);
            $list = $list->whereRaw("(word ilike '%$search_text%')");
        }
        $list=$list->paginate(20);
        return view('admin.bad_word.list', compact('page_heading', 'list','search_key'));
    }
    public function create(REQUEST $request,$id=''){
        $page_heading = "Create Word";
        $word = '';
        if($id){
            $page_heading = "Edit Word";
            $wordData = BadWords::find($id);
            $word = $wordData->word;
        }
        return view('admin.bad_word.create', compact('page_heading', 'word','id'));
    }
    public function submit(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $redirectUrl = '';

        $validator = Validator::make($request->all(), [
            'word' => 'required',
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $input = $request->all();
            $check_exist = BadWords::where(['word' => $request->word])->where('id', '!=', $request->id)->get()->toArray();
            if (empty($check_exist)) {
                $ins = [
                    'word' => strtolower($request->word)
                ];

                if ($request->id != "") {
                    $ins['updated_at'] = gmdate('Y-m-d H:i:s');
                    $country = BadWords::find($request->id);
                    $country->update($ins);
                    $status = "1";
                    $message = "Word updated succesfully";
                } else {
                    $ins['created_at'] = gmdate('Y-m-d H:i:s');
                    BadWords::create($ins);
                    $status = "1";
                    $message = "Word added successfully";
                }
            } else {
                $status = "0";
                $message = "Word should be unique";
                $errors['word'] = $request->word . " already added";
            }

        }
        echo json_encode(['status' => $status, 'message' => $message, 'errors' => $errors]);
    }
    public function delete($id){
        $status = "1";
        $message = "";
        BadWords::where('id','=',$id)->delete();
        echo json_encode(['status'=>$status,'message'=>$message]);
    }

    public function import(REQUEST $request){
        $page_heading = "Import Badword List";
        return view('admin.bad_word.import', compact('page_heading'));
    }
    public function import_submit(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'badword_list' => 'required|mimes:xls,xlsx',
        ],
            [
                'badword_list.required' => 'A file is required',
                'badword_list.mimes' => 'should be in format (.xls,.xlsx)',
            ]);
        if ($validator->fails()) {

            $message = "Validation error occured";
            $errors = implode(",", $validator->messages()->all());
            return response()->json(['success' => 0, 'message' => $errors]);
        }
        $path1 = $request->file('badword_list')->store('temp');
        $path = storage_path('app') . '/' . $path1;
        $data = Excel::toArray(new ProductImport, $path);
        if (isset($data[0][0])) {
            foreach ($data[0] as $key => $row) {
                if($key>=0){
                    $name = strtolower($row[0]);
                    $name = rtrim($name,',');
                    if($name != ''){
                        if(!BadWords::where('word',$name)->first()){
                            $ins['word'] = $name;
                            $ins['created_at'] = gmdate('Y-m-d H:i:s');
                            BadWords::create($ins);
                        }
                    }
                }
            }
            return response()->json(['success' => 1, 'message' => 'Excel Data Imported successfully.']);
        }
        return response()->json(['success' => 0, 'message' => 'Import failed.']);

    }
}
