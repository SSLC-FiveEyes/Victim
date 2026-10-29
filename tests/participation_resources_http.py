#!/usr/bin/env python3
"""Read-only checks of participation guides, notices and attachments."""
import argparse,hashlib,urllib.parse,urllib.request
from html.parser import HTMLParser
from pathlib import Path
from io import BytesIO
from zipfile import ZipFile
ROOT=Path(__file__).resolve().parents[1]
class Links(HTMLParser):
 def __init__(self,source):super().__init__(convert_charrefs=True);self.links=[];self.current=None;self.feed(source)
 def handle_starttag(self,tag,attrs):
  if tag=='a':self.current=[dict(attrs).get('href',''),'']
 def handle_data(self,text):
  if self.current is not None:self.current[1]+=text
 def handle_endtag(self,tag):
  if tag=='a' and self.current is not None:self.links.append(self.current);self.current=None
def get(path):
 with urllib.request.urlopen(base+path,timeout=20) as r:return r.read(),r.headers
p=argparse.ArgumentParser();p.add_argument('--base',default='http://127.0.0.1:8088');base=p.parse_args().base.rstrip('/')
records=[
 ('form','공항 이용 문의 작성 안내','participation-inquiry-guide','pdf'),
 ('form','고객참여 서식 이용 안내','participation-forms-guide','pdf'),
 ('form','고객의 소리 게시판 이용 안내','participation-voice-guide','pdf'),
 ('form','기업 규제와 애로 의견 정리 안내','participation-business-guide','pdf'),
 ('form','기업 의견 보호와 응대 원칙 안내','participation-business-charter','pdf'),
 ('form','중소기업 기술 제안 준비 안내','participation-technology-guide','pdf'),
 ('form','공항 서비스 의견 조사 안내','participation-survey-guide','pdf'),
 ('form','공항 이용 문의 정리 서식','participation-inquiry-form','docx'),
 ('form','기업 규제와 애로 의견 정리 서식','participation-business-form','docx'),
 ('notice','고객의 소리 게시판 이용 안내','participation-voice-guide','pdf'),
 ('notice','공항 이용 문의 작성 및 확인 방법 안내','participation-inquiry-guide','pdf'),
 ('notice','기업 규제와 애로 의견 정리 자료 안내','participation-business-guide','pdf'),
]
for kind,title,key,extension in records:
 path='/content.php?'+urllib.parse.urlencode({'kind':kind,'q':title})
 listing,_=get(path);matches=[u for u,t in Links(listing.decode()).links if t.strip()==title and u.startswith('/content.php?kind='+kind+'&id=')]
 assert len(matches)==1,(kind,title,matches)
 detail,_=get(matches[0]);files=[u for u,t in Links(detail.decode()).links if u.startswith('/content-file.php?id=') and title+'.'+extension in t]
 assert len(files)==1,(title,files)
 data,headers=get(files[0]);source=(ROOT/'database/seed-assets/participation-guides'/f'{key}.{extension}').read_bytes()
 assert hashlib.sha256(data).digest()==hashlib.sha256(source).digest(),title
 if extension=='pdf':assert data.startswith(b'%PDF-') and headers.get_content_type()=='application/pdf',title
 else:
  assert headers.get_content_type()=='application/vnd.openxmlformats-officedocument.wordprocessingml.document',title
  with ZipFile(BytesIO(data)) as archive:assert archive.testzip() is None and title in archive.read('word/document.xml').decode('utf-8'),title
print('PASS: 고객참여 안내·서식 9종, 공지 3건의 검색·상세·첨부 다운로드')
