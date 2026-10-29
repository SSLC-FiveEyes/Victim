#!/usr/bin/env python3
"""Read-only integration checks for the management boards and source datasets."""
import argparse, json, urllib.parse, urllib.request, urllib.error
from io import BytesIO
from zipfile import ZipFile
from html.parser import HTMLParser

class Page(HTMLParser):
    def __init__(self,body):
        super().__init__(convert_charrefs=True); self.links=[]; self.rows=[]; self.row=None; self.stack=[]
        self.feed(body)
    def handle_starttag(self,tag,attrs):
        a=dict(attrs)
        if tag=='a': self.links.append(a)
        if tag=='tr' and 'class' in a:
            for kind in ('management-row','management-space-row','management-related-row','management-form-row'):
                if kind in a['class'].split(): self.row={'kind':kind,'values':[],'links':[]};break
        if self.row is not None and tag in ('td','th'):self.stack.append('')
        if self.row is not None and tag=='a': self.row['links'].append(a.get('href',''))
    def handle_data(self,data):
        if self.stack:self.stack[-1]+=data
    def handle_endtag(self,tag):
        if tag in ('td','th') and self.stack:self.row['values'].append(self.stack.pop().strip())
        if tag=='tr' and self.row is not None:self.rows.append(self.row);self.row=None

def fetch(base,path):
    try:r=urllib.request.urlopen(base+path,timeout=20)
    except urllib.error.HTTPError as err:r=err
    with r:return r.status,r.read().decode('utf-8',errors='replace'),r.headers

def main():
    p=argparse.ArgumentParser();p.add_argument('--base',default='http://127.0.0.1:8088');base=p.parse_args().base.rstrip('/')
    topics=[*(f'management-1-{i}' for i in range(1,4)),*(f'management-2-{i}' for i in range(1,10)),*(f'management-3-{i}' for i in range(1,4)),*(f'management-4-{i}' for i in range(1,3))]
    for topic in topics:
        status,html,_=fetch(base,'/service.php?topic='+topic)
        assert status==200 and any(x in html for x in ('management-board','management-related','management-forms','management-spaces')),topic
    for topic,term in [('management-1-1','사업운영계획'),('management-2-1','여객'),('management-2-4','여객')]:
        path='/service.php?'+urllib.parse.urlencode({'topic':topic,'q':term})
        status,html,_=fetch(base,path); page=Page(html)
        rows=[r for r in page.rows if r['kind']=='management-row']; assert status==200 and rows,(topic,term)
        assert any(term in x['values'][0] for x in rows),(topic,rows)
        link=next((l for r in rows for l in r['links'] if l.startswith('/information.php?id=')),None); assert link,topic
        status,detail,_=fetch(base,link); assert status==200 and '첨부파일' in detail and '/post-file.php?id=' in detail,link
        attachment=next((l for r in rows for l in r['links'] if l.startswith('/post-file.php?id=')),None);assert attachment,topic
        status,_,headers=fetch(base,attachment);assert status==200 and headers.get_content_type()=='application/pdf',attachment
        wildcard='/service.php?'+urllib.parse.urlencode({'topic':topic,'q':'%_!'})
        status,html,_=fetch(base,wildcard);assert status==200 and '검색 결과가 없습니다' in html,topic
        oversized='/service.php?'+urllib.parse.urlencode({'topic':topic,'q':'가'*101})
        status,_,_=fetch(base,oversized);assert status==422,(topic,status)
    status,html,_=fetch(base,'/service.php?topic=management-2-1&page=2'); page=Page(html)
    assert status==200 and any(r['kind']=='management-row' for r in page.rows),'입찰 2페이지'
    status,raw,_=fetch(base,'/api/data.php?dataset=spaces'); data=json.loads(raw)
    status,html,_=fetch(base,'/service.php?topic=management-3-2');page=Page(html)
    actual=[r['values'] for r in page.rows if r['kind']=='management-space-row']
    expected=[[str(r.get(k,'—')) for k in ('airport','floor','purpose','area_m2')] for r in data['items']]
    assert status==200 and actual==expected and '임대계약' in html and '아닙니다' in html,(actual,expected)
    for suffix in ['/data.php?dataset=spaces','/data.php?dataset=spaces&format=csv','/api/data.php?dataset=spaces']:
        assert any(x.get('href')==suffix for x in page.links),suffix
    status,html,_=fetch(base,'/service.php?topic=management-2-9');page=Page(html)
    assert status==200 and any(r['kind']=='management-form-row' for r in page.rows),'서식 목록'
    for title in ('입찰공고 검토 체크리스트','계약 업무 인수인계서'):
        links=[link for row in page.rows if row['kind']=='management-form-row' and title in row['values'][0] for link in row['links'] if link.startswith('/content.php?kind=form&id=')]
        assert len(links)==1,(title,links)
        status,detail,_=fetch(base,links[0]);doc=Page(detail)
        files=[link.get('href','') for link in doc.links if link.get('href','').startswith('/content-file.php?id=')]
        assert status==200 and files,title
        with urllib.request.urlopen(base+files[0],timeout=20) as response:
            assert response.headers.get_content_type()=='application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            data=response.read()
        with ZipFile(BytesIO(data)) as archive:
            assert archive.testzip() is None and title in archive.read('word/document.xml').decode('utf-8'),title
    for topic in ('management-3-1','management-3-2','management-3-3','management-4-1','management-4-2'):
        status,html,_=fetch(base,'/service.php?topic='+topic); page=Page(html)
        assert status==200 and 'management-document' in html,topic
        files=[a.get('href','') for a in page.links if a.get('href','').startswith('/content-file.php?id=')]
        assert files,topic
        status,_,headers=fetch(base,files[0]);assert status==200 and headers.get_content_type()=='application/pdf',topic
    print('PASS: 열린경영 17개 자료 연결·실제 게시물 검색/상세/다운로드·공개 공간 원자료·서식')
if __name__=='__main__':main()
