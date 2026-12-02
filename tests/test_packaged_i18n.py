"""Plesk's PHP module directory is separate from its htdocs module directory."""
from pathlib import Path
import subprocess,tempfile,shutil,unittest
ROOT=Path(__file__).resolve().parents[1]
class PackagedI18nTest(unittest.TestCase):
 def test_runtime_in_separate_module_directory_and_missing_asset_fallback(self):
  for with_asset in [True,False]:
   with self.subTest(with_asset=with_asset),tempfile.TemporaryDirectory() as folder:
    lib=Path(folder)/'modules/stingyscan/library';lib.mkdir(parents=True)
    shutil.copy(ROOT/'plib/library/VtI18n.php',lib/'VtI18n.php')
    if with_asset:shutil.copy(ROOT/'htdocs/js/i18n.js',lib/'i18n.js')
    php='<?php require '+repr(str(lib/'VtI18n.php'))+'; echo VtI18n::runtime();'
    runtime=subprocess.check_output(['php'],input=php,text=True)
    test='''const vm=require('vm'),assert=require('assert');const ctx={window:{}};vm.runInNewContext(require('fs').readFileSync(0,'utf8'),ctx);const t=ctx.window.StingyI18n.create('en',{});assert.equal(t.literal('Update'),'Update');assert.equal(t.format('Hi {name}',{name:'A'}),'Hi A');'''
    if with_asset:test+="for(const lang of ['it','tr'])assert.equal(ctx.window.StingyI18n.create(lang,{}).language,lang);"
    subprocess.run(['node','-e',test],input=runtime,text=True,check=True)
if __name__=='__main__':unittest.main()
