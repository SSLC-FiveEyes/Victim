#!/usr/bin/env python3
"""Create original ESG documents and attach them to exact seeded post versions.

The manifest entry hashes the expected post body so a locally edited post is not
silently paired with a document written for a different version of that post.
"""
import hashlib, json
from pathlib import Path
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
FONT='/System/Library/Fonts/Supplemental/AppleGothic.ttf'
OUT.mkdir(parents=True,exist_ok=True)
pdfmetrics.registerFont(TTFont('HaneulESG',FONT))
body=ParagraphStyle('body',fontName='HaneulESG',fontSize=10.3,leading=17.8,textColor=colors.HexColor('#283c48'),wordWrap='CJK',spaceAfter=7)
title=ParagraphStyle('title',parent=body,fontSize=20,leading=28,textColor=colors.HexColor('#143b38'),spaceAfter=14)
heading=ParagraphStyle('heading',parent=body,fontSize=12,leading=18,textColor=colors.HexColor('#176853'),spaceBefore=11,spaceAfter=4)
small=ParagraphStyle('small',parent=body,fontSize=8.8,leading=14,textColor=colors.HexColor('#5f736e'))

# Original text written for the subject of each existing public post.
sections={
'에너지 효율 개선 추진 자료':[
('관리 범위','여객터미널 공용구역의 조명과 냉난방 설비를 중심으로 운영 시간, 설비 상태와 사용량의 확인 절차를 정리합니다.'),
('점검 항목','안내 및 이동에 필요한 조도와 안전을 먼저 확인합니다. 사용 시간표, 불필요한 상시 가동, 설비 점검 이력을 함께 살펴 개선 대상을 정합니다.'),
('개선 순서','현장 담당자가 운영 현황을 기록하고 시설 담당자가 적용 가능성을 검토합니다. 운영 시간 조정이나 설비 정비 후에는 이용 불편 여부를 다시 확인합니다.'),
('지표 확인','사용량을 비교할 때는 대상 시설, 기간, 단위와 운영 조건을 함께 기록합니다. 공항별 합성 환경지표는 공개데이터의 ESG 활동 관리지표에서 확인합니다.'),
('기록과 공유','점검일, 대상 설비, 조치 내용과 다음 확인 시점을 기록하며, 안전에 필요한 조명 및 설비는 임의로 중단하지 않습니다.')],
'지역사회와 함께하는 환경정비 자료':[
('활동 대상','공항 인근의 공개된 보행 공간과 녹지 주변을 대상으로 지역 참여자와 환경정비 활동을 운영합니다.'),
('사전 준비','활동 구역과 집결 지점을 정하고 보행자 동선, 접근 제한 장소, 필요한 장갑과 수거 도구를 확인합니다. 보호구와 안전수칙은 활동 전에 안내합니다.'),
('활동 진행','참여자는 정해진 구역에서 쓰레기를 수거하고 재활용 가능 물품과 일반 폐기물을 분리합니다. 위험하거나 처리 방법이 불분명한 물품은 직접 다루지 않고 담당자에게 알립니다.'),
('마무리 확인','수거 위치와 처리 담당을 확인하고 잔여 물품이 없는지 살펴봅니다. 현장에서 나온 불편사항과 보완 의견을 기록합니다.'),
('공개 범위','활동 소개에는 장소의 범위와 운영 내용을 요약하며, 개인 연락처나 참여자의 식별 정보는 게시하지 않습니다.')],
'협력업체 안전 소통회의 자료':[
('회의 목적','공사와 협력업체가 공용구역 작업의 위험요인을 함께 살펴보고 일정과 연락 경로를 확인합니다.'),
('회의 전 준비','작업 예정 위치, 이용자 이동 동선, 작업 시간과 다른 작업과의 겹침 여부를 확인합니다. 변경된 현장 조건은 회의 자료에 반영합니다.'),
('주요 논의','출입 통제와 보행자 안내, 작업 중 발생한 이상 상황 전달, 작업 종료 후 주변 정리를 논의합니다. 각 업체의 비공개 세부 보고서는 공개 요약에 포함하지 않습니다.'),
('조치 관리','논의된 항목마다 담당 부서, 조치 내용과 확인 시점을 정합니다. 미해결 항목은 후속 회의에서 처리 상태를 다시 확인합니다.'),
('공유 방법','참여 부서가 공통으로 확인할 운영 사항을 요약하고, 담당자 변경 시 진행 중인 조치가 빠지지 않도록 인계합니다.')],
'인권 존중 실천주간 자료':[
('실천 방향','직원과 협력업체 종사자가 서로를 존중하며 일할 수 있도록 차별과 괴롭힘 예방 원칙을 공유합니다.'),
('현장에서의 실천','업무 지시의 목적과 기준을 명확히 전달하고, 의견을 제시한 사람에게 불이익이 발생하지 않도록 주의합니다. 장애, 연령, 성별 등 개인의 특성을 이유로 배제하지 않습니다.'),
('사례 토의','상황과 대응을 중심으로 논의하고 이름, 연락처, 구체적 소속 등 개인을 식별할 수 있는 정보는 사례에서 제외합니다.'),
('의견 전달','조직 내 안내된 담당자에게 사실관계와 필요한 지원을 전달합니다. 이 게시물은 실제 신고 접수나 구제 절차를 제공하지 않습니다.'),
('후속 점검','안내 내용을 이해하기 어려운 부분과 현장의 의견을 정리해 다음 교육이나 안내 자료의 보완에 활용합니다.')],
'공정거래 교육 결과 자료':[
('교육 주제','협력업무에서 안내 기준을 일관되게 적용하고 협의 과정과 결정 근거를 기록하는 방법을 다룹니다.'),
('사전 확인','업무 목적과 범위, 참여 대상에 제공할 안내사항, 담당자와 의사결정 절차를 사전에 정리합니다. 개인의 이해관계가 업무 판단에 영향을 주지 않도록 확인합니다.'),
('협의 과정','요청사항과 변경사항을 관련자에게 같은 기준으로 전달하고, 협의 일시와 처리 결과를 남깁니다. 불명확한 사항은 임의로 결정하지 않고 담당 부서에 확인합니다.'),
('사례 검토','업체별 비공개 계약 정보나 개인 정보를 제외한 사례로 설명하며, 의사소통 누락과 기록 누락이 생기는 지점을 함께 살펴봅니다.'),
('적용과 확인','교육에서 확인한 개선 항목을 현장 안내와 점검표에 반영합니다. 개별 계약의 해석이나 법률 판단은 해당 담당 절차를 따릅니다.')],
'공항 자원순환 캠페인 자료':[
('캠페인 범위','공용공간에서 발생하는 안내물과 포장재 가운데 분리 배출하거나 재사용할 수 있는 물품을 살펴봅니다.'),
('수거 안내','이용자가 배출 위치를 쉽게 찾을 수 있도록 분리배출 표지를 확인하고 수거함이 보행 동선을 막지 않도록 배치합니다.'),
('분류와 확인','담당자는 수거물의 상태와 오염 여부를 확인하고, 재사용 가능한 물품과 처리해야 할 물품을 구분합니다. 분류가 어려우면 현장 담당자에게 문의합니다.'),
('기록 기준','활동 구역, 기간, 수거 종류와 처리 방법을 함께 기록합니다. 기간이나 범위가 다른 활동을 비교할 때는 차이를 먼저 확인합니다.'),
('개선 활동','수거 위치와 안내문에서 생긴 혼선을 정리해 다음 운영에 반영하고 시설 이용자의 통행에 불편이 없는지 점검합니다.')],
'가족 친화 편의시설 점검 자료':[
('점검 대상','가족휴게실과 주변 공용 통로의 위치 안내, 유모차 이동 공간, 기저귀 교환대 주변 환경을 확인합니다.'),
('안내 확인','여객터미널 안내표지에서 시설의 위치와 이동 방향을 찾을 수 있는지 살펴봅니다. 시설 안내에 기재된 위치와 현장 표지가 같은지도 확인합니다.'),
('공간 점검','출입구와 공용 통로가 혼잡하지 않은지, 유모차와 휠체어가 접근할 수 있는지 확인합니다. 시설의 청결과 기본 비품 상태를 점검합니다.'),
('불편사항 처리','이용에 영향을 주는 사항은 담당 부서에 전달하고 조치 내용과 후속 확인 시점을 기록합니다. 현장 운영 상태는 상황에 따라 달라질 수 있습니다.'),
('이용자 안내','시설별 위치와 이용 정보는 공항 편의시설 안내에서 확인하고, 이용 중 불편사항은 현장 안내 직원이나 고객 문의로 전달할 수 있습니다.')],
'중소기업 동반성장 간담회 자료':[
('간담회 목적','중소 협력업체가 공사와 업무를 진행하며 겪는 안내·소통의 어려움을 듣고 개선 방향을 함께 살펴봅니다.'),
('논의 주제','공개 안내자료 접근, 작업 일정 공유, 업무 담당자 변경 시 전달 사항과 문의 경로의 이해도를 중심으로 의견을 나눕니다.'),
('의견 정리','참여자가 제안한 내용을 공통 절차, 안내 표현, 현장 협의로 분류합니다. 특정 업체의 계약 조건과 비공개 자료는 공개 요약에서 제외합니다.'),
('검토와 공유','담당 부서가 실현 가능성과 관련 절차를 검토한 뒤 검토 결과와 추가 확인이 필요한 사항을 정리합니다. 즉시 해결이 어려운 과제도 이유와 후속 확인 시점을 기록합니다.'),
('지속 점검','이전 간담회에서 정리한 개선 항목의 진행 상태를 다음 회의에서 확인하고, 미완료 항목은 담당자를 명확히 하여 인계합니다.')],
'고객 접근성 의견수렴 자료':[
('수렴 범위','이용자가 안내문을 확인하고 공항 내 목적지에 도착하기까지 겪는 불편을 살펴봅니다. 온라인 안내와 현장 동선을 함께 검토합니다.'),
('확인 항목','글자 크기와 색 대비, 쉬운 표현, 안내표지의 위치, 엘리베이터와 편의시설을 잇는 이동 동선을 확인합니다.'),
('의견 분류','접수 의견을 안내 문구, 시각 정보, 이동 동선, 시설 이용 등으로 나누고 발생 위치와 개선이 필요한 상황을 정리합니다.'),
('검토와 조치','담당 부서는 개선 가능성과 현장 조건을 확인하고 우선 확인할 항목과 후속 점검 방법을 정합니다. 처리 결과는 이해하기 쉬운 표현으로 안내합니다.'),
('개인정보 보호','공개 요약에는 문의자 이름, 연락처와 개인을 식별할 수 있는 내용을 포함하지 않습니다.')],
'환경지표 관리체계 안내 자료':[
('관리 원칙','지표는 대상 시설, 측정 기간, 단위와 산정 기준을 함께 기록해 숫자의 의미를 확인할 수 있도록 관리합니다.'),
('기본 항목','전력 사용량, 폐기물 발생량 등 환경 관련 항목을 다룰 때는 자료의 출처와 수집 주기, 담당 부서를 함께 정리합니다.'),
('자료 검토','값을 비교하기 전에 시설 범위와 운영 기간이 같은지, 단위나 산정 방식이 바뀌지 않았는지 확인합니다. 값이 비어 있거나 정정된 경우에는 그 이유를 기록합니다.'),
('공개데이터 이용','ESG 활동 관리지표의 CSV와 JSON은 항목과 단위를 확인할 수 있도록 제공됩니다. 제공 수치는 합성 자료이며 실제 공항 환경 실적이 아닙니다.'),
('갱신 관리','자료 기준일과 공개일을 구분하고 오류가 발견되면 변경 전후 내용과 정정 사유를 기록합니다.')],
'지속가능경영 활동요약 자료':[
('활동 구성','환경, 사회, 책임경영을 함께 살펴보며 에너지 관리, 이용자 접근성, 협력업체와의 소통을 주요 주제로 정리합니다.'),
('환경 분야','공용구역의 조명과 설비 사용을 살펴보고 자원순환 안내와 현장 정비 활동의 관리 항목을 확인합니다.'),
('사회 분야','가족 친화 편의시설, 이동 접근성과 고객 의견수렴 내용을 살펴봅니다. 협력업체와의 안전 소통과 상호 존중도 함께 다룹니다.'),
('책임경영 분야','업무 안내의 일관성, 이해관계 확인, 협의 기록과 후속 조치의 추적을 중심으로 공개 정보를 정리합니다.'),
('자료 읽는 방법','활동의 대상과 기간, 확인해야 할 후속 사항을 구분합니다. 기간과 범위가 다른 활동은 하나의 실적 수치로 합산하지 않습니다.')],
'윤리경영 실천 안내 자료':[
('기본 원칙','업무를 공정하고 투명하게 처리하고 관계자를 존중하며 확인 가능한 기록을 남깁니다.'),
('이해관계 확인','업무를 시작할 때 개인 또는 관련 조직의 이해관계가 의사결정에 영향을 줄 가능성을 살펴보고 필요한 경우 담당 부서에 확인합니다.'),
('업무 기록','협력업무의 지시와 변경 내용, 검토 결과와 후속 조치를 관련 절차에 맞춰 기록합니다. 담당자가 바뀌더라도 업무 상태와 자료 위치를 확인할 수 있도록 정리합니다.'),
('의견 전달','문제가 발견되면 사실관계를 구분해 담당 부서에 전달합니다. 공개 게시물에 개인 정보나 민감한 업무 자료를 작성하지 않습니다.'),
('지속 점검','안내 기준과 실제 업무 흐름이 일치하는지 살펴보고 모호한 절차가 있으면 관련 부서와 보완 방향을 협의합니다.')],
}

posts=[p for p in json.loads((ROOT/'database/public-post-specific-copy-2026-10-29.json').read_text()) if p['category']=='ESG']
assert len(posts)==12 and {p['title'] for p in posts}==set(sections)

def footer(canvas,doc):
 canvas.setStrokeColor(colors.HexColor('#d7e4de')); canvas.line(48,48,A4[0]-48,48)
 canvas.setFillColor(colors.HexColor('#678078')); canvas.setFont('HaneulESG',8)
 canvas.drawString(48,32,'하늘공항공사  |  ESG 경영'); canvas.drawRightString(A4[0]-48,32,str(doc.page))

def document(post,path):
 doc=SimpleDocTemplate(str(path),pagesize=A4,leftMargin=50,rightMargin=50,topMargin=48,bottomMargin=62,title=post['title'],author='하늘공항공사')
 story=[Paragraph('HANEUL AIRPORT CORPORATION  /  ESG',small),Spacer(1,10),Paragraph(escape(post['title']),title)]
 meta=Table([[Paragraph('담당부서',small),Paragraph('ESG협력실',body),Paragraph('게시일',small),Paragraph(post['published_on'],body)]],colWidths=[65,173,65,173])
 meta.setStyle(TableStyle([('BACKGROUND',(0,0),(-1,-1),colors.HexColor('#edf5f1')),('VALIGN',(0,0),(-1,-1),'MIDDLE'),('LEFTPADDING',(0,0),(-1,-1),9),('TOPPADDING',(0,0),(-1,-1),7),('BOTTOMPADDING',(0,0),(-1,-1),4)]))
 story.extend([meta,Spacer(1,11)])
 for h,b in sections[post['title']]: story.append(KeepTogether([Paragraph(escape(h),heading),Paragraph(escape(b),body)]))
 doc.build(story,onFirstPage=footer,onLaterPages=footer)

manifest=json.loads(MANIFEST.read_text())
assert not any(p.get('category')=='ESG' for p in manifest), 'Refusing to replace existing ESG attachments'
for idx,p in enumerate(posts,1):
 filename='esg-'+p['published_on'].replace('-','')+'-'+str(idx)+'.pdf'
 document(p,OUT/filename)
 manifest.append({'category':'ESG','title':p['title'],'published_on':p['published_on'],
  'files':[{'label':p['title']+'.pdf','path':'/files/post-attachments/'+filename,'format':'PDF'}],
  'body_sha256':hashlib.sha256(p['new'].encode()).hexdigest()})
MANIFEST.write_text(json.dumps(manifest,ensure_ascii=False,indent=2)+'\n')
print(f'Created {len(posts)} subject-specific ESG PDFs and safe post mappings')
