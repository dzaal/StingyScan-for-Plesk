from pathlib import Path
import subprocess,tempfile,unittest
ROOT=Path(__file__).resolve().parents[1]
class GoogleLookup(unittest.TestCase):
 def test_selected_urls_positive_negative_and_errors(self):
  source=(ROOT/'plib/library/VtSafeBrowsing.php').read_text()
  source='\n'.join(x for x in source.splitlines() if not x.startswith('require_once '))
  start=source.index('    private static function post(');end=source.index('    private static function errorText(',start)
  source=source[:start]+'''    public static array $entries=[];
    public static array $reply=[200,'{}',''];
    private static function post(string $key,array $entries):array {self::$entries=$entries;return self::$reply;}
'''+source[end:]
  test='''
function check($ok,$msg){if(!$ok)throw new Exception($msg);}
$r=VtSafeBrowsing::lookup(['one.test'],'fake');
check(count(VtSafeBrowsing::$entries)===2,'Exactly two URLs for one domain');
check(VtSafeBrowsing::$entries===[['url'=>'https://one.test/'],['url'=>'http://one.test/']],'Only selected domain');
check($r['one.test']['state']==='ok'&&$r['one.test']['threats']===[],'Empty Google object is not listed');
VtSafeBrowsing::$reply=[200,json_encode(['matches'=>[['threatType'=>'MALWARE','threat'=>['url'=>'https://one.test/']],['threatType'=>'SOCIAL_ENGINEERING','threat'=>['url'=>'http://one.test/']]]]),''];
$r=VtSafeBrowsing::lookup(['one.test','other.test'],'fake');
check($r['one.test']['threats']===['Malware','Phishing'],'Positive matches rendered');
check($r['other.test']['threats']===[],'No cross-site contamination');
VtSafeBrowsing::$reply=[403,'{}',''];$r=VtSafeBrowsing::lookup(['one.test'],'fake');check($r['one.test']['state']==='failed','API error never clean');
echo "Google exact selected URLs, positive matches, no-match and API errors passed\\n";
'''
  with tempfile.TemporaryDirectory() as d:
   p=Path(d)/'check.php';p.write_text(source+'\n'+test);subprocess.run(['php',str(p)],check=True)
if __name__=='__main__':unittest.main()
