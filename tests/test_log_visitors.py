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
                line('203.0.113.5','POST /wp-login.php'),
                line('203.0.113.5','POST /wp-login.php'),
                line('203.0.113.6','POST /wp-comments-post.php'),
                line('203.0.113.7','POST /wp-login.php',301),
                line('203.0.113.8','POST /wp-login.php',307),
                line('203.0.113.9','POST /wp-login.php',308),
            ]))
            helper=root/'site-scan.php'
            helper.write_text(source.replace("const VHOSTS   = '/var/www/vhosts/';", f"const VHOSTS   = '{root}/';"))
            data=json.loads(subprocess.check_output([shutil.which('php'),str(helper),'logsec','site.example'],text=True))
            self.assertEqual(2,data['visitors_24h'])
            self.assertEqual(2,data['failed_logins'])
            self.assertEqual(1,data['comment_attempts'])
            self.assertEqual(10,data['total_requests'])
            self.assertEqual(3,data['login_redirects'])
            self.assertEqual(4,data['login_ips'])
            self.assertEqual(1,data['unique_ips'])

if __name__=='__main__':
    unittest.main()
