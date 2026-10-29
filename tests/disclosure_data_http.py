#!/usr/bin/env python3
"""Read-only checks for data catalog, API example, and annual statistics widgets."""
from collections import defaultdict
import csv
from html import unescape
from html.parser import HTMLParser
import io
import json
import re
import urllib.error
import urllib.parse
import urllib.request

BASE='http://127.0.0.1:8088'

def fetch(path):
    try:
        with urllib.request.urlopen(BASE+path,timeout=20) as response:
            return response.status,response.read(),response.headers
    except urllib.error.HTTPError as exc:
        return exc.code,exc.read(),exc.headers

def page(topic, **kwargs):
    q=urllib.parse.urlencode({'topic':topic,**kwargs})
    status,body,_=fetch('/service.php?'+q); assert status==200,(topic,status)
    return body.decode('utf-8')

class Totals(HTMLParser):
    def __init__(self,content):
        super().__init__(convert_charrefs=True);self.values={};self.feed(content)
    def handle_starttag(self,tag,attrs):
        attrs=dict(attrs)
        if tag=='article' and 'annual-total' in attrs.get('class','').split():
            self.values[attrs['data-airport']]=(int(attrs['data-passengers']),int(attrs['data-flights']))

def extract_widget(content,heading):
    match=re.search(r'<section[^>]+aria-labelledby="'+re.escape(heading)+r'".*?</section>',content,re.S)
    assert match,heading
    return unescape(match.group())

lists=[]
for topic in ['disclosure-3-1','disclosure-3-3']:
    widget=extract_widget(page(topic),'data-widget-title')
    slugs=re.findall(r'href="/data\.php\?dataset=([^"&]+)"',widget)
    assert slugs and len(slugs)==len(set(slugs))
    for slug in slugs:
        assert '/data.php?dataset='+slug+'&format=csv' in widget
        assert '/api/data.php?dataset='+slug in widget
    lists.append(slugs)
assert lists[0]==lists[1]
for slug in lists[0]:
    status,body,_=fetch('/api/data.php?dataset='+slug); assert status==200
    data=json.loads(body); assert data['dataset']==urllib.parse.unquote(slug) and data['synthetic'] is True
    status,body,_=fetch('/data.php?dataset='+slug+'&format=csv'); assert status==200
    rows=list(csv.reader(io.StringIO(body.decode('utf-8-sig'))))
    assert rows and len(rows)-1==len(data['items']) and rows[0]==list(data['fields'])
apiWidget=extract_widget(page('disclosure-3-2'),'data-api-title')
match=re.search(r'href="(/api/data\.php\?dataset=[^"&]+)"',apiWidget); assert match
status,body,_=fetch(match.group(1)); assert status==200 and json.loads(body)['items'] is not None
assert 'format=csv' in apiWidget
for year in (2016,2026):
    content=page('disclosure-5-1',year=year); widget=extract_widget(content,'annual-statistics-title')
    assert '합성 데이터' in widget and f'value="{year}" selected' in widget
    chart=Totals(widget).values
    status,body,_=fetch('/api/statistics.php?year='+str(year)); assert status==200
    data=json.loads(body); assert data['synthetic'] is True and len(data['items'])==36
    expected=defaultdict(lambda:[0,0])
    for row in data['items']:
        expected[row['airport']][0]+=row['passengers']; expected[row['airport']][1]+=row['flights']
    assert chart=={key:tuple(value) for key,value in expected.items()}
    assert f'/data.php?year={year}&format=csv' in widget
    assert f'/api/statistics.php?year={year}' in widget
    status,csvbody,_=fetch('/data.php?year='+str(year)+'&format=csv'); assert status==200
    assert len(list(csv.reader(io.StringIO(csvbody.decode('utf-8-sig')))))==37
status,body,_=fetch('/service.php?topic=disclosure-5-1&year=1900')
assert status==422 and json.loads(body)['error']=='year must be 2016..2026'
status,body,_=fetch('/api/data.php?dataset=not-a-dataset')
assert status==404 and json.loads(body)['error']=='dataset_not_found'
print(f'PASS: 공개 자료 {len(lists[0])}종의 상세·CSV·JSON, API 예시, 연도별 3개 공항 연간 합계 및 오류 처리')
