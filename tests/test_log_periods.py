"""Exercise actual read-only log helper across all windows, archives and ban thresholds."""
import datetime,gzip,json,pathlib,shutil,subprocess,tempfile,unittest
class LogPeriods(unittest.TestCase):
 def test_windows_and_archives(self):
  source=(pathlib.Path(__file__).resolve().parents[1]/'sbin/site-scan').read_text()
  with tempfile.TemporaryDirectory() as folder:
   root=pathlib.Path(folder);logs=root/'system/site.example/logs';logs.mkdir(parents=True)
   now=datetime.datetime.now(datetime.timezone.utc)
   def line(ip,hours):
    ts=now-datetime.timedelta(hours=hours)
    return f'{ip} - - [{ts:%d/%b/%Y:%H:%M:%S %z}] "POST /wp-login.php HTTP/1.1" 200 42 "-" "fixture"\n'
   (logs/'access_log').write_text(line('203.0.113.1',.1)*6+line('203.0.113.2',2)*5+line('203.0.113.9',-1)*20)
   with gzip.open(logs/'access_log.processed.1.gz','wt') as f:f.write(line('203.0.113.3',30)*7+line('203.0.113.4',100)*8+line('203.0.113.5',180)*9)
   (logs/'proxy_access_log').write_text(line('203.0.113.1',.1)*100)
   helper=root/'helper.php';helper.write_text(source.replace("const VHOSTS   = '/var/www/vhosts/';",f"const VHOSTS   = '{root}/';").replace("const DATA     = '/usr/local/psa/var/modules/stingyscan/data';",f"const DATA     = '{root}/';"))
   sites=json.loads(subprocess.check_output([shutil.which('php'),str(helper),'ipban','sites','203.0.113.1,203.0.113.3'],text=True))['sites']
   self.assertEqual(sites['203.0.113.1']['site.example'],6)
   self.assertEqual(sites['203.0.113.3']['site.example'],7)
   for period,total in [(3600,6),(86400,11),(172800,18),(604800,26)]:
    d=json.loads(subprocess.check_output([shutil.which('php'),str(helper),'logsummary',str(period),'a'*32],text=True));site=d['sites']['site.example'];self.assertEqual(site['failed'],total);self.assertEqual(d['period_seconds'],period);self.assertEqual(site['failed_ips']['203.0.113.1'],6)
    progress=json.loads((root/'vt_logsummary_progress.json').read_text());self.assertEqual(progress['percent'],100);self.assertEqual(progress['job'],'a'*32);self.assertEqual(progress['sites_done'],1)
if __name__=='__main__':unittest.main()
