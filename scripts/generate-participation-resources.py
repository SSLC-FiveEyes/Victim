#!/usr/bin/env python3
"""Build original public customer-participation guides and editable forms."""
from pathlib import Path
from xml.sax.saxutils import escape
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle, KeepTogether
from reportlab.lib import colors
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from docx import Document
from docx.shared import Pt, Cm, RGBColor
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
OUT=Path(__file__).resolve().parent.parent/'database/seed-assets/participation-guides'
OUT.mkdir(parents=True,exist_ok=True)
guides=[
 ('participation-inquiry-guide','공항 이용 문의 작성 안내',[
  ('문의 전 확인','문의할 공항과 시설, 이용한 시점과 상황을 먼저 정리합니다. 운영시간이나 위치는 공항 이용 안내와 현장 안내를 함께 확인합니다.'),
  ('내용 작성','제목에는 확인이 필요한 주제를 짧게 적고 본문에는 발생 상황과 원하는 답변을 구체적으로 씁니다. 실제 개인정보와 다른 사람의 연락처는 포함하지 않습니다.'),
  ('접수와 조회','일반 회원은 고객의 소리에서 문의를 작성하고 진행 상태와 답변을 확인할 수 있습니다. 공개 여부는 작성 시 선택하며 비밀글은 작성자와 담당자만 열람합니다.'),
  ('공식 민원과의 구분','이 누리집은 법정 민원이나 정보공개청구를 접수하는 시스템과 연결되어 있지 않습니다. 공식 처리가 필요한 경우 해당 기관의 정식 절차를 이용해 주세요.')]),
 ('participation-forms-guide','고객참여 서식 이용 안내',[
  ('서식 찾기','서식자료실에서 목적과 자료명을 확인하고 필요한 문서를 내려받습니다. 자료 상세의 설명, 작성일과 첨부파일 종류를 함께 살펴봅니다.'),
  ('작성 순서','주제와 관련 공항·시설을 확인한 후 사실관계, 요청 사항과 추가 확인사항을 나누어 기록합니다. 적용되지 않는 항목은 비워 둘 수 있습니다.'),
  ('기록 보관','작성한 문서는 개인 기기에서 보관하며, 계정정보나 다른 사람의 개인정보를 불필요하게 포함하지 않습니다. 공개할 내용을 전달하기 전에는 문서의 공개 범위를 먼저 확인합니다.'),
  ('제출 경로','서식의 다운로드만으로 접수되거나 승인되지 않습니다. 고객의 소리는 누리집에서 작성하고, 공식 민원이나 기업 제안은 각각의 별도 접수 절차를 확인합니다.')]),
 ('participation-voice-guide','고객의 소리 게시판 이용 안내',[
  ('작성 대상','일반 회원은 공항 이용 중 불편, 건의, 칭찬과 문의를 작성할 수 있습니다. 문의 유형과 공항·시설을 알기 쉽게 적으면 내용을 확인하는 데 도움이 됩니다.'),
  ('공개와 비밀','공개를 선택한 글은 다른 이용자도 본문과 답변을 볼 수 있습니다. 비밀글은 작성자와 담당 직원의 범위에서 확인하며 다른 이용자에게 내용이 표시되지 않습니다.'),
  ('개인정보 보호','공개 여부와 관계없이 실제 이름, 전화번호, 이메일, 주소, 계정 비밀번호 및 다른 사람의 개인정보를 본문에 적지 않습니다. 공개글은 게시 전 내용을 다시 확인해 주세요.'),
  ('진행 확인','작성한 글은 나의 문의에서 상태와 담당자의 답변을 확인합니다. 이 기능은 공식 법정 민원의 접수나 긴급 상황 신고를 대신하지 않습니다.')]),
 ('participation-business-guide','기업 규제와 애로 의견 정리 안내',[
  ('과제 정리','업무와 관련한 제도 또는 절차, 적용 대상과 개선이 필요한 이유를 구분합니다. 어느 단계에서 어떤 불편이 생기는지 객관적으로 기록합니다.'),
  ('제안 내용','현행 절차, 제안하는 개선안, 기대 효과와 확인할 조건을 나누어 씁니다. 기업의 영업 비밀이나 업체별 비공개 보고서는 공개 문서에 포함하지 않습니다.'),
  ('검토 사항','관련 법령 또는 기준의 이름과 확인한 시점, 다른 이해관계자에게 미치는 영향을 정리합니다. 최신 기준과 권한은 담당 기관의 안내를 통해 별도 확인합니다.'),
  ('이용 범위','이 자료는 의견 정리를 돕는 안내서입니다. 이 누리집에는 실제 기업 규제 제안의 공식 접수·심사나 법적 처분 기능이 연결되어 있지 않습니다.')]),
 ('participation-business-charter','기업 의견 보호와 응대 원칙 안내',[
  ('공정한 응대','기업의 규모나 의견 내용에 관계없이 관련 절차와 확인 경로를 알기 쉽게 안내하고, 처리 과정의 불필요한 차별을 피합니다.'),
  ('필요한 정보만 확인','제안을 검토하는 데 필요한 내용만 확인하며 개인정보와 기업의 비공개 자료를 공개 게시물에 옮기지 않습니다. 별도 제출이 필요하면 안전한 경로를 확인합니다.'),
  ('절차 안내','요청 내용과 적용 범위를 확인하고 답변이나 추가 확인이 필요한 항목을 구분합니다. 진행 상태와 변경된 안내가 있다면 확인할 수 있도록 정리합니다.'),
  ('보호 범위','이 안내서는 응대 원칙을 설명하며 공식 민원 처리, 법정 권리구제 또는 실제 제안자 보호 절차가 이루어졌음을 의미하지 않습니다.')]),
 ('participation-technology-guide','중소기업 기술 제안 준비 안내',[
  ('기술 개요','기술이 해결하려는 공항 현장의 문제와 적용 대상 시설을 간단히 설명합니다. 장비나 서비스의 작동 방식과 필요한 운영 조건을 구분합니다.'),
  ('검토 자료','기술의 기대 효과와 안전성, 유지관리 방법, 적용 범위를 정리합니다. 수치나 검증 결과가 있다면 측정 조건과 자료 작성 시점을 함께 밝힙니다.'),
  ('권리와 공개','지식재산권과 사용 조건을 먼저 확인하고 공개 가능한 설명과 비공개 자료를 나눕니다. 개인정보나 영업 비밀은 공개 게시물에 입력하지 않습니다.'),
  ('제안 절차','이 누리집은 실제 기술마켓 등록, 기술 심사 또는 구매 계약을 처리하지 않습니다. 공식 제안이나 거래가 필요하면 해당 운영기관의 절차를 확인합니다.')]),
 ('participation-survey-guide','공항 서비스 의견 조사 안내',[
  ('조사 목적','공항을 이용하면서 겪은 안내, 시설, 이동 편의 등에 관한 의견을 살피고 개선할 주제를 찾습니다. 조사마다 대상과 기간을 먼저 확인합니다.'),
  ('설문 문항','한 문항에는 한 가지 질문을 담고 선택지에는 응답자가 해당하지 않을 수 있는 경우를 고려합니다. 주관식에는 개인을 식별할 수 있는 정보를 요구하지 않습니다.'),
  ('결과 확인','응답 인원과 조사 기간, 질문의 대상, 선택 항목을 함께 살펴봅니다. 응답자의 일부 의견을 전체 이용자의 경험으로 단정하지 않습니다.'),
  ('참여 범위','이 누리집은 현재 설문 응답이나 결과 집계를 제공하지 않습니다. 공개된 설문이 있다면 해당 안내에서 응답 방법과 활용 범위를 확인합니다.')]),
]
forms=[
 ('participation-inquiry-form','공항 이용 문의 정리 서식','공항 이용 중 확인하고 싶은 내용과 요청사항을 정리합니다.', [('문의 분야',''),('관련 공항 또는 시설',''),('이용 시점',''),('작성일','')], ['발생 상황과 확인한 내용','불편하거나 궁금한 점','원하는 답변 또는 개선 의견','추가 확인 사항'], '실제 개인정보를 입력하지 마세요. 서식 작성만으로 문의가 접수되지는 않습니다.'),
 ('participation-business-form','기업 규제와 애로 의견 정리 서식','업무 과정에서 확인한 절차와 개선 의견을 정리합니다.', [('관련 업무 또는 시설',''),('확인한 기준과 시점',''),('작성일','')], ['현재 절차와 적용 범위','개선이 필요한 이유','제안하는 개선 방안','예상 영향과 참고 자료'], '기업 비공개 정보와 개인정보는 기재하지 마세요. 이 서식은 공식 제안 접수를 대체하지 않습니다.'),
]
pdfmetrics.registerFont(TTFont('ParticipationGuide','/System/Library/Fonts/Supplemental/AppleGothic.ttf'))
body=ParagraphStyle('body',fontName='ParticipationGuide',fontSize=10.5,leading=18,textColor=colors.HexColor('#283745'),wordWrap='CJK',spaceAfter=7)
title=ParagraphStyle('title',parent=body,fontSize=20,leading=29,textColor=colors.HexColor('#142d40'),spaceAfter=14)
heading=ParagraphStyle('heading',parent=body,fontSize=12,leading=18,textColor=colors.HexColor('#95193d'),spaceBefore=11,spaceAfter=4)
small=ParagraphStyle('small',parent=body,fontSize=9,leading=14,textColor=colors.HexColor('#647988'))
def footer(canvas,doc):
 canvas.setStrokeColor(colors.HexColor('#dce2e6'));canvas.line(48,48,A4[0]-48,48)
 canvas.setFont('ParticipationGuide',8);canvas.setFillColor(colors.HexColor('#657484'))
 canvas.drawString(48,32,'하늘공항공사  |  고객참여');canvas.drawRightString(A4[0]-48,32,str(doc.page))
def make_pdf(key,label,sections):
 doc=SimpleDocTemplate(str(OUT/(key+'.pdf')),pagesize=A4,leftMargin=50,rightMargin=50,topMargin=48,bottomMargin=65,title=label,author='하늘공항공사')
 story=[Paragraph('HANEUL AIRPORT CORPORATION  /  고객참여',small),Spacer(1,10),Paragraph(escape(label),title)]
 meta=Table([[Paragraph('자료 구분',small),Paragraph('이용 안내',body),Paragraph('작성일',small),Paragraph('2026-10-29',body)]],colWidths=[78,160,65,173])
 meta.setStyle(TableStyle([('BACKGROUND',(0,0),(-1,-1),colors.HexColor('#f2f5f7')),('VALIGN',(0,0),(-1,-1),'MIDDLE'),('LEFTPADDING',(0,0),(-1,-1),9),('TOPPADDING',(0,0),(-1,-1),7),('BOTTOMPADDING',(0,0),(-1,-1),4)]))
 story.extend([meta,Spacer(1,11)])
 for sub,text in sections:story.append(KeepTogether([Paragraph(escape(sub),heading),Paragraph(escape(text),body)]))
 doc.build(story,onFirstPage=footer,onLaterPages=footer)
def shade(cell):
 shd=OxmlElement('w:shd');shd.set(qn('w:fill'),'F1F4F6');cell._tc.get_or_add_tcPr().append(shd)
def make_form(key,label,intro,metadata,topics,note):
 d=Document();sec=d.sections[0];sec.page_width=Cm(21);sec.page_height=Cm(29.7);sec.top_margin=Cm(2);sec.bottom_margin=Cm(1.8);sec.left_margin=sec.right_margin=Cm(2.1)
 for name in ('Normal','Title','Heading 1'):
  font=d.styles[name].font;font.name='Apple SD Gothic Neo';font._element.rPr.rFonts.set(qn('w:eastAsia'),'Apple SD Gothic Neo');font.color.rgb=RGBColor.from_string('000000')
 d.styles['Normal'].font.size=Pt(10.5);d.styles['Normal'].paragraph_format.space_after=Pt(5)
 d.styles['Title'].font.size=Pt(21);d.styles['Title'].font.bold=True
 properties=d.styles['Title']._element.pPr
 if properties is not None:
  for border in properties.findall(qn('w:pBdr')):properties.remove(border)
 d.styles['Heading 1'].font.size=Pt(12);d.styles['Heading 1'].font.bold=True;d.core_properties.author='하늘공항공사'
 d.add_paragraph(label,style='Title');d.add_paragraph(intro)
 t=d.add_table(rows=0,cols=2);t.style='Table Grid'
 for field,_ in metadata:
  c=t.add_row().cells;c[0].text=field;c[1].text='________________________________________';shade(c[0])
 d.add_heading('확인 및 기록 사항',level=1)
 t=d.add_table(rows=1,cols=2);t.style='Table Grid'
 for c,v in zip(t.rows[0].cells,['항목','확인 내용']):c.text=v;shade(c)
 for field in topics:
  c=t.add_row().cells;c[0].text=field;c[1].text='________________________________'
 d.add_heading('추가 확인 사항',level=1);d.add_paragraph('________________________________________________________________________\n________________________________________________________________________')
 d.add_paragraph(note);d.save(OUT/(key+'.docx'))
for item in guides:make_pdf(*item)
for item in forms:make_form(*item)
print(f'Created {len(guides)} PDF guides and {len(forms)} editable forms')
