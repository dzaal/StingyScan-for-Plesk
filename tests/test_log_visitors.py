"""Run the real logsec helper against fixture access logs; count distinct successful GET IPs."""
import datetime
import json
from pathlib import Path
import shutil
import subprocess
import tempfile
import unittest

class VisitorsTest(unittest.TestCase):
    def test_visitors_and_attempts_have_separate_denominators(self):
        source = (Path(__file__).resolve().parents[1] / 'sbin/site-scan').read_text()
        with tempfile.TemporaryDirectory() as folder:
            root = Path(folder)
            logs = root / 'system/site.example/logs'
            logs.mkdir(parents=True)
            now = datetime.datetime.now(datetime.timezone.utc)
            def line(ip, request, status=200, old=False):
                ts = now - datetime.timedelta(hours=25 if old else 1)
                return f'{ip} - - [{ts:%d/%b/%Y:%H:%M:%S %z}] "{request} HTTP/1.1" {status} 42 "-" "Fixture"\n'
            (logs/'access_log').write_text(''.join([
                line('203.0.113.1','GET /'),
                line('203.0.113.1','GET /style.css'),
                line('203.0.113.2','GET /article'),
                line('203.0.113.3','GET /denied',403),
                line('203.0.113.4','GET /old',old=True),
                line('203.0.113.5','POST /wp-login.php?log=admin'),
                line('203.0.113.5','POST /wp-login.php?username=dirkzaal'),
                line('203.0.113.6','POST /wp-comments-post.php'),
                line('203.0.113.7','POST /wp-login.php',301),
                line('203.0.113.8','POST /wp-login.php',307),
                line('203.0.113.9','POST /wp-login.php',308),
                line('203.0.113.10','POST /memberlogin/chklogin/'),
                line('203.0.113.10','POST /memberlogin/chklogin/?next=%2F'),
                line('203.0.113.11','POST /memberlogin/chklogin/',302),
                line('203.0.113.12','GET /memberlogin/chklogin/'),
                line('203.0.113.13','POST /memberlogin/chklogin/',old=True),
                line('203.0.113.14','POST /login/'),
                line('203.0.113.14','POST /login/chklogin/'),
                line('203.0.113.15','POST /login/chklogin/',302),
                line('203.0.113.16','GET /login/'),
            ]))
            helper=root/'site-scan.php'
            helper.write_text(source.replace("const VHOSTS   = '/var/www/vhosts/';", f"const VHOSTS   = '{root}/';").replace("const DATA     = '/usr/local/psa/var/modules/stingyscan/data';", f"const DATA     = '{root}/';"))
            data=json.loads(subprocess.check_output([shutil.which('php'),str(helper),'logsec','site.example','a'*32],text=True))
            import hashlib
            progress=json.loads((root/('vt_logprogress_'+hashlib.md5(b'site.example').hexdigest()+'.json')).read_text())
            self.assertEqual('a'*32,progress['job'])
            self.assertEqual('records',progress['phase'])
            self.assertEqual(80,progress['percent'])
            self.assertEqual(20,progress['lines'])
            self.assertEqual(1,progress['files_done'])
            self.assertEqual(progress['bytes_total'],progress['bytes'])
            self.assertNotIn('203.0.113',json.dumps(progress))
            self.assertEqual(4,data['visitors_24h'])
            self.assertEqual(6,data['failed_logins'])
            self.assertEqual(1,data['comment_attempts'])
            self.assertEqual(18,data['total_requests'])
            self.assertEqual(5,data['login_redirects'])
            self.assertEqual(8,data['login_ips'])
            self.assertEqual(3,data['unique_ips'])
            self.assertEqual([{'user':'admin','count':1},{'user':'dirkzaal','count':1}],data['top_users'])
            ip=next(x for x in data['top_ips'] if x['ip']=='203.0.113.5')
            self.assertEqual(data['top_users'],ip['users'])
            self.assertEqual([],next(x for x in data['top_ips'] if x['ip']=='203.0.113.14')['users'])

class LoginRoutesTest(unittest.TestCase):
    def test_real_matcher_for_whmcs_joomla_and_wotan(self):
        source=(Path(__file__).resolve().parents[1]/'sbin/site-scan').read_text()
        start=source.index('function logsec_is_login(string $request): bool')
        end=source.index("if ($mode === 'logsummary')",start)
        yes=['/dologin.php','/billing/dologin.php','/billing/login','/billing/index.php/login',
             '/billing/index.php?rp=%2Flogin','/billing/admin/login.php',
             '/billing/clientarea.php?action=dologin','/index.php?task=user.login',
             '/cms/index.php?Itemid=3&option=com_users&task=user.login',
             '/cms/index.php?task=user%2Elogin&option=com_users',
             '/cms/administrator/','/cms/administrator/index.php',
             '/cms/administrator/index.php?option=com_login&task=login',
             '/login/','/login/chklogin/','/memberlogin/chklogin/']
        no=['/clientarea.php?action=details','/index.php?option=com_users&task=registration.register',
            '/index.php?option=com_users&view=reset','/index.php?option=com_users&task=user.logout',
            '/administrator/index.php?option=com_content&task=article.save',
            '/billing/login/password/reset','/index.php?rp=/logout','/index.php?task[]=user.login']
        requests=['POST '+x+' HTTP/1.1' for x in yes+no]+['GET '+x+' HTTP/1.1' for x in yes]
        script='<?php '+source[start:end]+'$requests=json_decode(stream_get_contents(STDIN),true);echo json_encode(array_map("logsec_is_login",$requests));'
        with tempfile.TemporaryDirectory() as folder:
            path=Path(folder)/'routes.php';path.write_text(script)
            result=json.loads(subprocess.check_output([shutil.which('php'),str(path)],input=json.dumps(requests),text=True))
        self.assertEqual([True]*len(yes)+[False]*(len(no)+len(yes)),result)

if __name__=='__main__':
    unittest.main()
