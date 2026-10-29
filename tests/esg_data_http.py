#!/usr/bin/env python3
"""Read-only comparison of the ESG page against the public JSON dataset."""
import argparse
from collections import defaultdict
from html.parser import HTMLParser
import json
import re
import sys
import urllib.request

class Page(HTMLParser):
    def __init__(self, html):
        super().__init__(convert_charrefs=True)
        self.groups={}
        self.source_rows=0
        self.links=set()
        self.feed(html)
    def handle_starttag(self, tag, attrs):
        a=dict(attrs)
        if tag=='tr' and 'esg-summary-row' in a.get('class','').split():
            key=(int(a['data-quarter']),a['data-activity'],a['data-unit'])
            assert key not in self.groups, key
            self.groups[key]=int(a['data-total'])
        if tag=='tr' and 'esg-source-row' in a.get('class','').split(): self.source_rows+=1
        if tag=='a': self.links.add(a.get('href'))

def get(base,path):
    with urllib.request.urlopen(base+path,timeout=15) as response:
        assert response.status==200, path
        return response.read().decode('utf-8')

def php_nonnegative_integer(value):
    if type(value) is int:
        return value if 0 <= value <= sys.maxsize else None
    if isinstance(value,str) and re.fullmatch(r'(?:0|[1-9][0-9]*)',value):
        number=int(value)
        return number if number <= sys.maxsize else None
    return None

def main():
    parser=argparse.ArgumentParser();parser.add_argument('--base',default='http://127.0.0.1:8088');base=parser.parse_args().base.rstrip('/')
    raw=json.loads(get(base,'/api/data.php?dataset=esg'))
    html=get(base,'/service.php?topic=esg-5-1')
    page=Page(html)
    assert raw['synthetic'] is True and '합성 데이터' in html
    expected=defaultdict(int)
    for row in raw['items']:
        if not isinstance(row,dict): continue
        q=php_nonnegative_integer(row.get('quarter')); activity=row.get('activity');unit=row.get('unit');count=php_nonnegative_integer(row.get('count'))
        if q not in (1,2,3,4) or not isinstance(activity,str) or not activity.strip() or not isinstance(unit,str) or not unit.strip() or count is None: continue
        if count>sys.maxsize-expected[(q,activity,unit)]: continue
        expected[(q,activity,unit)]+=count
    assert page.groups==dict(expected),(page.groups,dict(expected))
    assert page.source_rows==len(raw['items']),(page.source_rows,len(raw['items']))
    for path in ['/data.php?dataset=esg','/data.php?dataset=esg&format=csv','/api/data.php?dataset=esg']:
        assert path in page.links,path
        get(base,path)
    print(f'PASS: ESG DATA {len(raw["items"])} rows, {len(expected)} unit-specific summaries and 3 data links')
if __name__=='__main__': main()
