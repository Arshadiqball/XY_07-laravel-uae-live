<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Models\Article;
use Validator;
use Illuminate\Http\Request;
use App\ContactUsQueries;
use App\Models\ContactUsSetting;
use App\Models\SettingsModel;
use App\Models\ProfileBio;


class PagesController extends Controller
{
    public function contact_quries()
    {
        $page_heading = "Contact Us Queries";
        $queries  = ContactUsQueries::orderBy('id', 'Desc')->get();
        return view('admin.contact.index',compact('page_heading','queries'));
    }


    public function contact_details()
    {
        if (!get_user_permission('contact_detail_settings','u')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Contact Us Details";
        $page  = ContactUsSetting::first();
        if($page == null){
            $page  = new ContactUsSetting();
        }
        return view('admin.contact.contact_settings',compact('page_heading','page'));
    }
    public function settings()
    {
        if (!get_user_permission('settings','u')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Settings";
        $page  = SettingsModel::first();
        $bio = ProfileBio::get();
        
        return view('admin.contact.settings',compact('page_heading','page','bio'));
    }
    public function setting_store(Request $request)
    {
        $table = SettingsModel::first();

        $table->admin_commission  =  $request->admin_commission;
        $table->shipping_charge   =  0;
        $table->moda_commission   =  $request->moda_commission;
        $table->tax_percentage   =  $request->tax_percentage;
        $table->deligate_service_percentage   =  $request->deligate_service_percentage;
        $table->admin_service_charge   =  $request->admin_service_charge;
        $table->service_provider_service_charge   =  $request->service_provider_service_charge;
        $table->deligate_admin_service_charge   =  $request->deligate_admin_service_charge;
        $table->deligate_service_driver_service_charge   =  $request->deligate_service_driver_service_charge;
        $table->table_booking_admin_charge   =  $request->table_booking_admin_charge;
        $table->table_booking_store_charge   =  $request->table_booking_store_charge;
        
        $table->saudi_casher_commission   =  $request->saudi_casher_commission;
        $table->other_casher_commission   =  $request->other_casher_commission;

        $bios = $request->bios;
        ProfileBio::truncate();
        foreach($bios ?? [] as $val){
            $ins['value'] = $val;
            ProfileBio::create($ins);
        }
      
        if ($table->save()){
            $message = 'Setting has been updated.';
            return redirect()->back()->with('success',  $message);
        }
        
        return redirect()->back()->with('error', 'Unable to update setting');
    }
    public function contact_us_setting_store(Request $request)
    {
        $contact = ContactUsSetting::first();
        
        if($contact == null){
            $contact  = new ContactUsSetting();
            $message = 'Contact us setting has been Created.';
        }
        $contact->title_en  =  $request->title_en;
        $contact->title_ar  =  $request->title_ar;
        $contact->email  =  $request->email;
        $contact->mobile  =  $request->mobile;
        $contact->desc_en  =  $request->desc_en;
        $contact->desc_ar  =  $request->desc_ar;
        $contact->location  =  $request->location;
        $contact->latitude  =  $request->latitude;
        $contact->longitude  =  $request->longitude;
        $contact->linkedin  =  $request->linkedin;
        $contact->twitter  =  $request->twitter;
        $contact->youtube  =  $request->youtube;
        $contact->facebook  =  $request->facebook;
        $contact->instagram  =  $request->instagram;
        $contact->tik_tok  =  $request->tik_tok;

        if ($contact->save()){
            $message = 'Contact us setting has been updated.';
            return redirect()->back()->with('success',  $message);
        }
        
        return redirect()->back()->with('error', 'Unable to update Contact us setting');
    }
    
    public function prompt_face_verification(){
        exec("php ".base_path()."/artisan prompt_verification:driver  > /dev/null 2>&1 & ");  
        $message = 'Request sent successfully';
        return redirect()->back()->with('success',  $message);
    }

    public function index(Request $request){
        if (!get_user_permission('cms','r')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "CMS Pages";
        $cms_pages = Article::get();
        return view('admin.cms_pages.index', compact('cms_pages','page_heading'));
    }

    public function create(Request $request){
        if (!get_user_permission('cms','c')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Add New Page";
        $cms_page = new Article();
        $cms_page->status = 1;
        return view('admin.cms_pages.form', compact('page_heading','cms_page'));
    }
    public function edit(Request $request, $id){
        if (!get_user_permission('cms','u')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Update Page";
        $cms_page = Article::where("id", $id)->first();
        return view('admin.cms_pages.form', compact('page_heading','cms_page', 'id'));
    }

    public function save(Request $request)
    {
        $status  = "0";
        $message = "";
        $o_data  = [];
        $errors  = [];
        $redirectUrl = '';
        $id      = $request->id;
        $rules   = [
            'title_en'      => 'required',
            'desc_en'       =>'required',
        ];
        $validator = Validator::make($request->all(),$rules,
        [
            'title_en.required' => 'Title required',
            'desc_en.required' => 'Description Engish required',
           
        ]);
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        }else{
            $input = $request->all();
            if ($request->id != null) {
                $cms_page = Article::find($request->id);
            } else {
                $cms_page = new Article();
            }
            $cms_page->status     = $request->status == 1 ? 1 : 0;
            $cms_page->title_en     = $request->title_en;
            $cms_page->title_ar     = $request->title_ar;
            $cms_page->desc_en = $request->desc_en;
            $cms_page->desc_ar = $request->desc_ar;
            $cms_page->save();
            $status="1";
             $message='Record has been saved successfully';
       }
        echo json_encode(['status'=>$status,'message'=>$message,'errors'=>$errors]);
        
    }

    
    public function delete($id){
        $record = Article::find($id);
        $status="0";
        $message="Page removal failed";
        if($record){
            $record->delete();
           $status="1";
           $message="Page removed successfully";
        } 
        
        echo json_encode(['status' => $status, 'message' => $message]);
    }


}
