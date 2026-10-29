#!/usr/bin/env python3
"""Mutates a disposable local DB: notice authoring and permission boundaries."""
import re,secrets
from pathlib import Path
from public_content_http import Client,token

def main():
 anon=Client();assert anon.request('/content.php?kind=notice')[0]==200
 assert b'\xea\xb3\xb5\xec\xa7\x80\xec\x82\xac\xed\x95\xad \xec\x9e\x91\xec\x84\xb1' not in anon.request('/content.php?kind=notice')[1]
 assert anon.request('/content-admin/')[0]==302
 visitor=Client();assert visitor.login('visitor_a')==303
 _,login_page,_=visitor.request('/customer/');visitor_csrf=token(login_page)
 assert visitor.request('/content-admin/')[0]==403
 assert visitor.request('/content-admin/action.php',{'csrf':visitor_csrf,'action':'save','kind':'notice','category':'일반','title':'권한 검사','body':'차단','published_on':'2026-10-29','is_published':'1'})[0]==403
 assert '공지사항 작성' not in visitor.request('/content.php?kind=notice')[1].decode()
 employee=Client();assert employee.login('staff01')==303
 assert employee.request('/content-admin/')[0]==403
 admin=Client();assert admin.login('staff02')==303
 status,body,_=admin.request('/content.php?kind=notice');assert status==200 and '공지사항 작성' in body.decode()
 status,body,_=admin.request('/content-admin/?kind=notice');assert status==200 and re.search(rb'<option value="notice"\s+selected',body)
 csrf=token(body);title='공지권한검증-'+secrets.token_hex(6)
 fields={'csrf':csrf,'action':'save','kind':'notice','category':'이용안내','title':title,'body':'공지 등록 테스트','published_on':'2099-10-29'}
 assert admin.request('/content-admin/action.php',{**fields,'csrf':''})[0]==403
 assert admin.request('/content-admin/action.php',fields,{'attachment':('bad.docx',b'not a document')})[0]==422
 docx=(Path(__file__).resolve().parents[1]/'database/seed-assets/participation-guides/participation-inquiry-form.docx').read_bytes()
 status,_,headers=admin.request('/content-admin/action.php',fields,{'attachment':('notice.docx',docx)});assert status==303
 match=re.fullmatch(r'/content-admin/\?id=(\d+)',headers['Location']);assert match;pid=match.group(1)
 try:
  assert title not in anon.request('/content.php?kind=notice')[1].decode()
  assert title not in anon.request('/')[1].decode()
  assert visitor.request('/content-admin/action.php',{'csrf':visitor_csrf,'action':'delete','id':pid})[0]==403
  fields.update({'id':pid,'is_published':'1'});assert admin.request('/content-admin/action.php',fields)[0]==303
  assert title in anon.request('/content.php?kind=notice')[1].decode()
  homepage=anon.request('/')[1].decode();assert title in homepage and '/content.php?kind=notice&amp;id='+pid in homepage
  detail=anon.request('/content.php?kind=notice&id='+pid)[1].decode()
  file=re.search(r'/content-file\.php\?id=(\d+)',detail);assert file and 'notice.docx' in detail
  status,data,headers=anon.request('/content-file.php?id='+file.group(1));assert status==200 and data==docx and headers.get_content_type()=='application/vnd.openxmlformats-officedocument.wordprocessingml.document'
 finally:assert admin.request('/content-admin/action.php',{'csrf':csrf,'action':'delete','id':pid})[0]==303
 print('PASS: 공지 작성 권한·CSRF·비공개·공개 및 일반회원 차단')
if __name__=='__main__':main()
