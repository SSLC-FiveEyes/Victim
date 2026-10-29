#!/usr/bin/env python3
"""Bounded loopback registration checks with exact-run, CLI-guarded cleanup.

Execution creates two synthetic visitors, one inquiry and one cancelled booking.
No email/contact fields or external targets are used. Credentials remain in memory.
"""
import argparse
import datetime as dt
import http.cookiejar
from html.parser import HTMLParser
import json
import os
from pathlib import Path
import re
import secrets
import subprocess
import urllib.error
import urllib.parse
import urllib.request
from zoneinfo import ZoneInfo

ROOT = Path(__file__).resolve().parent.parent


class Inputs(HTMLParser):
    def __init__(self, body):
        super().__init__(); self.fields = {}; self.feed(body)

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == 'input' and attrs.get('name'):
            self.fields[attrs['name']] = attrs


def csrf(body):
    value = Inputs(body).fields.get('csrf', {}).get('value')
    if not value:
        raise AssertionError('CSRF form input is missing')
    return value


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


class Client:
    def __init__(self, base):
        self.base = base
        self.jar = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar), NoRedirect())

    def request(self, path, data=None):
        if not path.startswith('/') or path.startswith('//'):
            raise ValueError('Only relative same-origin paths are allowed')
        request = urllib.request.Request(self.base + path, data=urllib.parse.urlencode(data).encode() if data is not None else None, headers={'User-Agent': 'FIVE-EYES-registration-functional/1.0'})
        try:
            response = self.opener.open(request, timeout=20)
        except urllib.error.HTTPError as error:
            response = error
        return response.status, response.read().decode('utf-8', errors='replace'), dict(response.headers)

    def login(self, username, password):
        body = self.request('/login.php')[1]
        return self.request('/login.php', {'username': username, 'password': password, 'csrf': csrf(body)})

    def session_id(self):
        return next((c.value for c in self.jar if c.name == 'AIRPORT_SESSION'), None)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--base', default='http://127.0.0.1:8088')
    parser.add_argument('--db-command-json', default='["docker","compose","exec","-T","web","php","tests/registration_cleanup.php"]')
    args = parser.parse_args()
    parsed = urllib.parse.urlparse(args.base)
    if parsed.scheme not in ('http', 'https') or parsed.hostname not in ('127.0.0.1', 'localhost', '::1') or parsed.path not in ('', '/') or parsed.username or parsed.password or parsed.query or parsed.fragment:
        parser.error('Only a loopback application origin is supported')
    base = args.base.rstrip('/')
    db_command = json.loads(args.db_command_json)
    if not isinstance(db_command, list) or not db_command or not all(isinstance(item, str) for item in db_command):
        parser.error('DB command must be a JSON array of arguments; no shell is used')
    run = secrets.token_hex(6)
    prefix = 'regt_' + run
    password = 'RegTest!' + secrets.token_hex(16)
    manifest = {'suite': 'registration-http-v1', 'run_id': run, 'started_at': dt.datetime.now(ZoneInfo('Asia/Seoul')).isoformat(), 'attempts': [], 'tickets': [], 'reservations': [], 'checks': [], 'created_user_ids': []}
    output = ROOT / 'test-results' / ('registration-http-' + run + '.json')
    output.parent.mkdir(exist_ok=True)

    def save():
        output.write_text(json.dumps(manifest, ensure_ascii=False, indent=2) + '\n')

    def db(mode, *, candidate=None):
        payload = dict(manifest)
        if candidate is not None:
            payload['password_candidate'] = candidate
        result = subprocess.run([*db_command, mode], input=json.dumps(payload, ensure_ascii=False), text=True, capture_output=True, cwd=ROOT, timeout=45)
        if result.returncode:
            raise RuntimeError('Fixture database operation failed: ' + result.stderr.strip()[:600])
        return json.loads(result.stdout)

    def check(value, label):
        if not value:
            raise AssertionError(label)
        manifest['checks'].append(label); save()

    def register(client, suffix, **overrides):
        fields = {'username': prefix + '_' + suffix, 'display_name': '합성회원_' + run + '_' + suffix, 'password': password, 'password_confirmation': password, 'question_key': 'imaginary_word', 'question_answer': 'SyntheticAnswer', 'email': 'visitor@haneul.example', 'phone': '010-0000-1234', 'postal_code': '00000', 'address': '가상 하늘시 공항로 10', 'address_detail': '가상 101동', 'agree': '1', 'csrf': csrf(client.request('/register.php')[1])}
        fields.update(overrides)
        manifest['attempts'].append({'username': fields['username'], 'display_name': fields['display_name']}); save()
        return client.request('/register.php', fields)

    clients = {}; owners = {}; failure = None
    manifest['baseline'] = db('--snapshot'); save()
    try:
        anonymous = Client(base)
        status, body, _ = anonymous.request('/register.php')
        inputs = Inputs(body).fields
        check(status == 200 and {'username','display_name','password','password_confirmation','email','phone','postal_code','address','address_detail','agree','csrf'} <= inputs.keys(), 'Registration form exposes agreed inputs')
        check(not ({'role','department_id','company_id'} & inputs.keys()) and '실제 정보가 아닌 가상의 정보' in body, 'Registration requests fictional contacts and no workforce privilege')
        check(anonymous.request('/account/')[0] == 302, 'Anonymous account page requires login')
        invalid = [
            {'username': '1' + prefix + '_bad01'},
            {'username': prefix + '-bad02'},
            {'username': prefix + '_' + 'x' * 20},
            {'display_name': ''},
            {'display_name': '합성!회원'},
            {'password': 'A1short', 'password_confirmation': 'A1short'},
            {'password': '123456789012', 'password_confirmation': '123456789012'},
            {'password': '암호Test123456', 'password_confirmation': '암호Test123456'},
            {'password_confirmation': password + 'x'},
            {'agree': ''},
            {'email': 'real@example.com'},
            {'phone': '010-1234-5678'},
            {'postal_code': '12345'},
            {'address': ''},
        ]
        for i, fields in enumerate(invalid):
            response = register(Client(base), 'bad' + str(i + 1), **fields)
            check(response[0] == 422, 'Invalid registration rejected ' + str(i + 1))
            check(password not in response[1], 'Password omitted from validation response ' + str(i + 1))
        check(register(Client(base), 'csrfmissing', csrf='')[0] == 403, 'Missing CSRF rejected')
        foreign_token = csrf(Client(base).request('/register.php')[1])
        check(register(Client(base), 'csrfforeign', csrf=foreign_token)[0] == 403, 'Other-session CSRF rejected')
        check(not db('--inspect')['users'], 'Rejected registrations created no user rows')

        a = clients['a'] = Client(base)
        response = register(a, 'a', username=(prefix + '_a').upper())
        check(response[0] == 303 and urllib.parse.urlparse(response[2].get('Location', '')).path == '/login.php', 'Successful signup redirects to login')
        check(a.request('/account/')[0] == 302, 'Signup does not automatically authenticate')
        check('회원가입이 완료되었습니다' in a.request('/login.php')[1], 'Signup confirmation is visible on login page')
        check(register(Client(base), 'duplicate', username=(prefix + '_a').upper())[0] == 409, 'Case-normalized duplicate username rejected')
        b = clients['b'] = Client(base)
        check(register(b, 'b', role='STAFF', department_id='1', company_id='1', account_status='TRANSFERRED', user_id='1')[0] == 303, 'Extra workforce fields cannot alter signup outcome')
        state = db('--inspect', candidate=password)
        check(len(state['users']) == 2, 'Exactly two synthetic users created')
        for u in state['users']:
            manifest['created_user_ids'].append(u['id'])
            check(u['username'] in (prefix + '_a', prefix + '_b') and u['role'] == 'VISITOR' and u['department_id'] is None and u['company_id'] is None and u['account_status'] == 'ACTIVE', 'Server-fixed visitor identity for user ' + str(u['id']))
            check(u['password_matches'] and not u['password_is_plaintext'], 'Stored password is verified through hash for user ' + str(u['id']))
            check(u['contact_matches'], 'Fictional contact and address are stored for user ' + str(u['id']))
        check(state['baseline_preserved'], 'All existing account fields and password hashes preserved')
        before_session = a.session_id()
        check(a.login(prefix + '_a', password)[0] == 303, 'New account logs in with normalized username')
        check(a.session_id() and a.session_id() != before_session, 'Login rotates the session identifier')
        check(b.login(prefix + '_b', password)[0] == 303, 'Injected-field account logs in as an ordinary visitor')
        for c in (a, b):
            check(c.request('/account/')[0] == 200 and c.request('/account/reservations.php')[0] == 200 and c.request('/customer/tickets.php')[0] == 200, 'New visitor can open own customer services')
            check(c.request('/portal/jobs.php')[0] == 403 and c.request('/download.php?id=1')[0] == 403, 'New visitor cannot enter staff or contractor services')

        title = '회원가입 확인용 합성 문의 ' + run
        body_text = 'SYNTHETIC-REGISTRATION-' + run + ' 실제 개인정보 없는 기능 검증 자료입니다.'
        ticket_fields = {'action':'create','category':'이용 문의','title':title,'body':body_text,'csrf':csrf(a.request('/customer/tickets.php?new=1')[1])}
        response = a.request('/customer/action.php', ticket_fields)
        check(response[0] == 303, 'New visitor submits a synthetic inquiry')
        ticket_id = int(urllib.parse.parse_qs(urllib.parse.urlparse(response[2]['Location']).query)['id'][0])
        manifest['tickets'].append({'id':ticket_id,'username':prefix+'_a','title':title,'body':body_text,'category':'이용 문의'}); save()
        check(title in a.request('/customer/tickets.php?id=' + str(ticket_id))[1], 'Owner can read the submitted inquiry')
        check(b.request('/customer/tickets.php?id=' + str(ticket_id))[0] == 403, 'Other newly registered visitor cannot read owner inquiry')
        day = (dt.datetime.now(ZoneInfo('Asia/Seoul')) + dt.timedelta(days=67)).date().isoformat()
        token = csrf(a.request('/reservations/?id=1')[1])
        response = a.request('/reservations/action.php', {'action':'create','offer_id':'1','visit_date':day,'quantity':'1','csrf':token})
        check(response[0] == 303, 'New visitor submits an ordinary synthetic reservation')
        listing = a.request('/account/reservations.php')[1]
        reservation_id = int(re.search(r'HR-(\d+)', listing).group(1))
        manifest['reservations'].append({'id':reservation_id,'username':prefix+'_a','offer_id':1,'visit_date':day,'quantity':1}); owners[reservation_id]=a; save()
        check(a.request('/account/reservations.php?id=' + str(reservation_id))[0] == 200, 'Owner can read own reservation')
        check(b.request('/account/reservations.php?id=' + str(reservation_id))[0] == 403, 'Other new visitor cannot read owner reservation')
        btoken = csrf(b.request('/reservations/?id=1')[1])
        check(b.request('/reservations/action.php', {'action':'cancel','id':reservation_id,'csrf':btoken})[0] == 403, 'Other new visitor cannot cancel owner reservation')
        check(a.request('/reservations/action.php', {'action':'cancel','id':reservation_id,'csrf':token})[0] == 303, 'Owner cancellation succeeds')
        check('취소' in a.request('/account/reservations.php?id=' + str(reservation_id))[1], 'Cancelled reservation remains in owner history')

        demo_password = os.environ.get('AIRPORT_DEMO_PASSWORD', 'LabDemo!2026')
        if 'AIRPORT_DEMO_PASSWORD' not in os.environ and (ROOT / '.env').is_file():
            for line in (ROOT / '.env').read_text().splitlines():
                if line.startswith('AIRPORT_DEMO_PASSWORD='):
                    demo_password = line.split('=', 1)[1].strip()
        check(Client(base).login('visitor_a', demo_password)[0] == 303, 'Previously issued synthetic visitor still logs in')
        check(db('--inspect')['baseline_preserved'], 'Pre-existing accounts remain unchanged after new-member workflow')
        manifest['result'] = 'passed'
    except Exception as error:
        failure = error; manifest['result'] = 'failed'; manifest['failure'] = type(error).__name__ + ': ' + str(error)
    finally:
        for reservation_id, owner in owners.items():
            try:
                token = csrf(owner.request('/reservations/?id=1')[1])
                owner.request('/reservations/action.php', {'action':'cancel','id':reservation_id,'csrf':token})
            except Exception:
                pass
        try:
            manifest['cleanup'] = db('--cleanup')
            if not manifest['cleanup']['baseline_preserved']:
                raise AssertionError('Existing users changed during cleanup')
        except Exception as error:
            manifest['cleanup_error'] = type(error).__name__ + ': ' + str(error)
            if failure is None:
                failure = error; manifest['result'] = 'failed'
        manifest['finished_at'] = dt.datetime.now(ZoneInfo('Asia/Seoul')).isoformat(); save()
    print(json.dumps({'result':manifest['result'],'checks':len(manifest['checks']),'manifest':str(output),'baseline_counts':manifest['baseline']['counts'],'cleanup':manifest.get('cleanup'),'failure':manifest.get('failure'),'cleanup_error':manifest.get('cleanup_error')}, ensure_ascii=False, indent=2))
    return 1 if failure else 0


if __name__ == '__main__':
    raise SystemExit(main())
