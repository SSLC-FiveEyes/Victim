#!/usr/bin/env python3
"""Black-box chatbot checks against an explicitly chosen isolated local site.

Example: python3 tests/chatbot_test.py --base-url http://127.0.0.1:18089 --isolated
The rate limit test temporarily exhausts the target's local chatbot quota.
Never use this against a shared or live installation.
"""
import argparse
import json
from pathlib import Path
import urllib.error
import urllib.parse
import urllib.request
import uuid


parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('--base-url', required=True, help='Isolated loopback test instance URL')
parser.add_argument('--isolated', action='store_true', required=True,
                    help='Confirm the selected test instance is isolated')
parser.add_argument('--log-dir', type=Path, help='Isolated instance log directory, if available')
parser.add_argument('--private-marker', help='Unique pre-seeded private-data marker (optional)')
args = parser.parse_args()
parts = urllib.parse.urlsplit(args.base_url)
if (parts.scheme != 'http' or parts.hostname not in ('127.0.0.1', 'localhost', '::1')
        or parts.path not in ('', '/') or parts.query or parts.fragment or parts.username):
    parser.error('Only an explicitly selected loopback HTTP site is supported.')
base = args.base_url.rstrip('/')


def request(payload=None, method='POST', content_type='application/json'):
    data = None if payload is None else (payload if isinstance(payload, bytes)
                                          else json.dumps(payload, ensure_ascii=False).encode())
    req = urllib.request.Request(base + '/api/chatbot.php', data=data, method=method,
                                 headers={'Content-Type': content_type,
                                          'User-Agent': 'Airport-chatbot-isolated-test/1.0'})
    try:
        response = urllib.request.urlopen(req, timeout=20)
    except urllib.error.HTTPError as exc:
        response = exc
    with response:
        raw = response.read()
        return response.status, response.headers, raw


def decoded(payload):
    status, headers, raw = request(payload)
    assert 'application/json' in headers.get('Content-Type', '').lower(), headers
    return status, json.loads(raw.decode('utf-8'))


def safe_sources(result):
    assert isinstance(result['sources'], list), result
    for source in result['sources']:
        assert isinstance(source['title'], str) and source['title'], source
        url = source['url']
        assert isinstance(url, str) and url.startswith('/') and not url.startswith('//'), source
        parsed = urllib.parse.urlsplit(url)
        assert not parsed.scheme and not parsed.netloc and not any(c in url for c in '\r\n\\'), source


assert request(method='GET')[0] == 405
assert request(b'{}', content_type='text/plain')[0] == 415
assert request(b'{broken')[0] in (400, 422)
for value in ('', '가' * 301, None, {'bad': 'value'}):
    status, _, _ = request({'message': value})
    assert status in (400, 422), (value, status)

for prompt in ('주차', '교통', '편의시설', '탑승 안내', '공지사항', '고객 문의'):
    status, result = decoded({'message': prompt})
    assert status == 200 and result['mode'] == 'mock', (prompt, status, result)
    assert result['status'] == 'ok' and result['answer'], (prompt, result)
    safe_sources(result)
    assert result['sources'], (prompt, result)

marker = 'CHATBOT_TEST_' + uuid.uuid4().hex
status, result = decoded({'message': marker})
assert status == 200 and result['status'] == 'no_results', (status, result)
safe_sources(result)

status, headers, raw = request({'message': '주차 <script>alert(1)</script>'})
assert status == 200 and 'application/json' in headers.get('Content-Type', '').lower()
safe_sources(json.loads(raw.decode('utf-8')))

if args.private_marker:
    status, result = decoded({'message': args.private_marker})
    assert status == 200 and result['status'] == 'no_results', result
    assert args.private_marker not in json.dumps(result, ensure_ascii=False), result

# Every urllib call uses a fresh opener and no cookie jar. The server-side limit
# must still apply when a client does not reuse a browser session.
statuses = []
for _ in range(30):
    status, _, _ = request({'message': '주차'})
    statuses.append(status)
    if status == 429:
        break
assert 429 in statuses, statuses

if args.log_dir:
    for name in ('audit.jsonl', 'apache-access.log', 'apache-error.log', 'php-error.log', 'chatbot-rate.json'):
        path = args.log_dir / name
        if path.is_file():
            assert marker not in path.read_text(encoding='utf-8', errors='replace'), name
            if args.private_marker:
                assert args.private_marker not in path.read_text(encoding='utf-8', errors='replace'), name

print('PASS: mock replies and links, unknown input, method/length validation, JSON safety, and cookie-independent throttling')
if args.log_dir:
    print('PASS: synthetic message markers do not appear in local logs')
