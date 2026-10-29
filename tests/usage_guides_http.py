#!/usr/bin/env python3
"""Check each usage guide, its topic-specific links and public attachments."""
import argparse, html, re, urllib.request
from urllib.parse import urljoin
p=argparse.ArgumentParser(); p.add_argument('--base',default='http://127.0.0.1:8088'); base=p.parse_args().base.rstrip('/')
checks={
 'guide-1-1':('회원가입과 내 정보','접속 기록과 쿠키','개인정보 처리와 회원정보 안내'),
 'guide-2-1':('영상정보 서비스 범위','영상정보 관리 시 확인 항목','영상정보 서비스 범위 안내'),
 'guide-3-1':('이메일 주소의 이용 원칙','회원 이메일과 발송 기능','이메일 주소 이용 안내'),
 'guide-4-1':('고객서비스의 약속','고객의 소리 이용 순서','고객서비스 이용 안내','서비스 문의 정리 서식'),
}
for key,terms in checks.items():
 with urllib.request.urlopen(base+'/service.php?topic='+key,timeout=20) as r: page=html.unescape(r.read().decode())
 for term in terms: assert term in page,(key,term)
 assert '관련 자료와 서식' in page,key
 links=re.findall(r'href="(/content-file\.php\?id=\d+)"',page)
 assert len(links)>=len(terms)-2,(key,links)
 for link in links:
  with urllib.request.urlopen(urljoin(base,link),timeout=20) as r:
   assert r.status==200 and r.headers.get_content_type() in ('application/pdf','application/vnd.openxmlformats-officedocument.wordprocessingml.document')
print('PASS: 이용안내 4개 항목별 본문과 연결된 첨부파일')
