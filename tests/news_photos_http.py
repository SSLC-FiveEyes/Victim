#!/usr/bin/env python3
import argparse,json,urllib.parse,urllib.request
from html.parser import HTMLParser
from pathlib import Path
class Links(HTMLParser):
 def __init__(self,html):super().__init__(convert_charrefs=True);self.links=[];self.cur=None;self.feed(html)
 def handle_starttag(self,t,a):
  if t=='a':self.cur=[dict(a).get('href',''),'']
 def handle_data(self,d):
  if self.cur is not None:self.cur[1]+=d
 def handle_endtag(self,t):
  if t=='a' and self.cur is not None:self.links.append(self.cur);self.cur=None
def get(path):
 with urllib.request.urlopen(base+path,timeout=20) as r:return r.read(),r.headers
p=argparse.ArgumentParser();p.add_argument('--base',default='http://127.0.0.1:8088');base=p.parse_args().base.rstrip('/')
items=json.loads((Path(__file__).resolve().parents[1]/'database/news-photos-2026.json').read_text())
for item in items:
 path='/content.php?'+urllib.parse.urlencode({'kind':'photo','q':item['title']})
 listing,_=get(path);links=Links(listing.decode()).links
 url=next((u for u,t in links if item['title'] in t and u.startswith('/content.php?kind=photo&id=')),None);assert url,item['title']
 detail,_=get(url);body=detail.decode();assert item['body'].split('\n')[0] in body and '사진 파일' in body,item['title']
 file=next((u for u,t in Links(body).links if u.startswith('/content-file.php?id=') and item['title'] in t),None);assert file,item['title']
 data,h=get(file);assert h.get_content_type()=='image/png' and data.startswith(b'\x89PNG\r\n\x1a\n'),item['title']
print('PASS: 사진 게시물 6건 검색·상세·원본 다운로드')
