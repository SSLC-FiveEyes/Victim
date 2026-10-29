#!/usr/bin/env python3
"""Read-only checks of seeded public-post attachments on an existing server."""
import argparse
import hashlib
from html.parser import HTMLParser
from io import BytesIO
import json
from pathlib import Path
import urllib.parse
import urllib.request
from zipfile import ZipFile, is_zipfile

ROOT = Path(__file__).resolve().parent.parent

class Links(HTMLParser):
    def __init__(self, source):
        super().__init__(convert_charrefs=True)
        self.links = []
        self.active = None
        self.feed(source)
    def handle_starttag(self, tag, attrs):
        if tag == 'a':
            self.active = {'attrs': dict(attrs), 'text': ''}
    def handle_data(self, text):
        if self.active is not None:
            self.active['text'] += text
    def handle_endtag(self, tag):
        if tag == 'a' and self.active is not None:
            self.links.append(self.active)
            self.active = None

def request(base, path):
    with urllib.request.urlopen(base + path, timeout=15) as response:
        assert response.status == 200, path
        return response.read(), response.headers

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--base', default='http://127.0.0.1:8088')
    parser.add_argument('--manifest', default='database/post-attachments.json')
    args = parser.parse_args()
    base = args.base.rstrip('/')
    manifest = json.loads((ROOT / args.manifest).read_text())
    assert manifest
    if args.manifest == 'database/post-attachments.json':
        assert {'정보공개', '채용'} <= {x['category'] for x in manifest}
    assert len({(x['category'], x['title'], x['published_on']) for x in manifest}) == len(manifest)
    if args.manifest == 'database/post-attachments.json':
        assert {'담당자 변경 관리절차 자료', '시설 운영 신입직원 안내'} <= {x['title'] for x in manifest}
    paths = set()
    for entry in manifest:
        category, title, published = (entry[k] for k in ('category', 'title', 'published_on'))
        query = urllib.parse.urlencode({'category': category, 'q': title})
        source, _ = request(base, '/information.php?' + query)
        matches = [x for x in Links(source.decode('utf-8')).links
                   if 'table-title' in x['attrs'].get('class', '').split() and x['text'].strip() == title]
        assert len(matches) == 1, f'{title}: 목록에서 정확히 일치하는 게시물을 찾지 못함'
        detail_path = urllib.parse.urljoin('/information.php', matches[0]['attrs']['href'])
        assert detail_path.startswith('/information.php?id='), detail_path
        detail, _ = request(base, detail_path)
        detail = detail.decode('utf-8')
        assert published in detail and '첨부파일' in detail, title
        links = Links(detail).links
        for item in entry['files']:
            path, label = item['path'], item['label']
            assert path.startswith('/files/post-attachments/') and path not in paths, path
            paths.add(path)
            shown = [x for x in links if x['attrs'].get('href', '').startswith('/post-file.php?id=') and label in x['text']]
            assert len(shown) == 1, (title, label)
            assert 'download' in shown[0]['attrs'], path
            body, headers = request(base, shown[0]['attrs']['href'])
            assert headers.get('Content-Disposition', '').startswith('attachment;'), path
            local = (ROOT / 'database/seed-assets/post-attachments' / Path(path).name).read_bytes()
            assert hashlib.sha256(body).digest() == hashlib.sha256(local).digest(), path
            assert len(body) > 1000, path
            content_type = headers.get_content_type()
            if path.endswith('.pdf'):
                assert content_type == 'application/pdf', (path, content_type)
                assert body.startswith(b'%PDF-') and b'%%EOF' in body[-1024:], path
            elif path.endswith('.docx'):
                assert content_type in ('application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/octet-stream'), (path, content_type)
                assert is_zipfile(BytesIO(body)), path
                with ZipFile(BytesIO(body)) as archive:
                    assert archive.testzip() is None and 'word/document.xml' in archive.namelist(), path
                    assert title in archive.read('word/document.xml').decode('utf-8'), path
            else:
                raise AssertionError('지원하지 않는 첨부 형식: ' + path)
    assert len(paths) == sum(len(entry['files']) for entry in manifest), len(paths)
    print(f'PASS: {len(manifest)}개 공개 게시물의 첨부 링크와 PDF·DOCX {len(paths)}개 다운로드 및 파일 형식')

if __name__ == '__main__':
    main()
