#!/usr/bin/env python3
"""Create subject-specific support PDFs; bind them to exact unchanged seed posts."""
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
pdfmetrics.registerFont(TTFont('HaneulSupport','/System/Library/Fonts/Supplemental/AppleGothic.ttf'))
body=ParagraphStyle('body',fontName='HaneulSupport',fontSize=10.3,leading=17,textColor=colors.HexColor('#263747'),wordWrap='CJK',spaceAfter=7)
title=ParagraphStyle('title',parent=body,fontSize=18,leading=27,textColor=colors.HexColor('#142a3b'),spaceAfter=12)
small=ParagraphStyle('small',parent=body,fontSize=8.4,leading=13,textColor=colors.HexColor('#667582'))
heading=ParagraphStyle('heading',parent=body,fontSize=11.6,leading=17,textColor=colors.HexColor('#9c173e'),spaceBefore=8,spaceAfter=4)

# Standalone explanations and checklists; no alleged official enactment or specific incidents.
documents={
('안전알리미','우천 시 보행구역 이용안내'):[
 ('이동 전 확인','바닥의 물기와 현장 안전표지를 살펴보고 보행이 허용된 통로를 이용합니다. 안내가 바뀐 경우 현장 표시를 먼저 확인합니다.'),
 ('보행 중 유의사항','바닥이 젖은 구간에서는 속도를 줄이고, 짐이나 우산으로 다른 사람의 시야와 통행을 가리지 않도록 합니다. 어린이와 함께 이동할 때에는 주변을 함께 살펴봅니다.'),
 ('시설 불편','미끄러운 바닥이나 통로에 놓인 장애물을 발견하면 시설 담당자에게 위치와 상태를 알려 주세요. 작업 구간과 임시 차단선 안으로 들어가지 않습니다.'),
 ('안전하게 이동하기','대체 동선이 표시된 경우 표지를 따라 이동하고, 이동지원이 필요하면 현장 담당자의 도움을 요청합니다.')],
('안전알리미','공용구역 공사 동선 변경 안내'):[
 ('변경 구간 살피기','공사 안내 표지와 차단선, 통행이 가능한 구역을 먼저 확인합니다. 현장 운영 상황에 따라 안내가 변경될 수 있습니다.'),
 ('대체 경로 이용','표지에 안내된 대체 통로를 이용하고 공사 구역을 가로질러 이동하지 않습니다. 이동에 시간이 더 걸릴 수 있으므로 여유를 두고 이동합니다.'),
 ('동행자 배려','어린이, 유모차 또는 이동지원이 필요한 이용자는 연결 통로의 폭과 경사 등 현장 여건을 살펴보고 필요하면 도움을 요청합니다.'),
 ('문의할 내용','불편이 있으면 위치와 시간, 이동에 어려움을 겪은 구간을 시설 담당자에게 알려 주세요.')],
('안전알리미','승강기 점검시간 안내'):[
 ('이용 전 확인','승강기 앞 안내문에서 점검 여부와 이용 제한 구간을 확인합니다. 안내에 표시되지 않은 세부 시간은 현장 안내를 확인합니다.'),
 ('이동 경로','점검 중인 승강기는 이용하지 말고 안내받은 대체 승강기나 이동 경로를 사용합니다. 이동지원이 필요한 경우 현장 담당자에게 도움을 요청합니다.'),
 ('통로 안전','승강기 앞 통로와 출입문 주변에 짐을 두지 않고 작업 구역에 설치된 안전 표시를 따릅니다.'),
 ('운영 변경','점검 진행 상황에 따라 현장 안내가 달라질 수 있습니다. 이용 전 안내 표지와 담당자의 설명을 다시 확인해 주세요.')],
('안전알리미','휴게공간 임시 이용제한 안내'):[
 ('이용 구간 확인','휴게공간과 연결 통로에서 이용 제한 안내 및 임시 차단 구역을 확인합니다. 제한 범위와 시간은 현장 안내를 기준으로 합니다.'),
 ('대체 공간 이용','이용 가능한 휴게공간과 연결 동선을 안내 표지에서 확인합니다. 사람이 몰리는 구간에서는 통행 여유를 두고 이동합니다.'),
 ('작업 중 주의','정비 장비나 작업 물품이 놓인 구역에 들어가지 않고 가방 등 개인 물품으로 보행 통로를 막지 않습니다.'),
 ('시설 문의','안내 위치를 찾기 어렵거나 이동 지원이 필요하면 현장 담당자에게 도움을 요청합니다.')],
('사규','누리집 공개정보 관리지침 안내'):[
 ('관리 범위','공개 대상 정보의 제목, 담당 부서와 게시 경로를 정리하고 누구나 보는 자료와 권한이 필요한 자료를 구분합니다.'),
 ('게시 전 확인','내용의 기준일과 작성 부서, 개인정보 포함 여부, 첨부파일의 공개 가능 여부를 확인합니다. 수정이 필요한 사항은 게시 전 담당자와 검토합니다.'),
 ('변경 이력','게시 후 오류나 변경이 있으면 수정 이유와 시점을 기록하고 이전 자료와 연결해 확인합니다. 이전 버전의 보관 여부는 담당 부서의 운영 기준을 따릅니다.'),
 ('자료의 성격','이 문서는 게시물 내용을 바탕으로 작성한 업무 참고자료입니다. 실제 기관의 시행 규정이나 법적 효력을 갖는 문서는 아닙니다.')],
('사규','협력업무 기록관리 안내'):[
 ('기록 범위','배정된 업무와 관련해 작업 내용, 확인 결과, 담당자, 처리 상태 및 후속 확인이 필요한 항목을 구분해 기록합니다.'),
 ('자료 분리','일반에 제공하는 공통 안내와 업체별 업무 기록을 구분합니다. 개별 문서는 업무에 필요한 권한을 가진 계정의 접근 범위에서 관리합니다.'),
 ('담당자 변경','미완료 작업과 다음 확인 시점, 저장 위치 및 권한 확인 사항을 인계 목록에 정리합니다. 비밀번호나 불필요한 개인정보를 인계 문서에 기록하지 않습니다.'),
 ('자료의 성격','이 문서는 게시물 내용을 바탕으로 작성한 업무 참고자료입니다. 실제 기관의 시행 규정이나 법적 효력을 갖는 문서는 아닙니다.')],
('사규','고객 문의 처리 기준 안내'):[
 ('문의 접수와 분류','문의의 주제와 관련 시설을 확인해 알맞은 담당 범위를 정합니다. 이용 안내, 시설 불편과 계정 관련 문의를 구분합니다.'),
 ('처리와 답변','문의 내용을 검토하고 확인이 필요한 사항은 담당 부서와 협의합니다. 답변에는 처리 결과와 추가 확인이 필요한 내용을 구분해 안내합니다.'),
 ('정보 보호','문의 처리에 필요한 정보만 확인하고, 공개 게시물과 개인 문의 내용을 혼합하지 않습니다. 긴급 상황은 현장의 공식 대응 체계를 이용합니다.'),
 ('자료의 성격','이 문서는 게시물 내용을 바탕으로 작성한 업무 참고자료입니다. 실제 기관의 시행 규정이나 법적 효력을 갖는 문서는 아닙니다.')],
('사규','시설점검 결과 검토 절차 안내'):[
 ('점검 결과 확인','대상 시설과 확인일, 점검 항목 및 발견된 사항을 구분해 결과를 검토합니다. 작업 사진 등 첨부자료의 공개 가능 여부도 함께 확인합니다.'),
 ('조치 구분','추가 조치가 필요한 항목은 담당자와 확인 시점을 정리하고, 완료된 항목은 확인 결과를 남깁니다. 현장 안전에 영향을 주는 사항은 담당 절차에 따라 즉시 전달합니다.'),
 ('변경과 인계','점검 결과가 정정되거나 담당자가 바뀌면 변경 사유와 미완료 사항을 함께 기록해 다음 담당자가 이력을 확인할 수 있도록 합니다.'),
 ('자료의 성격','이 문서는 게시물 내용을 바탕으로 작성한 업무 참고자료입니다. 실제 기관의 시행 규정이나 법적 효력을 갖는 문서는 아닙니다.')],
}

# The current local post bodies were separately reviewed against these PDFs.
REVIEWED_BODY_HASHES = {'우천 시 보행구역 이용안내': '0815839a72d7543c345c67ae59c332da83f909033f8c5c20ac09fcf5b9a9a89f', '공용구역 공사 동선 변경 안내': '2e8e9f97a9b38c3e7df008703febe03b73e812d62d0436f4a59de5016da4fda2', '승강기 점검시간 안내': '9ca6ba8b4f5ec2294cb699d4a51c882f74fc8fac0fb2d4ada92528253cdb579d', '휴게공간 임시 이용제한 안내': '8e0e10707b787264a3076dbf8bb449349c498aa691f129d40c849c7031e1146a', '누리집 공개정보 관리지침 안내': '6d3238b0c307ea928009a3c50ca615d0852476388b8f1f95159d33a3bb9bd1a4', '협력업무 기록관리 안내': '6c9978058a44b6d90077e6e9c356b897e9a1b5318a4a17e32c67139a410229e1', '고객 문의 처리 기준 안내': '9cf7a068e29615f5f350defc3fdcecbfd8c97533c62dab9c113947393a596cce', '시설점검 결과 검토 절차 안내': '2a9f4e79c5df2d0827261fb609fde23cc575188916a6e11100de313967a14559'}

posts={(p['category'],p['title']):p for p in json.loads((ROOT/'database/content.json').read_text())['posts']}
assert len(documents)==8 and all(key in posts for key in documents)
manifest=json.loads(MANIFEST.read_text())
OUT.mkdir(parents=True,exist_ok=True)

def footer(canvas,doc):
 canvas.setStrokeColor(colors.HexColor('#dce2e6'));canvas.line(48,48,A4[0]-48,48)
 canvas.setFont('HaneulSupport',8);canvas.setFillColor(colors.HexColor('#657484'))
 canvas.drawString(48,32,'하늘공항공사  |  업무지원 자료');canvas.drawRightString(A4[0]-48,32,str(doc.page))

def document(post,sections,path):
 doc=SimpleDocTemplate(str(path),pagesize=A4,leftMargin=50,rightMargin=50,topMargin=48,bottomMargin=65,title=post['title'],author='하늘공항공사')
 story=[Paragraph('HANEUL AIRPORT CORPORATION  /  업무지원 자료',small),Spacer(1,10),Paragraph(escape(post['title']),title)]
 dept='안전관리팀' if post['category']=='안전알리미' else '업무관리실'
 meta=[['자료 구분',post['category']+' 참고자료'],['게시물 기준일',post['published_on']],['담당부서',dept]]
 table=Table([[Paragraph(escape(k),small),Paragraph(escape(v),body)] for k,v in meta],colWidths=[92,404],hAlign='LEFT')
 table.setStyle(TableStyle([('BACKGROUND',(0,0),(-1,-1),colors.HexColor('#f2f5f7')),('VALIGN',(0,0),(-1,-1),'MIDDLE'),('LEFTPADDING',(0,0),(-1,-1),10),('RIGHTPADDING',(0,0),(-1,-1),10),('TOPPADDING',(0,0),(-1,-1),6),('BOTTOMPADDING',(0,0),(-1,-1),3)]))
 story += [table,Spacer(1,10)]
 for label,text in sections:story.append(KeepTogether([Paragraph(escape(label),heading),Paragraph(escape(text),body)]))
 if post['category']=='안전알리미': story.append(KeepTogether([Paragraph('긴급 상황',heading),Paragraph('이 자료는 사고 신고 접수 기능이 아닙니다. 긴급 상황은 현장의 공식 신고·대응 체계에 즉시 알려 주세요.',body)]))
 doc.build(story,onFirstPage=footer,onLaterPages=footer)

for idx,(key,sections) in enumerate(documents.items(),1):
 post=posts[key]; filename=f'support-board-{idx:02d}.pdf'; path=OUT/filename
 # Existing published source assets are never silently replaced by rerunning this generator.
 if path.exists(): raise RuntimeError(f'Output exists; preserve existing file: {path}')
 document(post,sections,path)
 entry={'category':post['category'],'title':post['title'],'published_on':post['published_on'],
        'files':[{'label':post['title']+' 참고자료.pdf','path':'/files/post-attachments/'+filename,'format':'PDF'}],
        'body_sha256':hashlib.sha256(post['body'].encode()).hexdigest(),
        'alternate_body_sha256':[REVIEWED_BODY_HASHES[post['title']]]}
 if any(x.get('category')==entry['category'] and x.get('title')==entry['title'] and x.get('published_on')==entry['published_on'] and any(f.get('path')==entry['files'][0]['path'] for f in x.get('files',[])) for x in manifest):
  raise RuntimeError('Attachment mapping already exists; preserving existing manifest')
 manifest.append(entry)
MANIFEST.write_text(json.dumps(manifest,ensure_ascii=False,indent=2)+'\n')
print('Created 8 topic-specific PDFs and guarded mappings')
