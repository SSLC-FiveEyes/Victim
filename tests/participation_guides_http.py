#!/usr/bin/env python3
"""Read-only coverage of customer-participation guides and public documents."""
import argparse,urllib.parse,urllib.request,urllib.error
from html.parser import HTMLParser
from io import BytesIO
from zipfile import ZipFile
class Page(HTMLParser):
 def __init__(self,body):super().__init__(convert_charrefs=True);self.rows=[];self.row=None;self.cell=None;self.links=[];self.cur=None;self.feed(body)
 def handle_starttag(self,tag,attrs):
  a=dict(attrs)
  if tag=='tr' and 'participation-document-row' in a.get('class','').split():self.row={'cells':[],'links':[]}
  if self.row is not None and tag=='td':self.cell=''
  if tag=='a':
   self.cur=[a.get('href',''),'']
   if self.row is not None:self.row['links'].append(a.get('href',''))
 def handle_data(self,data):
  if self.cell is not None:self.cell+=data
  if self.cur is not None:self.cur[1]+=data
 def handle_endtag(self,tag):
  if tag=='td' and self.cell is not None:self.row['cells'].append(self.cell.strip());self.cell=None
  if tag=='tr' and self.row is not None:self.rows.append(self.row);self.row=None
  if tag=='a' and self.cur is not None:self.links.append(self.cur);self.cur=None
def fetch(base,path):
 try:r=urllib.request.urlopen(base+path,timeout=20)
 except urllib.error.HTTPError as e:r=e
 with r:return r.status,r.read(),r.headers
p=argparse.ArgumentParser();p.add_argument('--base',default='http://127.0.0.1:8088');base=p.parse_args().base.rstrip('/')
mapping={
 'participation-2-1':['공항 이용 문의 작성 안내','공항 이용 문의 정리 서식'],
 'participation-3-1':['고객의 소리 게시판 이용 안내'],
 'participation-4-1':['기업 규제와 애로 의견 정리 안내','기업 규제와 애로 의견 정리 서식'],
 'participation-4-2':['기업 규제와 애로 의견 정리 안내','기업 규제와 애로 의견 정리 서식'],
 'participation-4-3':['기업 의견 보호와 응대 원칙 안내'],
 'participation-5-1':['중소기업 기술 제안 준비 안내'],
 'participation-6-1':['공항 서비스 의견 조사 안내'],
}
checked=set()
for topic,titles in mapping.items():
 status,data,_=fetch(base,'/service.php?topic='+topic);html=data.decode();page=Page(html)
 assert status==200 and 'participation-documents' in html,(topic,status)
 for title in titles:
  rows=[r for r in page.rows if r['cells'][0]==title];assert len(rows)==1,(topic,title,rows)
  row=rows[0];detail=next((x for x in row['links'] if x.startswith('/content.php?kind=form&id=')),None)
  file=next((x for x in row['links'] if x.startswith('/content-file.php?id=')),None);assert detail and file,(topic,title)
  if title in checked:continue
  checked.add(title)
  status,body,_=fetch(base,detail);assert status==200 and title in body.decode(),title
  status,body,h=fetch(base,file);assert status==200,title
  if h.get_content_type()=='application/pdf':assert body.startswith(b'%PDF-') and len(body)>1000,title
  else:
   assert h.get_content_type()=='application/vnd.openxmlformats-officedocument.wordprocessingml.document',title
   with ZipFile(BytesIO(body)) as z:assert z.testzip() is None and title in z.read('word/document.xml').decode(),title
for title in ['고객참여 서식 이용 안내','공항 이용 문의 정리 서식']:
 status,data,_=fetch(base,'/content.php?'+urllib.parse.urlencode({'kind':'form','q':title}));assert status==200 and title in data.decode(),title
status,data,_=fetch(base,'/service.php?topic=participation-1-1');assert status==200 and '공지사항' in data.decode()
status,data,_=fetch(base,'/service.php?topic=participation-2-2');assert status==200 and '서식자료실' in data.decode()
status,data,_=fetch(base,'/service.php?topic=participation-3-1');page=Page(data.decode())
assert any(u=='/customer/board.php' for u,t in page.links)
assert any(u=='/customer/tickets.php?new=1' for u,t in page.links)
print('PASS: 고객참여 9개 메뉴 안내·관련 자료·서식 상세 및 다운로드')
