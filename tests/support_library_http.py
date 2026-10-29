#!/usr/bin/env python3
"""Read-only checks for published support resources and public-board search."""
import argparse, urllib.parse, urllib.request, urllib.error
from io import BytesIO
from zipfile import ZipFile
from html.parser import HTMLParser

class Page(HTMLParser):
    def __init__(self, body):
        super().__init__(convert_charrefs=True); self.rows=[]; self.current=None; self.cell=None
        self.feed(body)
    def handle_starttag(self, tag, attrs):
        a=dict(attrs)
        if tag=='tr' and 'class' in a:
            for kind in ('support-document-row','support-board-row'):
                if kind in a['class'].split(): self.current={'kind':kind,'values':[], 'links':[]};break
        if self.current is not None and tag=='td': self.cell=''
        if self.current is not None and tag=='a': self.current['links'].append(a.get('href',''))
    def handle_data(self, data):
        if self.cell is not None: self.cell+=data
    def handle_endtag(self, tag):
        if tag=='td' and self.cell is not None: self.current['values'].append(self.cell.strip());self.cell=None
        if tag=='tr' and self.current is not None:self.rows.append(self.current);self.current=None

def fetch(base,path,binary=False):
    try:r=urllib.request.urlopen(base+path,timeout=20)
    except urllib.error.HTTPError as error:r=error
    with r:
        data=r.read(); return r.status,(data if binary else data.decode('utf-8',errors='replace')),r.headers

def main():
    arg=argparse.ArgumentParser();arg.add_argument('--base',default='http://127.0.0.1:8088');base=arg.parse_args().base.rstrip('/')
    mapping={
      'support-1-1':['보호구역 출입 절차 안내서','출입 업무 준비 체크리스트'], 'support-1-2':['보호구역 출입 절차 안내서'],
      'support-2-1':['공항시설 사용료 안내서','시설사용 확인 서식'], 'support-2-2':['공항시설 사용료 안내서'],
      'support-2-3':['임대시설 이용 안내서'], 'support-2-4':['이동지역 안전과 장애물 관리 안내서'],
      'support-2-5':['이동지역 안전과 장애물 관리 안내서'], 'support-2-6':['이동지역 안전과 장애물 관리 안내서'],
      'support-3-1':['공항 안전관리 안내서'], 'support-3-2':['공항 안전관리 안내서'], 'support-3-3':['안전성과지표 관리 안내서'],
      'support-3-4':['공항 안전관리 안내서'], 'support-3-5':['안전 제보 기록 작성 안내서','안전 제보 메모 서식'],
      'support-3-6':['공항 안전관리 안내서'], 'support-4-1':['공항기술 협력 안내서'], 'support-5-1':['공항소방 예방 및 대피 안내서'],
      'support-6-1':['전자고지와 정기권 확인 안내서'], 'support-6-2':['전자고지와 정기권 확인 안내서'],
      'support-6-3':['사규 열람 및 개정 의견 안내서','사규 개정 의견 정리 서식'], 'support-6-4':['사규 열람 및 개정 의견 안내서'],
    }
    checked=set()
    for topic,titles in mapping.items():
        status,html,_=fetch(base,'/service.php?topic='+topic); page=Page(html)
        assert status==200 and 'support-documents' in html,topic
        rows=[r for r in page.rows if r['kind']=='support-document-row']
        for title in titles:
            matches=[r for r in rows if r['values'][0]==title]; assert len(matches)==1,(topic,title,rows)
            row=matches[0]; detail=next((x for x in row['links'] if x.startswith('/content.php?kind=form&id=')),None)
            file=next((x for x in row['links'] if x.startswith('/content-file.php?id=')),None)
            assert detail and file,(topic,title)
            if title in checked: continue
            checked.add(title)
            status,detailbody,_=fetch(base,detail);assert status==200 and title in detailbody,(topic,title)
            status,data,headers=fetch(base,file,True);assert status==200,(topic,title)
            if headers.get_content_type()=='application/pdf': assert data.startswith(b'%PDF-'),title
            else:
                assert headers.get_content_type()=='application/vnd.openxmlformats-officedocument.wordprocessingml.document',title
                with ZipFile(BytesIO(data)) as doc: assert doc.testzip() is None and title in doc.read('word/document.xml').decode('utf-8'),title
    board_attachments={
      'support-3-4':['우천 시 보행구역 이용안내','공용구역 공사 동선 변경 안내','승강기 점검시간 안내','휴게공간 임시 이용제한 안내'],
      'support-6-3':['누리집 공개정보 관리지침 안내','협력업무 기록관리 안내','고객 문의 처리 기준 안내','시설점검 결과 검토 절차 안내'],
    }
    for topic,titles in board_attachments.items():
        status,html,_=fetch(base,'/service.php?topic='+topic)
        rows=[r for r in Page(html).rows if r['kind']=='support-board-row']
        for title in titles:
            match=[r for r in rows if r['values'][0]==title]
            assert len(match)==1,(topic,title)
            href=next((l for l in match[0]['links'] if l.startswith('/post-file.php?id=')),None)
            assert href,(topic,title,'첨부파일 누락')
            status,data,headers=fetch(base,href,True)
            assert status==200 and headers.get_content_type()=='application/pdf' and data.startswith(b'%PDF-'),(topic,title)
    for topic,term in [('support-3-4','보행'),('support-6-3','기록관리')]:
        url='/service.php?'+urllib.parse.urlencode({'topic':topic,'q':term})
        status,html,_=fetch(base,url);page=Page(html);rows=[r for r in page.rows if r['kind']=='support-board-row']
        assert status==200 and rows,(topic,term)
        assert any(term in r['values'][0] for r in rows),(topic,term)
        href=next((l for r in rows for l in r['links'] if l.startswith('/information.php?id=')),None)
        assert href and fetch(base,href)[0]==200,(topic,href)
        status,html,_=fetch(base,'/service.php?'+urllib.parse.urlencode({'topic':topic,'q':'%_!'}))
        assert status==200 and '검색 결과가 없습니다' in html,topic
        status,_,_=fetch(base,'/service.php?'+urllib.parse.urlencode({'topic':topic,'q':'가'*101}))
        assert status==422,(topic,status)
        status,html,_=fetch(base,'/service.php?'+urllib.parse.urlencode({'topic':topic,'page':2}))
        assert status==200 and any(r['kind']=='support-board-row' for r in Page(html).rows),topic
    print('PASS: 업무지원 20개 항목의 공개자료·상세·다운로드 및 안전/사규 게시판 검색')
if __name__=='__main__':main()
