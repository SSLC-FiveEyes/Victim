#!/usr/bin/env python3
"""Generate independently authored guides to disclosure fields and workflows."""
from pathlib import Path
from xml.sax.saxutils import escape
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle, KeepTogether
from reportlab.lib import colors
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont

ROOT=Path(__file__).resolve().parent.parent
OUT=ROOT/'database/seed-assets/management-guides'
OUT.mkdir(parents=True,exist_ok=True)
pdfmetrics.registerFont(TTFont('ManagementGuide','/System/Library/Fonts/Supplemental/AppleGothic.ttf'))
body=ParagraphStyle('body',fontName='ManagementGuide',fontSize=10.6,leading=18,textColor=colors.HexColor('#283745'),wordWrap='CJK',spaceAfter=7)
title=ParagraphStyle('title',parent=body,fontSize=20,leading=29,textColor=colors.HexColor('#142d40'),spaceAfter=14)
heading=ParagraphStyle('heading',parent=body,fontSize=12,leading=18,textColor=colors.HexColor('#95193d'),spaceBefore=11,spaceAfter=4)
small=ParagraphStyle('small',parent=body,fontSize=9,leading=14,textColor=colors.HexColor('#647988'))

guides=[
 ('management-direct-contract-guide.pdf','수의계약 공개항목 안내서',[
 ('자료를 살펴보기 전에','수의계약 정보는 계약의 개요, 상대방, 계약금액, 체결일과 기간 등 공개가 가능한 항목을 기준으로 확인합니다. 자료가 없는 경우 이를 계약 실적이 없다는 뜻으로 해석하지 않습니다.'),
 ('공개 항목','사업명과 계약 구분, 계약 체결일, 계약 기간, 계약금액, 계약 상대방의 공개 범위를 함께 확인합니다. 항목별 공개 기준과 자료 시점이 다른 경우 주석을 함께 살펴봅니다.'),
 ('검토 순서','자료명과 기준일을 확인한 후 계약의 대상 및 기간을 비교합니다. 금액과 계약 변경 내역이 있다면 같은 사업과 같은 기준의 자료인지 확인합니다.'),
 ('개인정보와 비공개 정보','공개 목록에는 개인의 연락처, 계좌 정보와 비공개 계약 조건을 포함하지 않습니다. 세부 자료가 필요한 경우 공개자료 문의를 통해 이용 방법을 확인할 수 있습니다.'),
 ('자료 안내','이 문서는 공개 항목을 설명하는 안내서이며 특정 계약의 체결 결과를 나타내지 않습니다.')]),
 ('management-airport-leases-guide.pdf','공항별 임대현황 확인 안내서',[
 ('확인 범위','공항의 공용·상업 공간에 대한 공개 안내를 살펴볼 때 공간의 위치와 용도, 공개 기준일을 함께 확인합니다.'),
 ('기본 항목','공항명, 공간명, 용도, 운영 상태와 게시일을 구분합니다. 공개된 자료에 면적이나 기간이 포함되어 있다면 단위와 기준 시점을 확인합니다.'),
 ('자료 비교','서로 다른 공항이나 시점의 자료를 비교할 때는 이용 목적과 공개 범위가 같은지 살펴봅니다. 신규 또는 변경된 안내가 있는지도 확인합니다.'),
 ('이용 문의','개별 업체의 비공개 조건이나 개인정보를 공개 자료에서 요구하지 않습니다. 공간의 이용 가능 여부와 절차는 관련 안내 또는 담당 부서를 통해 확인합니다.'),
 ('자료 안내','이 안내서는 공개자료를 읽는 방법을 설명하며 특정 공간의 계약·공실 상태를 의미하지 않습니다.')]),
 ('management-subcontract-guide.pdf','하도급계약 자료 확인 안내서',[
 ('자료 범위','공개 가능한 하도급 관련 자료에서 원도급 사업의 개요와 계약 단계, 자료 기준일을 확인하는 방법을 안내합니다.'),
 ('확인 항목','관련 사업명, 수행 범위, 계약 단계, 공개 담당 부서와 자료 작성 시점을 구분합니다. 세부 조건이 공개된 경우 해당 문서의 대상과 적용 기간을 함께 살펴봅니다.'),
 ('업무 협의','원도급 업무와 하도급 업무의 범위를 혼동하지 않도록 관련 자료와 변경 이력을 확인합니다. 작업과 검토 일정은 해당 계약의 담당 부서와 협의합니다.'),
 ('자료 보호','개별 업체의 비공개 보고서, 개인 연락처, 계정 정보와 상세 계약 조건은 공개 목록에 포함하지 않습니다.'),
 ('자료 안내','이 문서는 공개 항목과 확인 방법을 설명하며 특정 하도급의 계약 체결 사실이나 이행 결과를 뜻하지 않습니다.')]),
 ('management-travel-guide.pdf','국외출장 공개자료 확인 안내서',[
 ('확인 범위','출장의 목적과 일정, 방문지, 수행 내용과 결과 보고 등 공개 가능한 정보를 확인할 때의 기준을 안내합니다.'),
 ('기본 항목','출장 목적, 방문 국가 또는 지역, 기간과 수행 부서를 살펴보고 자료의 작성일과 공개일을 구분합니다. 비용이 공개된 경우 단위와 포함 범위를 확인합니다.'),
 ('결과 보고','출장 전 계획과 출장 후 보고를 혼동하지 않도록 문서의 제목과 상태를 확인합니다. 회의·방문 결과의 공개 범위는 해당 문서를 기준으로 판단합니다.'),
 ('개인정보 보호','개인 여권 정보, 연락처, 이동 예약 세부정보와 공개할 수 없는 업무 내용은 안내 자료에 포함하지 않습니다.'),
 ('자료 안내','이 문서는 공개자료의 확인 방법을 설명하며 실제 출장이나 비용 지출 결과를 나타내지 않습니다.')]),
]

def footer(canvas,doc):
 canvas.setStrokeColor(colors.HexColor('#dce2e6'));canvas.line(48,48,A4[0]-48,48)
 canvas.setFont('ManagementGuide',8);canvas.setFillColor(colors.HexColor('#657484'))
 canvas.drawString(48,32,'하늘공항공사  |  열린경영');canvas.drawRightString(A4[0]-48,32,str(doc.page))

for filename,label,sections in guides:
 doc=SimpleDocTemplate(str(OUT/filename),pagesize=A4,leftMargin=50,rightMargin=50,topMargin=48,bottomMargin=65,title=label,author='하늘공항공사')
 story=[Paragraph('HANEUL AIRPORT CORPORATION  /  열린경영',small),Spacer(1,10),Paragraph(escape(label),title)]
 meta=Table([[Paragraph('자료 구분',small),Paragraph('공개자료 이용 안내',body),Paragraph('작성일',small),Paragraph('2026-10-29',body)]],colWidths=[78,160,65,173])
 meta.setStyle(TableStyle([('BACKGROUND',(0,0),(-1,-1),colors.HexColor('#f2f5f7')),('VALIGN',(0,0),(-1,-1),'MIDDLE'),('LEFTPADDING',(0,0),(-1,-1),9),('TOPPADDING',(0,0),(-1,-1),7),('BOTTOMPADDING',(0,0),(-1,-1),4)]))
 story.extend([meta,Spacer(1,11)])
 for sub,text in sections:story.append(KeepTogether([Paragraph(escape(sub),heading),Paragraph(escape(text),body)]))
 doc.build(story,onFirstPage=footer,onLaterPages=footer)
print(f'Created {len(guides)} public management guides')
