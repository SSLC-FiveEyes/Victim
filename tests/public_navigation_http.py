#!/usr/bin/env python3
"""Read-only, bounded public navigation/search/link checks against loopback only."""
import argparse
from collections import Counter, deque
from html.parser import HTMLParser
import json
from pathlib import Path
import urllib.error
import urllib.parse
import urllib.request

ROOT = Path(__file__).resolve().parent.parent


class Page(HTMLParser):
    def __init__(self, text):
        super().__init__(); self.links=[]; self.assets=[]; self.ids=[]; self.h1=0; self.main=0; self.feed(text)

    def handle_starttag(self, tag, attrs):
        a=dict(attrs)
        if a.get('id'): self.ids.append(a['id'])
        if tag=='a' and a.get('href'): self.links.append(a['href'])
        if tag in ('img','script') and a.get('src'): self.assets.append(a['src'])
        if tag=='link' and a.get('href'): self.assets.append(a['href'])
        self.h1 += tag=='h1'; self.main += tag=='main'


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl): return None


def main():
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--base',default='http://127.0.0.1:8088')
    parser.add_argument('--max-pages',type=int,default=1000)
    args=parser.parse_args()
    if not 1 <= args.max_pages <= 2000: parser.error('max-pages must be between 1 and 2000')
    origin=urllib.parse.urlparse(args.base)
    if origin.hostname not in ('127.0.0.1','localhost','::1') or origin.path not in ('','/') or origin.scheme not in ('http','https') or origin.username or origin.password:
        parser.error('A loopback origin is required')
    base=args.base.rstrip('/'); opener=urllib.request.build_opener(NoRedirect())
    report={'mode':'read-only GET; no login or form submission','pages':{},'failures':[],'checks':[],'anchor_checks':0}
    cache={}

    def request(path):
        encoded=urllib.parse.quote(path,safe='/%?=&:+,;@!~*()[]')
        if encoded not in cache:
            try: r=opener.open(urllib.request.Request(base+encoded,headers={'User-Agent':'FIVE-EYES-public-navigation/1.0'}),timeout=15)
            except urllib.error.HTTPError as error: r=error
            text=r.read().decode('utf-8',errors='replace') if 'text/html' in r.headers.get('Content-Type','') else ''
            cache[encoded]=(r.status,text)
        return cache[encoded]

    def check(ok,label):
        (report['checks'] if ok else report['failures']).append(label)

    seeds=['/','/sitemap.php','/search.php','/resources.php','/about.php','/airport.php','/facilities.php','/information.php','/notices.php','/reservations/','/data.php','/login.php','/register.php','/recover.php']
    queue=deque(seeds); visited=set(); anchors=[]
    while queue and len(visited)<args.max_pages:
        path=queue.popleft()
        if path in visited: continue
        visited.add(path); status,text=request(path); report['pages'][path]=status
        protected=path.startswith(('/account/','/portal/','/legacy/','/download.php','/customer/tickets.php'))
        check(status in ((200,302,303,403) if protected else (200,)),str(status)+' '+path)
        if status!=200 or not text: continue
        page=Page(text)
        check(page.main==1 and page.h1==1,'main/h1 landmarks '+path)
        duplicates=[key for key,count in Counter(page.ids).items() if count>1]
        check(not duplicates,'unique HTML ids '+path+(' '+','.join(duplicates) if duplicates else ''))
        for link in page.links+page.assets:
            target=urllib.parse.urlsplit(urllib.parse.urljoin(base+path,link))
            if target.netloc!=origin.netloc or target.scheme not in ('http','https'): continue
            target_path=target.path or '/'
            if target.query: target_path+='?'+target.query
            if target_path.endswith('/action.php') or target.path=='/logout.php': continue
            if target.fragment: anchors.append((path,target_path,urllib.parse.unquote(target.fragment)))
            if target_path not in visited: queue.append(target_path)
    check(not queue,'Public link inventory completed within '+str(args.max_pages)+' unique requests')
    for source,target,anchor in set(anchors):
        status,text=request(target)
        if status==200 and text:
            report['anchor_checks']+=1
            check(anchor in Page(text).ids,'anchor '+source+' → '+target+'#'+anchor)
    sitemap=request('/sitemap.php')[1]
    for href in ['/register.php','/login.php','/recover.php','/account/','/customer/tickets.php','/account/profile.php']:
        check('href="'+href+'"' in sitemap,'Sitemap member/support route '+href)
    for term,expected in [('전산 기록','/service.php?topic=intro-1-3'),('가족휴게실','/facilities.php#family-lounge'),('회의실 A','/service.php?topic=meeting-a'),('공항교실','/service.php?topic=airport-class'),('ESG','/service.php?topic=esg-performance')]:
        status,text=request('/search.php?'+urllib.parse.urlencode({'q':term}))
        check(status==200 and expected in text,'Public body/featured search '+term)
    unknown=request('/search.php?q=FE-NO-PUBLIC-RESULT-7c5918')[1]
    check('검색 결과가 없습니다' in unknown,'Unknown keyword has a useful empty state')
    for private_name in ['visitor_a','company_a']:
        result=request('/search.php?'+urllib.parse.urlencode({'q':private_name}))[1]
        check('/customer/tickets.php?id=' not in result and '/download.php?id=' not in result,'Private objects excluded for '+private_name)
    output=ROOT/'test-results/public-navigation-2026-10-28.json'; output.parent.mkdir(exist_ok=True)
    output.write_text(json.dumps(report,ensure_ascii=False,indent=2)+'\n')
    print(json.dumps({'pages':len(visited),'checks':len(report['checks']),'anchor_checks':report['anchor_checks'],'failures':report['failures'],'report':str(output)},ensure_ascii=False,indent=2))
    return bool(report['failures'])


if __name__=='__main__': raise SystemExit(main())
