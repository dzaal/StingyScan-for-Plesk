<?php
require_once __DIR__.'/../plib/library/VtSchedule.php';
require_once __DIR__.'/../plib/library/VtCronForecast.php';
date_default_timezone_set('Europe/Amsterdam');
function check($now,$time,$expected){$actual=VtCronForecast::nextRun($time,strtotime($now));if($actual!==strtotime($expected))throw new RuntimeException(date('c',$actual).' != '.$expected);}
check('2026-12-03 02:00','03:00','2026-12-03 03:00');
check('2026-12-03 03:00','03:00','2026-12-04 03:00');
check('2026-12-31 23:30','00:00','2027-01-01 00:00');
check('2026-03-28 23:00','03:00','2026-03-29 03:00');
check('2026-10-24 23:00','03:00','2026-10-25 03:00');
echo "Next cron: server timezone, midnight/year rollover and daylight saving passed\n";
