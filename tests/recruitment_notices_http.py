#!/usr/bin/env python3
"""Read-only checks for the embedded public recruitment board."""
from html import unescape
from html.parser import HTMLParser
import re
import urllib.error
import urllib.parse
import urllib.request

BASE='http://127.0.0.1:8088'
class Board(HTMLParser):
    def __init__(self,body):
        super().__init__(convert_charrefs=True); self.in_board=False; self.depth=0
        self.rows=[]; self.current=None; self.total=None; self._total=False; self._strong=False
        self.text=[]; self.feed(body)
    def handle_starttag(self,tag,attrs):
        attrs=dict(attrs)
        if tag=='section' and attrs.get('id')=='recruitment-list': self.in_board=True; self.depth=1; return
        if not self.in_board: return
        if tag=='section': self.depth+=1
        if tag=='tr' and 'recruitment-row' in attrs.get('class','').split(): self.current=[]
        if tag=='a' and self.current is not None and attrs.get('href','').startswith('/information.php?id='):
            self.current.append(attrs['href'])
        if tag=='p' and 'recruitment-total' in attrs.get('class','').split(): self._total=True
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

def fetch(params):
    url=BASE+'/service.php?'+urllib.parse.urlencode({'topic':'intro-4-5',**params})
    with urllib.request.urlopen(url,timeout=15) as response: return response.read().decode('utf-8')
def board(params):
    html=fetch(params); b=Board(html)
    assert b.total is not None, '채용공지 목록이 렌더링되지 않음'
    return b,html
b,body=board({})
assert 0<=len(b.rows)<=10 and len(b.rows)==min(10,b.total)
assert len(set(b.rows))==len(b.rows)
assert '실제 지원서를 접수하지 않습니다' in ''.join(b.text)
for path in b.rows:
    with urllib.request.urlopen(BASE+path,timeout=15) as response:
        assert response.status==200
if b.rows:
    match=re.search(r'<a class="table-title" href="'+re.escape(b.rows[0])+r'">(.*?)</a>',body)
    assert match, '첫 공고 제목 누락'
    title=unescape(re.sub(r'<[^>]*>','',match.group(1))).strip()
    matches,_=board({'q':title[:3]})
    assert b.rows[0] in matches.rows, '제목 검색 실패'
    with urllib.request.urlopen(BASE+b.rows[0],timeout=15) as response:
        detail=response.read().decode('utf-8')
    article=re.search(r'<div class="article-body">(.*?)</div>',detail,re.S)
    if article:
        text=unescape(re.sub(r'<[^>]*>',' ',article.group(1)))
        term=next((word for word in re.findall(r'[가-힣]{3,}',text) if word not in title),None)
        if term:
            matches,_=board({'q':term})
            assert b.rows[0] in matches.rows, '본문 검색 실패'
empty,_=board({'q':'존재하지않는채용검색결과zz99'})
assert empty.total==0 and not empty.rows and '검색 결과가 없습니다' in ''.join(empty.text)
for term in ('%', '_', '!'):
    literal,source=board({'q':term})
    assert f'value="{term}"' in source
    # A wildcard-only query must not silently return the unfiltered list in this seed corpus.
    if b.total>0: assert literal.total<b.total, term
if b.total>10:
    second,_=board({'page':'2'}); assert second.rows and not set(second.rows)&set(b.rows)
    last,_=board({'page':'9999999999999999999999999999'})
    expected,_=board({'page':str((b.total+9)//10)})
    assert last.rows==expected.rows
first,_=board({'page':'-2'}); assert first.rows==b.rows
first,_=board({'page':'0'}); assert first.rows==b.rows
try:
    fetch({'q':'가'*101})
    raise AssertionError('긴 검색어가 허용됨')
except urllib.error.HTTPError as exc:
    assert exc.code==422
payload='<script>alert(1)</script>'
_,source=board({'q':payload}); assert payload not in source and '&lt;script&gt;' in source
print(f'PASS: 채용 공고 {b.total}건, 검색·와일드카드·페이지·상세 링크·출력 이스케이프')
