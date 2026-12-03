<?php
require_once __DIR__.'/../plib/library/VtSettings.php';
foreach ([1/120,0.1,0.5,1,1.5,6.5,7,'0.5','7'] as $value) {
    if(VtSettings::cacheDays($value)!==(float)$value)throw new RuntimeException('Cache duration changed');
}
foreach ([-0.5,0,1/240,7.5,30,'','bad',[],INF,NAN] as $value) {
    try{VtSettings::cacheDays($value);throw new RuntimeException('Accepted invalid cache duration');}
    catch(InvalidArgumentException $expected){}
}
echo "Cache duration: 12-minute minimum, fractional days, limits and invalid values passed\n";
