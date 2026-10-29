#!/usr/bin/env python3
"""Mutating test: run only against a verified disposable DB and separate storage.

Creates sample PDF and DOCX attachment records/files without cleanup. The caller
must confirm isolation independently; the flag cannot establish it.
"""
import argparse
import re
import secrets
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path
from disclosure_inquiry_workflow_http import Client, configured_password, csrf

ROOT=Path(__file__).resolve().parent.parent

def upload(client, post_id, token, name, data):
    boundary='hac-'+secrets.token_hex(16)
    chunks=[]
    for key,value in [('id',str(post_id)),('csrf',token)]:
        chunks.append((f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n').encode())
    chunks.append((f'--{boundary}\r\nContent-Disposition: form-data; name="attachment"; filename="{name}"\r\nContent-Type: application/octet-stream\r\n\r\n').encode())
    chunks.extend([data,b'\r\n',f'--{boundary}--\r\n'.encode()])
    req=urllib.request.Request(client.base+'/content-admin/post-upload.php',data=b''.join(chunks),headers={'Content-Type':f'multipart/form-data; boundary={boundary}'})
    try: resp=client.opener.open(req,timeout=20)
    except urllib.error.HTTPError as ex: resp=ex
    with resp: return resp.status,resp.read().decode('utf-8',errors='replace'),resp.headers

def main():
    p=argparse.ArgumentParser(description=__doc__)
    p.add_argument('--base',required=True);p.add_argument('--confirm-isolated-test-db',action='store_true')
    a=p.parse_args(); origin=urllib.parse.urlsplit(a.base)
    if not a.confirm_isolated_test_db or origin.scheme!='http' or origin.hostname not in ('127.0.0.1','localhost','::1') or origin.username or origin.password or origin.path not in ('','/') or origin.query or origin.fragment:
        p.error('분리된 임시 DB와 저장소 및 loopback 주소를 직접 확인해야 합니다.')
    base=a.base.rstrip('/'); pwd=configured_password(); staff=Client(base); visitor=Client(base); contractor=Client(base); unauthorized=Client(base)
    for c,n in [(staff,'staff02'),(visitor,'visitor_a'),(contractor,'company_a'),(unauthorized,'staff01')]: c.login(n,pwd)
    for c in [visitor,contractor,unauthorized]: assert c.request('/content-admin/posts.php')[0]==403, '관리 권한 없는 사용자의 접근 허용'
    status,page,_=staff.request('/content-admin/posts.php?'+urllib.parse.urlencode({'q':'시설 운영 신입직원 안내'}))
    assert status==200
    match=re.search(r'href="\?id=(\d+)"[^>]*>시설 운영 신입직원 안내</a>',page); assert match,'시험 게시물을 찾을 수 없습니다'
    pid=match.group(1); path='/content-admin/posts.php?id='+pid
    status,page,_=staff.request(path);assert status==200; token=csrf(page)
    original_links=set(re.findall(r'/post-file\.php\?id=\d+',page));assert original_links,'시드 첨부가 없습니다'
    sample_pdf=(ROOT/'database/seed-assets/post-attachments/careers-20261026-1.pdf').read_bytes()
    sample_docx=(ROOT/'database/seed-assets/post-attachments/careers-20261026-1.docx').read_bytes()
    unique=secrets.token_hex(5);pdf_name=f'test-{unique}.pdf';docx_name=f'test-{unique}.docx'
    assert upload(staff,pid,'invalid',pdf_name,sample_pdf)[0]==403,'잘못된 CSRF가 허용됨'
    assert upload(visitor,pid,token,pdf_name,sample_pdf)[0]==403,'관리 권한 없는 업로드 허용'
    assert upload(staff,pid,token,'bad.pdf',b'not a pdf')[0]==422,'잘못된 파일 허용'
    assert upload(staff,pid,token,'bad.docx',b'not a docx')[0]==422,'잘못된 문서 허용'
    assert upload(staff,pid,token,'large.pdf',b'%PDF-'+b'x'*(2*1024*1024))[0]==422,'용량 초과 파일 허용'
    assert upload(staff,pid,token,pdf_name,sample_pdf)[0]==303,'PDF 업로드 실패'
    assert upload(staff,pid,token,docx_name,sample_docx)[0]==303,'DOCX 업로드 실패'
    status,page,_=staff.request(path);assert status==200 and pdf_name in page and docx_name in page
    after_links=set(re.findall(r'/post-file\.php\?id=\d+',page));assert len(after_links)==len(original_links)+2 and original_links<=after_links,'기존 첨부 보존 또는 누적 실패'
    detail=staff.request('/information.php?id='+pid)[1];assert pdf_name in detail and docx_name in detail
    for new_link,expected in zip(sorted(after_links-original_links,key=lambda x:int(x.split('=')[1])),[sample_pdf,sample_docx]):
        with urllib.request.urlopen(base+new_link) as r: assert r.status==200 and r.read()==expected,'업로드 파일 다운로드 불일치'
    print('PASS: 권한·CSRF·잘못된 형식·2MB 제한·PDF/DOCX 등록·기존 첨부 보존·공개 다운로드')
    print('시험 자료가 남았으므로 별도로 만든 임시 DB와 저장소를 폐기하세요.')

if __name__=='__main__': main()
