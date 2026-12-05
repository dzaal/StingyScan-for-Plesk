import json,pathlib,re,xml.etree.ElementTree as ET
root=pathlib.Path(__file__).resolve().parents[1]
apps=json.loads((root/'plib/resources/frameworks.json').read_text())['applications']
for ident,app in apps.items():
 p=root/'htdocs'/app['logo'];tree=ET.fromstring(p.read_bytes())
 assert tree.tag=='{http://www.w3.org/2000/svg}svg',ident
 assert 'viewBox' in tree.attrib and len(tree.attrib['viewBox'].split())==4,ident
 assert p.stat().st_size<80000,ident
 paints={node.attrib['id'] for node in tree.iter() if node.tag.split('}')[-1] in ['linearGradient','radialGradient'] and 'id' in node.attrib}
 for node in tree.iter():
  assert node.tag.split('}')[-1] not in ['script','image','foreignObject','iframe'],ident
  for key,val in node.attrib.items():
   assert not key.lower().startswith('on'),ident
   assert key.split('}')[-1] not in ['href','src'],ident
   assert 'data:' not in val.lower(),ident
   if 'url(' in val.lower():
    match=re.fullmatch(r'url\(#([A-Za-z][\w.-]*)\)',val)
    assert match and match.group(1) in paints,ident
 src=app.get('logo_source') or {}
 assert src.get('file')==app['logo'] and src.get('license') and src.get('kind') in ('brand','generic','owner-supplied') and src.get('source'),ident
assert (root/'htdocs/images/frameworks/php.svg').read_text().find('#777BB4')>=0,'PHP brand colour'
print(f'{len(apps)} local SVGs: valid viewBoxes, no raster/scripts/external references, bounded size and license records in frameworks.json passed')

assert {n.attrib.get('fill') for n in ET.parse(root/'htdocs/images/frameworks/joomla.svg').getroot().iter()} >= {'#5090CD','#F44321','#F9A542','#7AC043'},'Joomla four-colour mark'
