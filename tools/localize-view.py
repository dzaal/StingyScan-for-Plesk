"""Instrument newly reviewed JS literals. Run extract-i18n.cjs first. Idempotent through the extractor."""
import html,json
from pathlib import Path
root=Path(__file__).resolve().parents[1]
p=root/'plib/views/scripts/index/index.php'
data=p.read_text().encode('utf-16-le')
catalog=json.loads((root/'plib/locales/en.json').read_text())
items=json.loads(Path(__import__('tempfile').gettempdir())/'stingy-i18n-candidates.json'.read_text())
for item in sorted(items,key=lambda i:i['start'],reverse=True):
    if any(' '.join(html.unescape(k).split()) in catalog for k in item['parts']):
        start,end=item['start']*2,item['end']*2
        data=data[:start]+'vtI18n.literal('.encode('utf-16-le')+data[start:end]+')'.encode('utf-16-le')+data[end:]
p.write_text(data.decode('utf-16-le'))
# Static HTML labels and descriptive attributes use the same reviewed catalog.
import re
text=p.read_text()
def quote(s):return "'"+s.replace('\\','\\\\').replace("'","\\'")+"'"
def markup(chunk):
    def attr(m):
        key=' '.join(html.unescape(m[2]).split())
        return m[1]+'="<?= VtI18n::htmlText('+quote(m[2])+', $vtLanguage) ?>"' if key in catalog else m[0]
    chunk=re.sub(r'\b(title|placeholder|aria-label|data-toc|data-toc-group)="([^"]+)"',attr,chunk)
    def label(m):
        key=' '.join(html.unescape(m[2]).split())
        return m[1]+'<?= VtI18n::htmlText('+quote(m[2])+', $vtLanguage) ?>' if key in catalog else m[0]
    return re.sub(r'(^|>)([^<>]+)(?=<|$)',label,chunk)
parts=re.split(r'(<style>[\s\S]*?</style>|<script>[\s\S]*?</script>|<\?[\s\S]*?\?>)',text)
p.write_text(''.join(part if re.match(r'<(?:style|script|\?)',part) else markup(part) for part in parts))
