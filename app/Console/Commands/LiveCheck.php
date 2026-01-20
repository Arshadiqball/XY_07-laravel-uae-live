<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Stories;
use Carbon\Carbon;
use Kreait\Firebase\Contract\Database;
class LiveCheck extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'live_check:firebase';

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
    public function __construct(Database $database)
    {
        parent::__construct();
        $this->database = $database;
    }
    // private $video_url  = "https://moda.uksouth.cloudapp.azure.com:8088/mrecord/";
    // private $hostUrl    = "http://moda.uksouth.cloudapp.azure.com:8087/v2/";
    // private $user_name  = "moda";
    // private $password   = 'moda@wowza@2022';
    // private $wowza_live_app = "moda-ll-stream";
    // private $default_server_name = "_defaultServer_";
    // private $v_hots = "_defaultVHost_";
    // private $instance = "_definst_";
    
    private $video_url  = "http://modauae.uaenorth.cloudapp.azure.com:8088/mrecordings/";
    private $hostUrl    = "http://modauae.uaenorth.cloudapp.azure.com:8087/v2/";
    private $user_name  = "moda";
    private $password   = 'admin';
    private $wowza_live_app = "moda-ll-stream";
    private $default_server_name = "_defaultServer_";
    private $v_hots = "_defaultVHost_";
    private $instance = "_definst_";
    
    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        //send_normal_SMS('919847823799','inner');
        //send_email("soorajsabu117@gmail.com","crn","cn");
        $this->execute_me();
        sleep(2);
        $this->execute_me();
        sleep(2);
        $this->execute_me();
        sleep(2);
        $this->execute_me();
        sleep(2);
        $this->execute_me();
        sleep(2);
        $this->execute_me();
        sleep(2);
        $this->execute_me();
        sleep(2);
        $this->execute_me();
        sleep(2);
        $this->execute_me();
        sleep(2);
        $this->execute_me();
        sleep(2);
        $this->execute_me();
        sleep(2);
        $this->execute_me();
        sleep(2);
        $this->execute_me();
        sleep(2);
        $this->execute_me();
        sleep(2);
        $this->execute_me();
        sleep(2);
        $this->execute_me();
        sleep(2);
        $this->execute_me();
        sleep(2);
        $this->execute_me();
        sleep(2);
        $this->execute_me();
        sleep(2);
        $this->execute_me();
        sleep(2);
        $this->execute_me();
        sleep(2);
        $this->execute_me();
        sleep(2);
        $this->execute_me();
        
        return 0;
    }
    
    public function execute_me(){
        //echo gmdate("Y-m-d H:i:s")."--";
        echo $check_datetime =gmdate("Y-m-d H:i:s", time() - 20); 
        $result = Stories::where(['is_live'=>1])->where('force_updated_at','!=',NULL)->where('force_updated_at','<',$check_datetime)->get();
       // printr($result->toArray()); 
        foreach($result as $item){
            $this->stop_live($item->channel_id);
        }
    }
    
    public function stop_live($channel_id){
        
          
        
          $post = Stories::where(['channel_id'=>$channel_id,'status'=>1])->orderBy('id','desc')->get()->first();
          if($post){
              $story = Stories::find($post->id);
              printr($story->toArray());
              $story->status = 0;
              $story->is_live = 2;
              $story->save();
              $this->emitSocketPush(['story_id'=>$post->id]);
          }
          
        //   $url ='http://livesoouq.com:5080/WebRTCAppEE/rest/v2/broadcasts/'.$channel_id;
        //   $ch = curl_init($url);
        //   // Setup request to send json via POST
        //   $input = [];
        //   $payload = json_encode($input);
        //   // Attach encoded JSON string to the POST fields
        //   //curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        //   //curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        //   curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "DELETE");
    
        //   // Set the content type to application/json
        //   curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    
        //   // Return response instead of outputting
        //   curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
        //   // Execute the POST request
        //   $result = curl_exec($ch);
    
        //   printr($result);
    
        //   //$response = namespacedXMLToArray($result);
        //   $response = json_decode($result);
        //   curl_close($ch);
          
          //exec("php ".base_path()."/artisan stop_recording:ant ".$story->channel_id." > /dev/null 2>&1 & ");
         // exit;

        //   $url = $this->hostUrl."servers/".$this->default_server_name."/vhosts/".$this->v_hots."/applications/".$this->wowza_live_app."/instances/".$this->instance."/streamrecorders/".$channel_id."/actions/stopRecording";

        //   $ch = curl_init($url);

        //   curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        //   curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
        //   //curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));

        //   $result = curl_exec($ch);
        //   $response = namespacedXMLToArray($result);
        //   curl_close($ch);
        //   $response=['success'=>"true"];
        //   if($response['success'] == "true"){
        //       //send_normal_SMS('closed','919847823799');
        //       $status = "1";
        //       $message = trans('validation.recording_stoped_for')." ".$channel_id;

        //       //for removing the item from story
        //       $story = Stories::find($post->id);
        //       $story->status = 0;
        //       $story->is_live = 2;
        //         // $url = "http://modauae.uaenorth.cloudapp.azure.com/mrecordings/".$channel_id.".mp4";
        //         // $contents = file_get_contents($url);
        //         // $name = substr($url, strrpos($url, '/') + 1);
        //         // if( \Storage::disk(config('global.upload_bucket'))->put(config('global.post_image_upload_dir').$name, $contents) ){
        //         //     $story->live_url = $name;
        //         // }
        //       $story->save();

        //       $story_data = Stories::where(['id'=>$post->id])->get()->first();
        //       //$o_data = convert_all_elements_to_string($story_data);

        //       $fb_user_refrence = $this->database->getReference('StopLiveList/'.$channel_id.'/')->push(['stoped'=>gmdate('Y-m-d H:i:s')]);

        //       //printr($fb_user_refrence);

        //       if( config('global.server_mode') == 'local'){
        //         //\Artisan::call('wowza:download '.$post->id);
        //       }else{
        //         //exec("php ".base_path()."/artisan wowza:download ".$post->id." > /dev/null 2>&1 & ");
        //       }
        //       $this->emitSocketPush(['story_id'=>$post->id]);
        //   }else{
        //       $message = trans('validation.faild_to_stop_recording');
        //   }
        //   echo $message;
    }
    private function emitSocketPush($data=[]){
      $url = 'http://localhost:8080/endStreamNotify';

      $ch = curl_init($url);
      // Setup request to send json via POST
      $input = $data;
      $payload = json_encode($input);
      // Attach encoded JSON string to the POST fields
      //curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
      curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);

      // Set the content type to application/json
      curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));

      // Return response instead of outputting
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

      // Execute the POST request
      $result = curl_exec($ch);

       //printr($result);

      //$response = namespacedXMLToArray($result);
      curl_close($ch);
      //return $response;

      // Close cURL resource

    }
}
