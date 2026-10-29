#!/usr/bin/env python3
"""뉴스 자료 화면·검색과 기존 안전알리미 연결의 읽기 전용 확인."""
import argparse
import urllib.parse
import urllib.request
import urllib.error
from html.parser import HTMLParser

class Links(HTMLParser):
    def __init__(self, html):
        super().__init__(convert_charrefs=True); self.items=[]; self.current=None; self.feed(html)
    def handle_starttag(self,tag,attrs):
        a=dict(attrs)
        if tag=='a': self.current=[a.get('href',''),'']
    def handle_data(self,data):
        if self.current is not None: self.current[1]+=data
    def handle_endtag(self,tag):
        if tag=='a' and self.current is not None:self.items.append(self.current); self.current=None

def fetch(base,path):
    try:r=urllib.request.urlopen(base+path,timeout=20)
    except urllib.error.HTTPError as error:r=error
    with r:return r.status,r.read().decode('utf-8',errors='replace')

def main():
    parser=argparse.ArgumentParser();parser.add_argument('--base',default='http://127.0.0.1:8088');base=parser.parse_args().base.rstrip('/')
    for kind in ('publication','photo','press'):
        status,html=fetch(base,'/content.php?kind='+kind)
        assert status==200 and '자료실 바로가기' in html and '/service.php?topic=news-3-1' in html and '/service.php?topic=news-4-1' in html,kind
    for kind,term in [('publication','하늘'),('photo','공항')]:
        status,html=fetch(base,'/content.php?'+urllib.parse.urlencode({'kind':kind,'q':term}))
        links=Links(html).items
        detail=next((u for u,t in links if u.startswith('/content.php?kind='+kind+'&id=') and 'q=' in u),None)
        assert status==200 and detail,(kind,term)
        status,body=fetch(base,detail); assert status==200 and '목록으로' in body,kind
        back=next((u for u,t in Links(body).items if t.strip()=='목록으로'),None)
        assert back and urllib.parse.parse_qs(urllib.parse.urlparse(back).query).get('q')==[term],(kind,back)
    status,html=fetch(base,'/service.php?topic=news-4-1')
    assert status==200 and 'support-board' in html and '안전알리미 공개자료' in html
    for term in ('우천','승강기'):
        status,body=fetch(base,'/service.php?'+urllib.parse.urlencode({'topic':'news-4-1','q':term}))
        links=Links(body).items
        assert status==200 and any(term in t and u.startswith('/information.php?id=') for u,t in links),(term,links)
        assert any(u.startswith('/post-file.php?id=') for u,t in links),term
    status,body=fetch(base,'/service.php?'+urllib.parse.urlencode({'topic':'news-4-1','q':'%_!'}))
    assert status==200 and '검색 결과가 없습니다' in body
    status,_=fetch(base,'/service.php?'+urllib.parse.urlencode({'topic':'news-4-1','q':'가'*101}))
    assert status==422
    print('PASS: 뉴스 자료실 연결·목록 복귀·안전알리미 검색·상세·첨부')

if __name__=='__main__':main()
