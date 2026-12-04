import pathlib,tempfile,runpy,json,hashlib,os,unittest
run=runpy.run_path(str(pathlib.Path(__file__).resolve().parents[1]/'plib/resources/wp-core-restore.py'))['run']
class RepairTest(unittest.TestCase):
 def setUp(self):
  self.tmp=tempfile.TemporaryDirectory();self.base=pathlib.Path(self.tmp.name);self.root=self.base/'site';self.root.mkdir();self.backup=self.base/'backup';self.backup.mkdir();self.old=b'old';self.new=b'official';(self.root/'index.php').write_bytes(self.old);(self.root/'wp-settings.php').write_bytes(self.old)
  s=self.root.stat();self.payload={'root':str(self.root),'root_identity':[s.st_dev,s.st_ino],'files':[]}
  for i,name in enumerate(['index.php','wp-settings.php']):
   stage='official-'+str(i);(self.backup/stage).write_bytes(self.new);self.payload['files'].append(dict(file=name,state='changed',sha256=hashlib.sha256(self.old).hexdigest(),staged=stage,new_sha256=hashlib.sha256(self.new).hexdigest()))
 def tearDown(self):self.tmp.cleanup()
 def go(self):
  (self.backup/'payload.json').write_text(json.dumps(self.payload));return run(str(self.backup))
 def test_partial_failure_rolls_back(self):
  original=os.replace;failed=[False]
  def replace(a,b,*args,**kwargs):
   if b=='wp-settings.php' and not failed[0]:failed[0]=True;raise OSError('injected write failure')
   return original(a,b,*args,**kwargs)
  os.replace=replace
  try:r=self.go()
  finally:os.replace=original
  self.assertFalse(r['ok']);self.assertTrue(r['rollback_complete']);self.assertEqual((self.root/'index.php').read_bytes(),self.old);self.assertEqual((self.root/'wp-settings.php').read_bytes(),self.old);self.assertTrue((self.backup/'original-1').exists())
 def test_symlink_refused(self):
  outside=self.base/'outside';outside.write_bytes(b'PRIVATE');(self.root/'index.php').unlink();(self.root/'index.php').symlink_to(outside);self.assertFalse(self.go()['ok']);self.assertEqual(outside.read_bytes(),b'PRIVATE')
 def test_outside_path_refused(self):
  self.payload['files'][0]['file']='../outside';self.assertFalse(self.go()['ok'])
 def test_missing_file_appears(self):
  self.payload['files'][1]['state']='missing';self.assertFalse(self.go()['ok']);self.assertEqual((self.root/'index.php').read_bytes(),self.old)
if __name__=='__main__':unittest.main()
