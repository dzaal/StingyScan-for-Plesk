<?php
/** Local translation catalogs; no text, account data or scan output is sent to a translation service. */
class VtI18n
{
    public const LANGUAGES = ['en','nl','de','fr','es','it','tr'];
    private static array $catalogs = [];

    /** Inline runtime avoids execution-order races when Plesk injects the extension view. */
    public static function runtime(): string
    {
        foreach ([__DIR__.'/i18n.js', dirname(__DIR__,2).'/htdocs/js/i18n.js'] as $path) {
            if (is_readable($path)) return (string)file_get_contents($path);
        }
        // Translation failure must never prevent update discovery or the rest of the dashboard.
        return 'window.StingyI18n={create:function(){return {language:"en",literal:function(v){return v},text:function(v){return v},format:function(s,p){return s.replace(/\\{(\\w+)\\}/g,function(m,k){return p[k]===undefined?m:p[k]})}}}};';
    }

    public static function detect(?string $plesk = null, ?string $accept = null): string
    {
        if ($plesk === null && class_exists('pm_Locale')) {
            try { $plesk = pm_Locale::getCode(); } catch (Throwable $e) {}
        }
        if ($plesk && ($lang = self::supported($plesk))) return $lang;
        $choices=[];
        foreach (explode(',', $accept ?? ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '')) as $i=>$entry) {
            $parts=explode(';',trim($entry)); $q=1.0;
            foreach (array_slice($parts,1) as $parameter) if (preg_match('/^q=([0-9.]+)$/',trim($parameter),$m)) $q=(float)$m[1];
            if ($q>0 && ($lang=self::supported($parts[0]))) $choices[]=['lang'=>$lang,'q'=>$q,'i'=>$i];
        }
        usort($choices,fn($a,$b)=>($b['q']<=>$a['q'])?:($a['i']<=>$b['i']));
        return $choices[0]['lang'] ?? 'en';
    }
    public static function supported(string $value): ?string
    {
        $base=strtolower(explode('-',str_replace('_','-',trim($value)))[0]);
        return in_array($base,self::LANGUAGES,true)?$base:null;
    }
    public static function catalog(?string $language = null): array
    {
        $language=self::supported($language ?? self::detect()) ?? 'en';
        if (!isset(self::$catalogs[$language])) {
            $path=dirname(__DIR__).'/locales/'.$language.'.json';
            self::$catalogs[$language]=json_decode((string)@file_get_contents($path),true) ?: [];
        }
        return self::$catalogs[$language];
    }
    public static function text(string $text, array $params = [], ?string $language = null): string
    {
        $key=preg_replace('/\s+/u',' ',trim($text));
        $translated=self::catalog($language)[$key] ?? $key;
        $out=preg_replace_callback('/^(\s*)(.*?)(\s*)$/su',fn($m)=>$m[1].$translated.$m[3],$text);
        foreach ($params as $key=>$value) $out=str_replace('{'.$key.'}',(string)$value,$out);
        return $out;
    }
    public static function htmlText(string $text, ?string $language = null): string
    {
        return htmlspecialchars(self::text(html_entity_decode($text,ENT_QUOTES|ENT_HTML5,'UTF-8'),[],$language),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    }
}
