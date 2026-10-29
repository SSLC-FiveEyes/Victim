#!/usr/bin/env python3
"""Read-only checks of topic-specific ESG resources and the report download."""
import argparse
from html.parser import HTMLParser
import urllib.request

class Links(HTMLParser):
    def __init__(self,html):
        super().__init__(convert_charrefs=True)
        self.in_library=False; self.depth=0; self.links=[]
        self.feed(html)
    def handle_starttag(self,tag,attrs):
        a=dict(attrs)
        if tag=='section' and a.get('aria-labelledby')=='esg-library-title': self.in_library=True; self.depth=1
        elif self.in_library and tag=='section': self.depth+=1
        if self.in_library and tag=='a': self.links.append(a.get('href',''))
    def handle_endtag(self,tag):
        if self.in_library and tag=='section':
            self.depth-=1
            if not self.depth:self.in_library=False

def fetch(base,path):
    with urllib.request.urlopen(base+path,timeout=15) as res:
        assert res.status==200,path
        return res.read(),res.headers

def main():
    p=argparse.ArgumentParser();p.add_argument('--base',default='http://127.0.0.1:8088');base=p.parse_args().base.rstrip('/')
    topics=['esg-1-1','esg-1-2','esg-1-3','esg-2-1',*[f'esg-3-{i}' for i in range(1,6)],*[f'esg-4-{i}' for i in range(1,4)],'esg-5-1']
    for topic in topics:
        body,_=fetch(base,'/service.php?topic='+topic);links=Links(body.decode('utf-8')).links
        assert '/information.php?category=ESG' in links,topic
        posts=[x for x in links if x.startswith('/information.php?id=')]
        assert posts,(topic,links)
        for post in posts:
            detail,_=fetch(base,post); detail=detail.decode('utf-8')
            assert '첨부파일' in detail and '/post-file.php?id=' in detail,(topic,post)
        if topic=='esg-1-3':
            files=[x for x in links if x.startswith('/content-file.php?id=')]
            assert files,(topic,links)
            data,headers=fetch(base,files[0]);assert data.startswith(b'%PDF-') and headers.get_content_type()=='application/pdf'
    print(f'PASS: ESG {len(topics)}개 메뉴의 관련 자료·첨부 연결 및 지속가능경영 PDF')
if __name__=='__main__':main()
