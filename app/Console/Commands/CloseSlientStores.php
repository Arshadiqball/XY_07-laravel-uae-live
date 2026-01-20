<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Kreait\Firebase\Contract\Database;
use Carbon\Carbon;

class CloseSlientStores extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'close:silent_stores';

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
        //echo time();
        $twoHoursAgo = Carbon::now()->subHours(2)->timestamp;
        
        $data = $this->database->getReference('Users/')->orderByChild('last_login');
        $snapshot = $data->getSnapshot();
        $nodes = $snapshot->getValue();
        //echo "---";
       // echo count($nodes);
        
        $i=0;
        foreach($nodes as $user){
            
            if(isset($user['last_login']) && $user['last_login'] < $twoHoursAgo){
                //printr($user['last_login']);
                $item = \App\Models\User::find($user['user_id']);
                $item->hide_profile =1;
                $item->save();
                $i++;
                
            }
        }
        //echo "---";
        //echo $i;
        echo "--".strtotime("2024-06-01");
        // printr($nodes);
        //echo strtotime("2024-06-01 12:10:10");
        
        return 0;
    }
}
