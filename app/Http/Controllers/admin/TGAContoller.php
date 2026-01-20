<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use ZipArchive;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\NamedRange;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use App\Exports\ExportOrder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use App\Models\OrderModel;

class TGAContoller extends Controller
{
    //
    public $credintial;
    public $api_base_url;
    public function __construct()
    {
        //parent::__construct();
        $this->credintials = config('global.delivery_integration');
        $this->api_base_url=$this->credintials['api_base_url'];
    }
    public function create(){
      $page_heading= "TGA Order Import/Export";
      
      return view('admin.tga.import_export',compact('page_heading'));
    }
    
    public function sendFileToAPi($path){
        $curl = curl_init();

        curl_setopt_array($curl, array(
          CURLOPT_URL => 'https://tawseelapi.ecloud.sa/api/Order/uploadBulk',
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_ENCODING => '',
          CURLOPT_MAXREDIRS => 10,
          CURLOPT_TIMEOUT => 0,
          CURLOPT_FOLLOWLOCATION => true,
          CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
          CURLOPT_CUSTOMREQUEST => 'POST',
          CURLOPT_POSTFIELDS => array('companyName' => $this->credintials['company_name'],'password' => $this->credintials['password'],'xlsxFile'=> new \CURLFILE($path)),
          
        ));
        
        $response = curl_exec($curl);
        
        curl_close($curl);
        echo $response;
    }
    
    public function sendFileToThirdPartyAPI($filePath)
    {
        // Get the file from storage
        $file = $filePath; //Storage::path($filePath);
    
        // Prepare cURL request
        $ch = curl_init();
    
        // Third-party API URL
        //$url = 'https://demo-apitawseel.naql.sa/api/Order/uploadBulk';
        $url = ' https://tawseelapi.ecloud.sa/api/Order/uploadBulk';
    
        // Set cURL options
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
    
        // Attach the file to the POST request
        $postFields = [
            "companyName" => $this->credintials['company_name'],
            "password"  => $this->credintials['password'],
            'xlsxFile' => new \CURLFILE($file),
        ];
        printr($postFields);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
    
        // Execute the cURL request
        $response = curl_exec($ch);
        printr($response);
        // Check for errors
        if (curl_errno($ch)) {
            // Handle cURL error
            echo 'cURL Error: ' . curl_error($ch);
        } else {
            // Handle the response from the API
            echo 'Response from API: ' . $response;
        }
    
        // Close cURL session
        curl_close($ch);
    }
    
    public function upload_order(REQUEST $request){
        $path1 = $request->file('file')->store('uploads');
        $path=storage_path('app').'/'.$path1;  
        $file = $request->file('file');
        //echo $filePath = $file->store('uploads');
        $this->sendFileToAPi($path);
    }
    
    public function download_order(REQUEST $request){
        //printr($this->credintials);
        $type = $request->type;
        
        $authorityId = $this->get_authority();
        $regionId = $this->get_region();
        $city_id = $this->get_city($regionId);
        
        
        $spreadsheet    = new Spreadsheet();
        $sheet1        = new Worksheet($spreadsheet, 'Orders');
        


        $sheet1->setCellValue('A1', 'finalStatus');
        $sheet1->setCellValue('B1', 'orderNumber');
        $sheet1->setCellValue('C1', 'orderDate');
        $sheet1->setCellValue('D1', 'deliveryTime');
        $sheet1->setCellValue('E1', 'authorityId');
        $sheet1->setCellValue('F1', 'categoryId');
        $sheet1->setCellValue('G1', 'regionId');
        $sheet1->setCellValue('H1', 'cityId');
        $sheet1->setCellValue('I1', 'coordinates');
        $sheet1->setCellValue('J1', 'recipientMobileNumber');
        $sheet1->setCellValue('K1', 'storetName');
        $sheet1->setCellValue('L1', 'storeLocation');
        $sheet1->setCellValue('M1', 'acceptanceDateTime');
        $sheet1->setCellValue('N1', 'idNumber');
        $sheet1->setCellValue('O1', 'executionTime');
        $sheet1->setCellValue('P1', 'paymentMethodId');
        $sheet1->setCellValue('Q1', 'price');
        $sheet1->setCellValue('R1', 'priceWithoutDelivery');
        $sheet1->setCellValue('S1', 'deliveryPrice');
        $sheet1->setCellValue('T1', 'driverIncome');
        $sheet1->setCellValue('U1', 'cancelationReasonId');
        $spreadsheet->addSheet($sheet1, 0);

        $spreadsheet->setActiveSheetIndex(0);
        
        if($type == "ecomerce"){
            $list = OrderModel::with('customer', 'store.location_data', 'driver')->where(['type'=>0])->orderBy('order_id','desc')->limit(10)->get();
            
            $i=1;
            foreach($list as $key){
                //printr($key->store->toArray()); 
                $shiping_address = \App\Models\UserAdress::get_address_details($key->address_id);
                $i++;
                $sheet1->setCellValue('A'.$i, 'Executed');
                $sheet1->setCellValue('B'.$i, $key->order_id);
                $sheet1->setCellValue('C'.$i, date('Y-m-d H:i:s',strtotime($key->created_at)));
                $sheet1->setCellValue('D'.$i, date('Y-m-d', strtotime($key->created_at . ' +2 days')));
                //$sheet1->setCellValue('E'.$i, $authorityId??"NV25GlPuOnQ=");
                $sheet1->setCellValue('E'.$i, "NV25GlPuOnQ=");
                $sheet1->setCellValue('F'.$i, 'NV25GlPuOnQ=');
                //$sheet1->setCellValue('G'.$i, $regionId??'NV25GlPuOnQ=');
                $sheet1->setCellValue('G'.$i, 'NV25GlPuOnQ=');
                //$sheet1->setCellValue('H'.$i, $city_id??'NV25GlPuOnQ=');
                $sheet1->setCellValue('H'.$i, 'NV25GlPuOnQ=');
                $sheet1->setCellValue('I'.$i, $shiping_address->latitude.",".$shiping_address->longitude);
                $sheet1->setCellValue('J'.$i, $key->customer->dial_code.$key->customer->phone);
                $sheet1->setCellValue('K'.$i, $key->store->name);
                $sheet1->setCellValue('L'.$i, $key->store->location_data->lattitude.",".$key->store->location_data->longitude);
                $sheet1->setCellValue('M'.$i, date('Y-m-d H:i:s', strtotime($key->created_at . ' +5 minutes')));
                $sheet1->setCellValue('N'.$i, $key->driver->residence_no??'1034899821');
                $sheet1->setCellValue('O'.$i, date('Y-m-d', strtotime($key->created_at . ' +2 days')));
                $sheet1->setCellValue('P'.$i, 'NV25GlPuOnQ=');
                $sheet1->setCellValue('Q'.$i, $key->grand_total);
                $sheet1->setCellValue('R'.$i, ($key->grand_total - $key->shipping_charge));
                $sheet1->setCellValue('S'.$i, $key->shipping_charge);
                $sheet1->setCellValue('T'.$i, $key->shipping_charge);
                $sheet1->setCellValue('U'.$i, '');
            }
        }else if($type == "food"){
            $list = OrderModel::with('customer', 'store.location_data', 'driver')->where(['type'=>1])->orderBy('order_id','desc')->limit(10)->get();
            
            $i=1;
            foreach($list as $key){
                //printr($key->store->toArray()); 
                $shiping_address = \App\Models\UserAdress::get_address_details($key->address_id);
                $i++;
                $sheet1->setCellValue('A'.$i, 'Executed');
                $sheet1->setCellValue('B'.$i, $key->order_id);
                $sheet1->setCellValue('C'.$i, date('Y-m-d H:i:s',strtotime($key->created_at)));
                $sheet1->setCellValue('D'.$i, date('Y-m-d', strtotime($key->created_at . ' +2 days')));
                //$sheet1->setCellValue('E'.$i, $authorityId??"NV25GlPuOnQ=");
                $sheet1->setCellValue('E'.$i, "NV25GlPuOnQ=");
                $sheet1->setCellValue('F'.$i, 'NV25GlPuOnQ=');
                //$sheet1->setCellValue('G'.$i, $regionId??'NV25GlPuOnQ=');
                $sheet1->setCellValue('G'.$i, 'NV25GlPuOnQ=');
                //$sheet1->setCellValue('H'.$i, $city_id??'NV25GlPuOnQ=');
                $sheet1->setCellValue('H'.$i, 'NV25GlPuOnQ=');
                $sheet1->setCellValue('I'.$i, $shiping_address->latitude.",".$shiping_address->longitude);
                $sheet1->setCellValue('J'.$i, $key->customer->dial_code.$key->customer->phone);
                $sheet1->setCellValue('K'.$i, $key->store->name);
                $sheet1->setCellValue('L'.$i, $key->store->location_data->lattitude.",".$key->store->location_data->longitude);
                $sheet1->setCellValue('M'.$i, date('Y-m-d H:i:s', strtotime($key->created_at . ' +5 minutes')));
                $sheet1->setCellValue('N'.$i, $key->driver->residence_no??'1034899821');
                $sheet1->setCellValue('O'.$i, date('Y-m-d', strtotime($key->created_at . ' +2 days')));
                $sheet1->setCellValue('P'.$i, 'NV25GlPuOnQ=');
                $sheet1->setCellValue('Q'.$i, $key->grand_total);
                $sheet1->setCellValue('R'.$i, ($key->grand_total - $key->shipping_charge));
                $sheet1->setCellValue('S'.$i, $key->shipping_charge);
                $sheet1->setCellValue('T'.$i, $key->shipping_charge);
                $sheet1->setCellValue('U'.$i, '');
            }
        }
        
       // printr($list->toArray()); exit;
        

        $sheet1->getColumnDimension('A')->setWidth(40);
        $sheet1->getColumnDimension('B')->setWidth(40);
        $sheet1->getColumnDimension('C')->setWidth(40);
        $sheet1->getColumnDimension('D')->setWidth(30);
        $sheet1->getColumnDimension('E')->setWidth(40);
        $sheet1->getColumnDimension('F')->setWidth(40);
        $sheet1->getColumnDimension('G')->setWidth(40);
        $sheet1->getColumnDimension('H')->setWidth(30);
        $sheet1->getColumnDimension('I')->setWidth(30);
        $sheet1->getColumnDimension('J')->setWidth(40);
        $sheet1->getColumnDimension('K')->setWidth(40);
        $sheet1->getColumnDimension('L')->setWidth(40);
        $sheet1->getColumnDimension('M')->setWidth(40);
        $sheet1->getColumnDimension('N')->setWidth(30);
        $sheet1->getColumnDimension('O')->setWidth(40);
        $sheet1->getColumnDimension('P')->setWidth(30);
        $sheet1->getColumnDimension('Q')->setWidth(30);
        $sheet1->getColumnDimension('R')->setWidth(30);
        $sheet1->getColumnDimension('S')->setWidth(30);
        $sheet1->getColumnDimension('T')->setWidth(30);


        $date = date('d-m-y-'.substr((string)microtime(), 1, 8));
        $date = str_replace(".", "", $date);
        $filename = "recovery_template".$date.".xlsx";

        try {
            $writer = new Xlsx($spreadsheet);
            $writer->save($filename);
            $content = file_get_contents($filename);
        } catch(Exception $e) {
            exit($e->getMessage());
        }

        header("Content-Disposition: attachment; filename=".$filename);

        unlink($filename);
        exit($content);
    }
    
    private function get_city($region_id){
        $response = Http::post($this->api_base_url.'/api/Lookup/cities-list', [
            "credential"=> [
                    "companyName" => $this->credintials['company_name'],
                    "password"  => $this->credintials['password']
                ],
            "regionId"=>(string)$region_id
        ]);
        

        
        // Get the response body as a string
        $responseBody = $response->body();
        
        // Get the response JSON as an array
        $responseJson = $response->json();
        //printr($responseJson);
        // Check for a successful response
        if ($response->successful()) {
            if($responseJson['status']){
                if(!empty($responseJson['data'])){
                    return $responseJson['data'][0]['id'];
                }
            }
        } else {
            return "";
        }
    }
    private function get_authority(){
        $response = Http::post($this->api_base_url.'/api/Lookup/authorities-list', [
            "companyName" => $this->credintials['company_name'],
            "password"  => $this->credintials['password']
        ]);
        

        
        // Get the response body as a string
        $responseBody = $response->body();
        
        // Get the response JSON as an array
        $responseJson = $response->json();
        //printr($responseJson);
        // Check for a successful response
        if ($response->successful()) {
            if($responseJson['status']){
                if(!empty($responseJson['data'])){
                    return $responseJson['data'][0]['id'];
                }
            }
        } else {
            return "";
        }
    }
    private function get_region(){
        
        $response = Http::post($this->api_base_url.'/api/Lookup/regions-list', [
            "companyName" => $this->credintials['company_name'],
            "password"  => $this->credintials['password']
        ]);
        

        
        // Get the response body as a string
        $responseBody = $response->body();
        
        // Get the response JSON as an array
        $responseJson = $response->json();
        // printr($responseJson);
        // exit;
        // Check for a successful response
        if ($response->successful()) {
            if($responseJson['status']){
                if(!empty($responseJson['data'])){
                    return $responseJson['data'][0]['id'];
                }
            }
        } else {
            return "";
        }
    }
}
