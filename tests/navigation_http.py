#!/usr/bin/env python3
"""Read-only checks of local login navigation; no user or booking records are created."""
import http.cookiejar
import os
import re
import sys
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

BASE = 'http://127.0.0.1:8088'
ROOT = Path(__file__).resolve().parent.parent
password = os.environ.get('AIRPORT_DEMO_PASSWORD')
if not password:
    for line in (ROOT / '.env').read_text().splitlines():
        if line.startswith('AIRPORT_DEMO_PASSWORD='):
            password = line.split('=', 1)[1].strip()
if not password:
    raise SystemExit('실습 계정 비밀번호 설정을 찾을 수 없습니다.')

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None

def client():
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()), NoRedirect())

def request(opener, path, fields=None):
    data = None if fields is None else urllib.parse.urlencode(fields).encode()
    try:
        response = opener.open(BASE + path, data=data, timeout=10)
    except urllib.error.HTTPError as exc:
        response = exc
    return response.code, response.headers, response.read().decode('utf-8', 'replace')

def login(opener):
    status, _, html = request(opener, '/login.php')
    assert status == 200
    token = re.search(r'name="csrf" value="([a-f0-9]+)"', html).group(1)
    return request(opener, '/login.php', {'username': 'visitor_a', 'password': password, 'csrf': token})

c = client()
status, headers, _ = request(c, '/customer/tickets.php?new=1')
assert status == 302 and headers['Location'] == '/login.php'
status, headers, _ = login(c)
assert status == 303 and headers['Location'] == '/customer/tickets.php?new=1'

c = client()
target = '/reservations/?id=5&quote=1&entry_at=2026-11-01T10%3A00&exit_at=2026-11-01T12%3A00&vehicle_type=standard'
assert request(c, '/login.php?next=' + urllib.parse.quote(target, safe=''))[0] == 200
status, headers, _ = login(c)
assert status == 303 and headers['Location'] == target

for target in ['//example.invalid', 'https://example.invalid/', '/\\example.invalid', '/portal/../register.php']:
    c = client()
    request(c, '/login.php?next=' + urllib.parse.quote(target, safe=''))
    status, headers, _ = login(c)
    assert status == 303 and headers['Location'] == '/account/'

print('로그인 후 문의·예약 복귀 및 외부 경로 거부: 6개 통과')
