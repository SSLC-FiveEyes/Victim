#!/usr/bin/env python3
"""Read-only checks of the combined public press board."""
import argparse
import re
import urllib.parse
import urllib.request
from html.parser import HTMLParser

class Page(HTMLParser):
    def __init__(self, source):
        super().__init__(convert_charrefs=True);self.rows=[];self.link=None;self.feed(source)
    def handle_starttag(self,tag,attrs):
        a=dict(attrs)
        if tag=='a' and 'table-title' in a.get('class','').split():self.link=[a.get('href',''),'']
    def handle_data(self,data):
        if self.link is not None:self.link[1]+=data
    def handle_endtag(self,tag):
        if tag=='a' and self.link is not None:self.rows.append(self.link);self.link=None

def main():
    parser=argparse.ArgumentParser();parser.add_argument('--base',default='http://127.0.0.1:8088');args=parser.parse_args();base=args.base.rstrip('/')
    def get(path):
        with urllib.request.urlopen(base+path,timeout=15) as r:
            assert r.status==200
            return r.read().decode('utf-8')
    def board(**params):return get('/content.php?'+urllib.parse.urlencode({'kind':'press',**params}))
    first=board(); assert '기존 보도자료</h3>' not in first
    count=re.search(r'총\s*<strong>(\d+)</strong>건',first);assert count;total=int(count.group(1));assert total>=13
    paths=[]
    for index in range(1,(total+11)//12+1):
        text=board(page=index);rows=Page(text).rows
        assert len(rows)==min(12,total-12*(index-1)),(index,len(rows),total)
        paths.extend(h for h,_ in rows)
    assert len(paths)==len(set(paths))==total
    assert any(h.startswith('/information.php?id=') for h in paths)
    assert any(h.startswith('/content.php?kind=press&amp;id=') or h.startswith('/content.php?kind=press&id=') for h in paths)
    for title,prefix in [('하늘공항 가족휴게공간 재개장 준비 소식','/information.php?id='),('가족휴게공간 안내 개선 소식','/content.php?kind=press&id=')]:
        result=board(q=title); matches=[h for h,t in Page(result).rows if t.strip()==title]
        assert len(matches)==1 and matches[0].startswith(prefix),(title,matches)
        detail=get(matches[0]);assert title in detail
    filtered=board(category='보도자료'); filtered_rows=Page(filtered).rows
    assert filtered_rows and all(h.startswith(('/information.php?id=','/content.php?kind=press&id=')) for h,_ in filtered_rows)
    empty=board(q='__not_a_press_title_8675309__');assert '등록된 자료가 없거나 검색 결과가 없습니다.' in empty
    print(f'PASS: 보도자료 {total}건 통합 목록·페이지·검색·분류 및 기존 상세 링크')
if __name__=='__main__':main()
