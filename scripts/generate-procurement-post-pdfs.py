#!/usr/bin/env python3
"""Prepare original public procurement documents for unchanged seeded posts.

The manifest binds each file to the precise source post body; changed or
ambiguous posts are left untouched by the database import.
"""
from pathlib import Path
import hashlib, json
from xml.sax.saxutils import escape
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle, KeepTogether
from reportlab.lib import colors
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont

ROOT=Path(__file__).resolve().parent.parent
OUT=ROOT/'database/seed-assets/post-attachments'
MANIFEST=ROOT/'database/post-attachments.json'
pdfmetrics.registerFont(TTFont('HaneulTender','/System/Library/Fonts/Supplemental/AppleGothic.ttf'))
body=ParagraphStyle('body',fontName='HaneulTender',fontSize=10.4,leading=17.5,textColor=colors.HexColor('#263747'),wordWrap='CJK',spaceAfter=7)
title=ParagraphStyle('title',parent=body,fontSize=19,leading=28,textColor=colors.HexColor('#142a3b'),spaceAfter=14)
small=ParagraphStyle('small',parent=body,fontSize=8.6,leading=14,textColor=colors.HexColor('#667582'))
heading=ParagraphStyle('heading',parent=body,fontSize=11.8,leading=17,textColor=colors.HexColor('#9c173e'),spaceBefore=10,spaceAfter=4)

# Each document describes this post's own work and review points.
sections={
'여객 안내표지 정비 용역 공고':[
('과업 범위','여객이 공용구역에서 목적지를 찾을 수 있도록 안내표지의 위치와 표현을 조사하고 정비 대상과 방법을 정리합니다.'),
('현황 조사','출입구, 공용 통로와 주요 편의시설에서 표지를 확인합니다. 훼손, 가림, 방향 불일치와 정보 변경 여부를 구분해 기록합니다.'),
('작업 및 확인','안내 문구와 방향, 설치 위치를 담당 부서와 검토합니다. 작업 구역의 보행 동선을 확보하고 정비 전후 상태를 기록해 확인합니다.'),
('제공 자료','대상 목록, 위치별 사진, 조치 내용과 추가 확인이 필요한 항목을 정리합니다. 공고의 본문과 수정사항을 함께 확인해 주세요.')],
'공용 라운지 조명 개선 공사 공고':[
('사업 범위','공용 라운지의 조명 상태를 점검하고 이용자의 이동과 휴식을 고려한 개선 범위를 정리합니다.'),
('사전 확인','기존 조명의 위치와 작동 상태, 작업 가능 시간과 인접 이용 공간을 확인합니다. 시설별 운영 조건은 현장 담당자와 협의합니다.'),
('공사 관리','전기 작업 전 안전 조치를 점검하고 작업 구역을 구분합니다. 통행 제한이 필요한 경우 현장 안내와 대체 동선을 준비합니다.'),
('완료 확인','점등 상태와 설치 상태를 확인하고 정비 내역, 확인 결과와 후속 조치가 필요한 사항을 기록합니다.')],
'교통광장 안내 키오스크 구매 공고':[
('구매 목적','공항 교통광장에서 이용자가 교통편과 이동 안내를 쉽게 확인할 수 있도록 안내 장비의 공급 범위를 정리합니다.'),
('규격 검토','화면의 가독성, 위치 안내, 접근 높이와 이용 동선을 살펴봅니다. 장비의 설치 환경과 전원·통신 조건은 담당 부서와 확인합니다.'),
('납품과 설치','설치 위치 및 작업 일정, 장비 구성과 사용 안내를 확인합니다. 현장 작업 중 보행 통로를 유지하고 안전 표지를 배치합니다.'),
('검수 항목','화면 표시, 기본 기능, 설치 상태 및 제공 자료를 점검합니다. 운영 중 수정이 필요한 안내 내용은 담당 부서에 전달합니다.')],
'지역공항 편의시설 점검 용역 공고':[
('점검 목적','이용객이 사용하는 편의시설의 위치와 상태를 확인하고 운영 부서가 조치할 사항을 정리합니다.'),
('대상 확인','휴게공간, 공용 안내와 이동 동선 등 점검 대상을 시설별로 구분합니다. 시설 운영시간과 현장 접근 조건을 먼저 확인합니다.'),
('점검 방법','현장 상태와 안내 내용, 안전상 확인이 필요한 사항을 살펴보고 확인일과 위치를 기록합니다. 불편이 발견되면 즉시 담당 부서와 협의합니다.'),
('결과 정리','시설별 확인 결과, 보완 필요 사항, 담당 부서와 후속 점검 시점을 구분해 정리합니다.')],
'청사 공용회의실 환경개선 공고':[
('개선 범위','회의실의 안내, 좌석 배치와 공용 설비 이용 환경을 살펴 필요한 개선 항목을 정리합니다.'),
('현장 확인','출입 동선과 공간 사용 일정을 확인하고 기존 가구·설비 상태를 기록합니다. 사용자 안전과 이용 접근성을 함께 검토합니다.'),
('작업 협의','작업 순서와 일정, 주변 공간의 이용 영향을 담당 부서와 협의합니다. 이용 제한이 필요한 경우 사전에 안내합니다.'),
('완료 점검','작업 결과와 주변 정리 상태를 확인하고 개선 항목별 확인 결과와 미완료 사항을 남깁니다.')],
'주차장 보행안내 표지 제작 공고':[
('제작 목적','주차구역에서 터미널까지 보행자가 이동 경로를 이해할 수 있도록 안내표지의 제작과 설치 내용을 정리합니다.'),
('표지 내용','구역명과 이동 방향, 터미널 연결 통로 등 필요한 정보를 확인합니다. 현장 표기와 온라인 안내의 용어가 일치하는지 검토합니다.'),
('설치 위치','차량 이동 구간과 보행 통로가 만나는 지점을 살피고 표지가 시야를 가리거나 통행을 방해하지 않도록 위치를 협의합니다.'),
('검수 항목','문구, 방향, 표면 상태와 고정 상태를 확인하고 위치별 설치 결과를 기록합니다.')],
'터미널 휴게의자 교체 구매 공고':[
('구매 범위','터미널 공용 대기공간의 휴게의자 교체 대상과 납품·설치 시 확인할 항목을 정리합니다.'),
('구성 검토','설치 위치, 보행 여유 공간, 이용자의 이동 편의와 기존 시설의 배치 관계를 검토합니다. 세부 규격은 공고 자료와 담당 부서의 확인을 따릅니다.'),
('납품 및 교체','기존 의자 철거와 신규 의자 설치 일정을 현장 이용 상황에 맞춰 협의합니다. 통로를 막지 않도록 작업 구역과 운반 동선을 구분합니다.'),
('검수 항목','수량, 외관, 설치 상태와 안전상 확인이 필요한 사항을 살펴보고 확인 결과를 기록합니다.')],
'공개 안내서 인쇄·배포 용역 공고':[
('과업 범위','공항 이용정보를 담은 공개 안내서의 제작 파일 확인, 인쇄와 배포 준비에 필요한 업무를 안내합니다.'),
('인쇄 전 확인','시설명과 운영 안내의 최신 여부, 문구와 연락 경로, 이미지 사용 범위를 담당 부서와 확인합니다. 인쇄 전 교정본으로 오탈자를 점검합니다.'),
('인쇄 및 배포','확정된 원고와 규격을 기준으로 제작하고 납품 장소 및 배포 방법을 협의합니다. 인쇄 일정은 이용 안내 갱신 일정과 함께 확인합니다.'),
('완료 자료','제작 수량과 납품 내역, 확인된 수정 사항 및 남은 배포 물량을 정리합니다.')],
'점검자료 전산 이력 정비 공고':[
('정비 목적','시설 점검자료의 제목, 기준일과 확인 상태를 일관된 형식으로 정리해 담당자가 이력을 쉽게 찾도록 지원합니다.'),
('대상 확인','자료의 출처와 보관 위치, 작성일, 대상 시설 및 담당 부서를 확인합니다. 중복 자료와 확인이 필요한 항목은 분리합니다.'),
('자료 정리','변경 전후의 기록을 보존하며 파일명과 분류 기준을 정리합니다. 기존 자료를 임의로 삭제하거나 개인 계정 정보를 기록하지 않습니다.'),
('완료 확인','누락·중복·형식 오류를 점검하고 정리 결과와 후속 보완 목록을 담당 부서에 전달합니다.')],
'현장 안전교육 콘텐츠 제작 공고':[
('제작 범위','공용구역의 현장 작업 전 확인사항과 안전한 업무 협의 방법을 설명하는 교육 자료를 제작합니다.'),
('내용 구성','작업 전 현장 확인, 보행자 동선 확보, 담당자 간 소통과 종료 후 정리 순서로 안내합니다. 실제 현장 규정과 상충하지 않도록 담당 부서가 검토합니다.'),
('형식과 검토','이해하기 쉬운 문장과 이미지 설명을 사용하고, 시청 환경과 접근성을 고려합니다. 개인정보와 비공개 시설 정보는 포함하지 않습니다.'),
('납품 및 점검','최종 원고와 자료 형식, 재생 또는 열람 상태를 확인하고 수정이 필요한 부분을 정리합니다.')],
'상업공간 안내대 임대 공고':[
('대상 안내','공항 내 상업공간 안내대의 위치와 이용 가능 범위를 확인할 수 있도록 임대 관련 자료를 정리합니다.'),
('확인 사항','안내대가 위치한 공용공간의 보행 동선, 시설 이용 시간과 관리 주체를 확인합니다. 공간별 세부 조건은 게시된 관련 안내를 기준으로 검토합니다.'),
('이용 관리','이용 공간과 주변 통로를 구분하고 시설 사용과 안내물 설치에 필요한 협의 사항을 확인합니다. 고객 이동에 불편이 없도록 현장 조건을 살펴봅니다.'),
('접수 범위','이 누리집은 실제 입찰 참가나 임대 계약을 접수하지 않습니다. 문의 또는 계약 업무는 해당 담당 절차를 확인해 주세요.')],
'대합실 녹지공간 유지관리 공고':[
('관리 범위','대합실 녹지공간의 상태를 정기적으로 확인하고 청결과 이용자의 안전을 고려한 유지관리 항목을 정리합니다.'),
('현장 점검','식재 상태, 주변 바닥과 안내 표시를 살펴봅니다. 물 주기나 관리 작업이 보행 동선과 인접 시설 이용에 영향을 주는지 확인합니다.'),
('작업 계획','점검 결과에 따라 관리 순서와 작업 시점을 담당 부서와 협의합니다. 작업 중 필요한 안전 안내를 제공하고 공용 통로를 유지합니다.'),
('기록 및 후속 조치','점검일, 관리 내용, 이상 상태와 보완이 필요한 항목을 기록하고 다음 확인 시점을 정리합니다.')],
'하늘공항 가족휴게공간 정비 및 안내표지 개선 용역 공고':[
('사업 안내','하늘공항 여객터미널 2층 가족휴게실 F102의 휴게공간과 연결 안내를 정비하는 사업의 주요 내용을 요약합니다.'),
('주요 과업','안내표지, 휴게좌석과 연결 동선 표시를 대상으로 위치와 상태를 확인하고 정비 계획을 세웁니다. 세부 범위는 별도 공개 과업서를 함께 확인합니다.'),
('현장 확인','엘리베이터와 가족휴게실·수유실을 연결하는 동선 및 이용자 안내를 살펴보고 작업 중 통행에 불편이 없도록 담당 부서와 협의합니다.'),
('결과 확인','정비 후 표지 내용, 좌석 설치 상태와 이동 안내를 점검합니다. 구체적인 확인 항목은 별도 공개 검수표를 이용할 수 있습니다.')],
'여객터미널 안내시설 유지보수 용역 공고':[
('대상 시설','여객터미널의 공용 안내시설을 살펴보고 유지보수가 필요한 항목과 확인 순서를 정리합니다.'),
('과업 내용','안내시설의 위치, 표기와 설치 상태를 점검하고 필요한 조치 범위 및 작업 순서를 담당 부서와 협의합니다.'),
('작업 관리','작업 중 이용자 이동을 방해하지 않도록 구역을 나누고, 현장 위험요인과 안내사항을 먼저 확인합니다.'),
('결과 정리','시설별 작업 내용, 확인 결과와 후속 조치가 필요한 항목을 기록합니다. 공고 본문의 일정과 조건을 함께 확인해 주세요.')],
'공용 휴게공간 환경개선 물품 구매 안내':[
('구매 목적','공용 휴게공간의 이용 편의를 높이기 위해 필요한 물품과 현장 적용 범위를 검토합니다.'),
('사전 확인','설치 공간과 주변 통로, 기존 시설과의 관계를 확인하고 이용자의 이동 편의를 고려합니다. 물품의 세부 규격과 납품 조건은 관련 안내를 확인합니다.'),
('납품 및 설치','담당 부서와 납품 일정, 설치 위치 및 현장 작업 구역을 협의합니다. 운반과 설치 과정에서 보행 동선을 유지합니다.'),
('검수 기준','납품된 물품의 수량과 외관, 설치 상태와 이용 안전을 확인하고 확인 결과를 기록합니다.')],
}

source=json.loads((ROOT/'database/content.json').read_text())
posts=[p for p in source['posts'] if p['category']=='입찰']
posts.extend([
 {'category':'입찰','title':'여객터미널 안내시설 유지보수 용역 공고','body':'가상 사업의 과업 범위와 계약 일정을 안내합니다. 제안요청 자료 확인 후 업체 내부 검토를 진행해 주세요. 이 사이트에서는 실제 입찰·계약 접수를 받지 않습니다.','published_on':'2026-10-27','closes_on':'2026-11-06'},
 {'category':'입찰','title':'공용 휴게공간 환경개선 물품 구매 안내','body':'교육용 물품 구매 계획입니다. 업체는 공고와 공개 서식을 열람할 수 있습니다. 실제 조달 시스템과 연결되지 않습니다.','published_on':'2026-10-23','closes_on':'2026-11-03'},
])
assert len(posts)==15 and {p['title'] for p in posts}==set(sections)
manifest=json.loads(MANIFEST.read_text())
assert not any(p.get('category')=='입찰' for p in manifest),'Existing procurement mappings must not be replaced'
OUT.mkdir(parents=True,exist_ok=True)

def footer(canvas,doc):
 canvas.setStrokeColor(colors.HexColor('#dce2e6'));canvas.line(48,48,A4[0]-48,48)
 canvas.setFont('HaneulTender',8);canvas.setFillColor(colors.HexColor('#657484'))
 canvas.drawString(48,32,'하늘공항공사  |  입찰정보');canvas.drawRightString(A4[0]-48,32,str(doc.page))

def document(p,path):
 doc=SimpleDocTemplate(str(path),pagesize=A4,leftMargin=50,rightMargin=50,topMargin=48,bottomMargin=65,title=p['title'],author='하늘공항공사')
 story=[Paragraph('HANEUL AIRPORT CORPORATION  /  입찰정보',small),Spacer(1,10),Paragraph(escape(p['title']),title)]
 meta=[['담당부서','계약관리실'],['게시일',p['published_on']]]
 if p.get('closes_on'):meta.append(['안내 종료일',p['closes_on']])
 table=Table([[Paragraph(escape(k),small),Paragraph(escape(v),body)] for k,v in meta],colWidths=[92,404],hAlign='LEFT')
 table.setStyle(TableStyle([('BACKGROUND',(0,0),(-1,-1),colors.HexColor('#f2f5f7')),('VALIGN',(0,0),(-1,-1),'MIDDLE'),('LEFTPADDING',(0,0),(-1,-1),10),('RIGHTPADDING',(0,0),(-1,-1),10),('TOPPADDING',(0,0),(-1,-1),6),('BOTTOMPADDING',(0,0),(-1,-1),3)]))
 story += [table,Spacer(1,12)]
 for label,text in sections[p['title']]:story.append(KeepTogether([Paragraph(escape(label),heading),Paragraph(escape(text),body)]))
 if p['title']!='상업공간 안내대 임대 공고':
  story.append(KeepTogether([Paragraph('이용 안내',heading),Paragraph('이 누리집에서는 실제 입찰서 제출이나 계약 체결을 제공하지 않습니다. 자세한 범위와 일정은 해당 공고를 확인해 주세요.',body)]))
 doc.build(story,onFirstPage=footer,onLaterPages=footer)

for idx,p in enumerate(posts,1):
 filename='procurement-'+p['published_on'].replace('-','')+'-'+str(idx)+'.pdf'
 document(p,OUT/filename)
 label=('가족휴게공간 공고 주요사항.pdf' if p['title']=='하늘공항 가족휴게공간 정비 및 안내표지 개선 용역 공고' else p['title']+' 자료.pdf')
 manifest.append({'category':'입찰','title':p['title'],'published_on':p['published_on'],
                  'files':[{'label':label,'path':'/files/post-attachments/'+filename,'format':'PDF'}],
                  'body_sha256':hashlib.sha256(p['body'].encode()).hexdigest()})
MANIFEST.write_text(json.dumps(manifest,ensure_ascii=False,indent=2)+'\n')
print(f'Created {len(posts)} subject-specific procurement PDFs and safe post mappings')
