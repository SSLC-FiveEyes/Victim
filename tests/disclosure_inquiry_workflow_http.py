#!/usr/bin/env python3
"""Exercise the public-material inquiry workflow in an isolated test database only.

WARNING: This test creates an inquiry and a staff reply. It deliberately does not
remove or reset them. Run ONLY against a separately created, disposable test
database and storage volume, never a shared, development, or production DB.

A loopback address and --confirm-isolated-test-db are both required. Neither
option can prove which database the target server uses: the operator must verify
that the app is using the intended separate test database before executing.
Only the existing synthetic demo accounts are used. Credentials remain in memory.
"""
import argparse
import http.cookiejar
from html.parser import HTMLParser
import os
from pathlib import Path
import re
import secrets
import urllib.error
import urllib.parse
import urllib.request

ROOT = Path(__file__).resolve().parent.parent
CATEGORY = '공개자료 문의'

class Inputs(HTMLParser):
    def __init__(self, body):
        super().__init__(convert_charrefs=True)
        self.csrf = None
        self.in_category = False
        self.selected_category = None
        self.feed(body)

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == 'input' and attrs.get('name') == 'csrf' and self.csrf is None:
            self.csrf = attrs.get('value')
        if tag == 'select' and attrs.get('name') == 'category':
            self.in_category = True
        if tag == 'option' and self.in_category and 'selected' in attrs:
            self.selected_category = attrs.get('value')

    def handle_endtag(self, tag):
        if tag == 'select' and self.in_category:
            self.in_category = False


def csrf(body):
    token = Inputs(body).csrf
    if not token or not re.fullmatch(r'[a-f0-9]{48}', token):
        raise AssertionError('요청 확인 토큰이 없습니다.')
    return token


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


class Client:
    def __init__(self, base):
        self.base = base
        self.opener = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()), NoRedirect())

    def request(self, path, data=None):
        if not path.startswith('/') or path.startswith('//'):
            raise ValueError('Only application-relative paths are supported')
        payload = urllib.parse.urlencode(data).encode('utf-8') if data is not None else None
        req = urllib.request.Request(self.base + path, data=payload,
                                     headers={'User-Agent': 'FIVE-EYES-disclosure-inquiry-test/1.0'})
        try:
            response = self.opener.open(req, timeout=15)
        except urllib.error.HTTPError as exc:
            response = exc
        with response:
            return response.status, response.read().decode('utf-8', errors='replace'), response.headers

    def login(self, username, password):
        status, page, _ = self.request('/login.php')
        assert status == 200, '로그인 화면 접근 실패'
        status, _, _ = self.request('/login.php', {
            'csrf': csrf(page), 'username': username, 'password': password,
        })
        assert status == 303, f'합성 계정 로그인 실패: {username}'


def configured_password():
    if 'AIRPORT_DEMO_PASSWORD' in os.environ:
        return os.environ['AIRPORT_DEMO_PASSWORD']
    path = ROOT / '.env'
    if path.exists():
        for line in path.read_text().splitlines():
            if line.startswith('AIRPORT_DEMO_PASSWORD='):
                return line.split('=', 1)[1].strip()
    return 'LabDemo!2026'


def main():
    parser = argparse.ArgumentParser(description=__doc__,
        formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument('--base', required=True,
        help='별도 시험용 앱의 loopback 주소 (예: http://127.0.0.1:18088)')
    parser.add_argument('--confirm-isolated-test-db', action='store_true',
        help='연결된 DB와 저장소가 별도로 생성된 폐기 가능한 시험 환경임을 확인')
    args = parser.parse_args()
    origin = urllib.parse.urlsplit(args.base)
    if (origin.scheme not in ('http', 'https') or origin.hostname not in ('localhost', '127.0.0.1', '::1')
            or origin.username or origin.password or origin.path not in ('', '/')
            or origin.query or origin.fragment):
        parser.error('루프백 앱 주소만 사용할 수 있습니다.')
    if not args.confirm_isolated_test_db:
        parser.error('시험 자료가 남습니다. 별도 임시 DB 확인 옵션이 필요합니다.')
    base = args.base.rstrip('/')
    password = configured_password()
    author, other, company, staff, other_staff = (Client(base) for _ in range(5))
    for client, username in [(author, 'visitor_a'), (other, 'visitor_b'),
                             (company, 'company_a'), (staff, 'staff02'),
                             (other_staff, 'staff01')]:
        client.login(username, password)

    anonymous = Client(base)
    form_path = '/customer/tickets.php?' + urllib.parse.urlencode({'new': '1', 'category': CATEGORY})
    assert anonymous.request(form_path)[0] == 302, '비로그인 문의 작성은 로그인으로 이동해야 합니다.'
    status, form, _ = author.request(form_path)
    assert status == 200 and Inputs(form).selected_category == CATEGORY, '공개자료 문의 분야가 선택되어야 합니다.'
    assert '법정 정보공개청구가 아니며' in form, '문의와 법정 청구의 차이를 안내해야 합니다.'

    run_id = secrets.token_hex(6)
    title = f'공개자료 합성 문의 {run_id}'
    inquiry = f'자료 이용 방법을 확인하는 합성 문의입니다. 실행 식별자 {run_id}'
    reply = f'공개 목록에서 제목과 게시일을 확인해 주세요. 합성 답변 {run_id}'
    fields = {'action': 'create', 'csrf': csrf(form), 'category': CATEGORY, 'title': title, 'body': inquiry}
    invalid = dict(fields, csrf='invalid')
    assert author.request('/customer/action.php', invalid)[0] == 403, '잘못된 CSRF 요청은 거부해야 합니다.'
    status, _, headers = author.request('/customer/action.php', fields)
    assert status == 303, '공개자료 문의 접수 실패'
    location = headers.get('Location', '')
    match = re.fullmatch(r'/customer/tickets\.php\?id=([1-9][0-9]*)', location)
    assert match, '문의 상세 위치가 올바르지 않습니다.'
    ticket_id = match.group(1)
    path = '/customer/tickets.php?id=' + ticket_id

    status, own, _ = author.request(path)
    assert status == 200 and title in own and inquiry in own, '작성자는 본인 문의를 확인해야 합니다.'
    assert CATEGORY in own and '운영지원팀' in own and '접수 완료' in own, '운영지원팀 접수 상태를 확인해야 합니다.'
    assert '법정 정보공개청구가 아닙니다' in own, '문의 상세에 법정 청구 미연결을 표시해야 합니다.'
    assert anonymous.request(path)[0] == 302, '비로그인 문의 열람은 로그인으로 이동해야 합니다.'
    assert other.request(path)[0] == 403, '다른 회원의 문의 열람을 거부해야 합니다.'
    assert company.request(path)[0] == 403, '협력업체의 문의 열람을 거부해야 합니다.'
    assert other_staff.request(path)[0] == 403, '다른 담당 부서 직원의 열람을 거부해야 합니다.'
    assert other.request('/customer/action.php', {'csrf': csrf(other.request('/customer/tickets.php')[1]),
        'action': 'reply', 'id': ticket_id, 'reply': '권한 없는 답변'})[0] == 403, '회원은 답변할 수 없어야 합니다.'

    status, staff_page, _ = staff.request(path)
    assert status == 200 and title in staff_page and inquiry in staff_page, '운영지원팀이 담당 문의를 볼 수 있어야 합니다.'
    assert 'name="action" value="reply"' in staff_page, '담당 직원에게 답변 입력이 보여야 합니다.'
    status, _, headers = staff.request('/customer/action.php', {
        'csrf': csrf(staff_page), 'action': 'reply', 'id': ticket_id, 'reply': reply,
    })
    assert status == 303 and headers.get('Location') == path, '담당 직원 답변 등록 실패'
    status, done, _ = author.request(path)
    assert status == 200 and '답변 완료' in done and reply in done, '작성자가 답변과 완료 상태를 확인해야 합니다.'
    assert other.request(path)[0] == 403 and company.request(path)[0] == 403, '답변 후에도 접근 범위가 유지되어야 합니다.'
    assert staff.request('/customer/action.php', {'csrf': csrf(staff_page),
        'action': 'reply', 'id': ticket_id, 'reply': reply})[0] == 409, '이미 답변한 문의의 중복 처리를 막아야 합니다.'
    print(f'PASS: 문의 {ticket_id} 생성·본인 확인·타 회원/업체/타 부서 거부·운영지원팀 답변·완료 확인')
    print('시험 자료가 남았습니다. 별도로 만든 임시 DB와 저장소를 종료할 때 함께 제거하세요.')


if __name__ == '__main__':
    main()
