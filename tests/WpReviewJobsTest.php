<?php
class pm_ApiCli {const RESULT_FULL=1;public static function callSbin($b,$args,$m){return ['stdout'=>json_encode($args[0]==='wp-review-list'?['jobs'=>[['domain'=>'owned.example','state'=>'running'],['domain'=>'other.example','state'=>'running']]]:['ok'=>true,'job'=>['domain'=>$args[1]]])];}}
require __DIR__.'/../plib/library/VtWpReviewJobs.php';
if(count(VtWpReviewJobs::jobs(['owned.example']))!==1||VtWpReviewJobs::jobs(['unowned.example'])!==[])throw new RuntimeException('Scope leaked');
if(empty(VtWpReviewJobs::enqueue('owned.example','cron')['ok']))throw new RuntimeException('Enqueue failed');
echo "WordPress job bridge filters monitor metadata to authorized domains\n";
