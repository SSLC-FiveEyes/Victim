#!/usr/bin/env python3
"""Mutates only a disposable isolated DB; never run on a shared or live instance."""
import argparse,re,secrets,urllib.parse
from disclosure_inquiry_workflow_http import Client, configured_password, csrf
p=argparse.ArgumentParser(description=__doc__)
p.add_argument('--base',required=True);p.add_argument('--confirm-isolated-test-db',action='store_true');a=p.parse_args()
u=urllib.parse.urlsplit(a.base)
if not a.confirm_isolated_test_db or u.scheme not in ('http','https') or u.hostname not in ('localhost','127.0.0.1','::1') or u.username or u.password or u.path not in ('','/') or u.query or u.fragment:p.error('A separately verified disposable loopback environment is required.')
base=a.base.rstrip('/');pw=configured_password();author=Client(base);other=Client(base);staff=Client(base);wrongstaff=Client(base);guest=Client(base)
for client,name in [(author,'visitor_a'),(other,'visitor_b'),(staff,'staff02'),(wrongstaff,'staff01')]:client.login(name,pw)
status,form,_=author.request('/customer/tickets.php?new=1');assert status==200 and re.search(r'name="visibility" value="private"\s+checked',form)
token=csrf(form);suffix=secrets.token_hex(5)
def create(mode,title,body):
 payload={'action':'create','csrf':token,'category':'이용 문의','title':title,'body':body}
 if mode is not None:payload['visibility']=mode
 status,_,headers=author.request('/customer/action.php',payload)
 if mode=='invalid':assert status==422;return None
 assert status==303,(mode,status)
 m=re.fullmatch(r'/customer/tickets\.php\?id=([1-9][0-9]*)',headers.get('Location',''));assert m
 return m.group(1)
assert create('invalid','invalid','invalid') is None
assert author.request('/customer/action.php',{'action':'create','csrf':'bad','category':'이용 문의','title':'test','body':'test','visibility':'public'})[0]==403
private_title='비밀검증제목'+suffix;private_body='비밀본문'+suffix
public_title='공개검증제목'+suffix;public_body='공개본문'+suffix
private_id=create('private',private_title,private_body);default_id=create(None,'기본비밀'+suffix,'기본비밀본문'+suffix);public_id=create('public',public_title,public_body)
for ident,word in [(private_id,private_title),(default_id,'기본비밀'+suffix)]:
 assert author.request('/customer/tickets.php?id='+ident)[0]==200
 assert other.request('/customer/tickets.php?id='+ident)[0]==403
 assert guest.request('/customer/board.php?id='+ident)[0]==404
 assert word not in guest.request('/customer/board.php')[1]
 status,body,_=guest.request('/customer/board.php?'+urllib.parse.urlencode({'q':word}))
 assert status==200 and '등록된 공개 문의가 없거나' in body and word not in re.sub(r'<input[^>]+>','',body)
status,board,_=guest.request('/customer/board.php');assert status==200 and public_title in board and private_title not in board and private_body not in board
status,detail,_=guest.request('/customer/board.php?id='+public_id);assert status==200 and public_title in detail and public_body in detail
assert other.request('/customer/tickets.php?id='+public_id)[0]==403
status,staff_page,_=staff.request('/customer/tickets.php?id='+public_id);assert status==200 and '답변도 누구나 볼 수' in staff_page
assert wrongstaff.request('/customer/tickets.php?id='+public_id)[0]==403
reply='공개답변'+suffix
status,_,_=staff.request('/customer/action.php',{'action':'reply','csrf':csrf(staff_page),'id':public_id,'reply':reply});assert status==303
assert reply in guest.request('/customer/board.php?id='+public_id)[1]
private_staff=staff.request('/customer/tickets.php?id='+private_id);assert private_staff[0]==200
hidden_reply='비밀답변'+suffix
assert staff.request('/customer/action.php',{'action':'reply','csrf':csrf(private_staff[1]),'id':private_id,'reply':hidden_reply})[0]==303
assert hidden_reply in author.request('/customer/tickets.php?id='+private_id)[1]
for path in ['/customer/board.php','/customer/board.php?id='+private_id,'/customer/board.php?'+urllib.parse.urlencode({'q':hidden_reply})]:
 status,body,_=guest.request(path)
 # The caller's own search term may be echoed in the form; it is not a result.
 results=re.sub(r'<input[^>]+>','',body)
 assert private_title not in results and private_body not in results and hidden_reply not in results
print('PASS: 공개·비밀 선택, 기본 비밀, 작성자·담당 부서 권한, 검색·직접 접근·답변 노출 및 CSRF 검증')
print('시험 데이터는 격리 DB에만 남으며 환경 폐기 시 제거됩니다.')
