from pathlib import Path
import shutil,subprocess,tempfile,unittest
ROOT=Path(__file__).resolve().parents[1]
class NotificationTest(unittest.TestCase):
 def test_registered_category_matches_selected_style(self):
  with tempfile.TemporaryDirectory() as d:
   base=Path(d);lib=base/'library';lib.mkdir();(base/'hooks').mkdir();(lib/'data').mkdir()
   for name in ['VtSettings.php','VtPanelNotify.php','VtI18n.php']:shutil.copy(ROOT/'plib/library'/name,lib/name)
   shutil.copy(ROOT/'plib/hooks/Notifications.php',base/'hooks/Notifications.php')
   (lib/'VtDataDir.php').write_text("<?php class VtDataDir {public static function path($f){return __DIR__.'/data/'.$f;}public static function ensureExists(){}}")
   script='''<?php
class pm_Hook_Notifications {}
class pm_Notifications_PanelNotification {}
class pm_Context{public static function getActionUrl($c){return '/extension';}public static function getBaseUrl(){return '/';}}
class pm_Notification {public static array $sent=[];public static array $params=[];public function send($id,$params){self::$sent[]=$id;self::$params[]=$params;}}
require __DIR__.'/hooks/Notifications.php';
$hook=new Modules_Stingyscan_Notifications;
foreach(['Information','Alert','Warning','Alert'] as $style){
 VtPanelNotify::setStyles(['infected'=>$style]);
 if(!VtPanelNotify::test('infected'))throw new Exception('Test not sent');
 $id=end(pm_Notification::$sent);$defs=$hook->getNotifications();
 if(!isset($defs[$id])||$defs[$id]->getCategory()!==$style)throw new Exception('Wrong notification category: '.$id);
}
VtPanelNotify::statusChanged('better.test','infected','suspicious');VtPanelNotify::flush();$p=end(pm_Notification::$params);if(!str_contains($p['subject'],'Infected → Suspicious (improved)'))throw new Exception('Improvement unclear');
VtPanelNotify::statusChanged('worse.test','clean','suspicious');VtPanelNotify::flush();$p=end(pm_Notification::$params);if(!str_contains($p['subject'],'Clean → Suspicious (worsened)'))throw new Exception('Regression unclear');
VtPanelNotify::statusChanged('better.test','infected','suspicious');VtPanelNotify::statusChanged('worse.test','clean','suspicious');VtPanelNotify::flush();$p=end(pm_Notification::$params);if(!str_contains($p['subject'],'1 improved')||!str_contains($p['subject'],'1 worsened')||!str_contains($p['message'],'better.test: Infected → Suspicious')||!str_contains($p['message'],'worse.test: Clean → Suspicious'))throw new Exception('Mixed summary misleading');
VtPanelNotify::statusChanged('new.test',null,'suspicious');VtPanelNotify::flush();$p=end(pm_Notification::$params);if(!str_contains($p['subject'],'Not previously classified → Suspicious (new result)'))throw new Exception('Unknown baseline misrepresented');
echo 'Notification styles/categories, previous→new verdict and improved/worsened/mixed/unknown transitions passed';
'''
   (base/'test.php').write_text(script);subprocess.run(['php',str(base/'test.php')],check=True)
if __name__=='__main__':unittest.main()
