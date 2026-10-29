#!/usr/bin/env python3
"""Loopback member/profile/recovery workflow; secrets remain in memory only.

Requires an operator-created external .sql.gz backup and the deployed 007 schema.
Creates two exact-run synthetic visitors and one unanswered inquiry. Cleanup will
refuse pre-existing users, unexpected records or processed inquiries. No shell is
used for database inspection/cleanup. Audit records and auto-increments remain.
"""
import argparse
import datetime as dt
import gzip
import hashlib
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
SENSITIVE = set()


def keep(value):
    if isinstance(value, str) and value:
        SENSITIVE.add(value)
    return value


class Markup(HTMLParser):
    def __init__(self, body):
        super().__init__(convert_charrefs=True)
        self.fields = {}; self.textareas = {}; self.titles = []
        self.textarea = None; self.title = None
        self.feed(body)

    def handle_starttag(self, tag, attributes):
        attributes = dict(attributes)
        if tag == 'input' and attributes.get('name'):
            self.fields[attributes['name']] = attributes
        if tag == 'textarea':
            self.textarea = attributes.get('id') or attributes.get('name')
            if self.textarea: self.textareas[self.textarea] = ''
        if tag == 'a' and 'table-title' in attributes.get('class', '').split():
            self.title = ''

    def handle_data(self, data):
        if self.textarea is not None: self.textareas[self.textarea] += data
        if self.title is not None: self.title += data

    def handle_endtag(self, tag):
        if tag == 'textarea': self.textarea = None
        if tag == 'a' and self.title is not None:
            self.titles.append(self.title.strip()); self.title = None


def csrf(body):
    value = Markup(body).fields.get('csrf', {}).get('value')
    if not value: raise RuntimeError('Missing form token')
    return keep(value)


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs): return None


class Client:
    def __init__(self, base):
        self.base = base
        self.jar = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar), NoRedirect())

    def request(self, path, data=None):
        if not path.startswith('/') or path.startswith('//'):
            raise ValueError('Same-origin application paths only')
        request = urllib.request.Request(self.base + path,
            data=urllib.parse.urlencode(data).encode() if data is not None else None,
            headers={'User-Agent': 'FIVE-EYES-member-basics-functional/1.0'})
        try: response = self.opener.open(request, timeout=20)
        except urllib.error.HTTPError as error: response = error
        body = response.read().decode('utf-8', errors='replace')
        for cookie in self.jar: keep(cookie.value)
        return response.status, body, dict(response.headers)

    def login(self, username, password):
        return self.request('/login.php', {'username': username, 'password': password,
            'csrf': csrf(self.request('/login.php')[1])})

    def logout(self):
        return self.request('/logout.php', {'csrf': csrf(self.request('/account/profile.php')[1])})


class CheckFailure(RuntimeError): pass


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--base', default='http://127.0.0.1:8088')
    parser.add_argument('--backup', required=True, type=Path)
    parser.add_argument('--backup-sha256')
    parser.add_argument('--db-command-json', default='["docker","compose","exec","-T","web","php","tests/member_basics_cleanup.php"]')
    args = parser.parse_args()
    origin = urllib.parse.urlparse(args.base)
    if origin.scheme not in ('http', 'https') or origin.hostname not in ('127.0.0.1', 'localhost', '::1') or origin.path not in ('', '/') or origin.username or origin.password or origin.query or origin.fragment:
        parser.error('Only loopback application origins are supported')
    backup = args.backup.resolve()
    if not backup.is_file() or ROOT == backup or ROOT in backup.parents or not backup.name.endswith('.sql.gz'):
        parser.error('An existing SQL gzip backup outside the web application is required')
    with backup.open('rb') as stream: backup_hash = hashlib.file_digest(stream, 'sha256').hexdigest()
    if args.backup_sha256 and args.backup_sha256 != backup_hash:
        parser.error('Backup digest does not match')
    with gzip.open(backup, 'rb') as stream:
        while stream.read(1024 * 1024): pass
    db_command = json.loads(args.db_command_json)
    if not isinstance(db_command, list) or not db_command or not all(isinstance(item, str) for item in db_command):
        parser.error('Database command must be an argument array; shell text is not supported')

    run = secrets.token_hex(6)
    prefix = 'mbas_' + run
    initial_name = '합성회원_' + run
    changed_name = '변경회원_' + run
    b_name = '대조회원_' + run
    passwords = [keep('MemberStart1!' + secrets.token_hex(16)), keep('MemberChanged2!' + secrets.token_hex(16)),
                 keep('MemberRecovered3!' + secrets.token_hex(16)), keep('MemberSecond4!' + secrets.token_hex(16)),
                 keep('MemberRejected5!' + secrets.token_hex(16))]
    p1, p2, p3, pb, rejected = passwords
    manifest = {'suite': 'member-basics-http-v1', 'run_id': run,
        'started_at': dt.datetime.now(ZoneInfo('Asia/Seoul')).isoformat(),
        'backup': {'path': str(backup), 'sha256': backup_hash, 'gzip_verified': True},
        'fixtures': [{'username': prefix + '_a', 'display_names': [initial_name, changed_name]},
                     {'username': prefix + '_b', 'display_names': [b_name]}],
        'tickets': [], 'checks': []}
    output = ROOT / 'test-results' / ('member-basics-http-' + run + '.json')
    output.parent.mkdir(exist_ok=True)
    log = ROOT / 'storage/logs/audit.jsonl'
    log_offset = log.stat().st_size if log.exists() else 0
    stage = 'initialization'

    def save():
        content = json.dumps(manifest, ensure_ascii=False, indent=2) + '\n'
        if any(value in content for value in SENSITIVE):
            raise RuntimeError('Refusing to persist sensitive material')
        descriptor = os.open(output, os.O_WRONLY | os.O_CREAT | os.O_TRUNC, 0o600)
        with os.fdopen(descriptor, 'w') as stream: stream.write(content)

    def check(condition, label):
        if not condition: raise CheckFailure(label)
        manifest['checks'].append(label); save()

    def db(mode, *, password=None, code=None):
        payload = dict(manifest)
        if password is not None: payload['password_candidate'] = password
        if code is not None: payload['code_candidate'] = code
        result = subprocess.run([*db_command, mode], input=json.dumps(payload, ensure_ascii=False),
            text=True, capture_output=True, cwd=ROOT, timeout=45)
        if result.returncode: raise RuntimeError('Fixture database operation rejected')
        return json.loads(result.stdout)

    def profile(client, action, **fields):
        fields = {'action': action, 'csrf': csrf(client.request('/account/profile.php')[1]), **fields}
        return client.request('/account/profile.php', fields)

    def register(client, index, password):
        fixture = manifest['fixtures'][index]
        return client.request('/register.php', {'csrf': csrf(client.request('/register.php')[1]),
            'username': fixture['username'], 'display_name': fixture['display_names'][0],
            'password': password, 'password_confirmation': password, 'question_key': 'imaginary_word', 'question_answer': 'SyntheticAnswer', 'email': 'visitor@haneul.example', 'phone': '010-0000-1234', 'postal_code': '00000', 'address': '가상 하늘시 공항로 10', 'address_detail': '가상 101동', 'agree': '1'})

    def issue(client, password):
        return client.request('/account/recovery.php', {'csrf': csrf(client.request('/account/recovery.php')[1]), 'current_password': password})

    def extract_code(response):
        value = Markup(response[1]).textareas.get('issued_code', '').strip()
        check(response[0] == 200 and bool(re.fullmatch(r'HAP-(?:[A-F0-9]{8}-){7}[A-F0-9]{8}', value)), 'Issuance returns one formatted recovery code')
        keep(value); keep(value[4:].replace('-', ''))
        return value

    def reset(client, username, code, password, **extra):
        fields = {'username': username, 'recovery_code': code, 'new_password': password,
            'new_password_confirmation': password, 'csrf': csrf(client.request('/recover.php')[1])}
        fields.update(extra)
        return client.request('/recover.php', fields)

    a = Client(args.base.rstrip('/')); b = Client(args.base.rstrip('/'))
    failure = None
    manifest['baseline'] = db('--snapshot'); save()
    try:
        stage = 'anonymous access and synthetic registration'
        anonymous = Client(a.base)
        check(anonymous.request('/account/profile.php')[0] == 302, 'Anonymous profile access requires login')
        check(anonymous.request('/account/recovery.php')[0] == 302, 'Anonymous recovery issuance requires login')
        check(anonymous.request('/recover.php')[0] == 200, 'Anonymous recovery entry is available')
        check(register(a, 0, p1)[0] == 303, 'Synthetic member A registers through the public form')
        check(register(b, 1, pb)[0] == 303, 'Synthetic member B registers through the public form')
        state = db('--inspect', password=p1)
        check(len(state['users']) == 2 and state['baseline_preserved'], 'Only exact synthetic members are added; existing accounts remain unchanged')
        by_name = {u['username']: u for u in state['users']}
        for fixture in manifest['fixtures']: fixture['id'] = by_name[fixture['username']]['id']
        save()
        check(all(u['question_exists'] and u['question_answer_hash_valid'] and not u['question_answer_plaintext'] for u in state['users']), 'Signup stores a verifiable one-way answer hash')
        check(db('--simulate-legacy-member')['baseline_preserved'], 'Prepare a synthetic existing account without a question')
        check(a.login(prefix + '_a', p1)[0] == 303 and b.login(prefix + '_b', pb)[0] == 303, 'Both new visitors can log in')
        legacy_page=b.request('/account/question.php')
        check('아직 질문이 설정되지 않았습니다' in legacy_page[1], 'Existing account without a question sees setup')
        legacy_setup={'csrf':csrf(legacy_page[1]),'current_password':pb,'question_key':'imaginary_word','question_answer':'SyntheticAnswer'}
        check(b.request('/account/question.php',legacy_setup)[0] == 303, 'Existing account can set a recovery question while authenticated')

        stage = 'profile name and privilege boundary'
        check(profile(a, 'display_name', display_name=changed_name, user_id=manifest['fixtures'][1]['id'], role='STAFF', department_id='1')[0] == 303, 'Display-name update targets the authenticated member only')
        state = db('--inspect', password=p1); by_name = {u['username']: u for u in state['users']}
        check(by_name[prefix + '_a']['full_name'] == changed_name and by_name[prefix + '_b']['full_name'] == b_name, 'Own name changes while the second member stays unchanged')
        check(all(u['role'] == 'VISITOR' and u['department_id'] is None and u['company_id'] is None for u in state['users']), 'Submitted privilege fields cannot grant workforce access')
        check(profile(a, 'display_name', display_name='!')[0] == 422, 'Invalid display name is rejected')
        check(a.request('/account/profile.php', {'action':'display_name','display_name':changed_name})[0] == 403, 'Profile update requires CSRF')
        foreign = csrf(Client(a.base).request('/register.php')[1])
        check(a.request('/account/profile.php', {'action':'display_name','display_name':changed_name,'csrf':foreign})[0] == 403, 'Foreign-session CSRF cannot change a profile')
        check(changed_name in a.request('/account/profile.php')[1], 'Updated display name is visible after reload')

        stage = 'fictional contact and address'
        updated_contact = {'email':'changed@haneul.example','phone':'010-0000-5678','postal_code':'00000','address':'가상 푸른시 하늘길 20','address_detail':'가상 202호'}
        check(profile(a, 'contact', **updated_contact)[0] == 303, 'Member updates fictional contact and address')
        updated_page = a.request('/account/profile.php')[1]
        check(all(value in updated_page for value in updated_contact.values()), 'Updated contact and address are displayed to owner')
        check('changed@haneul.example' not in b.request('/account/profile.php')[1], 'Other member cannot see updated fictional contact')
        check(profile(a, 'contact', **{**updated_contact,'email':'someone@example.com'})[0] == 422, 'Non-example email is rejected')
        check(profile(a, 'contact', **{**updated_contact,'phone':'010-1234-5678'})[0] == 422, 'Nonfictional phone format is rejected')
        check(a.request('/account/profile.php', {'action':'contact', **updated_contact})[0] == 403, 'Contact update requires CSRF')
        check('changed@haneul.example' in a.request('/account/profile.php')[1], 'Rejected update does not overwrite saved fictional contact')

        stage = 'inquiry validation and ownership'
        draft_body = 'SYNTHETIC-MEMBER-' + run + ' 실제 개인정보 없는 문의 본문입니다.'
        title = '합성 기본기능 문의 ' + run
        token = csrf(a.request('/customer/tickets.php?new=1')[1])
        response = a.request('/customer/action.php', {'action':'create','category':'이용 문의','title':'','body':draft_body,'csrf':token})
        check(response[0] == 422 and Markup(response[1]).textareas.get('body') == draft_body, 'Inquiry validation preserves the entered body')
        check('/customer/tickets.php' in response[1] and '작성 취소' in response[1], 'Validation response retains a cancel route')
        check(db('--inspect')['counts']['customer_tickets'] == manifest['baseline']['counts']['customer_tickets'], 'Rejected inquiry adds no database row')
        inquiry = {'username':prefix+'_a','category':'이용 문의','title':title,'body':draft_body}
        manifest['tickets'].append(inquiry); save()
        response = a.request('/customer/action.php', {'action':'create','category':'이용 문의','title':title,'body':draft_body,'csrf':csrf(response[1])})
        check(response[0] == 303, 'Owner submits an identified synthetic inquiry')
        inquiry['id'] = int(urllib.parse.parse_qs(urllib.parse.urlparse(response[2].get('Location', '')).query)['id'][0]); save()
        path = '/customer/tickets.php?id=' + str(inquiry['id'])
        check(title in a.request(path)[1], 'Owner can view submitted inquiry detail')
        query = urllib.parse.urlencode({'q':title,'status':'RECEIVED'})
        check(title in Markup(a.request('/customer/tickets.php?'+query)[1]).titles, 'Owner finds own inquiry by title and status')
        number_query = urllib.parse.urlencode({'q':'HCS-'+str(inquiry['id']).zfill(4)})
        check(title in Markup(a.request('/customer/tickets.php?'+number_query)[1]).titles, 'Owner finds own inquiry by receipt number')
        check(title not in Markup(b.request('/customer/tickets.php?'+query)[1]).titles, 'Other member search remains inside their own scope')
        denied = b.request(path)
        check(denied[0] == 403 and draft_body not in denied[1], 'Other member cannot read private inquiry detail')
        answered_query = urllib.parse.urlencode({'q':title,'status':'ANSWERED'})
        check(title not in Markup(a.request('/customer/tickets.php?'+answered_query)[1]).titles, 'Answered filter excludes an unanswered inquiry')

        stage = 'password change and session expiry'
        old_session = Client(a.base)
        check(old_session.login(prefix+'_a', p1)[0] == 303, 'Second session is established for password-change expiry')
        response = profile(a, 'password', current_password=rejected, new_password=p2, new_password_confirmation=p2)
        check(response[0] == 422 and all(p not in response[1] for p in passwords), 'Wrong current password is rejected without echoing credentials')
        check(profile(a, 'password', current_password=p1, new_password=p2, new_password_confirmation=rejected)[0] == 422, 'Mismatched password confirmation is rejected')
        check(a.request('/account/profile.php', {'action':'password','current_password':p1,'new_password':p2,'new_password_confirmation':p2})[0] == 403, 'Password change requires CSRF')
        check(profile(a, 'password', current_password=p1, new_password=p2, new_password_confirmation=p2)[0] == 303, 'Verified current password permits change')
        check(a.request('/account/profile.php')[0] == 200, 'Changing session stays authenticated')
        check(old_session.request('/account/profile.php')[0] == 302, 'Other session expires after password change')
        check(Client(a.base).login(prefix+'_a', p1)[0] == 401, 'Previous password no longer authenticates')
        check(Client(a.base).login(prefix+'_a', p2)[0] == 303, 'Changed password authenticates')
        state = db('--inspect', password=p2)
        owner = next(u for u in state['users'] if u['username'] == prefix+'_a')
        check(owner['password_matches'] and not owner['password_is_plaintext'], 'Changed password is stored as a verified hash')

        stage = 'recovery issuance and one-time display'
        check(issue(a, rejected)[0] == 422, 'Recovery issuance verifies the current password')
        check(a.request('/account/recovery.php', {'current_password':p2})[0] == 403, 'Recovery issuance requires CSRF')
        first = extract_code(issue(a, p2))
        get_response = a.request('/account/recovery.php')
        check(first not in get_response[1] and 'issued_code' not in Markup(get_response[1]).textareas, 'Recovery plaintext is not redisplayed on the next GET')
        active = extract_code(issue(a, p2))
        state = db('--inspect', code=active)
        owner = next(u for u in state['users'] if u['username'] == prefix+'_a')
        check(owner['recovery_exists'] and owner['recovery_code_matches'] and not owner['recovery_code_is_plaintext'], 'Recovery record stores a one-way digest')
        resetter = Client(a.base)
        check(reset(resetter, prefix+'_a', first, p3)[0] == 422, 'Reissuing a recovery code invalidates the previous code')
        check(reset(resetter, prefix+'_b', active, p3)[0] == 422, 'A recovery code cannot reset a different synthetic member')
        check(reset(resetter, prefix+'_a', active, p3, csrf='')[0] == 403, 'Recovery consumption requires CSRF')
        check(reset(resetter, prefix+'_a', active, p3, new_password_confirmation=rejected)[0] == 422, 'Recovery rejects password confirmation mismatch')
        survivor = Client(a.base)
        check(survivor.login(prefix+'_a', p2)[0] == 303, 'A second current session is established before recovery')
        check(a.logout()[0] == 303, 'Issuing member logs out before anonymous recovery')

        stage = 'recovery consumption and replay rejection'
        response = reset(resetter, prefix+'_a', active, p3)
        check(response[0] == 303 and urllib.parse.urlparse(response[2].get('Location','')).path == '/login.php', 'Valid one-time code resets password and returns to login')
        check(resetter.request('/account/')[0] == 302, 'Recovery does not automatically log the member in')
        check(active not in resetter.request('/login.php')[1], 'Recovery code is absent from the login result')
        response = reset(Client(a.base), prefix+'_a', active, rejected)
        check(response[0] == 422 and active not in response[1] and rejected not in response[1], 'Consumed code cannot be reused and is not echoed')
        check(survivor.request('/account/profile.php')[0] == 302, 'Recovery invalidates previously authenticated sessions')
        check(Client(a.base).login(prefix+'_a', p2)[0] == 401, 'Password replaced by recovery no longer authenticates')
        final = Client(a.base)
        check(final.login(prefix+'_a', p3)[0] == 303, 'Recovered password authenticates successfully')
        check(changed_name in final.request('/account/profile.php')[1], 'Display-name change survives password recovery')
        state = db('--inspect', password=p3)
        owner = next(u for u in state['users'] if u['username'] == prefix+'_a')
        check(owner['password_matches'] and owner['recovery_used'], 'Recovered password is stored and one-time code is consumed')
        check(b.request('/account/profile.php')[0] == 200, 'Other member session remains valid')

        stage = 'security question setup and recovery'
        question_answer = '가상답변-' + run
        keep(question_answer)
        question_token = csrf(final.request('/account/question.php')[1])
        change = {'csrf':question_token,'current_password':rejected,'question_key':'imaginary_place','question_answer':question_answer}
        check(final.request('/account/question.php', change)[0] == 422, 'Question update requires current password')
        change['current_password'] = p3
        check(final.request('/account/question.php', {**change, 'csrf':''})[0] == 403, 'Question update requires CSRF')
        check(final.request('/account/question.php', change)[0] == 303, 'Member changes question and answer')
        check(question_answer not in final.request('/account/question.php')[1], 'Question answer is not redisplayed')
        check(final.logout()[0] == 303, 'Question owner logs out before recovery')
        q = Client(a.base)
        token = csrf(q.request('/recover-question.php')[1])
        lookup = q.request('/recover-question.php', {'csrf':token,'action':'find','username':prefix+'_a'})
        check(lookup[0] == 200 and '기억하는 공항 이름' in lookup[1], 'Stored question is displayed for recovery')
        reset_fields = {'csrf':csrf(lookup[1]), 'action':'reset', 'username':prefix+'_a', 'question_answer':'wrong-answer', 'new_password':p2, 'new_password_confirmation':p2}
        response = q.request('/recover-question.php',reset_fields)
        check(response[0] == 422 and 'wrong-answer' not in response[1] and p2 not in response[1], 'Incorrect answer is rejected without echoing secrets')
        check(q.request('/recover-question.php', {**reset_fields,'csrf':'','question_answer':question_answer})[0] == 403, 'Question reset requires CSRF')
        check(q.request('/recover-question.php', {**reset_fields,'question_answer':question_answer})[0] == 303, 'Correct answer resets password')
        check(Client(a.base).login(prefix+'_a',p3)[0] == 401 and Client(a.base).login(prefix+'_a',p2)[0] == 303, 'Question recovery changes password')
        check(b.request('/account/profile.php')[0] == 200, 'Question recovery does not affect another member')
        blocked = Client(a.base)
        token = csrf(blocked.request('/recover-question.php')[1])
        bad = {'csrf':token,'action':'reset','username':prefix+'_b','question_answer':'wrong-answer','new_password':p2,'new_password_confirmation':p2}
        check(all(blocked.request('/recover-question.php',bad)[0] == 422 for _ in range(5)), 'Five invalid answers are rejected')
        blocked_again = Client(a.base)
        fresh_csrf=csrf(blocked_again.request('/recover-question.php')[1])
        check(blocked_again.request('/recover-question.php',{**bad,'csrf':fresh_csrf,'question_answer':'SyntheticAnswer'})[0] == 429, 'Answer attempts stay limited across sessions')
        check(Client(a.base).login(prefix+'_b',pb)[0] == 303, 'Rate-limited recovery does not change the password')

        stage = 'workforce boundaries and leak check'
        demo = os.environ.get('AIRPORT_DEMO_PASSWORD')
        if not demo and (ROOT/'.env').is_file():
            for line in (ROOT/'.env').read_text().splitlines():
                if line.startswith('AIRPORT_DEMO_PASSWORD='): demo = line.split('=',1)[1].strip()
        if not demo: raise RuntimeError('Existing synthetic workforce credential is unavailable')
        keep(demo)
        for username in ('staff01','company_a'):
            worker = Client(a.base)
            check(worker.login(username, demo)[0] == 303, 'Existing workforce account still authenticates: '+username)
            check(worker.request('/account/profile.php')[0] == 403, 'Workforce cannot enter visitor profile: '+username)
            check(worker.request('/account/recovery.php')[0] == 403, 'Workforce cannot issue visitor recovery code: '+username)
        check(db('--inspect')['baseline_preserved'], 'Pre-existing user and recovery records remain unchanged')
        if log.exists():
            with log.open('rb') as stream: stream.seek(log_offset); recent = stream.read().decode('utf-8',errors='replace')
            check(not any(value in recent for value in SENSITIVE), 'Audit output contains no test passwords, recovery plaintext, CSRF or session values')
        manifest['result'] = 'passed'
    except Exception as error:
        failure = error
        manifest['result'] = 'failed'
        manifest['failure_stage'] = stage
        manifest['failure'] = str(error) if isinstance(error, CheckFailure) else type(error).__name__
    finally:
        try:
            manifest['cleanup'] = db('--cleanup')
            if not manifest['cleanup']['baseline_preserved']: raise RuntimeError('Baseline preservation failed')
            if manifest['cleanup']['counts'] != manifest['baseline']['counts']: raise RuntimeError('Fixture counts not restored')
        except Exception as error:
            manifest['cleanup_error'] = type(error).__name__
            if failure is None: failure=error; manifest['result']='failed'
        manifest['finished_at'] = dt.datetime.now(ZoneInfo('Asia/Seoul')).isoformat(); save()
    print(json.dumps({'result':manifest['result'],'checks':len(manifest['checks']),'manifest':str(output),
        'baseline_counts':manifest['baseline']['counts'],'cleanup':manifest.get('cleanup'),
        'failure_stage':manifest.get('failure_stage'),'failure':manifest.get('failure'),
        'cleanup_error':manifest.get('cleanup_error')},ensure_ascii=False,indent=2))
    return 1 if failure else 0


if __name__ == '__main__': raise SystemExit(main())
