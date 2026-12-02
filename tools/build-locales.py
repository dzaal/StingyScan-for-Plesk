"""Compile seven complete local catalogs; runtime still falls back for unknown interface keys."""
import json,re
from pathlib import Path
root=Path(__file__).resolve().parents[1]
langs=['en','nl','de','fr','es','it','tr']; catalogs={l:{} for l in langs}
for line in (root/'plib/locales/messages.tsv').read_text().splitlines():
    if not line or line.startswith('#'):continue
    cols=line.split('|')
    if len(cols)!=len(langs):raise ValueError(line)
    key=' '.join(cols[0].split())
    for l,v in zip(langs,cols):
        if key in catalogs[l]:raise ValueError('Duplicate translation: '+key)
        if not v.strip():raise ValueError('Empty translation: '+l+': '+key)
        if sorted(re.findall(r'\{[a-zA-Z_]\w*\}',key))!=sorted(re.findall(r'\{[a-zA-Z_]\w*\}',v)):raise ValueError('Placeholder mismatch: '+l+': '+key)
        catalogs[l][key]=v
for lang,catalog in catalogs.items():
    (root/f'plib/locales/{lang}.json').write_text(json.dumps(catalog,ensure_ascii=False,indent=2)+'\n')
print(f'{len(catalogs["en"])} reviewed messages in seven languages')
