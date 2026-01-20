<?php

namespace App\Console\Commands;

use Doctrine\DBAL\Platforms\Keywords\DB2Keywords;
use Illuminate\Console\Command;
use DB;

class categoryTruncate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'category:truncate';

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
        DB::table('account_type')->where('id',1)->update([
            'name' => 'COMMERCIAL CENTERS'
        ]);
        //        DB::table('service_requests')->truncate();
    }
}
