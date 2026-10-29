#!/usr/bin/env python3
"""Read-only checks of the two views of the public information board."""
from html import unescape
from html.parser import HTMLParser
import re
import urllib.error
import urllib.parse
import urllib.request

BASE='http://127.0.0.1:8088'
TOPICS=('disclosure-2-1','disclosure-2-2')
class Board(HTMLParser):
    def __init__(self,body):
        super().__init__(convert_charrefs=True); self.in_board=False; self.depth=0
        self.rows=[]; self.current=None; self.total=None; self._total=False; self._strong=False
        self.text=[]; self.feed(body)
    def handle_starttag(self,tag,attrs):
        attrs=dict(attrs)
        if tag=='section' and attrs.get('id')=='disclosure-list': self.in_board=True; self.depth=1; return
        if not self.in_board: return
        if tag=='section': self.depth+=1
        if tag=='tr' and 'disclosure-row' in attrs.get('class','').split(): self.current=[]
        if tag=='a' and self.current is not None and attrs.get('href','').startswith('/information.php?id='):
            self.current.append(attrs['href'])
        if tag=='p' and 'disclosure-total' in attrs.get('class','').split(): self._total=True
        if tag=='strong' and self._total: self._strong=True
    def handle_endtag(self,tag):
        if not self.in_board: return
        if tag=='tr' and self.current is not None: self.rows.extend(self.current); self.current=None
        if tag=='strong' and self._strong: self._strong=False
        if tag=='p' and self._total: self._total=False
        if tag=='section':
            self.depth-=1
            if self.depth==0: self.in_board=False
    def handle_data(self,data):
        if self.in_board:
            self.text.append(data)
            if self._strong and self._total and data.strip().isdigit(): self.total=int(data.strip())

def fetch(topic,params=None):
    url=BASE+'/service.php?'+urllib.parse.urlencode({'topic':topic,**(params or {})})
    with urllib.request.urlopen(url,timeout=15) as response: return response.read().decode('utf-8')
def board(topic,params=None):
    source=fetch(topic,params); b=Board(source)
    assert b.total is not None, f'공개자료 목록이 렌더링되지 않음: {topic}'
    assert '동일한 정보공개 자료' in ''.join(b.text)
    return b,source
first,source=board(TOPICS[0]); second,_=board(TOPICS[1])
assert first.total==second.total and first.rows==second.rows
assert len(first.rows)==min(10,first.total) and len(set(first.rows))==len(first.rows)
for topic in TOPICS:
    b,body=board(topic)
    for path in b.rows:
        with urllib.request.urlopen(BASE+path,timeout=15) as response: assert response.status==200
    if b.rows:
        match=re.search(r'<a class="table-title" href="'+re.escape(b.rows[0])+r'">(.*?)</a>',body)
        assert match, '첫 자료 제목 누락'
        title=unescape(re.sub(r'<[^>]*>','',match.group(1))).strip()
        matches,_=board(topic,{'q':title[:3]}); assert b.rows[0] in matches.rows,'제목 검색 실패'
        with urllib.request.urlopen(BASE+b.rows[0],timeout=15) as response: detail=response.read().decode('utf-8')
        article=re.search(r'<div class="article-body">(.*?)</div>',detail,re.S)
        if article:
            text=unescape(re.sub(r'<[^>]*>',' ',article.group(1)))
            term=next((word for word in re.findall(r'[가-힣]{3,}',text) if word not in title),None)
            if term:
                matches,_=board(topic,{'q':term}); assert b.rows[0] in matches.rows,'본문 검색 실패'
    empty,_=board(topic,{'q':'존재하지않는공개정보zz99'})
    assert empty.total==0 and not empty.rows and '검색 결과가 없습니다' in ''.join(empty.text)
    for term in ('%','_','!'):
        literal,returned=board(topic,{'q':term}); assert f'value="{term}"' in returned
        if b.total>0: assert literal.total<b.total, term
    if b.total>10:
        page2,_=board(topic,{'page':'2'}); assert page2.rows and not set(page2.rows)&set(b.rows)
        last,_=board(topic,{'page':'999999999999999999999999999'})
        expected,_=board(topic,{'page':str((b.total+9)//10)})
        assert last.rows==expected.rows
    for raw in ('-2','0'):
        actual,_=board(topic,{'page':raw}); assert actual.rows==b.rows
    try:
        fetch(topic,{'q':'가'*101}); raise AssertionError('긴 검색어가 허용됨')
    except urllib.error.HTTPError as exc: assert exc.code==422
    payload='<script>alert(1)</script>'
    _,returned=board(topic,{'q':payload}); assert payload not in returned and '&lt;script&gt;' in returned
print(f'PASS: 동일 공개자료 {first.total}건, 두 화면의 검색·특수문자·페이지·상세 링크·출력 이스케이프')
