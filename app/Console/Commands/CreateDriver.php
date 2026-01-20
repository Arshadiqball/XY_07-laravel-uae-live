<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\User;
class CreateDriver extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'create:driver {id}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public $credintial;
    public $api_base_url;
    public function __construct()
    {
        parent::__construct();
        $this->credintials = config('global.delivery_integration');
        $this->api_base_url=$this->credintials['api_base_url'];
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $id = $this->argument("id");
        $user =  User::find($id);
        if(!$user){
            echo "invalid driver"; exit;
        }
        
        // if($user->tga_driver_identity_type_id != ''){
        //     echo "alreday processd"; exit;
        // }
        
        $identityTypeId =  $this->get_identity_type();
        $region_id = $this->get_region(); 
        $car_type_id = $this->get_car_type();
        $city_id=$this->get_city($region_id); 
        $input = [
            "credential"=> [
                    "companyName" => $this->credintials['company_name'],
                    "password"  => $this->credintials['password']
                ],
            "driver"=>[
                "identityTypeId"=> (string)$identityTypeId,
                "idNumber" => (string)$user->residence_no,
                "dateOfBirth"=>"19850226",//(string)date('Ymd',strtotime($user->dob)),
                "registrationDate"=>(string)$user->created_at,
                "mobile"=>(string)"0".$user->phone,
                "regionId"=> (string)$region_id,
                "carTypeId"=>(string)$car_type_id,
                "cityId"=>(string)$city_id,
                "carNumber"=>"7404RUA",
                "vehicleSequenceNumber"=>"RUA"
            ]
        ];
        printr($input);
        $response = Http::post($this->api_base_url.'/api/Driver/create', $input);
        

        
        // Get the response body as a string
        $responseBody = $response->body();
        //printr($responseBody);
        // Get the response JSON as an array
        $responseJson = $response->json();
        printr($responseJson);
        
        $user->tga_response = $responseBody;
        $user->save();
        // Check for a successful response
        if ($response->successful()) {
            // Handle the successful response
            if($responseJson['status']){
                if(!empty($responseJson['data'])){
                    $user->tga_driver_ref_id =  $responseJson['data']['refrenceCode'];
                    $user->tga_driver_identity_type_id =  $responseJson['data']['identityTypeId'];
                    $user->save();
                    
                }
            }
           
        } else {
            // Handle the error response
            echo "faild to register";
        }

        return 0;
    }
    
    
    private function get_identity_type(){
        $response = Http::post($this->api_base_url.'/api/Lookup/identity-types-list', [
            "companyName" => $this->credintials['company_name'],
            "password"  => $this->credintials['password']
        ]);
        

        
        // Get the response body as a string
        $responseBody = $response->body();
        
        // Get the response JSON as an array
        $responseJson = $response->json();
        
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
    
    private function get_car_type(){
        $response = Http::post($this->api_base_url.'/api/Lookup/car-types-list', [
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
    
    
    
    
}
