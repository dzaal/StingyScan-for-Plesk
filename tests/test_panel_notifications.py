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
class pm_Notification {public static array $sent=[];public function send($id,$params){self::$sent[]=$id;}}
require __DIR__.'/hooks/Notifications.php';
$hook=new Modules_Stingyscan_Notifications;
foreach(['Information','Alert','Warning','Alert'] as $style){
 VtPanelNotify::setStyles(['infected'=>$style]);
 if(!VtPanelNotify::test('infected'))throw new Exception('Test not sent');
 $id=end(pm_Notification::$sent);$defs=$hook->getNotifications();
 if(!isset($defs[$id])||$defs[$id]->getCategory()!==$style)throw new Exception('Wrong notification category: '.$id);
}
echo 'Selected notification styles, registered categories and repeated style changes passed';
'''
   (base/'test.php').write_text(script);subprocess.run(['php',str(base/'test.php')],check=True)
if __name__=='__main__':unittest.main()
