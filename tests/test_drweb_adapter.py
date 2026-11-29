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

class ModernDrWebTest(unittest.TestCase):
 def test_documented_report_only_options_and_nonzero_errors(self):
  source=(ROOT/'sbin/site-scan').read_text()
  start=source.index('function drweb_detect()');end=source.index('/**',source.index('function drweb_scan(',start))
  php='''<?php namespace ModernFixture;
const TIMEOUT=60;
function is_executable($p){return $p==='/opt/drweb/bin/drweb-ctl';}
function bin_path($b){return '';}
function shell_exec($cmd){return 'Dr.Web 11.1';}
function count_files($root){return 10;}
function progress($a,$b){}
function exec($cmd,&$lines,&$code){
 foreach(['KnownVirus','Incurable','Suspicious','Adware','Dialers','Jokes','Riskware','Hacktools'] as $type)if(strpos($cmd,'--On'.$type.' REPORT')===false)throw new \\Exception('Non-reporting action');
 foreach(['--ScanMode','--Heuristic=','--MaxInfectedCount',' CURE',' DELETE',' QUARANTINE'] as $bad)if(strpos($cmd,$bad)!==false)throw new \\Exception('Invalid or destructive option');
 $lines=['/site/bad.php - infected with PHP.Test'];$code=empty($GLOBALS['fail'])?0:1;
}
'''+source[start:end]+'''
$s=drweb_detect();if($s['legacy']||$s['bin']!=='/opt/drweb/bin/drweb-ctl')throw new \\Exception('Modern detection failed');
$r=drweb_scan($s,'/site');if(count($r['found'])!==1||$r['errors'])throw new \\Exception('Completed scan failed');
$GLOBALS['fail']=true;$r=drweb_scan($s,'/site');if(!$r['errors'])throw new \\Exception('Partial modern error must not be clean');
echo 'Modern Dr.Web detection, documented report-only flags and failure handling passed';
'''
  subprocess.run(['php'],input=php,text=True,check=True)

if __name__=='__main__':unittest.main()
