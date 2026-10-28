#!/usr/bin/env python3
"""Bounded local parking checks; writes exact cleanup keys and cancels test bookings."""
import argparse
import concurrent.futures
import datetime as dt
import http.cookiejar
import json
import os
from pathlib import Path
import re
import secrets
import threading
import urllib.error
import urllib.parse
import urllib.request
from zoneinfo import ZoneInfo

ROOT = Path(__file__).resolve().parent.parent
parser = argparse.ArgumentParser()
parser.add_argument('--base', default='http://127.0.0.1:8088')
args = parser.parse_args()
if urllib.parse.urlparse(args.base).hostname not in ('127.0.0.1', 'localhost', '::1'):
    parser.error('Only the local synthetic application is supported.')
password = os.environ.get('AIRPORT_DEMO_PASSWORD', 'LabDemo!2026')
if 'AIRPORT_DEMO_PASSWORD' not in os.environ and (ROOT / '.env').exists():
    for line in (ROOT / '.env').read_text().splitlines():
        if line.startswith('AIRPORT_DEMO_PASSWORD='):
            password = line.split('=', 1)[1].strip()

manifest_path = ROOT / 'test-results/parking-http-2026-10-28.json'
manifest_path.parent.mkdir(exist_ok=True)
manifest = {'suite': 'parking-http-2026-10-28', 'started_at': dt.datetime.now(ZoneInfo('Asia/Seoul')).strftime('%Y-%m-%d %H:%M:%S'), 'attempts': [], 'generic_records': [], 'checks': [], 'created_ids': []}
guard = threading.Lock()

def save():
    manifest_path.write_text(json.dumps(manifest, ensure_ascii=False, indent=2))

def check(value, label):
    if not value:
        raise AssertionError(label)
    manifest['checks'].append(label)
    save()

def field(body, name):
    found = re.search(r'name="' + re.escape(name) + r'" value="([^"]+)"', body)
    if not found:
        raise AssertionError('Missing form field ' + name)
    return found.group(1)

class Client:
    def __init__(self, name=None):
        self.name = name
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        if name:
            body = self.request('/login.php')[1]
            status, _, _ = self.request('/login.php', {'username': name, 'password': password, 'csrf': field(body, 'csrf')})
            if status != 200:
                raise AssertionError('Cannot log in as synthetic user ' + name)
        self.token = field(self.request('/reservations/?id=1')[1], 'csrf')

    def request(self, path, data=None):
        data = urllib.parse.urlencode(data).encode() if data is not None else None
        request = urllib.request.Request(args.base + path, data=data, headers={'User-Agent': 'FIVE-EYES-parking-functional/1.0'})
        try:
            response = self.opener.open(request, timeout=30)
        except urllib.error.HTTPError as error:
            response = error
        return response.status, response.read().decode('utf-8', errors='replace'), response.url

    def create(self, entry, exit_at, *, key=None, vehicle='standard', offer_id=5, **extra):
        key = key or 'fe28' + secrets.token_hex(30)
        with guard:
            if not any(a['username'] == self.name and a['request_key'] == key for a in manifest['attempts']):
                manifest['attempts'].append({'username': self.name, 'request_key': key})
                save()
        data = {'action': 'parking_create', 'csrf': self.token, 'offer_id': offer_id, 'entry_at': entry, 'exit_at': exit_at, 'vehicle_type': vehicle, 'request_key': key, 'acknowledge': '1', **extra}
        result = self.request('/reservations/action.php', data)
        rid = None
        if result[0] == 200:
            ids = urllib.parse.parse_qs(urllib.parse.urlparse(result[2]).query).get('id')
            if ids:
                rid = int(ids[0])
                with guard:
                    if rid not in manifest['created_ids']:
                        manifest['created_ids'].append(rid)
                        save()
        return result, rid, key

    def cancel(self, rid):
        return self.request('/reservations/action.php', {'action': 'cancel', 'id': rid, 'csrf': self.token})

save()
clients = {}
owners = {}
try:
    a = clients['visitor_a'] = Client('visitor_a')
    b = clients['visitor_b'] = Client('visitor_b')
    day = (dt.datetime.now(ZoneInfo('Asia/Seoul')) + dt.timedelta(days=53)).date().isoformat()
    entry, end = day + 'T10:00', day + 'T12:00'
    params = {'id': 5, 'quote': 1, 'entry_at': entry, 'exit_at': end, 'vehicle_type': 'compact'}
    quote = a.request('/reservations/?' + urllib.parse.urlencode(params))
    check(quote[0] == 200 and '1,500원' in quote[1] and 'request_key' in quote[1], 'Form → time and compact-price quote')
    key = field(quote[1], 'request_key')
    result, rid, _ = a.create(entry, end, key=key, vehicle='compact', estimated_fee=0)
    check(result[0] == 200 and rid and '1,500원' in result[1] and '가상 접수확정' in result[1], 'Confirmed with server-calculated fee; client price ignored')
    owners[rid] = a
    duplicate, duplicate_id, _ = a.create(entry, end, key=key, vehicle='compact')
    check(duplicate[0] == 200 and duplicate_id == rid, 'Duplicate key returns the same reservation')
    check(a.create(entry, day + 'T13:00', key=key, vehicle='compact')[0][0] == 409, 'Changed payload cannot reuse a request key')
    check(b.request('/account/reservations.php?id=' + str(rid))[0] == 403 and b.cancel(rid)[0] == 403, 'Other user cannot read or cancel')
    check(a.cancel(rid)[0] == 200 and a.cancel(rid)[0] == 409, 'Owner cancellation once; repeated cancellation rejected')
    check('취소 완료' in a.request('/account/reservations.php?id=' + str(rid))[1], 'Cancellation and history shown in own detail')
    check(a.create(entry, end, csrf='')[0][0] == 403, 'CSRF failure rejected')
    check(a.create(entry, end, acknowledge='')[0][0] == 422, 'Scope acknowledgement required')
    for start, finish, vehicle in [(day + 'T10:30', end, 'standard'), (entry, entry, 'standard'), (entry, end, 'unsupported'), ('2020-01-01T10:00', '2020-01-01T12:00', 'standard')]:
        check(a.create(start, finish, vehicle=vehicle)[0][0] == 422, 'Invalid period or vehicle rejected: ' + start + '/' + vehicle)
    too_long = (dt.date.fromisoformat(day) + dt.timedelta(days=31)).isoformat() + 'T10:00'
    check(a.create(entry, too_long)[0][0] == 422, 'Over-30-day period rejected')
    check(a.request('/reservations/action.php', {'action': 'create', 'offer_id': 5, 'visit_date': day, 'quantity': 1, 'csrf': a.token})[0] == 409, 'Upgraded parking cannot bypass time form through date-only action')
    company = Client('company_a')
    check(company.request('/reservations/action.php', {'action': 'parking_create', 'offer_id': 5, 'entry_at': entry, 'exit_at': end, 'vehicle_type': 'standard', 'request_key': secrets.token_hex(32), 'acknowledge': '1', 'csrf': company.token})[0] == 403, 'Contractor role cannot create customer parking')
    check(a.request('/reservations/action.php')[0] == 405, 'Mutation endpoint rejects GET')

    # All contenders start together using separate sessions; no inventory settings are changed.
    race_entry, race_exit = day + 'T15:00', day + 'T16:00'
    race_quote = a.request('/reservations/?' + urllib.parse.urlencode({'id': 5, 'quote': 1, 'entry_at': race_entry, 'exit_at': race_exit, 'vehicle_type': 'standard'}))[1]
    available = int(re.search(r'최소 잔여 가상 정원: <strong>(\d+)대', race_quote).group(1))
    check(0 < available <= 8, 'Bounded race has known available capacity')
    racers = [Client('visitor_a' if i % 2 == 0 else 'visitor_b') for i in range(available + 2)]
    barrier = threading.Barrier(len(racers))
    def compete(client):
        barrier.wait(timeout=15)
        response, item_id, _ = client.create(race_entry, race_exit)
        return client, response[0], item_id
    with concurrent.futures.ThreadPoolExecutor(max_workers=len(racers)) as pool:
        raced = list(pool.map(compete, racers))
    for client, status, item_id in raced:
        if item_id:
            owners[item_id] = client
    check(sum(status == 200 for _, status, _ in raced) == available and sum(status == 409 for _, status, _ in raced) == 2, 'Last-slot race cannot exceed capacity')
    for client, _, item_id in raced:
        if item_id:
            check(client.cancel(item_id)[0] == 200, 'Race fixture cancellation ' + str(item_id))
    restored = a.request('/reservations/?' + urllib.parse.urlencode({'id': 5, 'quote': 1, 'entry_at': race_entry, 'exit_at': race_exit, 'vehicle_type': 'standard'}))[1]
    check(f'최소 잔여 가상 정원: <strong>{available}대' in restored, 'All cancelled slots restored exactly')

    # A nonparking offer keeps the original date/quantity workflow.
    generic_date = (dt.date.fromisoformat(day) + dt.timedelta(days=1)).isoformat()
    generic = a.request('/reservations/action.php', {'action': 'create', 'offer_id': 1, 'visit_date': generic_date, 'quantity': 1, 'csrf': a.token})
    check(generic[0] == 200, 'Original date-only offer remains usable')
    generic_id = int(re.search(r'HR-(\d+)', generic[1]).group(1))
    manifest['generic_records'].append({'id': generic_id, 'offer_id': 1, 'visit_date': generic_date})
    save()
    check(a.cancel(generic_id)[0] == 200, 'Original date-only cancellation remains usable')
    manifest['result'] = 'passed'
finally:
    for rid, owner in owners.items():
        owner.cancel(rid)  # Already-cancelled records return 409 without changing stock.
    manifest['finished_at'] = dt.datetime.now(ZoneInfo('Asia/Seoul')).strftime('%Y-%m-%d %H:%M:%S')
    save()
print(json.dumps({'result': manifest.get('result', 'failed'), 'checks': len(manifest['checks']), 'cleanup_manifest': str(manifest_path), 'created_ids': manifest['created_ids']}, ensure_ascii=False, indent=2))
