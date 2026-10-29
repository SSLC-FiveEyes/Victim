#!/usr/bin/env python3
"""Read-only checks for distinctive company and leadership guide content."""
import argparse, html, json, urllib.request
from pathlib import Path
p=argparse.ArgumentParser(); p.add_argument('--base',default='http://127.0.0.1:8088'); base=p.parse_args().base.rstrip('/')
source=json.loads((Path(__file__).resolve().parents[1]/'database/enrichment-hac.json').read_text())
sections={
 'intro-1-1':'공항에서 이어지는 서비스', 'intro-1-2':'분야별 협의가 필요한 장면',
 'intro-1-3':'변화가 이어진 방식','intro-1-4':'업무별 확인과 연결',
 'intro-1-5':'안내물에서의 사용','intro-1-6':'방문 전 준비',
 'intro-2-1':'인사말에서 이어지는 약속','intro-2-2':'이사장의 중점 과제',
 'intro-2-3':'시기별 과제와 이어지는 일',
}
for key,title in sections.items():
 assert any(s['title']==title for s in source[key]['sections']),key
 with urllib.request.urlopen(base+'/service.php?topic='+key,timeout=20) as response:
  page=html.unescape(response.read().decode())
 assert title in page,(key,title)
 assert '관련 서비스' in page,key
print(f'PASS: 회사·경영진 안내 {len(sections)}개 항목의 주제별 상세')
