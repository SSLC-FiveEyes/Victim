#!/usr/bin/env python3
import argparse,hashlib,urllib.parse,urllib.request
from html.parser import HTMLParser
from pathlib import Path
root=Path(__file__).resolve().parents[1]
class Page(HTMLParser):
 def __init__(self,body):super().__init__(convert_charrefs=True);self.links=[];self.images=[];self.cur=None;self.feed(body)
 def handle_starttag(self,t,attrs):
  a=dict(attrs)
  if t=='a':self.cur=[a.get('href',''),'']
  if t=='img':self.images.append(a.get('src',''))
 def handle_data(self,data):
  if self.cur is not None:self.cur[1]+=data
 def handle_endtag(self,t):
  if t=='a' and self.cur is not None:self.links.append(self.cur);self.cur=None
def get(path):
 with urllib.request.urlopen(base+path,timeout=20) as r:return r.read(),r.headers
p=argparse.ArgumentParser();p.add_argument('--base',default='http://127.0.0.1:8088');base=p.parse_args().base.rstrip('/')
for title,key in [('모두를 위한 공항 이용 안내','news-accessibility'),('공항과 지역의 이야기','news-local-stories')]:
 path='/content.php?'+urllib.parse.urlencode({'kind':'publication','q':title})
 html,_=get(path);link=next((u for u,t in Page(html.decode()).links if title in t and u.startswith('/content.php?kind=publication&id=')),None);assert link,title
 raw,_=get(link);page=Page(raw.decode());pdf=next((u for u,t in page.links if u.startswith('/content-file.php?id=') and title+'.pdf' in t),None);assert pdf,title
 data,headers=get(pdf);local=(root/'database/seed-assets/news-publications'/f'{key}.pdf').read_bytes()
 assert headers.get_content_type()=='application/pdf' and data.startswith(b'%PDF-') and hashlib.sha256(data).digest()==hashlib.sha256(local).digest(),title
 cover=next((u for u in page.images if u.startswith('/content-file.php?id=')),None);assert cover,title
 data,h=get(cover);assert h.get_content_type()=='image/jpeg' and data.startswith(b'\xff\xd8\xff'),title
print('PASS: 신규 간행물 2종 검색·표지·PDF 다운로드')
