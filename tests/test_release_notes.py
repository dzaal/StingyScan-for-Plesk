import pathlib,subprocess,unittest
ROOT=pathlib.Path(__file__).resolve().parents[1]
class ReleaseNotesTest(unittest.TestCase):
 def notes(self,version):
  return subprocess.run(['bash','.github/release-notes.sh',version],cwd=ROOT,text=True,capture_output=True,check=True).stdout
 def test_latest_release_matches_metadata(self):
  import xml.etree.ElementTree as ET
  version=ET.parse(ROOT/'META_INF/meta.xml').getroot().findtext('version')
  notes=self.notes(version)
  self.assertIn("What's new in "+version,notes)
  self.assertIn('stingyscan-'+version+'.zip',notes)
  self.assertIn('Reputation only',notes)
  self.assertIn('--upgrade-url',notes)
  self.assertLess(len(notes.encode()),125000)
 def test_current_release(self):
  notes=self.notes('2.25.0')
  self.assertLess(len(notes.encode()),125000)
  self.assertIn("What's new in 2.25.0",notes)
  self.assertIn('unused databases',notes)
  self.assertIn('stingyscan-2.25.0.zip',notes)
  self.assertNotIn('## Preview',notes)
  self.assertEqual((ROOT/'CHANGELOG.md').read_text().count('## 2.25.0 —'),1)
 def test_previous_release_is_bounded_and_complete(self):
  notes=self.notes('2.24.76')
  self.assertLess(len(notes.encode()),125000)
  self.assertIn("What's new in 2.24.76",notes)
  self.assertIn('Wotan',notes)
  self.assertIn('2.24.75',notes)
  self.assertIn('stingyscan-2.24.76.zip',notes)
  self.assertIn('Full history:',notes)
  self.assertNotIn('## Preview',notes)
  self.assertEqual((ROOT/'CHANGELOG.md').read_text().count('## 2.24.76 —'),1)
 def test_old_public_release_does_not_absorb_current_notes(self):
  notes=self.notes('2.24.75')
  self.assertLess(len(notes.encode()),125000)
  self.assertIn("What's new in 2.24.75",notes)
  self.assertNotIn('1054',notes)
  self.assertNotIn('1,054',notes)
  self.assertNotIn('## Preview',notes)
if __name__=='__main__':unittest.main()
