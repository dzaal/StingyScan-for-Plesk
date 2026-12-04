import hashlib,json,pathlib,subprocess,sys,tempfile,unittest
SOURCE=pathlib.Path('sbin/site-scan').read_text().split("return <<<'PY'\n",1)[1].split('\nPY;',1)[0]
class PreviewQuarantine(unittest.TestCase):
 def test_hash_bound_copy_and_move(self):
  with tempfile.TemporaryDirectory() as td:
   root=pathlib.Path(td);(root/'uploads').mkdir();target=root/'uploads/file.php';target.write_bytes(b'<?php echo 1;');original=target.read_bytes()
   backup=root/'copy';expected=hashlib.sha256(original).hexdigest()
   def run(digest):
    p=subprocess.run([sys.executable,'-I','-c',SOURCE,'take',str(root),'uploads/file.php',str(backup),digest],capture_output=True,text=True);return json.loads(p.stdout)
   self.assertIn('error',run('0'*64));self.assertEqual(target.read_bytes(),original);self.assertFalse(backup.exists())
   result=run(expected);self.assertTrue(result['ok']);self.assertFalse(target.exists());self.assertEqual(backup.read_bytes(),original)
 def test_symlink_refused(self):
  with tempfile.TemporaryDirectory() as td:
   root=pathlib.Path(td);target=root/'original';target.write_text('safe');(root/'link').symlink_to(target)
   p=subprocess.run([sys.executable,'-I','-c',SOURCE,'take',str(root),'link',str(root/'copy'),hashlib.sha256(b'safe').hexdigest()],capture_output=True,text=True)
   self.assertIn('error',json.loads(p.stdout));self.assertEqual(target.read_text(),'safe')
if __name__=='__main__':unittest.main()
