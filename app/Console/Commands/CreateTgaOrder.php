<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\User;
use App\Models\OrderModel;
use App\Models\UserDeligateServices;

class CreateTgaOrder extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'create:tga_order {id} {type}';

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
        $type = $this->argument("type");
        $authorityId = $this->get_authority();
        $regionId = $this->get_region();
        $city_id = $this->get_city($regionId);
        
        if($type == 'deligate'){
            $order = UserDeligateServices::find($id);
            // $input = [
            //     "credential"=> [
            //             "companyName" => $this->credintials['company_name'],
            //             "password"  => $this->credintials['password']
            //         ],
            //     "order"=>[
            //         "orderNumber"=> (string)$order->id,
            //         "authorityId" => (string)$authorityId,
            //         "deliveryTime"=>(string) date('Y-m-d H:i:s', strtotime('tomorrow')),
            //         "regionId"=>(string)$regionId,
            //         "cityId"=>(string)$city_id,
            //         "storetName"=> "Halol",
            //         "coordinates"=> "24.7842, 46.6453",
            //         "storeLocation"=> "24.751433, 46.740517",
            //          "categoryId"=>"NV25GlPuOnQ=",
            //          "orderDate"=>(string)date('Y-m-d H:i:s'), 
            //          "recipientMobileNumber"=> "966555555555 "
            //     ]
            // ];
            
            // $this->create_order($input);
            
            // $input = [
            //     "credential"=> [
            //             "companyName" => $this->credintials['company_name'],
            //             "password"  => $this->credintials['password']
            //         ],
            //     "referenceCode"=>"759804",
            //     "acceptanceDateTime"=>(string)date('Y-m-d H:i:s'),
            // ];
            // $this->accept_order($input);
            
            // $input = [
            //     "credential"=> [
            //             "companyName" => $this->credintials['company_name'],
            //             "password"  => $this->credintials['password']
            //         ],
            //     "referenceCode"=>"759804",
            //     "idNumber"=>"1034899821",
            // ];
            
            // $this->assign_order_to_driver($input);
            
            $input = [
                "credential"=> [
                        "companyName" => $this->credintials['company_name'],
                        "password"  => $this->credintials['password']
                    ],
                "orderExecutionData"=>[
                    "referenceCode"=>"759804",
                    "executionTime"=>(string) date('Y-m-d H:i:s', strtotime('tomorrow')),
                    "paymentMethodId"=> "NV25GlPuOnQ=",
                    "price"=>180.5,
                     "priceWithoutDelivery"=> 150.0,
                     "deliveryPrice"=> 30.5,
                     "driverIncome" => 20.0
                    ]
            ];
            
            $this->execute_order($input);
            
            
            

        }
        return 0;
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
    
    private function create_order($input){
        $response = Http::post($this->api_base_url.'/api/Order/create', $input);
        

        
        // Get the response body as a string
        $responseBody = $response->body();
        //printr($responseBody);
        // Get the response JSON as an array
        $responseJson = $response->json();
        printr($responseJson);
        
        // Check for a successful response
        if ($response->successful()) {
            // Handle the successful response
            if($responseJson['status']){
                if(!empty($responseJson['data'])){
                   
                }
            }
           
        } else {
            // Handle the error response
            echo "faild to register";
        }
    }
    
    private function accept_order($input){
        $response = Http::post($this->api_base_url.'/api/Order/accept', $input);
        

        
        // Get the response body as a string
        $responseBody = $response->body();
        //printr($responseBody);
        // Get the response JSON as an array
        $responseJson = $response->json();
        printr($responseJson);
        
        // Check for a successful response
        if ($response->successful()) {
            // Handle the successful response
            if($responseJson['status']){
                if(!empty($responseJson['data'])){
                   
                }
            }
           
        } else {
            // Handle the error response
            echo "faild to register";
        }
    }
    
    
    private function assign_order_to_driver($input){
        $response = Http::post($this->api_base_url.'/api/Order/assign-driver-to-order', $input);
        

        
        // Get the response body as a string
        $responseBody = $response->body();
        //printr($responseBody);
        // Get the response JSON as an array
        $responseJson = $response->json();
        printr($responseJson);
        
        // Check for a successful response
        if ($response->successful()) {
            // Handle the successful response
            if($responseJson['status']){
                if(!empty($responseJson['data'])){
                   
                }
            }
           
        } else {
            // Handle the error response
            echo "faild to register";
        }
    }
    
    private function execute_order($input){
        $response = Http::post($this->api_base_url.'/api/Order/execute', $input);
        

        
        // Get the response body as a string
        $responseBody = $response->body();
        //printr($responseBody);
        // Get the response JSON as an array
        $responseJson = $response->json();
        printr($responseJson);
        
        // Check for a successful response
        if ($response->successful()) {
            // Handle the successful response
            if($responseJson['status']){
                if(!empty($responseJson['data'])){
                   
                }
            }
           
        } else {
            // Handle the error response
            echo "faild to register";
        }
    }
}
