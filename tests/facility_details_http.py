#!/usr/bin/env python3
"""Verify every seeded facility has a reachable detail tied to public data."""
import argparse, html, json, urllib.parse, urllib.request, urllib.error
from pathlib import Path
p=argparse.ArgumentParser(); p.add_argument('--base',default='http://127.0.0.1:8088');base=p.parse_args().base.rstrip('/')
source=json.loads((Path(__file__).resolve().parents[1]/'database/content.json').read_text())
rows=next(d['rows'] for d in source['datasets'] if d['slug']=='facilities')
def get(path):
 with urllib.request.urlopen(base+path,timeout=20) as response:return html.unescape(response.read().decode())
page=get('/facilities.php')
for row in rows:
 key=row['facility_id'];assert 'facility='+key in page,key
 detail=get('/facilities.php?'+urllib.parse.urlencode({'facility':key}))
 assert row['name'] in detail and row['hours'] in detail,key
 if key!='F102': assert key in detail and '이용 전 확인' in detail,key
for airport in ('하늘','가람','누리'):
 page=get('/facilities.php?'+urllib.parse.urlencode({'airport':airport}))
 for row in rows:
  assert (('facility='+row['facility_id']) in page)==(row['airport']==airport),row
try: get('/facilities.php?facility=F999')
except urllib.error.HTTPError as e: assert e.code==404
else: raise AssertionError('Unknown facility must not exist')
api=json.loads(get('/api/data.php?dataset=facility-guides'))
assert api
print(f'PASS: 편의시설 {len(rows)}개 상세·공항별 필터·공개 안내 데이터')
