<?php
/** Server-wide native scanner policy. Enabled is deliberately not configurable. */
class VtNativeFilePolicy
{
    public static function profiles(): array
    {
        return [
            'quick'=>['entries'=>100000,'files'=>10000,'bytes'=>67108864,'seconds'=>30,'file_bytes'=>2097152,'depth'=>12],
            'balanced'=>['entries'=>250000,'files'=>50000,'bytes'=>268435456,'seconds'=>90,'file_bytes'=>8388608,'depth'=>20],
            'thorough'=>['entries'=>500000,'files'=>75000,'bytes'=>536870912,'seconds'=>180,'file_bytes'=>8388608,'depth'=>30],
        ];
    }
    public static function profile($value): string{return is_string($value)&&isset(self::profiles()[$value])?$value:'balanced';}
    public static function concurrency($value): int{return is_scalar($value)&&preg_match('/^[1-4]$/D',(string)$value)?(int)$value:1;}
    /** CPU budget of one scan in percent of a core: 10–100, in steps of 10 */
    public static function cpu($value): int{return is_numeric($value)?max(10,min(100,(int)round(((int)$value)/10)*10)):100;}
    /** Disk read limit of one scan in MB/s; 0 is unlimited */
    public const IO_STEPS=[1,2,5,10,20,50,100,0];
    public static function io($value): int{$v=is_numeric($value)?(int)$value:0;return in_array($v,self::IO_STEPS,true)?$v:0;}
    public static function describe(array $settings,array $feed=[]): array
    {
        $profile=self::profile($settings['native_profile']??'balanced');
        return ['enabled'=>true,'concurrency'=>self::concurrency($settings['native_concurrency']??1),'cpu'=>self::cpu($settings['native_cpu']??100),'io'=>self::io($settings['native_io']??0),'profile'=>$profile,'limits'=>self::profiles()[$profile],
            'abusech'=>(bool)($settings['native_abusech']??true),'maldet'=>(bool)($settings['native_maldet']??false),'clamav'=>(bool)($settings['native_clamav']??false),'review_encoded_php'=>(bool)($settings['native_review_encoded_php']??true),'skip_media'=>(bool)($settings['native_skip_media']??false),
            'feed_available'=>!empty($feed['enabled'])&&!empty($feed['count']),'feed_count'=>(int)($feed['count']??0),'feed_updated'=>(int)($feed['updated']??0),'profiles'=>self::profiles()];
    }
    /** $signatures: the Maldet/ClamAV index (VtNativeSignatures) when one of those sources is on */
    public static function limits(array $settings,array $feed=[],?callable $lookup=null,$signatures=null): array
    {
        $d=self::describe($settings,$feed);$revision=json_encode([$d['profile'],$d['review_encoded_php'],$d['abusech'],$feed['snapshot']??'',$feed['source']??'',$d['feed_available'],$signatures?$signatures->revision():'']);
        return $d['limits']+['concurrency'=>$d['concurrency'],'cpu'=>$d['cpu'],'io'=>$d['io'],'profile'=>$d['profile'],'review_encoded_php'=>$d['review_encoded_php'],'threat_revision'=>hash('sha256',$revision),'lookup'=>$d['abusech']?$lookup:null,'signatures'=>$signatures];
    }
}
