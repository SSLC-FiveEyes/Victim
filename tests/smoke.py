#!/usr/bin/env python3
"""Bounded HTTP checks for this synthetic, local-only application.
Run after resetting demo data. Does not contact external targets.
"""
import argparse
import datetime
import http.cookiejar
import json
import os
import re
import unittest
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

parser = argparse.ArgumentParser()
parser.add_argument('--base', default='http://127.0.0.1:8088')
parser.add_argument('--mode', choices=['baseline', 'legacy-authz'], default='baseline')
args = parser.parse_args()
if urllib.parse.urlparse(args.base).hostname not in ['127.0.0.1', 'localhost', '::1']:
    parser.error('Only a loopback test target is supported.')
ROOT = Path(__file__).resolve().parent.parent
PASSWORD = os.environ.get('AIRPORT_DEMO_PASSWORD', 'LabDemo!2026')
env_file = ROOT / '.env'
if env_file.exists() and 'AIRPORT_DEMO_PASSWORD' not in os.environ:
    for line in env_file.read_text().splitlines():
        if line.startswith('AIRPORT_DEMO_PASSWORD='):
            PASSWORD = line.split('=', 1)[1].strip()

class Client:
    def __init__(self):
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    def get(self, path, data=None, content_type=None):
        if isinstance(data, dict):
            data = urllib.parse.urlencode(data).encode()
            content_type = 'application/x-www-form-urlencoded'
        request = urllib.request.Request(args.base + path, data=data, headers={'User-Agent': 'FIVE-EYES-functional-check/0.1', **({'Content-Type': content_type} if content_type else {})})
        try:
            response = self.opener.open(request, timeout=15)
        except urllib.error.HTTPError as error:
            response = error
        return response.status, response.read().decode('utf-8', errors='replace'), dict(response.headers), response.url
    def login(self, name):
        _, body, _, _ = self.get('/login.php')
        token = csrf(body)
        return self.get('/login.php', {'username': name, 'password': PASSWORD, 'csrf': token})

def csrf(body):
    return re.search(r'name="csrf" value="([a-f0-9]+)"', body).group(1)

class PortalChecks(unittest.TestCase):
    def test_01_public_pages_and_search(self):
        c = Client()
        for path in ['/', '/about.php', '/facilities.php', '/resources.php', '/notices.php', '/notices.php?id=1', '/airport.php', '/customer/', '/information.php', '/information.php?category=%EC%B1%84%EC%9A%A9', '/assets/css/style.css', '/assets/js/app.js', '/assets/images/airport.svg', '/assets/images/favicon.svg']:
            self.assertEqual(c.get(path)[0], 200, path)
        self.assertIn('검색 결과가 없습니다', c.get('/notices.php?q=does-not-exist')[1])
        self.assertEqual(c.get('/notices.php?id=99999')[0], 404)
        self.assertEqual(json.loads(c.get('/health.php')[1])['status'], 'ok')
        for path in ['/app/config/database.php', '/database/schema.sql', '/.env', '/storage/logs/audit.jsonl']:
            self.assertEqual(c.get(path)[0], 404, path)

    def test_02_auth_and_method_boundaries(self):
        c = Client()
        self.assertIn('/login.php', c.get('/portal/')[3])
        self.assertIn('/login.php', c.get('/download.php?id=1')[3])
        token = csrf(c.get('/login.php')[1])
        self.assertEqual(c.get('/login.php', {'username':'company_a', 'password':'deliberately-wrong', 'csrf':token})[0],401)
        self.assertEqual(Client().login('company_c')[0],401)
        self.assertEqual(c.get('/login.php', {'username':'company_a', 'password':PASSWORD})[0],403)
        self.assertEqual(c.login('company_a')[0],200)
        self.assertEqual(c.get('/logout.php')[0],405)
        self.assertEqual(c.get('/portal/action.php', {'action':'approve', 'job_id':3})[0],403)
        body = c.get('/portal/')[1]
        c.get('/logout.php', {'csrf':csrf(body)})
        self.assertIn('/login.php',c.get('/portal/')[3])

    def test_03_company_isolation_and_legacy_comparison(self):
        c = Client(); self.assertEqual(c.login('company_a')[0],200)
        body=c.get('/portal/jobs.php')[1]
        self.assertIn('/portal/job.php?id=1"',body)
        self.assertNotIn('/portal/job.php?id=2"',body)
        self.assertEqual(c.get('/portal/job.php?id=2')[0],403)
        ok=c.get('/download.php?id=1')
        self.assertEqual(ok[0],200); self.assertIn('SYNTHETIC-ONLY',ok[1])
        self.assertEqual(c.get('/download.php?id=2')[0],403)
        legacy=c.get('/legacy/download.php?id=2')
        self.assertEqual(legacy[0],200 if args.mode=='legacy-authz' else 403)
        if args.mode=='legacy-authz': self.assertIn('가상 협력업체 B',legacy[1])
        self.assertEqual(c.get('/download.php?id=99999')[0],404)
        moved=Client(); moved.login('moved01')
        self.assertEqual(moved.get('/download.php?id=1')[0],403)
        self.assertEqual(moved.get('/legacy/download.php?id=1')[0],200 if args.mode=='legacy-authz' else 403)

    def test_03b_handover_case_and_legacy_context(self):
        c=Client(); self.assertEqual(c.login('company_a')[0],200)
        body=c.get('/portal/jobs.php?'+urllib.parse.urlencode({'q':'가족휴게공간'}))[1]
        match=re.search(r'/portal/job\.php\?id=(\d+)',body)
        self.assertIsNotNone(match)
        detail=c.get('/portal/job.php?id='+match.group(1))[1]
        self.assertIn('HAC-2026-FL-014',detail)
        self.assertIn('업무·인수인계 기록',detail)
        self.assertIn('자료 이관',detail)
        archive=c.get('/legacy/')[1]
        self.assertIn('이관 확인 원칙',archive)
        self.assertIn('가족휴게공간_2024_이전점검기록.txt',archive)

    @unittest.skipUnless(args.mode=='baseline','Workflow mutation runs once in baseline')
    def test_04_report_upload_review_and_state_conflict(self):
        c=Client(); c.login('company_a'); body=c.get('/portal/job.php?id=1')[1]
        token=csrf(body)
        self.assertEqual(c.get('/portal/action.php',{'action':'approve','job_id':3,'csrf':token})[0],403)
        self.assertEqual(c.get('/portal/action.php',{'action':'submit_report','job_id':2,'report_text':'foreign','csrf':token})[0],403)
        boundary='FIVE-EYES-FORM-BOUNDARY'
        report='<script>workflow_probe</script> 합성 점검 결과입니다.'
        fields={'action':'submit_report','job_id':'1','report_text':report,'csrf':token}
        chunks=[]
        for key,value in fields.items():
            chunks.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n')
        chunks.append(f'--{boundary}\r\nContent-Disposition: form-data; name="report_file"; filename="workflow.txt"\r\nContent-Type: text/plain\r\n\r\nSYNTHETIC-WORKFLOW-PROBE\r\n--{boundary}--\r\n')
        status, body, _, _=c.get('/portal/action.php',''.join(chunks).encode(),'multipart/form-data; boundary='+boundary)
        self.assertEqual(status,200)
        self.assertIn('&lt;script&gt;workflow_probe&lt;/script&gt;',body)
        self.assertNotIn('<script>workflow_probe</script>',body)
        self.assertIn('검토 대기',body)
        docs=re.findall(r'href="/download.php\?id=(\d+)"',body)
        self.assertTrue(docs)
        self.assertIn('SYNTHETIC-WORKFLOW-PROBE',c.get('/download.php?id='+docs[0])[1])
        other=Client(); other.login('company_b')
        self.assertEqual(other.get('/download.php?id='+docs[0])[0],403)
        self.assertEqual(c.get('/portal/action.php',{'action':'submit_report','job_id':1,'report_text':'duplicate','csrf':token})[0],409)
        staff=Client(); staff.login('staff01'); staffbody=staff.get('/portal/job.php?id=1')[1]
        result=staff.get('/portal/action.php',{'action':'approve','job_id':1,'csrf':csrf(staffbody)})
        self.assertEqual(result[0],200); self.assertIn('승인 완료',result[1]); self.assertIn('검토 이력',result[1])
        self.assertEqual(staff.get('/portal/action.php',{'action':'reject','job_id':1,'csrf':csrf(result[1])})[0],409)

    @unittest.skipUnless(args.mode=='baseline','Create/reject workflow runs once in baseline')
    def test_05_create_reject_and_file_type(self):
        staff=Client(); staff.login('staff01'); token=csrf(staff.get('/portal/jobs.php?new=1')[1])
        self.assertEqual(staff.get('/portal/action.php',{'action':'create_job','title':'wrong-dept','description':'test','facility_id':6,'company_id':1,'csrf':token})[0],422)
        result=staff.get('/portal/action.php',{'action':'create_job','title':'합성 재검토 작업','description':'정상 업무 검증용 작업','facility_id':1,'company_id':1,'csrf':token})
        self.assertEqual(result[0],200)
        jobid=urllib.parse.parse_qs(urllib.parse.urlparse(result[3]).query)['id'][0]
        c=Client(); c.login('company_a'); body=c.get('/portal/job.php?id='+jobid)[1]; token=csrf(body)
        boundary='FIVE-EYES-REJECT-FILE'
        fields={'action':'submit_report','job_id':jobid,'report_text':'보완 검증','csrf':token}
        chunks=[f'--{boundary}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n' for k,v in fields.items()]
        chunks.append(f'--{boundary}\r\nContent-Disposition: form-data; name="report_file"; filename="sample.php"\r\nContent-Type: application/x-php\r\n\r\nnot executable test content\r\n--{boundary}--\r\n')
        self.assertEqual(c.get('/portal/action.php',''.join(chunks).encode(),'multipart/form-data; boundary='+boundary)[0],422)
        self.assertEqual(c.get('/portal/action.php',fields)[0],200)
        staffbody=staff.get('/portal/job.php?id='+jobid)[1]
        reviewed=staff.get('/portal/action.php',{'action':'reject','job_id':jobid,'csrf':csrf(staffbody)})
        self.assertEqual(reviewed[0],200); self.assertIn('보완 요청',reviewed[1])
        body=c.get('/portal/job.php?id='+jobid)[1]
        self.assertEqual(c.get('/portal/action.php',{'action':'submit_report','job_id':jobid,'report_text':'보완 후 재제출','csrf':csrf(body)})[0],200)

    def test_06_audit_logs_and_correlation(self):
        c=Client(); c.login('company_a'); response=c.get('/download.php?id=1')
        rid=response[2]['X-Request-ID']
        lines=[json.loads(x) for x in (ROOT/'storage/logs/audit.jsonl').read_text().splitlines() if x.strip()]
        row=next(x for x in lines if x['request_id']==rid)
        self.assertEqual(row['event'],'document_download'); self.assertEqual(row['outcome'],'success')
        self.assertEqual(row['policy_version'],args.mode); self.assertEqual(row['owner_company_id'],1)
        self.assertIn(rid,(ROOT/'storage/logs/apache-access.log').read_text())
        self.assertTrue(any(x['event']=='login' and x['outcome']=='failure' for x in lines))
        for row in lines:
            self.assertNotIn('password',row); self.assertNotIn('csrf',row); self.assertNotIn('session_token',row)

    def test_07_public_travel_and_information_queries(self):
        c=Client()
        body=c.get('/airport.php?direction=arrival&q=HN104')[1]
        self.assertIn('HN104',body); self.assertNotIn('HN101',body)
        self.assertIn('검색 결과가 없습니다',c.get('/airport.php?q=NO-FLIGHT')[1])
        for minutes,fee in [(0,'0'),(30,'0'),(31,'500'),(120,'3,000'),(1440,'12,000'),(1500,'13,000')]:
            self.assertIn(f'{fee}원',c.get('/airport.php?minutes='+str(minutes))[1])
        self.assertEqual(c.get('/airport.php?minutes=-1')[0],422)
        self.assertEqual(c.get('/airport.php?minutes=not-a-number')[0],422)
        self.assertIn('검색 결과가 없습니다',c.get('/information.php?q=NO-POST')[1])
        self.assertEqual(c.get('/information.php?id=99999')[0],404)
        for category in ['입찰','채용','정보공개']:
            self.assertIn(category,c.get('/information.php?'+urllib.parse.urlencode({'category':category}))[1])

    def test_08_visitor_company_and_staff_boundaries(self):
        a=Client(); result=a.login('visitor_a')
        self.assertEqual(result[0],200); self.assertIn('/account/',result[3])
        body=a.get('/customer/tickets.php')[1]
        self.assertIn('?id=1"',body); self.assertNotIn('?id=2"',body)
        self.assertEqual(a.get('/customer/tickets.php?id=1')[0],200)
        self.assertEqual(a.get('/customer/tickets.php?id=2')[0],403)
        for path in ['/portal/jobs.php','/portal/job.php?id=1','/download.php?id=1','/legacy/download.php?id=1']:
            self.assertEqual(a.get(path)[0],403,path)
        staff=Client(); staff.login('staff02')
        self.assertEqual(staff.get('/customer/tickets.php?id=1')[0],200)
        self.assertEqual(staff.get('/customer/tickets.php?id=2')[0],403)
        foreign_token=csrf(staff.get('/customer/tickets.php')[1])
        self.assertEqual(staff.get('/customer/action.php',{'action':'reply','id':2,'reply':'wrong department','csrf':foreign_token})[0],403)
        company=Client(); company.login('company_a')
        self.assertEqual(company.get('/customer/tickets.php')[0],403)

    @unittest.skipUnless(args.mode=='baseline','Inquiry mutation runs once in baseline')
    def test_09_customer_submission_reply_and_audit(self):
        a=Client(); a.login('visitor_a'); token=csrf(a.get('/customer/tickets.php?new=1')[1])
        fields={'action':'create','category':'시설 불편','title':'합성 고객 문의','body':'<script>customer_probe</script> 안내표지 문의','csrf':token}
        self.assertEqual(a.get('/customer/action.php',{**fields,'category':'unknown'})[0],422)
        self.assertEqual(a.get('/customer/action.php',{**fields,'csrf':''})[0],403)
        result=a.get('/customer/action.php',fields)
        self.assertEqual(result[0],200); self.assertIn('&lt;script&gt;customer_probe&lt;/script&gt;',result[1])
        ticketid=urllib.parse.parse_qs(urllib.parse.urlparse(result[3]).query)['id'][0]
        b=Client(); b.login('visitor_b'); self.assertEqual(b.get('/customer/tickets.php?id='+ticketid)[0],403)
        self.assertEqual(a.get('/customer/action.php',{'action':'reply','id':ticketid,'reply':'visitor reply','csrf':token})[0],403)
        staff=Client(); staff.login('staff01'); body=staff.get('/customer/tickets.php?id='+ticketid)[1]
        reply={'action':'reply','id':ticketid,'reply':'합성 답변: 안내표지를 확인하겠습니다.','csrf':csrf(body)}
        self.assertEqual(staff.get('/customer/action.php',reply)[0],200)
        self.assertEqual(staff.get('/customer/action.php',reply)[0],409)
        result=a.get('/customer/tickets.php?id='+ticketid)
        self.assertIn('합성 답변: 안내표지를 확인하겠습니다.',result[1])
        rid=result[2]['X-Request-ID']
        lines=[json.loads(x) for x in (ROOT/'storage/logs/audit.jsonl').read_text().splitlines() if x.strip()]
        event=next(x for x in lines if x['request_id']==rid)
        self.assertEqual(event['service_id'],'customer-center'); self.assertEqual(event['actor_role'],'VISITOR')
        self.assertNotIn('body',event); self.assertNotIn('reply',event)
        self.assertIn(rid,(ROOT/'storage/logs/apache-access.log').read_text())

    def test_10_populated_directory_search_and_open_data(self):
        c=Client(); content=json.loads((ROOT/'database/content.json').read_text())
        self.assertGreaterEqual(len(content['topics']),100)
        for sid in content['sections']:
            self.assertEqual(c.get('/section.php?id='+sid)[0],200,sid)
        for key,topic in content['topics'].items():
            result=c.get('/service.php?topic='+key)
            self.assertEqual(result[0],200,key)
            self.assertIn(topic['title'].replace('&','&amp;'),result[1])
        self.assertEqual(c.get('/service.php?topic=not-a-topic')[0],404)
        self.assertEqual(c.get('/sitemap.php')[0],200)
        self.assertIn('검색 결과',c.get('/search.php?'+urllib.parse.urlencode({'q':'주차'}))[1])
        api=json.loads(c.get('/api/statistics.php?year=2026')[1])
        self.assertTrue(api['synthetic']); self.assertEqual(len(api['items']),36)
        self.assertEqual(c.get('/api/statistics.php?year=1900')[0],422)
        csv=c.get('/data.php?year=2026&format=csv')
        self.assertIn('text/csv',csv[2]['Content-Type']); self.assertIn('passengers',csv[1])
        self.assertEqual(c.get('/information.php?category=ESG&page=2')[0],200)
        offers=c.get('/reservations/')[1]
        self.assertEqual(len(re.findall(r'class="offer-card"',offers)),36)
        self.assertEqual(c.get('/reservations/?id=1')[0],200)
        for asset in ['airport-hero.png','airport-interior.png']:
            self.assertEqual(c.get('/assets/images/'+asset)[0],200)

    @unittest.skipUnless(args.mode=='baseline','Reservation mutation runs once in baseline')
    def test_11_reservation_capacity_ownership_and_cancel(self):
        a=Client(); a.login('visitor_a'); token=csrf(a.get('/reservations/?id=1')[1])
        date=(datetime.date.today()+datetime.timedelta(days=3)).isoformat()
        fields={'action':'create','offer_id':1,'visit_date':date,'quantity':4,'csrf':token}
        self.assertEqual(a.get('/reservations/action.php',{**fields,'visit_date':'2026-99-99'})[0],422)
        self.assertEqual(a.get('/reservations/action.php',{**fields,'quantity':5})[0],422)
        self.assertEqual(a.get('/reservations/action.php',{**fields,'csrf':''})[0],403)
        first=a.get('/reservations/action.php',fields)
        self.assertEqual(first[0],200)
        ids=re.findall(r'HR-(\d+)',first[1]); self.assertTrue(ids); rid=int(ids[0])
        self.assertEqual(a.get('/reservations/action.php',fields)[0],200)
        self.assertEqual(a.get('/reservations/action.php',fields)[0],409)
        b=Client(); b.login('visitor_b'); btoken=csrf(b.get('/reservations/?id=1')[1])
        self.assertNotIn(f'HR-{rid:05d}',b.get('/account/reservations.php')[1])
        self.assertEqual(b.get('/account/reservations.php?id='+str(rid))[0],403)
        cancel={'action':'cancel','id':rid,'csrf':btoken}
        self.assertEqual(b.get('/reservations/action.php',cancel)[0],403)
        cancel['csrf']=token
        self.assertEqual(a.get('/reservations/action.php',cancel)[0],200)
        self.assertEqual(a.get('/reservations/action.php',cancel)[0],409)
        self.assertEqual(a.get('/reservations/action.php',fields)[0],200)
        company=Client(); company.login('company_a'); ctoken=csrf(company.get('/portal/')[1])
        self.assertEqual(company.get('/reservations/action.php',{**fields,'csrf':ctoken})[0],403)

    def test_12_editorial_diversity_and_dataset_records(self):
        c=Client(); content=json.loads((ROOT/'database/content.json').read_text())
        bodies=['\n'.join(t['paragraphs']) for t in content['topics'].values()]
        self.assertEqual(len(set(bodies)),len(bodies))
        self.assertTrue(all(t.get('custom') for t in content['topics'].values()))
        self.assertFalse(any('의 적용 범위와 최신 게시 내용을 함께 확인' in body for body in bodies))
        for dataset in content['datasets']:
            slug=dataset['slug']; self.assertEqual(c.get('/data.php?dataset='+slug)[0],200)
            payload=json.loads(c.get('/api/data.php?dataset='+slug)[1])
            self.assertEqual(payload['items'],dataset['rows']); self.assertEqual(payload['fields'],dataset['fields'])
            self.assertTrue(payload['synthetic'])
            csv=c.get('/data.php?dataset='+slug+'&format=csv')
            self.assertIn('text/csv',csv[2]['Content-Type'])
            self.assertIn(next(iter(dataset['fields'])),csv[1])
        self.assertEqual(c.get('/api/data.php?dataset=unknown')[0],404)
        for asset in ['airport-parking.png','airport-hotel.png','airport-culture.png','airport-coast.png']:
            self.assertEqual(c.get('/assets/images/'+asset)[0],200)

if __name__=='__main__':
    suite=unittest.defaultTestLoader.loadTestsFromTestCase(PortalChecks)
    result=unittest.TextTestRunner(verbosity=2).run(suite)
    raise SystemExit(not result.wasSuccessful())
