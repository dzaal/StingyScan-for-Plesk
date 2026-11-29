"""Compile local, reviewed translations. Missing entries deliberately fall back to English."""
import json
from pathlib import Path
root=Path(__file__).resolve().parents[1]
langs=['en','nl','de','fr','es']; catalogs={l:{} for l in langs}
for line in (root/'plib/locales/messages.tsv').read_text().splitlines():
    if not line or line.startswith('#'):continue
    cols=line.split('|')
    if len(cols)!=5:raise ValueError(line)
    key=' '.join(cols[0].split())
    for l,v in zip(langs,cols):
        if key in catalogs[l]:raise ValueError('Duplicate translation: '+key)
        catalogs[l][key]=v
for lang,catalog in catalogs.items():
    (root/f'plib/locales/{lang}.json').write_text(json.dumps(catalog,ensure_ascii=False,indent=2)+'\n')
print(f'{len(catalogs["en"])} reviewed messages in five languages')
