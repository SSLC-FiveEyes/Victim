#!/usr/bin/env python3
"""Read-only checks for every menu guide and the public endpoints they retain."""
import argparse
import html
import json
from pathlib import Path
import urllib.request

ROOT=Path(__file__).resolve().parent.parent
parser=argparse.ArgumentParser()
parser.add_argument('--base',default='http://127.0.0.1:8088')
base=parser.parse_args().base.rstrip('/')
catalog=json.loads((ROOT/'database/content.json').read_text())
entries={}
for name in ('enrichment-hac.json','enrichment-disclosure-esg.json','enrichment-services.json'):
    data=json.loads((ROOT/'database'/name).read_text())
    assert not set(entries).intersection(data), 'duplicate enrichment key'
    entries.update(data)
for name in ('detail-disclosure-policy.json','detail-open-data.json','detail-project-years.json'):
    path=ROOT/'database'/name
    if path.exists():
        data=json.loads(path.read_text())
        assert set(data)<=set(entries), 'unknown upgraded topic'
        entries.update(data)
menu={link['url'].split('topic=',1)[1] for section in catalog['sections'].values() for group in section['groups'] for link in group['links'] if link['url'].startswith('/service.php?topic=')}
special={'news-2-1','news-3-2','news-1-1','participation-1-1','participation-2-2'}
assert set(entries)==menu-special, {'missing':sorted(menu-special-set(entries)), 'unexpected':sorted(set(entries)-menu)}
checked=0
for key,item in entries.items():
    assert item.get('lead') and len(item.get('sections',[]))>=2,key
    for section in item['sections']:
        assert section.get('title') and any(section.get(k) for k in ('paragraphs','bullets','table','faq')),key
        if section.get('table'):
            table=section['table']; n=len(table['headings']); assert n and all(len(row)==n for row in table['rows']),key
    for link in item.get('links',[]):
        assert link['url'].startswith('/') and not link['url'].startswith('//'),key
    with urllib.request.urlopen(base+'/service.php?topic='+key,timeout=20) as response:
        page=html.unescape(response.read().decode('utf-8'))
    assert catalog['topics'][key]['title'] in page,key
    # The video topic has a dedicated listing rather than the generic guide view.
    if key != 'news-3-1':
        assert all(section['title'] in page for section in item['sections']),key
    checked+=1
for key in special:
    with urllib.request.urlopen(base+'/service.php?topic='+key,timeout=20) as response: assert response.status==200,key
print(f'PASS: {checked}개 안내 항목, 5개 기존 자료실, 8개 상단 분야의 메뉴 대응')
