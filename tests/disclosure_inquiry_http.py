#!/usr/bin/env python3
"""Read-only HTTP verification of public-information inquiry routing and form validation."""
import argparse
import http.cookiejar
import os
from pathlib import Path
import re
import urllib.error
import urllib.parse
import urllib.request

parser=argparse.ArgumentParser()
parser.add_argument('--base',default='http://127.0.0.1:8088')
args=parser.parse_args()
parts=urllib.parse.urlsplit(args.base)
if parts.hostname not in ('localhost','127.0.0.1','::1') or parts.scheme not in ('http','https') or parts.path not in ('','/') or parts.query or parts.fragment:
    parser.error('Only loopback origins are supported')
base=args.base.rstrip('/')
password=os.environ.get('AIRPORT_DEMO_PASSWORD','LabDemo!2026')
env=Path(__file__).resolve().parent.parent/'.env'
if env.exists() and 'AIRPORT_DEMO_PASSWORD' not in os.environ:
    for line in env.read_text().splitlines():
        if line.startswith('AIRPORT_DEMO_PASSWORD='): password=line.split('=',1)[1].strip()
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,req,fp,code,msg,headers,newurl): return None
opener=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()),NoRedirect())
def request(path,values=None):
    data=urllib.parse.urlencode(values).encode() if values is not None else None
    try: response=opener.open(urllib.request.Request(base+path,data=data),timeout=15)
    except urllib.error.HTTPError as exc: response=exc
    return response.status,response.read().decode('utf-8'),response.headers

def csrf(page):
    match=re.search(r'name="csrf" value="([a-f0-9]+)"',page)
    assert match, 'Missing CSRF field'
    return match.group(1)

def selected(page):
    return re.findall(r'<option\s+value="([^"]*)"\s+selected\s*>',page)

path='/customer/tickets.php?'+urllib.parse.urlencode({'new':'1','category':'공개자료 문의'})
status,_,headers=request(path)
assert status==302 and headers['Location']=='/login.php', 'Guest must be directed to login'
status,page,_=request('/login.php'); assert status==200
status,_,headers=request('/login.php',{'csrf':csrf(page),'username':'visitor_a','password':password})
assert status==303 and urllib.parse.unquote(headers['Location'])==urllib.parse.unquote(path), 'Login should return to the requested inquiry form'
status,page,_=request(path)
assert status==200 and '공개자료 문의' in selected(page)
assert '법정 정보공개청구가 아니' in page and '운영지원팀' in page
status,page,_=request('/customer/tickets.php?new=1&category=invalid')
assert status==200 and '시설 불편' in selected(page) and 'invalid' not in selected(page)
status,page,_=request('/customer/action.php',{'csrf':csrf(page),'action':'create','category':'공개자료 문의','title':'자료 문의 확인','body':''})
assert status==422 and '공개자료 문의' in selected(page) and '자료 문의 확인' in page
assert '법정 정보공개청구가 아니' in page and '문의 내용을 입력해 주세요.' in page
print('PASS: 로그인 후 복귀, 분야 사전 선택, 법정 청구 구분, 잘못된 입력 보존 (DB 쓰기 없음)')
