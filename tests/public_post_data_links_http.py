#!/usr/bin/env python3
"""Public-data posts link directly to their real CSV and JSON endpoints."""
import argparse,csv,io,json
from html.parser import HTMLParser
from urllib.parse import urlencode,urljoin
from urllib.request import urlopen
p=argparse.ArgumentParser();p.add_argument('--base',default='http://127.0.0.1:8088');base=p.parse_args().base.rstrip('/')
class Links(HTMLParser):
 def __init__(self,source):super().__init__(convert_charrefs=True);self.links=[];self.current=None;self.feed(source)
 def handle_starttag(self,tag,attrs):
  if tag=='a':self.current=[dict(attrs).get('href',''),'']
 def handle_data(self,data):
  if self.current is not None:self.current[1]+=data
 def handle_endtag(self,tag):
  if tag=='a' and self.current is not None:self.links.append(self.current);self.current=None
def get(path):
 with urlopen(urljoin(base,path),timeout=15) as r:return r.read(),r.headers
entries=[('월간 가상 여객 이용실적 자료','statistics'),('공항별 공개 편의시설 목록 자료','facilities'),('교통연계 안내 목록 자료','transport'),('가상 주차장 안내정보 자료','parking'),('공항 문화행사 일정 자료','events'),('시설 사용 안내항목 자료','spaces'),('데이터 갱신 이력 자료','updates')]
for title,slug in entries:
 listing,_=get('/information.php?'+urlencode({'category':'공공데이터','q':title}))
 found=[url for url,text in Links(listing.decode()).links if text.strip()==title and url.startswith('?id=')]
 assert len(found)==1,(title,found)
 detail,_=get('/information.php'+found[0]); links=Links(detail.decode()).links
 for label in ('자료 상세 보기 →','CSV 다운로드','JSON 보기'):
  result=[url for url,text in links if text.strip()==label];assert len(result)==1,(title,label,result)
  data,headers=get(result[0]);assert len(data)>2,(title,label)
  if label=='CSV 다운로드':assert headers.get_content_type()=='text/csv' and len(list(csv.reader(io.StringIO(data.decode('utf-8-sig')))))>1,title
  if label=='JSON 보기':json.loads(data)
print('PASS: 공공데이터 게시물 7건의 상세·CSV·JSON 직접 연결')
