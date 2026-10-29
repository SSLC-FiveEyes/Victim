#!/usr/bin/env python3
"""Verify annual public project pages and their published files, read-only."""
from pathlib import Path
import hashlib
import html
import json
import urllib.request

root=Path(__file__).resolve().parent.parent
annual=json.loads((root/'database/detail-project-years.json').read_text())
catalog=json.loads((root/'database/content.json').read_text())
base='http://127.0.0.1:8088'
assert set(annual)=={f'disclosure-4-{i}' for i in range(1,12)}
hashes=set()
for key in sorted(annual):
    item=annual[key]; year=catalog['topics'][key]['title']; project=dict(catalog['topics'][key]['facts'])['주요 사업']
    with urllib.request.urlopen(base+'/service.php?topic='+key,timeout=15) as response:
        text=html.unescape(response.read().decode('utf-8')); assert response.status==200
    assert year in text and project in text, key
    for block in item['sections']: assert block['title'] in text, (key,block['title'])
    attachment=item['attachments'][0]; assert attachment['url'] in text and attachment['label'] in text, key
    with urllib.request.urlopen(base+attachment['url'],timeout=15) as response:
        assert response.status==200 and response.headers.get_content_type()=='text/plain',key
        document=response.read()
    body=document.decode('utf-8'); assert year[:4] in body and project in body,key
    digest=hashlib.sha256(document).hexdigest(); assert digest not in hashes,key; hashes.add(digest)
print(f'PASS: {len(annual)}개 연도 화면과 실제 공개 개요서의 내용·개별 파일 검증')
