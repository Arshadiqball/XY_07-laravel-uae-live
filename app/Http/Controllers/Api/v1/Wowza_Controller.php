<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Stories;
use App\Models\BroadCastHours;
use Validator;
use GuzzleHttp\Client as GuzzleClient;
use Kreait\Firebase\Contract\Database;
class Wowza_Controller extends Controller
{
    //
    public $lang = '';
    public function __construct(Database $database,Request $request)
    {
        $this->database = $database;
        if(isset($request->lang)) {
          \App::setLocale($request->lang);
        }
        $this->lang = \App::getLocale();
    }
    private $video_url  = "http://modauae.uaenorth.cloudapp.azure.com:8088/mrecordings/";
    private $hostUrl    = "http://modauae.uaenorth.cloudapp.azure.com:8087/v2/";
    private $user_name  = "moda";
    private $password   = 'admin';
    private $wowza_live_app = "moda-ll-stream";
    private $default_server_name = "_defaultServer_";
    private $v_hots = "_defaultVHost_";
    private $instance = "_definst_";


    private function validateAccesToken($access_token){

      $user = User::where(['user_access_token'=>$access_token])->get();

      if($user->count() == 0){
         http_response_code(401);
              echo json_encode([
                    'status' => "0",
                    'message' => trans('validation.invalid_login'),
                    'oData' => (object)[],
                    'errors' => (object)[]
                ]);
                exit;

      }else{
          $user=$user->first();
          if($user->active == 1){
            return $user->id;
          }else{
              http_response_code(401);
              echo json_encode([
                    'status' => "0",
                    'message' => trans('validation.invalid_login'),
                    'oData' => (object)[],
                    'errors' => (object)[]
                ]);
                exit;
              return response()->json([
                    'status' => "0",
                    'message' => trans('validation.invalid_login'),
                    'oData' => (object)[],
                    'errors' => (object)[]
                ], 401);
                exit;
          }
      }
    }

    private function sendRequestToWowza($data=[],$url='http://livesoouq.com:5080/WebRTCAppEE/rest/v2/broadcasts/create'){
      //$url = $this->hostUrl."servers/".$this->default_server_name."/vhosts/".$this->v_hots."/applications/".$this->wowza_live_app."/instances/".$this->instance."/streamrecorders/".$data['recorderName'];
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
      $response = json_decode($result);
      curl_close($ch);
      return $response;

      // Close cURL resource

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
     private function emitSocketPushStart($data=[]){
      $url = 'http://localhost:8080/startStreamNotify';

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
    public function start_live(REQUEST $request){
        $status   = "0";
        $message  = "";
        $o_data   = [];
        $errors   = [];

        // $validator = Validator::make($request->all(), [
        //     'access_token' => 'required',
        //     'channel_id' => 'required',
        //     'broadcast_key'=>'required',
        //     'thumb_image'  => 'required|mimes:png,jpeg,jpg'
        // ]);

        $rules = [
          'access_token' => 'required',
            'channel_id' => 'required',
            'broadcast_key'=>'required',
            'thumb_image'  => 'required|mimes:png,jpeg,jpg'
        ];
        $messages = [
            'access_token.required' => trans('validation.access_token_required'),
            'channel_id.required' => trans('validation.channel_id_required'),
            'broadcast_key.required' => trans('validation.broadcast_key_required'),
            'thumb_image.required' => trans('validation.thumb_image_required'),
        ];
        $validator = Validator::make($request->all(),$rules,$messages);

        if ($validator->fails()) {
            $status = "0";
            $message = trans('validation.validation_error_occured');
            $errors = $validator->messages();
        }else{
          $user_id = $this->validateAccesToken($request->access_token);
          $user_row = User::where(['id'=>$user_id])->get()->first();


          $channel_id = $request->channel_id;
          $channel_key = $request->broadcast_key;
          $zoom       = (int) $request->zoom;
          $br_width   = (string) $request->br_width;
          $br_height  = (string) $request->br_height;
          if(!empty($channel_id) && !empty($user_row) && !empty($channel_key) ) {
                // $recordName                 = $channel_id;
                // $instanceName               = "_definst_";
                // $recorderState              = "Waiting for stream";
                // $defaultRecorder            = true;
                // $segmentationType           = "None";
                // $outputPath                 = "/var/www/html/mrecordings";
                // $baseFile                   = $channel_id.".mp4";
                // $fileFormat                 = "MP4"; // or FLV
                // $fileVersionDelegateName    = "com.wowza.wms.livestreamrecord.manager.StreamRecorderFileVersionDelegate";
                // $fileTemplate               = "";//"${BaseFileName}_${RecordingStartTime}_${SegmentNumber}";
                // $segmentDuration            = "900000";
                // $segmentSize                = "10485760";
                // $segmentSchedule            = "";
                // $recordData                 = true;
                // $startOnKeyFrame            = true;
                // $splitOnTcDiscontinuity     = false;
                // $option                     = "Version existing file";

                // $moveFirstVideoFrameToZero  = true;
                // $currentSize                = 0;
                // $currentDuration            = 0;
                // $recordingStartTime         = "";
                // $w_input = [
                //     'recorderName'      => $channel_id,
                //     'instanceName'      => '_definst_',
                //     'recorderState'     => 'Waiting for stream',
                //     'defaultRecorder'   => true,
                //     'segmentationType'  => 'None',
                //     'outputPath'        => '/var/www/html/mrecordings',
                //     'baseFile'          => $channel_id.'.mp4',
                //     'fileFormat'        => 'MP4',
                //     'fileVersionDelegateName'=>'com.wowza.wms.livestreamrecord.manager.StreamRecorderFileVersionDelegate',
                //     'fileTemplate'      => "",
                //     'segmentDuration'   => 900000,
                //     'segmentSize'       => 10485760,
                //     'segmentSchedule'   => "0 * * * * *",
                //     'recordData'        => true,
                //     'startOnKeyFrame'   => true,
                //     'splitOnTcDiscontinuity'=> false,
                //     'backBufferTime'    => 0,
                //     'option'            => 'Version existing file',
                //     'moveFirstVideoFrameToZero'=>false,
                //     'currentSize'       => 0,
                //     'currentDuration'   => 0,
                //     'recordingStartTime'=> ""
                // ];
                
                $w_input = [
                     "streamId"              => $channel_id,
                     "status"                => "finished",
                      "playListStatus"       => "finished",
                      "type"                 => "liveStream",
                      "publishType"          => "WebRTC",
                      "name"                 => $channel_id,
                      "description"          => "webrtc stream from api",
                      "publish"              => false,
                      "date"                 => 0,
                      "plannedStartDate"     => 0,
                      "plannedEndDate"       => 0,
                      "duration"             => 0,
                      "publicStream"         => true,
                      "is360"                => true,
                      "listenerHookURL"      => "string",
                      "category"             => "livemarket stream",
                      "speed"                => 0,
                      "mp4Enabled"           => 1,
                      "webMEnabled"          => 0,
                      "expireDurationMS"     => 0,
                      "zombi"                => true,
                      "pendingPacketSize"    => 0,
                      "hlsViewerCount"       => 0,
                      "dashViewerCount"      => 0,
                      "webRTCViewerCount"    => 0,
                      "rtmpViewerCount"      => 0,
                      "startTime"            => 0,
                      "receivedBytes"        => 0,
                      "bitrate"              => 0,
                      "absoluteStartTimeMs"  => 0,
                      "webRTCViewerLimit"    => 0,
                      "hlsViewerLimit"       => 0,
                      "dashViewerLimit"      => 0,
                      "currentPlayIndex"     => 0,
                      "updateTime"           => 0
                ];



                //$obj_response = $this->sendRequestToWowza($w_input,'http://livesoouq.com:5080/WebRTCAppEE/rest/v2/broadcasts/create?autoStart=false');
                //printr($obj_response->message); exit;
                //$obj_response=['success'=>"true"];
                //if($obj_response){
                if(true){
                    if(true){
                        $post = new Stories();
                        $post->caption = '';
                        $post->user_id = $user_id;
                        $post->status  = 1;
                        $post->created_at =  gmdate('Y-m-d H:i:s');
                        $post->is_live = 1;
                        $post->live_url = '';
                        $post->channel_id = $channel_id;
                        $post->width    = $br_width;
                        $post->height   = $br_height;
                        $post->channel_key = $channel_key;

                        if($file = $request->file("thumb_image")){
                          $dir = config('global.upload_path')."/".config('global.post_image_upload_dir');
                          $file_name = time().uniqid().".".$file->getClientOriginalExtension();
                          $file->storeAs(config('global.post_image_upload_dir'),$file_name,config('global.upload_bucket'));
                          $post->path = $file_name;
                        }
                        $post->save();
                        if($post->id > 0){
                            $status = "1";
                            $message = "live started".$post->id;
                            $o_data['story_id'] = (string)$post->id;
                            
                            if( config('global.server_mode') == 'local'){
                              \Artisan::call('send_nottification:live_story '.$post->id);
                              \Artisan::call('firebase:save_live_story '.$post->id);
                            }else{
                              exec("php ".base_path()."/artisan send_nottification:live_story ".$post->id." > /dev/null 2>&1 & ");
                              exec("php ".base_path()."/artisan firebase:save_live_story ".$post->id." > /dev/null 2>&1 & ");
                              exec("php ".base_path()."/artisan wowza:download ".$post->id." > /dev/null 2>&1 & ");
                            }
                            $this->emitSocketPushStart(['story_id'=>$post->id]);
                        }else{
                            $message = "unable to save";
                        }
                    }else{
                        $message = trans('validation.response_faild_from_streeming_engine');
                    }
                }else{
                    $message = trans('validation.unable_to_start_recording');
                }

          }
          else{
              $message = trans('validation.sometheing_went_wrong_in_basic_fetch_data');
          }
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);

    }
    public function stop_recording(REQUEST $request){
        $status   = "0";
        $message  = "";
        $o_data   = [];
        $errors   = [];

        // $validator = Validator::make($request->all(), [
        //     'access_token' => 'required',
        //     'channel_id' => 'required'
        // ]);

        $rules = [
          'access_token' => 'required',
          'channel_id' => 'required',
        ];
        $messages = [
            'access_token.required' => trans('validation.access_token_required'),
            'channel_id.required' => trans('validation.channel_id_required'),
        ];
        $validator = Validator::make($request->all(),$rules,$messages);

        if ($validator->fails()) {
            $status = "0";
            $message = trans('validation.validation_error_occured');
            $errors = $validator->messages();
        }else{
          $user_id = $this->validateAccesToken($request->access_token);
          $channel_id = $request->channel_id;
          $post = Stories::where(['channel_id'=>$channel_id])->get()->first();

          //$response =  $this->sendRequestToWowza([],'https://livesoouq.com:5080/WebRTCAppEE/rest/v2/broadcasts/'.$channel_id.'/stop');
          //printr($response);
          //$response=['success'=>"true"];
          //if(isset($response->success) && $response->success == true){
          if(true) {
              $status = "1";
              $message = trans('validation.recording_stoped_for')." ".$channel_id;

              //for removing the item from story
              $story = Stories::find($post->id);
              $story->status = 0;
              $story->is_live = 2;
                // $url = "http://modauae.uaenorth.cloudapp.azure.com/mrecordings/".$channel_id.".mp4";
                // $contents = file_get_contents($url);
                // $name = substr($url, strrpos($url, '/') + 1);
                // if( \Storage::disk(config('global.upload_bucket'))->put(config('global.post_image_upload_dir').$name, $contents) ){
                //     $story->live_url = $name;
                // }
              $story->save();

              $story_data = Stories::where(['id'=>$post->id])->get()->first();
              $story_data->live_url ='https://livesoouq.com:5443/WebRTCAppEE/streams/'. $channel_id .'.mp4';
              $o_data = convert_all_elements_to_string($story_data);
              $o_data->live_url ='https://livesoouq.com:5443/WebRTCAppEE/streams/'. $channel_id .'.mp4';
              //$post["live_url"] = 'https://livesoouq.com:5443/WebRTCAppEE/streams/'. $channel_id .'.mp4';

              $fb_user_refrence = $this->database->getReference('StopLiveList/'.$channel_id.'/')->push(['stoped'=>gmdate('Y-m-d H:i:s')]);

              //printr($fb_user_refrence);

              if( config('global.server_mode') == 'local'){
                //\Artisan::call('wowza:download '.$post->id);
              }else{
                //exec("php ".base_path()."/artisan wowza:download ".$post->id." > /dev/null 2>&1 & ");
              }
              $this->emitSocketPush(['story_id'=>$post->id]);
          }else{
              $message = trans('validation.faild_to_stop_recording');
          }
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    
    public function store_broadcast_hours(REQUEST $request){
        $status   = "0";
        $message  = "";
        $o_data   = [];
        $errors   = [];

        $rules = [
          'access_token' => 'required',
          'channel_id' => 'required',
          'minites'=>'required'
        ];
        $messages = [
            'access_token.required' => trans('validation.access_token_required'),
            'channel_id.required' => trans('validation.channel_id_required'),
        ];
        $validator = Validator::make($request->all(),$rules,$messages);

        if ($validator->fails()) {
            $status = "0";
            $message = trans('validation.validation_error_occured');
            $errors = $validator->messages();
        }else{
          $user_id = $this->validateAccesToken($request->access_token);
          $channel_id = $request->channel_id;
          $post = Stories::where(['channel_id'=>$channel_id])->get()->first();
            
            $cashier = User::where(['parent_user_id'=>$user_id,'is_default_cashier'=>1])->get();
            if($cashier->count() > 0){
                $user_id = $cashier->first()->id;
                $hour = new BroadCastHours();
                $hour->channel_id = $channel_id;
                $hour->user_id = $user_id;
                $hour->storie_id = $post->id;
                $hour->active_minites = $request->minites;
                $hour->created_at = gmdate('Y-m-d H:i:s');
                $hour->updated_at = gmdate('Y-m-d H:i:s');
                $hour->save();
                $status = "1";
                $message = "Hours noted successfully";
            }else{
                $message = "no cashier added";
            }
          
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    
    public function start_live_test(REQUEST $request){
       $channel_id = $this->input->post('channel_id');
       $user_id    = (int) $this->input->post('user_id');

       $zoom       = (int) $this->input->post('zoom');
       $br_width   = (string) $this->input->post('br_width');
       $br_height  = (string) $this->input->post('br_height');
         $wowza_live_app = "moda-ll-stream";//"teyaar_live";
     $recordingServerUrl = "https://moda.uksouth.cloudapp.azure.com/";
        $settings = new \Com\Wowza\Entities\Application\Helpers\Settings();
            $settings->setHost("https://moda.uksouth.cloudapp.azure.com/");
            $settings->setUsername('moda');
            $settings->setPassword('moda@wowza@2022');

            // Connect to the server or deal with statistics NOTICE THE CAPS IN COM AND WOWZA
            // $server = new Com\Wowza\Server($setup);
            // $sf = new Com\Wowza\Statistics($setup);
            // $response = $sf->getServerStatistics($server);



            $sf = new \Com\Wowza\Recording($settings, $wowza_live_app);
            printr($sf);
    }
}
