import json,os,pathlib,subprocess,sys,tempfile,time,unittest
# The 'procs' operation of the root helper in sbin/site-scan (Linux only; run as an ordinary user, uid >= 1000).
SOURCE=pathlib.Path('sbin/site-scan').read_text().split("return <<<'PY'\n",1)[1].split('\nPY;',1)[0]
UID=os.getuid()
def run(root,rel,mode,limit=5,env=None):
    p=subprocess.run([sys.executable,'-I','-c',SOURCE,'procs',str(root),rel,str(UID),mode,str(limit)],stdout=subprocess.PIPE,stderr=subprocess.PIPE,universal_newlines=True,env=env)
    return json.loads(p.stdout.strip().splitlines()[-1])
def alive(p):return p.poll() is None
@unittest.skipIf(UID<1000,'run as an ordinary user: processes of root and system accounts are never considered')
class CleanupProcesses(unittest.TestCase):
    def setUp(self):
        self.td=tempfile.TemporaryDirectory();self.root=pathlib.Path(self.td.name)
        (self.root/'site').mkdir();self.file=self.root/'site/evil.php';self.file.write_text('<?php sleep(30);')
        self.other=self.root/'site/other.txt';self.other.write_text('x');self.kids=[]
    def tearDown(self):
        for k in self.kids:
            if alive(k):k.kill()
            k.wait()
        self.td.cleanup()
    def holder(self,path):
        # the path goes through the environment, so only the open file links the process to it
        k=subprocess.Popen([sys.executable,'-c','import os,time;f=open(os.environ["HOLD"]);print("ready",flush=True);time.sleep(60)'],stdout=subprocess.PIPE,universal_newlines=True,env=dict(os.environ,HOLD=str(path)))
        k.stdout.readline();self.kids.append(k);return k
    def runner(self):
        self.file.write_text('sleep 60\n')
        k=subprocess.Popen(['/bin/sh','-c','sleep 60',str(self.file)]);self.kids.append(k)
        k2=subprocess.Popen(['/bin/sh',str(self.file)]);self.kids.append(k2)
        time.sleep(0.3);return k2
    def test_report_only(self):
        k=self.holder(self.file);other=self.holder(self.other)
        r=run(self.root,'site/evil.php','report')['processes']
        self.assertEqual([p['pid'] for p in r],[k.pid]);self.assertEqual(r[0]['how'],'holds');self.assertFalse(r[0]['stopped']);self.assertEqual(r[0]['reason'],'report_only')
        self.assertTrue(alive(k)and alive(other))
    def test_stop(self):
        k=self.holder(self.file);other=self.holder(self.other)
        r=run(self.root,'site/evil.php','stop')['processes'];k.wait(timeout=5)
        self.assertTrue(r[0]['stopped']);self.assertFalse(alive(k));self.assertTrue(alive(other),'unrelated process untouched')
    def test_runs_the_file(self):
        k=self.runner()
        r=run(self.root,'site/evil.php','report')['processes']
        self.assertIn(k.pid,[p['pid'] for p in r]);self.assertEqual([p for p in r if p['pid']==k.pid][0]['how'],'runs')
    def test_limit(self):
        ks=[self.holder(self.file) for _ in range(7)]
        r=run(self.root,'site/evil.php','stop',5)['processes']
        self.assertEqual(sum(p['stopped'] for p in r),5);self.assertEqual(sum(p['reason']=='limit' for p in r),2)
        time.sleep(0.3);self.assertEqual(sum(alive(k) for k in ks),2)
    def test_never_stopped_and_other_accounts(self):
        fake=self.root/'proc';fake.mkdir()
        def proc(pid,uids,comm,exe):
            d=fake/str(pid);(d/'fd').mkdir(parents=True)
            (d/'status').write_text('Name:\t%s\nUid:\t%s\n'%(comm,'\t'.join(map(str,uids))))
            (d/'stat').write_text('%d (%s) S '%(pid,comm)+' '.join(['0']*40));(d/'comm').write_text(comm+'\n')
            (d/'cmdline').write_bytes(comm.encode()+b'\0');(d/'exe').symlink_to(exe);(d/'fd/3').symlink_to(self.file)
        proc(900001,[0,0,0,0],'perl','/usr/bin/perl')                 # root
        proc(900002,[UID+1]*4,'perl','/usr/bin/perl')                   # another account
        proc(900003,[UID,0,UID,UID],'perl','/usr/bin/perl')             # mixed: effective root
        proc(900004,[UID]*4,'nginx','/usr/sbin/nginx')                  # web server
        proc(900005,[UID]*4,'php-fpm','/opt/plesk/php/8.2/sbin/php-fpm')  # shared PHP worker
        proc(900006,[UID]*4,'httpd','/usr/sbin/httpd')
        proc(900007,[UID]*4,'perl','/usr/bin/perl')                     # the owner's own process: listed
        r=run(self.root,'site/evil.php','report',env=dict(os.environ,STINGY_PROCROOT=str(fake)))['processes']
        self.assertEqual([p['pid'] for p in r],[900007])
    def test_link_refused(self):
        (self.root/'site/link.php').symlink_to(self.file);self.holder(self.file)
        self.assertIn('error',run(self.root,'site/link.php','stop'))
if __name__=='__main__':unittest.main()
