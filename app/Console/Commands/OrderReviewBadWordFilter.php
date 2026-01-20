<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Classes\BadWordFinder;
use Kreait\Firebase\Contract\Database;
use App\Models\OrderModel;

class OrderReviewBadWordFilter extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'bad_word:order_review {id}';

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

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $post_id = $this->argument('id');
        $post = OrderModel::with('user')->find($post_id);
        if($post->order_id){
            $badWordFinder = new BadWordFinder();
            $status = $badWordFinder->check_word($post->store_review);
            if($status == 1){
                $post->is_review_bad_word_exist = $badWordFinder->is_bad_word_exist;
                $cmnt = $post->store_review;
                foreach($badWordFinder->bad_words as $key){
                    $cmnt = str_ireplace($key,'***',$cmnt);
                }
                $post->store_review = $cmnt;
                $post->review_bad_words = implode(",",$badWordFinder->bad_words);
                //$post->active=0;
                $post->save();

                if($badWordFinder->is_bad_word_exist == 1){
                    $nottification_id = time();
                    if($post->user->firebase_user_key != ''){

                        $nodeData = [
                          'type'     => 'bad_word_order_review',
                          'post_id'  => $post->order_id,
                          'title'    => "You review cantain bad words ",
                          'description'=>"Hi your review cantain bad words",
                          'createdDate'     => $post->created_at,
                          'imageUrl' => '',
                          'time'    => $nottification_id
                        ];
                        $this->database->getReference('Nottifications/'.$post->user->firebase_user_key.'/'.$nottification_id.'/')->update($nodeData);
                    }
                    if($post->user->user_device_token != ''){
                        $ntype          = 'bad_word_order_review';
                        $title = "Bad word detected";
                        $description = "Your latest review cantains some bad words";
                        $res = send_multicast_notification([$post->user->user_device_token],
                                     [
                                         "title" => $title,
                                         "body" => $description,
                                         "icon" => 'myicon',
                                         "sound" => 'default',
                                         "click_action" => "EcomNotification",
                                     ],
                                     [
                                         "type" => $ntype,
                                         "notificationID" => $nottification_id,
                                         "imageURL" => '',
                                         "post_id"=>$post->order_id
                                     ]);
                        printr($res);
                    }
                }
            }
            
            
            $status = $badWordFinder->check_word($post->driver_review);
            if($status == 1){
                $post->is_review_bad_word_exist = $badWordFinder->is_bad_word_exist;
                $cmnt = $post->driver_review;
                foreach($badWordFinder->bad_words as $key){
                    $cmnt = str_ireplace($key,'***',$cmnt);
                }
                $post->driver_review = $cmnt;
                $post->driver_review_bad_words = implode(",",$badWordFinder->bad_words);
                //$post->active=0;
                $post->save();

                if($badWordFinder->is_bad_word_exist == 1){
                    $nottification_id = time();
                    if($post->user->firebase_user_key != ''){

                        $nodeData = [
                          'type'     => 'bad_word_order_driver_review',
                          'post_id'  => $post->order_id,
                          'title'    => "You review cantain bad words ",
                          'description'=>"Hi your review cantain bad words",
                          'createdDate'     => $post->created_at,
                          'imageUrl' => '',
                          'time'    => $nottification_id
                        ];
                        $this->database->getReference('Nottifications/'.$post->user->firebase_user_key.'/'.$nottification_id.'/')->update($nodeData);
                    }
                    if($post->user->user_device_token != ''){
                        $ntype          = 'bad_word_order_driver_review';
                        $title = "Bad word detected";
                        $description = "Your latest review cantains some bad words";
                        $res = send_multicast_notification([$post->user->user_device_token],
                                     [
                                         "title" => $title,
                                         "body" => $description,
                                         "icon" => 'myicon',
                                         "sound" => 'default',
                                         "click_action" => "EcomNotification",
                                     ],
                                     [
                                         "type" => $ntype,
                                         "notificationID" => $nottification_id,
                                         "imageURL" => '',
                                         "post_id"=>$post->order_id
                                     ]);
                        printr($res);
                    }
                }
            }
        }else{
            echo "invalid order0";
        }
        
        return 0;
    }
}
