from pathlib import Path
import subprocess,unittest
ROOT=Path(__file__).resolve().parents[1]
class DrWebTest(unittest.TestCase):
 def test_legacy_read_only_scan(self):
  source=(ROOT/'sbin/site-scan').read_text()
  start=source.index('function drweb_detect()')
  end=source.index('/**',source.index('function drweb_scan(',start))
  php='''<?php namespace Fixture;
const TIMEOUT=60;
function is_executable($p){return $p==='/opt/drweb/drweb';}
function bin_path($b){return '';}
function shell_exec($cmd){return 'Dr.Web 6.0';}
function count_files($root){return 10;}
function progress($done,$total){}
function exec($cmd,&$lines,&$code){
 foreach(['-ni','-cu-','-ic-','-sp-','-fl-'] as $flag)if(strpos($cmd,$flag)===false)throw new \\Exception('Missing read-only flag');
 $lines=['/site/bad.php infected [virus] PHP.Test','/other/no.php infected [virus] Outside'];$code=1;
}
'''+source[start:end]+'''
$s=drweb_detect();if(!$s['legacy']||$s['bin']!=='/opt/drweb/drweb')throw new \\Exception('Legacy detection failed');
$r=drweb_scan($s,'/site');if(count($r['found'])!==1||$r['found'][0]['signature']!=='PHP.Test'||$r['errors'])throw new \\Exception(json_encode($r));
echo 'Legacy Dr.Web detection, non-destructive flags and findings passed';
'''
  subprocess.run(['php'],input=php,text=True,check=True)
if __name__=='__main__':unittest.main()
