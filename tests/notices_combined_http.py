#!/usr/bin/env python3
"""Mutating pagination test. Use only against a separately verified disposable DB/storage."""
import argparse
from html.parser import HTMLParser
import re
import secrets
import urllib.parse
from disclosure_inquiry_workflow_http import Client, configured_password, csrf

class Links(HTMLParser):
    def __init__(self,body):
        super().__init__(convert_charrefs=True);self.links=[];self.current=None;self.feed(body)
    def handle_starttag(self,tag,attrs):
        if tag=='a':self.current=[dict(attrs).get('href',''),'']
    def handle_data(self,data):
        if self.current is not None:self.current[1]+=data
    def handle_endtag(self,tag):
        if tag=='a' and self.current is not None:self.links.append(self.current);self.current=None

def main():
    p=argparse.ArgumentParser(description=__doc__);p.add_argument('--base',required=True);p.add_argument('--confirm-isolated-test-db',action='store_true');a=p.parse_args()
    o=urllib.parse.urlsplit(a.base)
    if not a.confirm_isolated_test_db or o.scheme!='http' or o.hostname not in ('localhost','127.0.0.1','::1') or o.username or o.password or o.path not in ('','/') or o.query or o.fragment:p.error('검증한 독립 임시 DB 및 loopback 주소가 필요합니다')
    site=Client(a.base.rstrip('/'));admin=Client(a.base.rstrip('/'));admin.login('staff02',configured_password())
    status,listing,_=site.request('/notices.php');assert status==200 and '기존 공지사항' not in listing
    links=Links(listing).links
    def find(title):
        found=[x for x,t in links if t.strip().endswith(title)]
        assert len(found)==1, (title,found)
        return found[0]
    modern=find('공항이용 길잡이 배포 안내');old=find('하늘공항 이용안내 및 고객 문의 서비스 안내')
    assert modern.startswith('/content.php?kind=notice&id=') and old.startswith('/notices.php?id=')
    assert site.request(modern)[0]==200 and site.request(old)[0]==200
    for term,title in [('고객 문의 서비스 안내','하늘공항 이용안내 및 고객 문의 서비스 안내'),('길잡이 배포','공항이용 길잡이 배포 안내')]:
        data=site.request('/content.php?'+urllib.parse.urlencode({'kind':'notice','q':term}))[1]
        assert title in data
    assert site.request('/content.php?kind=notice&'+urllib.parse.urlencode({'q':'%_'}))[1].count('등록된 자료가 없거나 검색 결과가 없습니다.')==1
    token=csrf(admin.request('/content-admin/')[1]); nonce=secrets.token_hex(5); prefix='통합공지시험 '+nonce
    for i in range(13):
        status,_,_=admin.request('/content-admin/action.php',{'csrf':token,'id':'0','action':'save','kind':'notice','category':'통합시험','title':f'{prefix} {i:02d}','body':f'페이지 검색 확인 {nonce}','published_on':'2026-10-01','is_published':'1'})
        assert status==303,(i,status)
    args={'kind':'notice','q':prefix,'category':'통합시험'}
    first=site.request('/content.php?'+urllib.parse.urlencode(args))[1]
    second=site.request('/content.php?'+urllib.parse.urlencode({**args,'page':2}))[1]
    def titles(body):return [t.strip() for h,t in Links(body).links if h.startswith('/content.php?kind=notice&id=') and t.strip().startswith(prefix)]
    a1=titles(first);a2=titles(second)
    assert len(a1)==12 and len(a2)==1 and not set(a1)&set(a2),(len(a1),len(a2))
    assert '13</strong>건' in first and '13</strong>건' in second
    print('PASS: 신구 공지 통합·기존 상세 URL·검색·분류·총건수·페이지 이동')
    print('시험 자료가 남았으므로 별도로 만든 임시 DB와 저장소를 폐기하세요.')
if __name__=='__main__':main()
