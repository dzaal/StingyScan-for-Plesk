import hashlib,json,os,pathlib,subprocess,sys,tempfile,unittest
# The root helper of sbin/site-scan: sha / delete (cache remediation), take with owner check, put (restore). Linux only.
SOURCE=pathlib.Path('sbin/site-scan').read_text().split("return <<<'PY'\n",1)[1].split('\nPY;',1)[0]
def run(*args):
    p=subprocess.run([sys.executable,'-I','-c',SOURCE,*map(str,args)],stdout=subprocess.PIPE,stderr=subprocess.PIPE,universal_newlines=True);return json.loads(p.stdout.strip().splitlines()[-1])
def sha(b):return hashlib.sha256(b).hexdigest()
class CacheFileOp(unittest.TestCase):
    def setUp(self):
        self.td=tempfile.TemporaryDirectory();self.root=pathlib.Path(self.td.name);self.uid=os.getuid()
        self.dir=self.root/'site/wp-content/cache/wp-rocket';self.dir.mkdir(parents=True)
        self.page=self.dir/'index.html';self.body=b'<html><iframe src="//bad.example"></iframe></html>';self.page.write_bytes(self.body)
    def tearDown(self):self.td.cleanup()
    def rel(self,p):return str(p.relative_to(self.root))
    def test_sha_and_delete(self):
        r=run('sha',self.root,self.rel(self.page),self.uid);self.assertEqual(r['sha256'],sha(self.body))
        r=run('delete',self.root,self.rel(self.page),self.uid,sha(self.body));self.assertTrue(r['ok']);self.assertFalse(self.page.exists())
        self.assertTrue(self.dir.is_dir(),'never removes the folder')
    def test_replaced_after_detection(self):
        self.page.write_bytes(b'<html>regenerated, clean</html>')
        r=run('delete',self.root,self.rel(self.page),self.uid,sha(self.body));self.assertIn('error',r);self.assertTrue(self.page.exists())
    def test_symlink_file_refused(self):
        target=self.root/'outside.html';target.write_bytes(self.body);link=self.dir/'link.html';link.symlink_to(target)
        r=run('delete',self.root,self.rel(link),self.uid,sha(self.body));self.assertIn('error',r);self.assertTrue(target.exists());self.assertTrue(link.is_symlink())
    def test_symlinked_folder_refused(self):
        other=self.root/'other-subscription';other.mkdir();victim=other/'index.html';victim.write_bytes(self.body)
        (self.dir/'escape').symlink_to(other)
        r=run('delete',self.root,self.rel(self.dir)+'/escape/index.html',self.uid,sha(self.body));self.assertIn('error',r);self.assertTrue(victim.exists())
    def test_hard_link_refused(self):
        twin=self.root/'twin.html';os.link(self.page,twin)
        r=run('delete',self.root,self.rel(self.page),self.uid,sha(self.body));self.assertIn('error',r);self.assertTrue(self.page.exists())
    def test_not_regular(self):
        fifo=self.dir/'pipe';os.mkfifo(fifo)
        r=run('delete',self.root,self.rel(fifo),self.uid,'0'*64);self.assertIn('error',r);self.assertTrue(fifo.exists())
    def test_other_owner_refused(self):
        r=run('delete',self.root,self.rel(self.page),self.uid+1,sha(self.body));self.assertIn('error',r);self.assertTrue(self.page.exists())
        r=run('take',self.root,self.rel(self.page),self.root/'q',sha(self.body),self.uid+1);self.assertIn('error',r);self.assertTrue(self.page.exists())
    def test_traversal_refused(self):
        r=run('delete',self.root,'site/../site/wp-content/cache/wp-rocket/index.html',self.uid,sha(self.body));self.assertIn('error',r);self.assertTrue(self.page.exists())
    def test_quarantine_and_restore_conflict(self):
        q=self.root/'qfile';r=run('take',self.root,self.rel(self.page),q,sha(self.body),self.uid);self.assertTrue(r['ok']);self.assertFalse(self.page.exists())
        self.page.write_bytes(b'new cache page')   # regenerated before the restore
        r=run('put',self.root,self.rel(self.page),q,self.uid,os.getgid(),'644',0);self.assertIn('error',r);self.assertEqual(self.page.read_bytes(),b'new cache page')
    def test_permission_error_reported(self):
        if self.uid==0:self.skipTest('root ignores permissions')
        self.dir.chmod(0o500)
        try:r=run('delete',self.root,self.rel(self.page),self.uid,sha(self.body));self.assertIn('error',r);self.assertTrue(self.page.exists())
        finally:self.dir.chmod(0o700)
if __name__=='__main__':unittest.main()
