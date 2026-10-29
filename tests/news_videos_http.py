#!/usr/bin/env python3
"""Read-only checks for video catalog, playback, captions, and byte-range seeking."""
import argparse, re, urllib.parse, urllib.request, urllib.error
from html.parser import HTMLParser
class Page(HTMLParser):
 def __init__(self,body):super().__init__(convert_charrefs=True);self.links=[];self.sources=[];self.tracks=[];self.feed(body)
 def handle_starttag(self,tag,attrs):
  a=dict(attrs)
  if tag=='a':self.links.append(a)
  if tag=='source':self.sources.append(a)
  if tag=='track':self.tracks.append(a)
def get(base,path,headers=None):
 try:r=urllib.request.urlopen(urllib.request.Request(base+path,headers=headers or {}),timeout=20)
 except urllib.error.HTTPError as e:r=e
 with r:return r.status,r.read(),r.headers
p=argparse.ArgumentParser();p.add_argument('--base',default='http://127.0.0.1:8088');base=p.parse_args().base.rstrip('/')
status,data,_=get(base,'/service.php?topic=news-3-1');page=Page(data.decode())
links=[a['href'] for a in page.links if re.match(r'/service.php\?topic=news-3-1.*[&]id=\d+',a.get('href',''))]
assert status==200 and len(links)>=3,(status,links)
for path in links:
 status,data,_=get(base,path);body=data.decode();detail=Page(body)
 assert status==200 and len(detail.sources)==1 and len(detail.tracks)==1 and '영상 내용' in body and '음성은 제공되지 않습니다' in body,path
 video=detail.sources[0]['src'];caption=detail.tracks[0]['src']
 status,data,h=get(base,video);assert status==200 and h.get_content_type()=='video/mp4' and data[4:8]==b'ftyp',video
 status,part,h=get(base,video,{'Range':'bytes=0-127'});assert status==206 and len(part)==128 and h.get('Content-Range','').startswith('bytes 0-127/'),video
 assert get(base,video,{'Range':'bytes=99999999-'})[0]==416
 status,vtt,h=get(base,caption);assert status==200 and h.get_content_type()=='text/vtt' and vtt.startswith(b'WEBVTT') and '00:00:08.000'.encode() in vtt
status,data,_=get(base,'/service.php?'+urllib.parse.urlencode({'topic':'news-3-1','q':'회의공간'}));assert status==200 and '편안한 공항 이용을 위한 공간' in data.decode()
status,data,_=get(base,'/service.php?'+urllib.parse.urlencode({'topic':'news-3-1','q':'%_!'}));assert status==200 and '검색 결과가 없습니다' in data.decode()
status,data,_=get(base,'/search.php?'+urllib.parse.urlencode({'q':'하늘공항의 하루'}));assert status==200 and '/service.php?topic=news-3-1&amp;id=' in data.decode()
status,data,_=get(base,links[0]+'&page=2');assert status==200 and 'page=2' in data.decode()
assert get(base,'/news-video-file.php?id=999999')[0]==404
print('PASS: 동영상 목록·검색·상세·재생 파일·자막·구간 재생')
