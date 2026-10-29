#!/usr/bin/env python3
"""Generate original usage guides and an editable inquiry worksheet."""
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

OUT = Path(__file__).resolve().parent.parent / 'database/seed-assets/usage-guides'
OUT.mkdir(parents=True, exist_ok=True)
guides = [
 ('usage-privacy-guide', '개인정보 처리와 회원정보 안내', [
  ('가입 시 입력하는 정보', '회원가입에는 아이디, 이름, 비밀번호, 이메일, 휴대전화, 우편번호와 주소를 입력합니다. 실제 개인정보 대신 예시 정보를 사용해 주세요. 이메일은 .example 주소, 전화번호는 010-0000-XXXX, 우편번호는 00000 형식으로 입력합니다. 주소와 상세주소는 직접 입력합니다.'),
  ('비밀번호와 계정 복구', '비밀번호와 복구 질문의 답은 원문이 아닌 해시 형태로 저장합니다. 가입 시 복구 질문을 설정하며 로그인한 기존 회원도 질문을 설정할 수 있습니다. 미리 발급받은 일회용 복구코드도 사용할 수 있습니다. 이메일이나 휴대전화 인증은 제공하지 않습니다.'),
  ('고객의 소리와 공개 범위', '문의 작성 시 공개 또는 비밀을 선택할 수 있습니다. 공개 문의는 본문과 답변을 누구나 볼 수 있고 비밀 문의는 작성자와 담당 부서 직원이 확인합니다. 공개 여부와 관계없이 실제 개인정보나 비공개 업무자료는 적지 마세요.'),
  ('접속 기록', '로그인 상태 유지를 위해 세션을 사용합니다. 접속과 업무 처리를 확인하기 위한 기록에는 IP 주소, 요청 경로, 처리 결과 등의 정보가 포함될 수 있습니다. 이 사이트에는 기록의 자동 보관기간 설정이나 자동 삭제 기능이 없습니다.'),
  ('회원정보 확인', '로그인 후 회원정보 화면에서 이름과 연락처 등을 수정하고 복구 질문을 설정할 수 있습니다. 회원 탈퇴 기능은 제공하지 않습니다. 서비스 이용 중 궁금한 점은 고객의 소리에서 확인해 주세요.')]),
 ('usage-video-policy-guide', '영상정보 서비스 범위 안내', [
  ('제공하는 영상 자료', '뉴스·소식에서 등록된 영상 자료와 설명을 열람할 수 있습니다. 공개 영상 자료는 게시물로 제공되는 콘텐츠이며 현장의 영상정보처리기기와 연결되어 있지 않습니다.'),
  ('고정형 영상정보처리기기', '이 누리집에는 실제 CCTV 영상을 수집하거나 보관하는 기능이 없습니다. 카메라 설치 위치, 촬영 범위와 보관 기간을 조회하는 기능도 제공하지 않습니다.'),
  ('영상 열람과 요청', '이 누리집에서는 CCTV 영상의 열람·제공 신청을 접수하지 않습니다. 뉴스 영상 게시물과 현장 영상은 용도와 관리 방식이 다르므로 게시된 영상으로 현장 상황을 확인할 수 없습니다.'),
  ('현장 상황에 대한 문의', '실제 시설의 영상정보나 긴급 상황은 해당 시설의 공식 안내 또는 현장 담당 기관의 절차를 확인해 주세요. 긴급한 위험은 현장의 공식 신고 체계에 알려야 합니다.')]),
 ('usage-email-policy-guide', '이메일 주소 이용 안내', [
  ('회원 이메일', '회원정보의 이메일은 계정 정보로 입력하는 항목입니다. 가입 시 .example로 끝나는 주소를 사용하며 실제 이메일 주소는 입력하지 마세요.'),
  ('인증과 발송', '이 누리집은 이메일을 발송하거나 이메일 주소를 인증하지 않습니다. 비밀번호는 설정한 복구 질문의 답 또는 사전에 발급받은 복구코드로 재설정합니다.'),
  ('주소 수집에 대한 안내', '게시된 이메일 주소를 자동 수집해 광고성 메시지 발송 등에 이용하지 말아 주세요. 이 안내는 자동 수집을 탐지하거나 차단하는 기능이 구현되어 있다는 뜻은 아닙니다.'),
  ('정보를 작성할 때', '고객의 소리 공개 문의는 본문과 답변을 다른 이용자가 볼 수 있습니다. 본인 또는 타인의 실제 이메일 주소와 전화번호를 포함하지 않도록 확인해 주세요.')]),
 ('usage-service-charter-guide', '고객서비스 이용 안내', [
  ('자료 찾아보기', '메뉴와 검색을 통해 공항 안내, 공지사항, 사진, 간행물과 공개 자료를 살펴볼 수 있습니다. 자료의 상세 화면에서 제공되는 첨부파일을 내려받을 수 있습니다.'),
  ('고객의 소리', '로그인한 일반 회원은 공항 이용에 관한 문의, 건의와 칭찬을 작성할 수 있습니다. 공개와 비밀을 선택할 수 있으며 작성한 문의와 답변은 나의 문의에서 확인합니다.'),
  ('공개 범위 확인', '공개 문의의 본문과 답변은 다른 이용자에게도 표시됩니다. 비밀 문의는 작성자와 담당 부서 직원이 열람합니다. 실제 개인정보나 업체의 내부 자료는 입력하지 마세요.'),
  ('신청 내역 확인', '이용 신청 화면에서 항목과 희망 일정을 선택하고 접수 내역을 확인하거나 취소할 수 있습니다. 실제 발권·결제나 시설 확보는 연결되어 있지 않습니다.'),
  ('더 나은 이용을 위한 제안', '어느 화면에서 무엇을 하려 했는지, 확인한 결과와 바라는 내용을 구분해 작성하면 문의를 이해하는 데 도움이 됩니다. 문의 작성 서식은 내용을 미리 정리하는 데 사용할 수 있습니다.')]),
]
pdfmetrics.registerFont(TTFont('UsageGuide','/System/Library/Fonts/Supplemental/AppleGothic.ttf'))
body=ParagraphStyle('body',fontName='UsageGuide',fontSize=10,leading=17,textColor=colors.HexColor('#283745'),wordWrap='CJK',spaceAfter=7)
title=ParagraphStyle('title',parent=body,fontSize=20,leading=28,textColor=colors.HexColor('#142d40'),spaceAfter=13)
heading=ParagraphStyle('heading',parent=body,fontSize=12,leading=18,textColor=colors.HexColor('#95193d'),spaceBefore=9,spaceAfter=4)
small=ParagraphStyle('small',parent=body,fontSize=9,leading=14,textColor=colors.HexColor('#647988'))
def footer(canvas,doc):
 canvas.setStrokeColor(colors.HexColor('#dce2e6'));canvas.line(48,48,A4[0]-48,48)
 canvas.setFont('UsageGuide',8);canvas.setFillColor(colors.HexColor('#657484'))
 canvas.drawString(48,32,'하늘공항공사  |  이용안내');canvas.drawRightString(A4[0]-48,32,str(doc.page))
def make_pdf(key,label,sections):
 doc=SimpleDocTemplate(str(OUT/(key+'.pdf')),pagesize=A4,leftMargin=50,rightMargin=50,topMargin=48,bottomMargin=65,title=label,author='하늘공항공사')
 story=[Paragraph('HANEUL AIRPORT CORPORATION  /  이용안내',small),Spacer(1,10),Paragraph(escape(label),title)]
 meta=Table([[Paragraph('자료 구분',small),Paragraph('이용 안내',body),Paragraph('작성일',small),Paragraph('2026-10-29',body)]],colWidths=[78,160,65,173])
 meta.setStyle(TableStyle([('BACKGROUND',(0,0),(-1,-1),colors.HexColor('#f2f5f7')),('VALIGN',(0,0),(-1,-1),'MIDDLE'),('LEFTPADDING',(0,0),(-1,-1),9),('TOPPADDING',(0,0),(-1,-1),7),('BOTTOMPADDING',(0,0),(-1,-1),4)]));story.extend([meta,Spacer(1,9)])
 for sub,text in sections:story.append(KeepTogether([Paragraph(escape(sub),heading),Paragraph(escape(text),body)]))
 doc.build(story,onFirstPage=footer,onLaterPages=footer)
def shade(cell):
 shd=OxmlElement('w:shd');shd.set(qn('w:fill'),'F1F4F6');cell._tc.get_or_add_tcPr().append(shd)
def make_form():
 d=Document();sec=d.sections[0];sec.page_width=Cm(21);sec.page_height=Cm(29.7);sec.top_margin=Cm(2);sec.bottom_margin=Cm(1.8);sec.left_margin=sec.right_margin=Cm(2.1)
 for name in ('Normal','Title','Heading 1'):
  font=d.styles[name].font;font.name='Apple SD Gothic Neo';font._element.rPr.rFonts.set(qn('w:eastAsia'),'Apple SD Gothic Neo');font.color.rgb=RGBColor.from_string('000000')
 d.styles['Normal'].font.size=Pt(10.5);d.styles['Normal'].paragraph_format.space_after=Pt(5);d.styles['Title'].font.size=Pt(21);d.styles['Title'].font.bold=True
 properties=d.styles['Title']._element.pPr
 if properties is not None:
  for border in properties.findall(qn('w:pBdr')):properties.remove(border)
 d.styles['Heading 1'].font.size=Pt(12);d.styles['Heading 1'].font.bold=True;d.core_properties.author='하늘공항공사'
 d.add_paragraph('서비스 문의 정리 서식',style='Title');d.add_paragraph('문의하기 전에 상황과 확인하고 싶은 내용을 정리해 보세요. 실제 개인정보는 적지 마세요.')
 t=d.add_table(rows=0,cols=2);t.style='Table Grid'
 for field in ['문의 주제','이용한 화면 또는 경로','작성일','공개 여부']:
  c=t.add_row().cells;c[0].text=field;c[1].text='________________________________________';shade(c[0])
 d.add_heading('문의 내용',level=1)
 t=d.add_table(rows=1,cols=2);t.style='Table Grid'
 for c,v in zip(t.rows[0].cells,['항목','작성 내용']):c.text=v;shade(c)
 for field in ['무엇을 하려 했나요?','어떤 결과를 확인했나요?','확인하고 싶은 내용','관련 자료 또는 화면']:
  c=t.add_row().cells;c[0].text=field;c[1].text='________________________________';shade(c[0])
 d.add_heading('추가로 전할 내용',level=1);d.add_paragraph('________________________________________________________________________\n________________________________________________________________________')
 d.add_paragraph('이 서식은 개인적으로 내용을 정리하는 파일이며 작성만으로 문의가 접수되지는 않습니다. 문의는 로그인 후 고객의 소리에서 작성해 주세요. 공개 문의의 본문과 답변은 다른 이용자도 볼 수 있습니다.')
 d.save(OUT/'usage-service-question-form.docx')
for item in guides:make_pdf(*item)
make_form()
print('Created 4 PDF guides and 1 editable form')
