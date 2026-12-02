<?php
/** Passive public homepage recognition; never fetches assets, login pages or application endpoints. */
require_once __DIR__.'/VtFramework.php';
class VtPublicFramework
{
    public const MODEL = 1;
    /** Independent public signals; all logos/names/categories come from the shared application registry. */
    private const SIGNATURES = [
        'wordpress'=>['generator'=>'^WordPress(?:\s|$)','discovery'=>'https://api\.w\.org/?','assets'=>['/wp-content/(?:themes|plugins)/','/wp-includes/']],
        'joomla'=>['generator'=>'^Joomla!(?:\s|$)','assets'=>['/media/(?:system|jui|vendor)/js/','/media/(?:system|jui)/css/'],'runtime'=>'\bJoomla\.(?:getOptions|setOptions|submitform|JText)\b'],
        'craft'=>['generator'=>'^Craft CMS(?:\s|$)','powered_by'=>'^Craft CMS(?:\s|$)'],
    ];
    private static function matches(string $pattern,string $value): bool {return preg_match('~'.$pattern.'~i',$value)===1;}
    private static function attributes(string $tag): array
    {
        preg_match_all('~([a-zA-Z][\w:-]*)\s*=\s*(?:"([^"]*)"|\x27([^\x27]*)\x27|([^\s>]+))~',$tag,$all,PREG_SET_ORDER|PREG_UNMATCHED_AS_NULL);$out=[];
        foreach($all as $m)$out[strtolower($m[1])]=html_entity_decode($m[2]??$m[3]??$m[4]??'',ENT_QUOTES|ENT_HTML5,'UTF-8');return $out;
    }
    public static function detect(string $body,array $headers=[],int $status=200): array
    {
        $unknown=VtFramework::result('unknown',[],null,0);$unknown['framework_scope']='public-observed';
        if($status<200||$status>=300)return $unknown;
        $headers=array_change_key_case($headers,CASE_LOWER);$type=strtolower((string)($headers['content-type']??''));
        if($type!==''&&!str_contains($type,'text/html')&&!str_contains($type,'application/xhtml+xml'))return $unknown;
        $body=substr($body,0,65536);$clean=preg_replace('~<!--.*?(?:-->|$)~s','',$body);
        $tags=preg_replace('~<(script|style)\b[^>]*>.*?</\1\s*>~is','',$clean);$generators=[];$assets=[];$discovery=[];
        preg_match_all('~<(?:meta|link|script)\b[^>]{0,4096}>~i',$clean,$all);
        // Generator/discovery tags inside script text must not become evidence.
        preg_match_all('~<(?:meta|link)\b[^>]{0,4096}>~i',$tags,$head);
        foreach($head[0] as $tag){$a=self::attributes($tag);if(stripos($tag,'<meta')===0&&strtolower($a['name']??'')==='generator')$generators[]=$a['content']??'';
            if(stripos($tag,'<link')===0&&isset($a['rel'],$a['href'])&&self::matches('https://api\.w\.org/?',$a['rel']))$discovery[]=$a['rel'];}
        foreach($all[0] as $tag){$a=self::attributes($tag);if(stripos($tag,'<script')===0&&isset($a['src']))$assets[]=$a['src'];elseif(stripos($tag,'<link')===0&&preg_match('/\bstylesheet\b/i',$a['rel']??''))$assets[]=$a['href']??'';}
        $hits=[];
        foreach(self::SIGNATURES as $id=>$rule){$e=[];$confidence=0;$version=null;
            foreach($generators as $generator)if(self::matches($rule['generator'],$generator)){$e[]='Public HTML generator: '.substr($generator,0,100);$confidence=95;if(preg_match('/\b(\d+(?:\.\d+){1,3})(?:\s|$)/',$generator,$v))$version=$v[1];}
            if(isset($rule['powered_by'])&&self::matches($rule['powered_by'],(string)($headers['x-powered-by']??''))){$e[]='Public response header: X-Powered-By: Craft CMS';$confidence=95;}
            if(isset($rule['discovery'])&&(self::matches(';\s*rel\s*=\s*["\x27]?https://api\.w\.org/?["\x27]?(?:[,;\s]|$)',(string)($headers['link']??''))||$discovery)){$e[]='Public WordPress REST API discovery link';$confidence=max($confidence,95);}
            $signals=0;foreach($rule['assets']??[] as $pattern){foreach($assets as $asset)if(self::matches($pattern,$asset)){$signals++;break;}}
            if($signals>=2){$e[]='Two independent public CMS asset paths';$confidence=max($confidence,$id==='wordpress'?90:75);}
            if($id==='joomla'&&$signals&&self::matches($rule['runtime'],$clean)){$e[]='Joomla runtime marker and core asset';$confidence=max($confidence,90);}
            // Generic Joomla directories alone are shared with other PHP applications.
            if($confidence<85)continue;
            $r=VtFramework::result($id,$e,$version,$confidence);$r['framework_scope']='public-observed';$hits[]=$r;
        }
        if(count($hits)!==1)return $unknown;return $hits[0]; // conflicting declarations stay Unknown
    }
}
