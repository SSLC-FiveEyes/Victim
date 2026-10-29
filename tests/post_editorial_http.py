#!/usr/bin/env python3
"""Read-only verification of curated public post text and detail navigation."""
import argparse, html, json, re, urllib.parse, urllib.request
from html.parser import HTMLParser
from pathlib import Path

ROOT=Path(__file__).resolve().parents[1]
class Links(HTMLParser):
 def __init__(self,s):
  super().__init__(convert_charrefs=True); self.links=[]; self.current=None; self.feed(s)
 def handle_starttag(self,tag,attrs):
  if tag=='a': self.current=[dict(attrs).get('href',''),'']
 def handle_data(self,text):
  if self.current is not None: self.current[1]+=text
 def handle_endtag(self,tag):
  if tag=='a' and self.current is not None: self.links.append(self.current); self.current=None
p=argparse.ArgumentParser();p.add_argument('--base',default='http://127.0.0.1:8088');base=p.parse_args().base.rstrip('/')
items=json.loads((ROOT/'database/public-post-editorial-2026-10-29.json').read_text())
assert len(items)==42 and len({(i['category'],i['title'],i['published_on']) for i in items})==42
for item in items:
 q=urllib.parse.urlencode({'category':item['category'],'q':item['title']})
 with urllib.request.urlopen(base+'/information.php?'+q,timeout=15) as r: listing=r.read().decode()
 links=[u for u,t in Links(listing).links if t.strip()==item['title'] and re.fullmatch(r'\?id=\d+',u)]
 assert len(links)==1,(item['title'],links)
 with urllib.request.urlopen(base+'/information.php'+links[0],timeout=15) as r: detail=html.unescape(r.read().decode())
 body=re.sub(r'<[^>]+>',' ',detail)
 body=re.sub(r'\s+',' ',body)
 for part in item['new'].split('\n'):
  if len(part)>20: assert part in body,(item['title'],part)
print('PASS: 입찰·채용·정보공개 42건의 검색·상세·개별 원고')
