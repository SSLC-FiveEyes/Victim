#!/usr/bin/env python3
"""Exercise public-content permissions and uploads on a loopback demo instance.
Creates and removes exactly one synthetic post; no real data or external targets.
"""
import http.cookiejar
import base64
import os
from pathlib import Path
import re
import secrets
import urllib.error
import urllib.parse
import urllib.request

BASE = os.environ.get('AIRPORT_TEST_BASE', 'http://127.0.0.1:8088').rstrip('/')
parts = urllib.parse.urlsplit(BASE)
if parts.scheme not in ('http','https') or parts.hostname not in ('localhost','127.0.0.1','::1') or parts.path or parts.query or parts.fragment:
    raise SystemExit('Only a loopback origin is supported')
password = os.environ.get('AIRPORT_DEMO_PASSWORD', 'LabDemo!2026')
env = Path(__file__).resolve().parent.parent / '.env'
if env.exists() and 'AIRPORT_DEMO_PASSWORD' not in os.environ:
    for line in env.read_text().splitlines():
        if line.startswith('AIRPORT_DEMO_PASSWORD='):
            password = line.split('=', 1)[1].strip()

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl): return None
class Client:
    def __init__(self): self.opener=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()),NoRedirect())
    def request(self,path,data=None,files=None):
        headers={}
        if files:
            boundary='test'+secrets.token_hex(16); chunks=[]
            for key,value in data.items():
                chunks += [f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n'.encode()]
            for key,(filename,payload) in files.items():
                chunks += [f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"; filename="{filename}"\r\nContent-Type: application/octet-stream\r\n\r\n'.encode(), payload, b'\r\n']
            chunks += [f'--{boundary}--\r\n'.encode()]; data=b''.join(chunks); headers['Content-Type']='multipart/form-data; boundary='+boundary
        elif data is not None: data=urllib.parse.urlencode(data).encode()
        req=urllib.request.Request(BASE+path,data=data,headers=headers)
        try: response=self.opener.open(req,timeout=15)
        except urllib.error.HTTPError as ex: response=ex
        return response.status,response.read(),response.headers
    def login(self, username):
        status,body,_=self.request('/login.php'); assert status==200
        return self.request('/login.php', {'csrf':token(body),'username':username,'password':password})[0]
def token(body):
    match=re.search(rb'name="csrf" value="([a-f0-9]+)"',body)
    if not match: raise AssertionError('CSRF token missing')
    return match.group(1).decode()
def main():
    anonymous=Client(); assert anonymous.request('/content-admin/')[0]==302
    for username in ('staff01','company_a','visitor_a'):
        client=Client(); assert client.login(username)==303, username
        assert client.request('/content-admin/')[0]==403, username
    admin=Client(); assert admin.login('staff02')==303
    status,body,_=admin.request('/content-admin/'); assert status==200
    csrf=token(body); assert admin.request('/content-admin/action.php',{'action':'save'})[0]==403
    synthetic='자동검증-'+secrets.token_hex(8)
    fields={'csrf':csrf,'action':'save','kind':'notice','category':'이용안내','title':synthetic,'body':'합성 검증 자료입니다.','published_on':'2026-10-29'}
    status,_,_=admin.request('/content-admin/action.php',fields,{'attachment':('bad.pdf',b'not a pdf')}); assert status==422
    status,_,_=admin.request('/content-admin/action.php',fields,{'attachment':('too-large.txt',b'x'*(2*1024*1024+1))}); assert status==422
    fields['title']=synthetic
    png=base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/aXcAAAAASUVORK5CYII=')
    status,_,headers=admin.request('/content-admin/action.php',fields,{'attachment':('test.txt',b'SYNTHETIC TEST FILE'),'cover':('test.png',png)}); assert status==303
    location=headers['Location']; match=re.fullmatch(r'/content-admin/\?id=(\d+)',location); assert match
    post_id=match.group(1)
    file_id=None
    try:
        status,body,_=admin.request(location); assert status==200 and synthetic.encode() in body
        match=re.search(rb'/content-file\.php\?id=(\d+)\">test.txt</a>',body); assert match
        file_id=match.group(1).decode(); path='/content-file.php?id='+file_id
        match=re.search(rb'/content-file\.php\?id=(\d+)\">test.png</a>',body); assert match
        cover_path='/content-file.php?id='+match.group(1).decode()
        assert anonymous.request(path)[0]==404
        assert anonymous.request(cover_path)[0]==404
        assert admin.request(path)[0]==200
        fields.update({'id':post_id,'is_published':'1'})
        assert admin.request('/content-admin/action.php',fields)[0]==303
        status,body,headers=anonymous.request(path); assert status==200 and body==b'SYNTHETIC TEST FILE'
        assert headers['Content-Disposition'].startswith('attachment;')
        status,body,headers=anonymous.request(cover_path); assert status==200 and body==png
        assert headers['Content-Disposition'].startswith('inline;')
        fields.pop('is_published'); fields['title']=synthetic+'-수정'
        assert admin.request('/content-admin/action.php',fields)[0]==303
        assert anonymous.request(path)[0]==404
        print('PASS: 권한, CSRF, 파일 검증, 등록·수정·비공개·공개 다운로드')
    finally:
        status,_,_=admin.request('/content-admin/action.php',{'csrf':csrf,'action':'delete','id':post_id})
        if status!=303: raise RuntimeError('Synthetic post cleanup failed')
        if file_id: assert anonymous.request('/content-file.php?id='+file_id)[0]==404
if __name__=='__main__': main()
