<?php
use App\Services\FirebaseAuthService;
 function headers() {
     $service = new FirebaseAuthService();
     $access_token =  $service->getAccessToken();
    // echo $access_token; exit;
    return array(
        "Authorization: Bearer ".$access_token, //.config('firebase.FIREBASE_AUTH_KEY'),
        "Content-Type: application/json"

    );
}

// function headers() {
//   return array(
//       "Authorization: key= AAAA5DleGXo:APA91bH3LQPqEV0-Z06N0rSR_k_b-0pxbsgu6c8uXHSomx-rOiLby3RC25tzHTnkATMDHCVWyiqk5CT6zJ9gpUdtqZSpKsZRg7JwMqv_im1e6d5-UXBjg0X-HX03eUj5g4rwlgIhC8Gc",
//       "Content-Type: application/json",
//       "project_id: livemarket-bbbd6"

//   );
// }
 function send_single_notification($fcm_token, $notification, $data, $priority = 'high') {
    $fields = array(
        'notification' => $notification,
        'data'=>$data,
        'content_available' => true,
        'priority' =>  $priority,
        'to' => $fcm_token
    );

    if ( $curl_response =  send(json_encode($fields), 'https://fcm.googleapis.com/v1/projects/' . env('FIREBASE_PROJECT_ID') . '/messages:send') ) {
        return json_decode($curl_response);
    }
    else
        return false;
}

 function send_multicast_notification($fcm_tokens, $notification, $data, $priority = 'high') {
    $fields = array(
        'notification' => $notification,
        'data'=>$data,
        'content_available' => true,
        'priority' =>  $priority,
        'registration_ids' => $fcm_tokens
    );

    if ( $curl_response=send(json_encode($fields), 'https://fcm.googleapis.com/v1/projects/' . env('FIREBASE_PROJECT_ID') . '/messages:send') ) {
        return json_decode($curl_response);
    }
    else
        return false;
}

 function send_notification($notification_key, $notification, $data, $priority = 'high') {
    $fields = array(
        'notification' => $notification,
        'data'=>$data,
        'content_available' => true,
        'priority' =>  $priority ,
        'to' => $notification_key
    );

    if ( $curl_response=send(json_encode($fields), 'https://fcm.googleapis.com/v1/projects/' . env('FIREBASE_PROJECT_ID') . '/messages:send') ) {
        return json_decode($curl_response);
   }
   else
        return false;

}

 function send($fields,  $url ="", $headers = array() ) {
     
     $fields = json_decode($fields);
     $dData = (array)$fields->data;

    if(empty($url)) $url = FIREBASE_URL;
    
    //echo $url; exit;

    $headers = array_merge(headers(), $headers);
    //printr($headers);
    $ch = curl_init();

    if (!$ch)  {
        $curl_error = "Couldn't initialize a cURL handle";
        return false;
    }

    curl_setopt($ch, CURLOPT_URL,$url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    //curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    //curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    //curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
    if(isset($fields->to)){
        $payload = json_encode([
            'message' => [
                'token' => $fields->to,
                'notification' => [
                                "title" => $fields->notification->title,
                                "body" => $fields->notification->body
                            ],
                'data' =>convert_all_elements_to_string_data($dData),
            ],
        ]);
    }else{
        $payload = json_encode([
            'message' => [
                'registration_ids' => $fields->registration_ids,
                'notification' => [
                                "title" => $fields->notification->title,
                                "body" => $fields->notification->body
                            ],
                'data' =>convert_all_elements_to_string_data($dData),
            ],
        ]);
    }
    
    //echo $payload; exit;
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);

    $curl_response = curl_exec($ch);
       // printr($curl_response);
    if(curl_errno($ch))
        $curl_error = curl_error($ch);

    if ($curl_response == FALSE) {
        return false;
    }
    else {
        $curl_info = curl_getinfo($ch);
        //printr($curl_info);
        curl_close($ch);
        return $curl_response;
    }

}
function convert_all_elements_to_string_data($data = null, $emptyArrayShouldBeObject = false)
{
    if ($data != null) {
        array_walk_recursive($data, function (&$value, $key) use ($emptyArrayShouldBeObject) {
            if (!is_object($value)) {
                if ($value) {
                    $value = (string) $value;
                } else {
                    $value = (string) $value;
                }
            } else {
                $json = json_encode($value);
                $array = json_decode($json, true);

                array_walk_recursive($array, function (&$obj_val, $obj_key) use ($emptyArrayShouldBeObject) {
                    $obj_val = (string) $obj_val;
                });

                if (!empty($array)) {
                    $json = json_encode($array);
                    $value = json_decode($json);
                } else {
                    if ($emptyArrayShouldBeObject) {
                        $value = (object)[];
                    } else {
                        $value = [];
                    }
                }
            }
        });
    }
    return $data;
}

if (!function_exists('getUserId')) {
    function getUserId($access_token)
    {
        $user_id = 0;
        $user = \App\Models\User::where(['user_access_token' => $access_token])->where('user_access_token', '!=', '')->get();
        if ($user->count() > 0) {
            $user_id = $user->first()->id;
        }

        return $user_id;
    }
}
?>
