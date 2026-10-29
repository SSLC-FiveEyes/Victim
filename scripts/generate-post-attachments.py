#!/usr/bin/env python3
"""Build the original public post documents from the bundled catalog."""
import json, re, hashlib
from pathlib import Path
from xml.sax.saxutils import escape
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle, KeepTogether
from reportlab.lib import colors
from reportlab.lib.styles import ParagraphStyle
from reportlab.lib.pagesizes import A4
from reportlab.lib.enums import TA_LEFT
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from docx import Document
from docx.shared import Pt, Cm, RGBColor
from docx.oxml.ns import qn

ROOT=Path(__file__).resolve().parent.parent
OUT=ROOT/'database/seed-assets/post-attachments'
FONT='/System/Library/Fonts/Supplemental/AppleGothic.ttf'
pdfmetrics.registerFont(TTFont('Haneul',FONT))
body=ParagraphStyle('body',fontName='Haneul',fontSize=10.5,leading=18,textColor=colors.HexColor('#263747'),wordWrap='CJK',spaceAfter=7)
title_style=ParagraphStyle('title',parent=body,fontSize=20,leading=29,textColor=colors.HexColor('#142a3b'),spaceAfter=14)
small=ParagraphStyle('small',parent=body,fontSize=9,leading=14,textColor=colors.HexColor('#657484'))
heading=ParagraphStyle('heading',parent=body,fontSize=12,leading=18,textColor=colors.HexColor('#9c173e'),spaceBefore=12,spaceAfter=5)

# Each outline is authored for the subject rather than mechanically repeating the post.
OUTLINES={
'연간 서비스 개선계획 자료': [('추진 방향','이용자가 공항에 도착해 출발할 때까지 안내와 편의시설을 일관되게 이용할 수 있도록 개선 과제를 정리합니다.'),('주요 과제','안내표지와 온라인 안내의 용어를 맞추고, 대기공간과 편의시설의 이용 동선을 점검합니다. 고객 의견은 담당 부서별로 분류해 후속 조치를 관리합니다.'),('관리 방법','과제마다 담당 부서와 확인 시점을 정하고 진행 상황을 기록합니다. 변경 사항은 관련 공지와 함께 확인합니다.')],
'공항별 편의시설 정비현황 자료':[('정비 범위','공용 대기공간, 안내시설, 화장실과 접근성 관련 편의시설의 상태를 확인합니다.'),('확인 항목','시설별 위치와 점검일, 불편사항, 조치 필요 여부를 구분합니다. 운영에 영향을 주는 공사는 안내 시점과 대체 동선을 함께 검토합니다.'),('이용 안내','시설별 이용 가능 여부는 현장 안내를 확인하고, 불편 사항은 고객의 소리로 전달할 수 있습니다.')],
'분기별 고객 의견 반영 결과 자료':[('의견 분류','접수 의견을 안내, 편의시설, 접근성, 교통 및 주차 분야로 나누어 검토합니다.'),('반영 절차','담당 부서는 사실관계와 개선 가능성을 확인하고, 처리 내용 및 추가 검토 사항을 기록합니다.'),('공개 범위','개별 문의 내용과 개인을 식별할 수 있는 정보는 포함하지 않고 분야별 개선 내용을 요약합니다.')],
'정보공개 운영계획 자료':[('운영 목표','이용자가 필요한 정보를 쉽게 찾을 수 있도록 공개 대상과 공개 경로를 정리합니다.'),('운영 방식','담당 부서는 자료의 제목, 기준일, 담당 조직 및 갱신 필요성을 확인한 후 공개합니다.'),('점검과 보완','공개자료의 검색 가능 여부와 첨부파일 접근성을 점검하고 수정이 필요한 경우 정정 이력을 남깁니다.')],
'공개자료 정정 이력 자료':[('정정 대상','공개자료의 제목, 기준일, 수치 또는 첨부파일에 수정이 필요한 경우를 관리합니다.'),('정정 절차','담당자가 정정 이유와 변경 전후 내용을 확인한 뒤 공개본을 갱신합니다. 자료의 기준일과 수정일은 구분해 표시합니다.'),('확인 방법','이용자는 자료 상세의 게시일과 첨부파일을 확인하고 추가 설명이 필요하면 공개자료 문의를 이용할 수 있습니다.')],
'행정정보 분류목록 자료':[('분류 기준','기관 운영, 공항 서비스, 시설 관리, 인사 및 지역협력 등 업무 분야를 기준으로 자료를 분류합니다.'),('목록 항목','자료명, 담당 부서, 작성 또는 갱신 시점, 공개 범위를 기본 항목으로 관리합니다.'),('목록 이용','원하는 주제어로 목록을 검색하고 게시물 상세에서 자료의 기준일과 내용을 확인합니다.')],
'서비스 접근성 개선계획 자료':[('검토 대상','공항 안내표지, 이동 동선, 온라인 안내 및 공용 편의시설을 함께 살펴봅니다.'),('개선 과제','안내 문구의 가독성을 높이고 휠체어와 유모차 이동을 고려해 연결 동선을 확인합니다.'),('후속 점검','이용자 의견을 수집해 개선 과제와 담당 부서를 정하고 현장 조건을 다시 확인합니다.')],
'시설 운영 업무분장 자료':[('업무 구분','시설 운영은 현장 점검, 유지관리 계획, 작업 협의와 결과 확인으로 구분합니다.'),('담당 역할','담당 부서는 시설 상태와 우선순위를 확인하고 협력업체는 배정된 작업과 결과를 보고합니다.'),('인계 사항','진행 중인 작업, 예정 점검과 참고 문서 위치를 정리해 담당자 변경 시 누락을 줄입니다.')],
'현장점검 결과 공개요약 자료':[('점검 목적','공용 시설의 이용 상태와 개선 필요 사항을 살펴보고 후속 관리에 반영합니다.'),('요약 항목','점검 범위, 확인 항목, 조치가 필요한 사항과 다음 점검 시점을 구분합니다.'),('공개 범위','상세 보안 정보와 개별 협력업체 보고서는 제외하고 이용자에게 필요한 내용만 요약합니다.')],
'지역협력 사업 현황 자료':[('협력 분야','지역 문화 소개, 공항 이용 교육과 지역사회 의견 수렴을 중심으로 협력 활동을 정리합니다.'),('추진 방식','활동 목적과 참여 주체, 운영 장소와 주요 일정을 사전에 확인합니다.'),('결과 공유','활동이 끝난 뒤 운영 내용과 개선 의견을 정리하고 다음 계획에 반영합니다.')],
'공사 운영 기본현황 자료':[('운영 범위','하늘공항공사는 공항 시설 운영과 이용자 서비스 지원을 중심으로 업무를 수행합니다.'),('업무 구성','공항별 현장 운영과 본사 지원 업무를 연결하며 시설, 고객 서비스 및 안전 관련 업무를 구분합니다.'),('자료 이용','조직과 업무 안내는 공사 소개에서, 분야별 공개자료는 정보공개 메뉴에서 확인할 수 있습니다.')],
'담당자 변경 관리절차 자료':[('적용 범위','시설과 서비스 운영 업무의 담당자가 변경될 때 진행 중인 업무와 참고 자료를 이어받는 절차를 정리합니다.'),('인계 준비','기존 담당자는 미완료 작업, 예정 점검, 협의 중인 사항과 관련 자료의 위치를 목록으로 작성합니다. 개인 계정이나 비밀번호는 인계 자료에 넣지 않습니다.'),('인수 및 확인','새 담당자는 업무별 상태와 기한을 확인하고 필요한 권한은 정해진 절차로 신청합니다. 인계 내용과 미해결 사항을 함께 점검해 후속 담당을 지정합니다.')],
'2026년 공항 서비스 개선 추진계획':[('계획 범위','여객 편의시설 점검, 안내정보 개선과 고객 의견 처리 체계를 함께 살펴봅니다.'),('주요 내용','시설 상태와 이용 동선을 확인하고 안내 내용의 일관성을 점검합니다. 접수된 의견은 담당 업무별로 분류합니다.'),('관리 방식','과제별 담당 부서와 점검 시점을 정해 진행 내용을 기록합니다.')],
'공개자료 및 정보공개 절차 안내':[('자료 찾기','사전정보공표와 행정정보목록에서 주제어로 자료를 검색하고 게시물 상세 및 첨부파일을 확인합니다.'),('공개자료 문의','공개된 자료의 내용이나 이용 방법이 궁금하면 사이트의 공개자료 문의를 이용할 수 있습니다.'),('청구 절차','이 사이트의 문의는 법정 정보공개청구 접수가 아닙니다. 법정 청구는 해당 접수 창구를 별도로 확인해야 합니다.')],
'시설 운영 신입직원 안내':[('직무 개요','시설 상태를 살피고 점검 결과를 기록하며, 필요한 작업에 대해 담당 부서 및 협력업체와 협의하는 업무를 소개합니다.'),('주요 업무','현장 조건을 확인하고 시설 점검 내역과 조치 현황을 정리합니다. 업무 변경 시 미완료 사항을 다음 담당자와 공유합니다.'),('전형 안내','공고 확인, 직무 검토, 서류 준비, 직무 사례 평가 및 면접의 흐름을 살펴볼 수 있습니다. 이 사이트는 실제 지원서를 접수하지 않습니다.')],
'고객서비스 체험형 인턴 안내':[('직무 개요','공항 이용자의 질문을 듣고 안내 정보를 확인해 전달하는 고객서비스 업무를 소개합니다.'),('활동 내용','이용 동선과 편의시설 정보를 익히고 상황에 맞는 안내 방법을 살펴봅니다.'),('이용 안내','게시된 일정과 인원은 직무 이해를 위한 안내입니다. 이 사이트는 실제 지원서를 접수하지 않습니다.')],
'정보지원 경력직 안내':[('직무 개요','업무에 필요한 정보와 자료를 관리하고 사용자의 요청을 지원하는 직무를 소개합니다.'),('주요 업무','자료의 정확성과 접근 권한을 확인하고 업무 변경 사항을 기록합니다. 문제 발생 시 관련 부서와 처리 내용을 공유합니다.'),('이용 안내','게시된 일정과 인원은 직무 이해를 위한 안내입니다. 이 사이트는 실제 지원서를 접수하지 않습니다.')],
'공항 환경관리 직무 안내':[('직무 개요','공용 공간과 시설 환경을 점검하고 이용자에게 쾌적한 환경을 제공하는 업무를 소개합니다.'),('주요 업무','현장 상태와 작업 일정을 확인하고 관련 부서 및 협력업체와 개선 사항을 협의합니다.'),('이용 안내','직무와 절차를 이해하기 위한 안내이며 실제 지원서 접수는 제공하지 않습니다.')],
'지역인재 채용 설명회 안내':[('설명회 내용','공항공사의 주요 업무와 직무별 역할, 전형 단계에서 확인할 사항을 소개합니다.'),('참고 사항','안내 자료를 통해 시설 운영, 고객서비스와 정보지원 분야의 업무를 살펴볼 수 있습니다.'),('이용 안내','일정은 게시물에서 확인할 수 있으며 이 사이트는 실제 참가 신청이나 지원서를 접수하지 않습니다.')],
'운영지원 직무 인터뷰 안내':[('직무 소개','운영지원 담당자의 업무 흐름을 통해 부서 간 협업과 기록 관리의 중요성을 살펴봅니다.'),('주요 질문','업무를 시작할 때 확인하는 정보, 다른 부서와 협의하는 과정, 업무를 인계할 때 남기는 내용을 중심으로 구성합니다.'),('이용 안내','안내 자료는 직무 탐색용이며 실제 채용 접수로 연결되지 않습니다.')],
'채용 전형 안내사항 안내':[('전형 흐름','공고 확인 후 직무와 자격을 검토하고 서류 준비, 직무 사례 평가, 면접 순서의 예시를 확인합니다.'),('확인 사항','게시물의 안내일과 마감일, 직무 설명 및 변경 공지를 함께 살펴봅니다.'),('접수 범위','이 사이트는 실제 지원서와 증명서류를 접수하지 않습니다.')],
'서류전형 준비 안내':[('준비 항목','지원 직무의 역할과 업무 경험을 연결해 설명할 수 있도록 주요 내용을 정리합니다.'),('작성 원칙','업무 수행 과정과 결과를 구체적으로 적고 관련 없는 민감정보는 포함하지 않습니다.'),('접수 범위','이 사이트에는 실제 지원서나 증명서류를 제출하지 않습니다.')],
'면접전형 일정 안내':[('일정 확인','게시물의 안내일과 마감일을 확인하고 단계별 변경 사항은 별도 공지에서 살펴봅니다.'),('준비 사항','직무와 관련된 경험, 협업 과정 및 문제를 해결한 방법을 정리합니다.'),('접수 범위','이 사이트는 실제 면접 예약이나 지원서 접수를 제공하지 않습니다.')],
'안전관리 직무 소개 안내':[('직무 개요','공항의 안전한 운영을 위해 현장 위험요인을 확인하고 개선 사항을 공유하는 업무를 소개합니다.'),('주요 업무','점검 결과와 조치 상황을 기록하고 관련 부서와 협의하며 후속 확인을 진행합니다.'),('이용 안내','이 자료는 직무 이해를 위한 안내이며 실제 채용 접수는 제공하지 않습니다.')],
'하반기 채용 FAQ 안내':[('직무 정보','시설 운영, 고객서비스와 정보지원 직무의 주요 역할은 각 안내 게시물에서 확인할 수 있습니다.'),('전형 흐름','공고 확인, 직무 검토, 서류 준비, 직무 사례 평가, 면접의 예시 흐름을 제공합니다.'),('지원서 접수','이 사이트에서는 실제 지원서와 개인정보를 수집하지 않습니다.')],
'신규직원 현장교육 안내':[('교육 범위','신규 담당자가 공항 현장의 시설, 안내 체계와 업무 협조 절차를 익히는 과정을 소개합니다.'),('교육 내용','현장 이동 동선과 기본 점검 항목을 확인하고 업무 기록과 인계 방법을 살펴봅니다.'),('이용 안내','교육 내용은 직무 이해를 위한 안내이며 실제 교육 신청이나 채용 접수는 제공하지 않습니다.')],
'2026년 하반기 신입직원 채용 안내':[('채용 안내','신입직원 채용 절차와 공항 운영 직무를 살펴볼 수 있도록 안내합니다.'),('전형 흐름','공고 확인, 지원 준비 및 전형 결과 확인의 순서를 검토합니다.'),('접수 범위','이 사이트에서는 실제 지원서와 개인정보를 접수하지 않습니다.')],
'시설 운영 직무 소개 및 채용 일정 안내':[('직무 범위','시설관리, 운영지원 및 안전관리 업무의 역할을 소개합니다.'),('주요 업무','시설 상태를 확인하고 조치 내용과 후속 업무를 관련 담당자와 공유합니다.'),('접수 범위','일정은 안내용이며 이 사이트는 실제 지원서 접수를 제공하지 않습니다.')],
}
posts=[p for p in json.loads((ROOT/'database/content.json').read_text())['posts'] if p['category'] in ('정보공개','채용')]
posts.extend([
 {'category':'채용','title':'2026년 하반기 신입직원 채용 안내','published_on':'2026-10-26','closes_on':'2026-11-09'},
 {'category':'채용','title':'시설 운영 직무 소개 및 채용 일정 안내','published_on':'2026-10-20','closes_on':None},
 {'category':'정보공개','title':'2026년 공항 서비스 개선 추진계획','published_on':'2026-10-22','closes_on':None},
 {'category':'정보공개','title':'공개자료 및 정보공개 절차 안내','published_on':'2026-10-19','closes_on':None},
])
assert len(posts)==28 and all(p['title'] in OUTLINES for p in posts)

def footer(canvas,doc):
 canvas.setStrokeColor(colors.HexColor('#dce2e6'));canvas.line(47,48,A4[0]-47,48)
 canvas.setFont('Haneul',8);canvas.setFillColor(colors.HexColor('#667582'));canvas.drawString(47,32,'하늘공항공사   |   '+doc.subject)
 canvas.drawRightString(A4[0]-47,32,str(doc.page))

def make_pdf(p,path):
 dept='정보공개지원실' if p['category']=='정보공개' else '인재지원실'
 doc=SimpleDocTemplate(str(path),pagesize=A4,rightMargin=50,leftMargin=50,topMargin=50,bottomMargin=65,title=p['title'],author='하늘공항공사')
 doc.subject=p['category']
 story=[Paragraph('HANEUL AIRPORT CORPORATION  /  '+escape(p['category']),small),Spacer(1,12),Paragraph(escape(p['title']),title_style)]
 meta=[['담당부서',dept],['게시일',p['published_on']]]
 if p.get('closes_on'): meta.append(['안내 마감일',p['closes_on']])
 table=Table([[Paragraph(escape(k),small),Paragraph(escape(v),body)] for k,v in meta],colWidths=[90,405],hAlign='LEFT')
 table.setStyle(TableStyle([('BACKGROUND',(0,0),(-1,-1),colors.HexColor('#f2f5f7')),('VALIGN',(0,0),(-1,-1),'MIDDLE'),('LEFTPADDING',(0,0),(-1,-1),10),('RIGHTPADDING',(0,0),(-1,-1),10),('TOPPADDING',(0,0),(-1,-1),6),('BOTTOMPADDING',(0,0),(-1,-1),3)]))
 story.extend([table,Spacer(1,14)])
 for h,b in OUTLINES[p['title']]: story.append(KeepTogether([Paragraph(escape(h),heading),Paragraph(escape(b),body)]))
 doc.build(story,onFirstPage=footer,onLaterPages=footer)

def make_docx(p,path):
 d=Document(); sec=d.sections[0];sec.top_margin=sec.bottom_margin=Cm(2.2);sec.left_margin=sec.right_margin=Cm(2.5)
 styles=d.styles
 for name in ('Normal','Title','Heading 1'):
  f=styles[name].font;f.name='Noto Sans CJK KR';f._element.rPr.rFonts.set(qn('w:eastAsia'),'Noto Sans CJK KR')
 styles['Normal'].font.size=Pt(11)
 styles['Title'].font.size=Pt(22);styles['Title'].font.color.rgb=RGBColor.from_string('142A3B')
 title_ppr=styles['Title']._element.pPr
 if title_ppr is not None:
  borders=title_ppr.find(qn('w:pBdr'))
  if borders is not None: title_ppr.remove(borders)
 d.add_paragraph(p['title'],style='Title')
 d.add_paragraph('하늘공항공사  |  '+('정보공개지원실' if p['category']=='정보공개' else '인재지원실')+'  |  '+p['published_on'])
 for h,b in OUTLINES[p['title']]:
  d.add_heading(h,level=1); d.add_paragraph(b)
 d.save(path)

manifest=[]
for i,p in enumerate(posts,1):
 slug=('disclosure' if p['category']=='정보공개' else 'careers')+'-'+p['published_on'].replace('-','')+'-'+str(i)
 pdf=OUT/(slug+'.pdf');make_pdf(p,pdf)
 files=[{'label':p['title']+'.pdf','path':'/files/post-attachments/'+pdf.name,'format':'PDF'}]
 if p['title'] in ('담당자 변경 관리절차 자료','시설 운영 신입직원 안내'):
  f=OUT/(slug+'.docx');make_docx(p,f)
  files.append({'label':p['title']+'.docx','path':'/files/post-attachments/'+f.name,'format':'DOCX'})
 manifest.append({'category':p['category'],'title':p['title'],'published_on':p['published_on'],'files':files})
# Preserve the independently authored management-disclosure seed catalog.
management=ROOT/'database/management-disclosure-2026.json'
if management.is_file():
 by_title={p['title']:p['body'] for p in json.loads((ROOT/'database/content.json').read_text())['posts'] if p['category']=='경영공시'}
 for p in json.loads(management.read_text()):
  manifest.append({'category':'경영공시','title':p['title'],'published_on':p['published_on'],
   'files':[{'label':p['title']+'.pdf','path':'/files/post-attachments/'+p['filename'],'format':'PDF'}],
   'body_sha256':hashlib.sha256(by_title[p['title']].encode()).hexdigest()})
manifest_path=ROOT/'database/post-attachments.json'
# Keep attachments maintained by other catalog generators, including management disclosures.
if manifest_path.exists():
 existing=json.loads(manifest_path.read_text())
 manifest.extend(entry for entry in existing if entry.get('category') not in ('정보공개','채용'))
manifest_path.write_text(json.dumps(manifest,ensure_ascii=False,indent=2)+'\n')
print(f'{len(posts)} PDFs, 2 DOCX')
