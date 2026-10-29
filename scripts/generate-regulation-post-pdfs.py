#!/usr/bin/env python3
"""Create topic-specific public reference documents and guarded post mappings."""
from pathlib import Path
from xml.sax.saxutils import escape
import hashlib, json
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle, KeepTogether
from reportlab.lib import colors
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont

ROOT=Path(__file__).resolve().parent.parent
OUT=ROOT/'database/seed-assets/post-attachments'
MANIFEST=ROOT/'database/post-attachments.json'
pdfmetrics.registerFont(TTFont('HaneulRegulation','/System/Library/Fonts/Supplemental/AppleGothic.ttf'))
body=ParagraphStyle('body',fontName='HaneulRegulation',fontSize=10,leading=17,textColor=colors.HexColor('#293b4a'),wordWrap='CJK',spaceAfter=7)
title=ParagraphStyle('title',parent=body,fontSize=19,leading=28,textColor=colors.HexColor('#102d44'),spaceAfter=12)
heading=ParagraphStyle('heading',parent=body,fontSize=12,leading=18,textColor=colors.HexColor('#9b173e'),spaceBefore=8,spaceAfter=4)
small=ParagraphStyle('small',parent=body,fontSize=8.5,leading=14,textColor=colors.HexColor('#657683'))
# The second hash is the exact previously reviewed local version; initial seed bodies are accepted too.
documents=[
 ('담당자 변경 인수인계 안내','ca544b2b7da766f0d6f77b5db4a357e3580bed83957456eee73710aa639c1714',[
  ('인계 목록','담당 업무의 목적과 범위, 관련 시설, 진행 상태, 다음 확인 일정과 자료 위치를 구분해 적습니다. 완료된 일과 진행 중인 일을 한 목록에 적을 때는 상태를 명확히 표시합니다.'),
  ('미완료 항목','현재까지 확인한 내용, 남은 조치, 관련 부서와 다음 검토 시점을 함께 정리합니다. 조치 여부가 불명확한 항목은 완료로 표시하지 않고 확인 대상으로 남깁니다.'),
  ('접근 범위 확인','새 담당자의 소속과 업무 배정을 확인하고 관련 자료에 필요한 접근 범위를 점검합니다. 비밀번호나 복구코드는 인계 문서에 적거나 전달하지 않습니다.'),
  ('인계 확인','이전 담당자와 새 담당자가 목록과 자료 위치를 함께 살펴보고 수정 사항을 기록합니다. 업무자료는 공개 게시판이 아닌 해당 업무의 접근 범위에서 확인합니다.')]),
 ('공개자료 정정관리 기준 안내','2c1ffb687c6f7c4cd5e97307e8da17a34d6c1e3a2e84e9b5a3c22c1df8f52125',[
  ('오류 접수','자료 제목과 위치, 게시일과 기준일, 오류가 발견된 부분을 구분합니다. 제목이 비슷한 자료는 담당 부서와 파일명까지 함께 확인합니다.'),
  ('정정 검토','확인한 내용과 수정이 필요한 이유를 정리하고 본문과 첨부의 수치·기준일이 일치하는지 살펴봅니다. 확인되지 않은 내용은 별도로 표시합니다.'),
  ('변경 기록','정정일과 수정 전후의 차이, 정정 사유를 기록하고 새 자료에서 이용자가 변경을 알아볼 수 있도록 안내합니다. 이전 버전의 보관은 운영 기준에 따릅니다.'),
  ('이용자 확인','이미 내려받은 파일은 자동으로 바뀌지 않습니다. 이용자는 최신 게시물과 첨부파일을 다시 확인해야 합니다.')]),
 ('계정 발급·소속 확인 절차 안내','4dabc6f67f64c9843f3fb67eac51d1a5006f1943968b723cd0d88a5fc411ee20',[
  ('일반 회원과 업무 계정','일반 회원가입은 공개 서비스 이용을 위한 계정을 생성합니다. 가입만으로 직원이나 협력업체의 업무 권한이 부여되지는 않습니다.'),
  ('소속과 담당 확인','업무 계정에는 부서 또는 업체 소속과 배정된 업무가 연결됩니다. 해당 업무에서 필요한 자료와 메뉴를 확인할 때 소속 및 역할을 함께 점검합니다.'),
  ('변경 시 점검','담당 업무나 소속이 바뀌면 이전 자료 접근이 계속 필요한지 확인하고 변경 사항과 미완료 업무를 정리합니다. 비밀번호는 인계 목록에 기록하지 않습니다.'),
  ('계정 복구','일반 회원은 설정한 비밀번호 찾기 질문 또는 미리 발급받은 복구코드를 이용할 수 있습니다. 이메일이나 문자 인증은 제공하지 않습니다.')]),
 ('합성 자료 사용 기준 안내','63cf94ddb2b84bbcea1439ffe6695b381b275c0ba4d7f624f85f25a7da38ca89',[
  ('작성 전 확인','자료의 목적과 공개 범위를 먼저 정하고 실존 인물의 연락처, 실제 기관의 비공개 문서와 식별 가능한 개인정보를 사용하지 않습니다.'),
  ('예시 연락처','회원가입 안내에 맞춰 이메일은 .example 도메인, 전화번호는 010-0000-XXXX, 우편번호는 00000 형식을 사용합니다. 주소와 자유 입력란에도 실제 개인정보를 넣지 않습니다.'),
  ('수치와 사례','통계, 조직명과 업무 사례는 서로 일치하는 단위와 기준일을 사용하고 실제 기관의 실적이나 시행 현황으로 오인하지 않도록 출처와 성격을 구분합니다.'),
  ('게시 전 검토','본문과 첨부에 남은 이름, 연락처, 메타데이터와 내부 업무자료를 살펴봅니다. 게시물의 공개 범위와 해당 파일의 공개 가능 여부를 함께 확인합니다.')]),
 ('업무자료 접근관리 안내','8940d1401d84a7ceed870d9cb4403305b9d7193d9438b066105ebc45c2fe105a',[
  ('자료 구분','누구나 열람하는 공개자료와 업체별로 배정된 업무자료를 구분합니다. 공개 게시판에 내부 문서나 개별 업무 결과를 첨부하지 않습니다.'),
  ('업무 배정과 열람','협력업체 자료는 계정의 소속과 배정된 업무에 따라 확인합니다. 직원의 검토 범위와 협력업체의 제출 범위를 혼동하지 않도록 메뉴와 업무 대상을 살펴봅니다.'),
  ('공개 전 확인','게시할 파일의 내용과 파일명, 작성 부서와 기준일을 확인합니다. 공개 여부가 불분명한 정보는 게시 전에 담당자와 확인합니다.'),
  ('담당 변경','변경된 소속과 미완료 업무, 접근이 필요한 자료 위치를 확인합니다. 계정 비밀번호와 복구정보는 인계 내용에 포함하지 않습니다.')]),
 ('협력업체 제출자료 안내','ce59a5a14969fa1aa93251fcc5bb43ed30992e231279e9770744f147ffac98bc',[
  ('제출 전 확인','로그인 후 배정받은 업무를 열어 작업 대상과 요청 내용을 확인합니다. 업무와 관계없는 파일이나 실제 개인정보가 들어간 자료는 올리지 않습니다.'),
  ('보고 내용 정리','작업 또는 점검의 대상, 확인한 내용, 결과와 추가로 확인할 항목을 구분합니다. 파일은 업무와 연결되는 자료인지 확인하고 읽기 쉬운 이름을 사용합니다.'),
  ('검토와 보완','담당 직원은 제출된 업무 내용과 첨부를 확인하고 처리 상태 및 필요한 보완사항을 안내합니다. 제출자는 해당 업무 화면에서 결과를 살펴봅니다.'),
  ('공개 범위','업체별 제출자료는 공개 자료실에 올리는 문서가 아닙니다. 업무 계정에 허용된 범위에서 확인하고, 공개 자료가 필요한 경우 별도로 검토합니다.')]),
 ('서비스 변경 공지 절차 안내','6cde6bf81f1c18ab64f46fd68cc799c5f4f62e10dd52570ff57531f1bf84618d',[
  ('변경 대상','변경되는 메뉴와 기능, 영향을 받는 이용자, 적용 시점 및 이전 안내와 달라진 내용을 정리합니다. 아직 정해지지 않은 사항은 확정된 내용과 구분합니다.'),
  ('공지 내용 작성','이용자가 해야 할 일, 확인할 화면과 관련 자료를 함께 안내합니다. 기능 중단이나 일정 변경은 이용 범위를 확인할 수 있도록 구체적으로 적습니다.'),
  ('게시 및 연계','공지사항, 관련 안내 화면과 첨부파일의 제목·날짜·내용이 서로 맞는지 점검합니다. 관련 메뉴의 이동 경로도 함께 확인합니다.'),
  ('수정 이력','변경 후 오류가 발견되면 정정 내용과 기준일을 기록합니다. 이미 내려받은 첨부파일에는 정정이 자동으로 반영되지 않습니다.')]),
 ('공공정보 제공 업무기준 안내','fc5cbffd95a1b75ae648ebb8c78d360419611934545d02d74cc9ba9a1f818a34',[
  ('자료 식별','제목, 작성 부서, 기준일과 공개 범위를 함께 안내합니다. 자료의 단위와 수집 범위를 기재하면 이용자가 서로 다른 자료를 비교하기 쉽습니다.'),
  ('제공 형식','게시물에 첨부된 문서와 공공데이터의 목록·CSV·JSON은 제공 경로가 다를 수 있습니다. 해당 상세 화면에 표시된 형식을 확인합니다.'),
  ('공개 전 검토','개인정보와 협력업체 내부 자료를 제외하고 본문 및 첨부가 같은 기준일을 사용하는지 확인합니다. 공개가 불확실한 파일은 담당 범위를 다시 확인합니다.'),
  ('이용 시 유의','내려받은 자료의 기준일과 갱신 이력을 확인합니다. 법정 정보공개청구 접수 여부는 별도 정보공개 서비스 안내에서 확인해야 합니다.')]),
]
posts={(p['category'],p['title']):p for p in json.loads((ROOT/'database/content.json').read_text())['posts']}
manifest=json.loads(MANIFEST.read_text()); entries=[]
for idx,(name,reviewed,sections) in enumerate(documents,1):
 p=posts[('사규',name)]; filename=f'regulation-review-{idx:02d}.pdf'; path=OUT/filename
 if path.exists(): raise RuntimeError(f'Existing output preserved: {path}')
 entry={'category':'사규','title':name,'published_on':p['published_on'],'body_sha256':hashlib.sha256(p['body'].encode()).hexdigest(),'alternate_body_sha256':[reviewed], 'files':[{'label':name+' 참고자료.pdf','path':'/files/post-attachments/'+filename,'format':'PDF'}]}
 if any(x.get('category')=='사규' and x.get('title')==name and any(f.get('path')==entry['files'][0]['path'] for f in x.get('files',[])) for x in manifest): raise RuntimeError('Mapping exists; preserve existing manifest')
 entries.append((p,sections,path,entry))
def footer(c,doc):
 c.setStrokeColor(colors.HexColor('#dce2e6')); c.line(50,48,A4[0]-50,48);c.setFont('HaneulRegulation',8);c.setFillColor(colors.HexColor('#657484'));c.drawString(50,32,'하늘공항공사  |  업무관리 자료');c.drawRightString(A4[0]-50,32,str(doc.page))
for p,sections,path,entry in entries:
 doc=SimpleDocTemplate(str(path),pagesize=A4,leftMargin=50,rightMargin=50,topMargin=48,bottomMargin=65,title=p['title'],author='하늘공항공사')
 meta=Table([[Paragraph('자료 구분',small),Paragraph('업무 참고자료',body),Paragraph('게시일',small),Paragraph(p['published_on'],body)]],colWidths=[70,172,60,174])
 meta.setStyle(TableStyle([('BACKGROUND',(0,0),(-1,-1),colors.HexColor('#f2f5f7')),('VALIGN',(0,0),(-1,-1),'MIDDLE'),('LEFTPADDING',(0,0),(-1,-1),8),('TOPPADDING',(0,0),(-1,-1),7),('BOTTOMPADDING',(0,0),(-1,-1),4)]))
 story=[Paragraph('HANEUL AIRPORT CORPORATION  /  업무관리 자료',small),Spacer(1,10),Paragraph(escape(p['title']),title),meta,Spacer(1,9)]
 for h,t in sections: story.append(KeepTogether([Paragraph(escape(h),heading),Paragraph(escape(t),body)]))
 doc.build(story,onFirstPage=footer,onLaterPages=footer)
 manifest.append(entry)
MANIFEST.write_text(json.dumps(manifest,ensure_ascii=False,indent=2)+'\n')
print('Created 8 regulation reference PDFs with reviewed post mappings')
