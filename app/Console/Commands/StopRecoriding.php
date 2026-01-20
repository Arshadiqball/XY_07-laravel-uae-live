<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Stories;

class StopRecoriding extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'stop_recording:ant {channel_id}';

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
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $channel_id = $this->argument('channel_id');
        $story = Stories::where(['channel_id'=>$channel_id])->get()->first();
        $url ='http://livesoouq.com:5080/WebRTCAppEE/rest/v2/vods/'.$story->channel_key;
        $ch = curl_init($url);
          // Setup request to send json via POST
          $input = [];
          $payload = json_encode($input);
          // Attach encoded JSON string to the POST fields
          //curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
          //curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
          curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "DELETE");
    
          // Set the content type to application/json
          curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    
          // Return response instead of outputting
          curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
          // Execute the POST request
          $result = curl_exec($ch);
    
           //printr($result);
    
          //$response = namespacedXMLToArray($result);
          $response = json_decode($result);
          curl_close($ch);
          print_r($response);
          //return $response;
        return 0;
    }
}
