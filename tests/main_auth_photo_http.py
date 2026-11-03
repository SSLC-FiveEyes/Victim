"""Opt-in Mac 8088 integration check. Creates then removes two synthetic users/tickets."""
import base64, hashlib, http.cookiejar, json, os, re, secrets, subprocess, urllib.request, urllib.parse, urllib.error
from pathlib import Path
if os.environ.get('RUN_LOCAL_MAIN_CHECK')!='1': raise SystemExit('Set RUN_LOCAL_MAIN_CHECK=1 to test the local 8088 deployment.')
ROOT=Path(__file__).resolve().parents[1]; BASE='http://127.0.0.1:8088'; INBOX='http://127.0.0.1:59377/'
password=(ROOT/'config/mock-sms.local.env').read_text().strip().split('=',1)[1]
auth={'Authorization':'Basic '+base64.b64encode(('operator:'+password).encode()).decode()}
prefix='authcheck_'+secrets.token_hex(4); login_password=secrets.token_urlsafe(20)
users=[prefix+'_a',prefix+'_b']; checks=[]
def php(code):
    return subprocess.check_output(['docker','exec','-i','victim-portal-web-1','php'],input=('<?php require "app/bootstrap.php"; '+code).encode()).decode()
def client(): return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def req(c,url,data=None,headers=None):
    if isinstance(data,dict): data=urllib.parse.urlencode(data).encode()
    try: r=c.open(urllib.request.Request(url,data=data,headers=headers or {}),timeout=15)
    except urllib.error.HTTPError as e:r=e
    return r.status,r.read(),r.geturl()
def field(body,name):return re.search('name="'+name+'" value="([^"]+)"',body.decode())[1]
def fields(body):return {k:field(body,k) for k in ['csrf','challenge_token']}
def check(ok,label):
    assert ok,label
    checks.append(label)
def message(c,username):
    _,body,_=req(c,INBOX,headers=auth)
    return next(a for a in re.findall(r'<article>.*?</article>',body.decode(),re.S) if username in a)
def login(username,method):
    c=client();_,html,_=req(c,BASE+'/login.php')
    _,html,url=req(c,BASE+'/login.php',{'csrf':field(html,'csrf'),'username':username,'password':login_password})
    check(url.endswith('/mfa.php'),'password requires second step')
    _,html,_=req(c,BASE+'/mfa.php',{**fields(html),'action':'choose','route':'phone' if method=='sms' else 'easy'})
    f=fields(html)
    status,html,_=req(c,BASE+'/mfa.php',{**f,'action':'request','carrier':'skt','channel':'sms','provider':'naver','person_name':'가상사용자','birth_date':'19900101','phone':'01000000000','consent_service':'1','consent_data':'1'})
    check(status==200,'mock identity request accepted')
    msg=message(c,username)
    if method=='sms':
        code=re.search(r'<div class="code">(\d{6})</div>',msg)[1]
        status,_,_=req(c,BASE+'/mfa.php',{**f,'action':'verify','otp':str((int(code)+1)%1000000).zfill(6)})
        check(status==403,'wrong OTP rejected')
        status,_,url=req(c,BASE+'/mfa.php',{**f,'action':'verify','otp':code})
    else:
        status,html,_=req(c,BASE+'/mfa.php',{**f,'action':'verify'})
        check('아직 인증 승인을' in html.decode(),'app cannot complete before approval')
        op={k:field(msg.encode(),k) for k in ['csrf','id']}
        status,_,_=req(c,INBOX,{**op,'decision':'approved'},auth);check(status==200,'operator approval accepted')
        status,_,url=req(c,BASE+'/mfa.php',{**f,'action':'verify'})
    check(status==200 and '/account/' in url,method+' authenticated')
    return c
PNG=base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a1ioAAAAASUVORK5CYII=')
def upload(c,visibility,filename='fixture.png'):
    _,html,_=req(c,BASE+'/customer/tickets.php?new=1')
    check(b'name="photo"' in html,'photo input visible after authentication')
    boundary='----authphoto'+secrets.token_hex(10);body=b''
    fields_={'csrf':field(html,'csrf'),'action':'create','category':'시설 불편','title':prefix+' integration fixture','body':'Disposable synthetic test; no personal data.','visibility':visibility}
    for k,v in fields_.items(): body+=f'--{boundary}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode()
    body+=f'--{boundary}\r\nContent-Disposition: form-data; name="photo"; filename="{filename}"\r\nContent-Type: image/png\r\n\r\n'.encode()+PNG+f'\r\n--{boundary}--\r\n'.encode()
    return req(c,BASE+'/customer/action.php',body,{'Content-Type':'multipart/form-data; boundary='+boundary})
# Account names are random and INSERT (never upsert) prevents replacement of existing users.
created=[]
try:
    for username in users:
        php('query("INSERT INTO users(username,password_hash,full_name,role,account_status) VALUES(?,?,?,\'VISITOR\',\'ACTIVE\')",['+json.dumps(username)+',password_hash('+json.dumps(login_password)+',PASSWORD_DEFAULT),"Synthetic integration check"]);')
        created.append(username)
    a=login(users[0],'sms'); b=login(users[1],'app'); anonymous=client()
    status,html,_=upload(a,'private');check(status==200,'private photo ticket created')
    photo=int(re.search(rb'/customer/photo.php\?id=(\d+)',html)[1]);url=BASE+'/customer/photo.php?id='+str(photo)
    status,content,_=req(a,url);check(status==200 and content==PNG,'owner reads exact uploaded PNG')
    check(req(anonymous,url)[0]==404,'anonymous cannot read private photo')
    check(req(b,url)[0]==404,'other authenticated user cannot read private photo')
    status,html,_=upload(a,'public');check(status==200,'public photo ticket created')
    public_id=int(re.search(rb'/customer/photo.php\?id=(\d+)',html)[1])
    check(req(anonymous,BASE+'/customer/photo.php?id='+str(public_id))[1]==PNG,'public photo follows public visibility')
    check(upload(a,'private','fixture.php.png')[0]==422,'executable-looking filename denied')
    for path in ['/','/health.php','/customer/board.php','/login.php']:
        check(req(anonymous,BASE+path)[0]==200,'public route '+path)
finally:
    for username in created:
        php('''$u=query('SELECT id FROM users WHERE username=?',['''+json.dumps(username)+'''])->fetch();
if($u) {
 $files=query('SELECT f.stored_filename FROM customer_ticket_files f JOIN customer_tickets t ON t.id=f.ticket_id WHERE t.user_id=?',[$u['id']])->fetchAll();
 db()->beginTransaction();
 query('DELETE f FROM customer_ticket_files f JOIN customer_tickets t ON t.id=f.ticket_id WHERE t.user_id=?',[$u['id']]);
 query('DELETE FROM customer_tickets WHERE user_id=?',[$u['id']]);
 query('DELETE FROM users WHERE id=?',[$u['id']]); db()->commit();
 foreach($files as $file) { $p=APP_ROOT.'/storage/customer-ticket-files/'.$file['stored_filename']; if(is_file($p)) unlink($p); }
}''')
print(json.dumps({'result':'passed','checks':checks,'count':len(checks),'synthetic_accounts_removed':True},ensure_ascii=False,indent=2))
