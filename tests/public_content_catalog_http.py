#!/usr/bin/env python3
"""Read-only checks of the public catalog on the local demo site."""
import argparse
import html
from html.parser import HTMLParser
import re
import urllib.parse
import urllib.request

parser=argparse.ArgumentParser()
parser.add_argument('--base',default='http://127.0.0.1:8088')
BASE=parser.parse_args().base.rstrip('/')
class Links(HTMLParser):
    def __init__(self, body):
        super().__init__(convert_charrefs=True); self.links=[]; self.current=None; self.feed(body)
    def handle_starttag(self, tag, attrs):
        if tag=='a': self.current=[dict(attrs).get('href',''),'']
    def handle_data(self, data):
        if self.current is not None: self.current[1]+=data
    def handle_endtag(self, tag):
        if tag=='a' and self.current is not None: self.links.append(self.current); self.current=None

def get(path):
    with urllib.request.urlopen(BASE+path,timeout=20) as response:
        return response.read(),response.headers

def text(path): return get(path)[0].decode('utf-8')
def link_with(body, title):
    return next(href for href,label in Links(body).links if title in label and href.startswith('/content.php?kind='))

pub=text('/service.php?topic=news-2-1')
for title in ['하늘이음 2026 가을호','공항이용 길잡이','협력업무 길잡이','지속가능경영 요약']:
    detail=text(link_with(pub,title))
    files=[href for href,label in Links(detail).links if href.startswith('/content-file.php?id=') and '.pdf' in label.lower()]
    assert len(files)==1, title
    data,headers=get(files[0]); assert data.startswith(b'%PDF-') and len(data)>5000 and headers.get_content_type()=='application/pdf', title
filtered=text('/content.php?kind=publication&category='+urllib.parse.quote('매거진'))
assert '하늘이음 2026 가을호' in filtered and '협력업무 길잡이' not in filtered
photos=text('/content.php?'+urllib.parse.urlencode({'kind':'photo','q':'활주로 안전 점검'}))
assert '활주로 안전 점검' in photos and '가족휴게공간' in text('/content.php?'+urllib.parse.urlencode({'kind':'photo','q':'가족휴게공간'}))
assert '활주로' in text(link_with(photos,'활주로 안전 점검'))
for kind,title in [('notice','공항이용 길잡이 배포 안내'),('press','가족휴게공간 안내 개선 소식'),('form','협력업무 인수인계 예시 서식')]:
    listing=text('/content.php?'+urllib.parse.urlencode({'kind':kind,'q':title})); detail=text(link_with(listing,title))
    files=[href for href,label in Links(detail).links if href.startswith('/content-file.php?id=') and '.txt' in label.lower()]
    assert len(files)==1 and len(get(files[0])[0])>20, kind
search=text('/search.php?'+urllib.parse.urlencode({'q':'하늘이음'}))
assert '하늘이음' in search and 'content.php' in html.unescape(search)
print('PASS: 간행물 4종 PDF, 분류, 사진, 공지·보도·서식 첨부, 통합검색')
