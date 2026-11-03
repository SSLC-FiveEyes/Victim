"""Functional checks against the disposable Mac authentication preview only."""
import base64, http.cookiejar, json, re, urllib.request, urllib.parse, urllib.error
from pathlib import Path
BASE='http://127.0.0.1:59375'
INBOX='http://127.0.0.1:59376/'
password=(Path(__file__).resolve().parents[1]/'config/mock-sms.local.env').read_text().strip().split('=',1)[1]
auth={'Authorization':'Basic '+base64.b64encode(('operator:'+password).encode()).decode()}
checks=[]
def client(): return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def request(c,url,data=None,headers=None):
    req=urllib.request.Request(url,data=urllib.parse.urlencode(data).encode() if data is not None else None,headers=headers or {})
    try: r=c.open(req,timeout=10)
    except urllib.error.HTTPError as e: r=e
    return r.status,r.read().decode(),r.geturl()
def check(ok,label):
    assert ok,label
    checks.append(label)
def field(html,name): return re.search('name="'+name+'" value="([^"]+)"',html)[1]
def fields(html): return {key:field(html,key) for key in ['csrf','challenge_token']}
def begin(route):
    c=client();_,html,_=request(c,BASE+'/login.php')
    status,html,url=request(c,BASE+'/login.php',{'csrf':field(html,'csrf'),'username':'scenario_a','password':'synthetic-test-only'})
    check(status==200 and '어떤 방법으로 인증할까요' in html,'method selection after password')
    _,html,_=request(c,BASE+'/mfa.php',{**fields(html),'action':'choose','route':route})
    return c,html
identity={'person_name':'임의시험사용자','birth_date':'20209999','phone':'01012345678','consent_service':'1','consent_data':'1'}
c,html=begin('phone'); data=fields(html)
status,_,_=request(c,BASE+'/mfa.php',{**data,'action':'request','carrier':'skt','channel':'sms',**identity,'consent_data':''})
check(status==403,'missing consent denied')
status,_,_=request(c,BASE+'/mfa.php',{**data,'action':'request','carrier':'skt','channel':'sms',**identity,'phone':'wrong'})
check(status==403,'phone format enforced')
status,html,_=request(c,BASE+'/mfa.php',{**data,'action':'request','carrier':'skt','channel':'sms',**identity})
check(status==200 and '문자(SMS) 인증을 요청했어요' in html,'arbitrary identity creates SMS request')
status,_,url=request(c,BASE+'/account/');check(url.endswith('/mfa.php'),'protected page still blocked')
status,_,_=request(c,INBOX);check(status==401,'inbox needs operator authentication')
_,inbox,_=request(c,INBOX,headers=auth);code=re.search(r'<div class="code">(\d{6})</div>',inbox)[1]
check(code not in html,'OTP absent from target response')
status,_,_=request(c,BASE+'/mfa.php',{**data,'action':'send'});check(status==403,'resend cooldown')
status,_,_=request(c,BASE+'/mfa.php',{**data,'action':'verify','otp':str((int(code)+1)%1000000).zfill(6)});check(status==403,'wrong OTP denied')
status,_,url=request(c,BASE+'/mfa.php',{**data,'action':'verify','otp':code});check(status==200 and '/account/' in url,'SMS completes login')
status,_,_=request(c,BASE+'/mfa.php',{**data,'action':'verify','otp':code});check(status==403,'SMS replay denied')

def approval_form(inbox,short):
    articles=re.findall(r'<article>.*?</article>',inbox,re.S)
    article=next(a for a in articles if '요청 '+short in a)
    return {k:field(article,k) for k in ['id','csrf']}
for route,provider in [('phone','pass'),('easy','kakao'),('easy','naver'),('easy','toss'),('easy','kb'),('easy','shinhan'),('easy','hana'),('easy','payco'),('easy','samsung')]:
    c,html=begin(route);data=fields(html)
    status,html,_=request(c,BASE+'/mfa.php',{**data,'action':'request','carrier':'mvno','channel':'pass','provider':provider,**identity})
    check(status==200 and '승인 결과 확인 대기' in html,provider+' request queued')
    short=re.search('요청 ([a-f0-9]{8}) · 승인',html)[1]
    status,html,_=request(c,BASE+'/mfa.php',{**data,'action':'verify','otp':'123456','approved':'true'})
    check(status==200 and '아직 인증 승인을 기다리고' in html,provider+' cannot self-approve')
    _,inbox,_=request(c,INBOX,headers=auth);op=approval_form(inbox,short)
    if provider=='pass':
        status,_,_=request(c,INBOX,{**op,'csrf':'invalid','decision':'approved'},auth);check(status==403,'operator CSRF enforced')
    status,_,_=request(c,INBOX,{**op,'decision':'approved'},auth);check(status==200,provider+' operator approval')
    status,_,url=request(c,BASE+'/mfa.php',{**data,'action':'verify'});check(status==200 and '/account/' in url,provider+' completed login')
    status,_,_=request(c,INBOX,{**op,'decision':'approved'},auth);check(status==409,provider+' consumed approval cannot repeat')
# A rejected request cannot authenticate; changing methods cancels outstanding approvals.
c,html=begin('easy');data=fields(html)
_,html,_=request(c,BASE+'/mfa.php',{**data,'action':'request','provider':'kakao',**identity})
short=re.search('요청 ([a-f0-9]{8}) · 승인',html)[1]
_,inbox,_=request(c,INBOX,headers=auth);op=approval_form(inbox,short)
request(c,INBOX,{**op,'decision':'rejected'},auth)
status,_,_=request(c,BASE+'/mfa.php',{**data,'action':'verify'});check(status==403,'rejected request denied')
_,html,_=request(c,BASE+'/mfa.php',{**data,'action':'change'});check(fields(html)['challenge_token']!=data['challenge_token'],'method change rotates challenge')
status,_,_=request(c,BASE+'/mfa.php',{**data,'action':'verify'});check(status==403,'old challenge denied after change')
status,_,_=request(c,INBOX,{**op,'decision':'approved'},auth);check(status==409,'cancelled approval cannot be approved')
_,html,_=request(c,BASE+'/mfa.php');current=fields(html)
status,_,url=request(c,BASE+'/mfa.php',{**current,'action':'cancel'});check(url.endswith('/login.php'),'cancel returns to login')
status,_,_=request(c,BASE+'/mfa.php',{**current,'action':'verify'});check(status==403,'cancel clears authentication challenge')
status,_,_=request(c,BASE+'/tools/mock-sms-inbox/index.php');check(status==404,'operator page absent from target')
print(json.dumps({'result':'passed','count':len(checks),'checks':checks},ensure_ascii=False,indent=2))
