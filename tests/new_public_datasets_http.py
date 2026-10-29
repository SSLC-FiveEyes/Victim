#!/usr/bin/env python3
"""Read-only checks for five new datasets, linked posts, CSV and JSON downloads."""
import argparse,csv,io,json,re,urllib.parse,urllib.request
from html.parser import HTMLParser

p=argparse.ArgumentParser();p.add_argument('--base',default='http://127.0.0.1:8088');base=p.parse_args().base.rstrip('/')
items=[
 ('지역공항 서비스 분류 자료','airport-service-categories','지역공항 서비스 분류'),
 ('공개자료 분류코드 자료','public-resource-codes','공개자료 분류코드'),
 ('고객 문의 분야별 통계 자료','customer-inquiry-statistics','고객 문의 분야별 통계'),
 ('편의시설 점검주기 안내 자료','facility-inspection-intervals','편의시설 점검주기 안내'),
 ('환경 캠페인 활동목록 자료','environment-campaigns','환경 캠페인 활동목록'),
]
class Links(HTMLParser):
 def __init__(self,source):super().__init__(convert_charrefs=True);self.links=[];self.current=None;self.feed(source)
 def handle_starttag(self,tag,attrs):
  if tag=='a':self.current=[dict(attrs).get('href',''),'']
 def handle_data(self,data):
  if self.current is not None:self.current[1]+=data
 def handle_endtag(self,tag):
  if tag=='a' and self.current is not None:self.links.append(self.current);self.current=None
def get(path):
 with urllib.request.urlopen(urllib.parse.urljoin(base,path),timeout=20) as r:return r.read(),r.headers
for title,slug,expected_title in items:
 listing,_=get('/information.php?'+urllib.parse.urlencode({'category':'공공데이터','q':title}))
 posts=[u for u,t in Links(listing.decode()).links if t.strip()==title and u.startswith('?id=')]
 assert len(posts)==1,(title,posts)
 post,_=get('/information.php'+posts[0]); links=Links(post.decode()).links
 for label in ('자료 상세 보기 →','CSV 다운로드','JSON 다운로드'):
  matches=[u for u,t in links if t.strip()==label];assert len(matches)==1,(title,label,matches)
  assert slug in matches[0],(title,label,matches)
 detail,_=get('/data.php?'+urllib.parse.urlencode({'dataset':slug}));assert expected_title in detail.decode()
 data,headers=get('/api/data.php?'+urllib.parse.urlencode({'dataset':slug,'download':'1'}))
 assert headers.get_content_type()=='application/json' and headers.get('Content-Disposition','').startswith('attachment;'),slug
 parsed=json.loads(data);assert parsed['dataset']==slug and parsed['title']==expected_title and parsed['synthetic'] is True,slug
 fields=list(parsed['fields']);records=parsed['items'];assert fields and len(records)>=5,slug
 csv_bytes,headers=get('/data.php?'+urllib.parse.urlencode({'dataset':slug,'format':'csv'}))
 assert headers.get_content_type()=='text/csv' and headers.get('Content-Disposition','').startswith('attachment;') and csv_bytes.startswith(b'\xef\xbb\xbf'),slug
 rows=list(csv.reader(io.StringIO(csv_bytes.decode('utf-8-sig'),newline='')));assert rows[0]==fields and len(rows)==len(records)+1,slug
 for line,record in zip(rows[1:],records):
  assert line==[str(record.get(field,'')) for field in fields],(slug,line,record)
  assert all(not re.match(r'^[\x00-\x20]*[=+@\-]',v) for v in line),(slug,line)
print('PASS: 원자료 5종 게시물·상세·CSV/JSON 내려받기와 행·열 내용 일치')
