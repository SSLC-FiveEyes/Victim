#!/usr/bin/env python3
"""Create original public business-support guides and editable working forms."""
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

OUT=Path(__file__).resolve().parent.parent/'database/seed-assets/support-guides'
OUT.mkdir(parents=True,exist_ok=True)
guides=[
 ('support-access-guide','보호구역 출입 절차 안내서',[
  ('출입 전 확인','출입 목적과 필요한 구역, 작업 일정, 소속 및 담당자를 정리합니다. 업무에 필요한 범위만 요청하고 담당 부서의 안내에 따라 확인합니다.'),
  ('준비와 승인','출입이 필요한 업무와 기간, 동행 여부, 교육 이수 여부 등 담당 부서가 요구하는 항목을 확인합니다. 제출 서류와 심사 결과는 해당 부서의 별도 안내를 따릅니다.'),
  ('출입 중 준수사항','발급받은 출입증은 본인이 보관하고 지정된 경로와 시간만 이용합니다. 타인에게 빌려주지 않으며 출입증 분실이나 정보 변경은 즉시 담당자에게 알립니다.'),
  ('종료와 반납','업무 종료 또는 출입 필요 사유가 사라지면 반납과 권한 종료 여부를 확인합니다. 이 누리집은 출입증 신청이나 출입 권한 승인을 처리하지 않습니다.')]),
 ('support-fee-guide','공항시설 사용료 안내서',[
  ('확인할 항목','시설의 종류와 사용 목적, 이용 기간, 적용 단위 및 담당 부서를 먼저 확인합니다. 항공시설과 임대시설은 산정 기준과 협의 절차가 다를 수 있습니다.'),
  ('사용료 검토','산정 기간과 단위, 적용 요율, 감면 조건, 부가세와 정산 시점을 관련 안내와 계약 조건에서 대조합니다. 변경된 기준이 있다면 적용일도 함께 살펴봅니다.'),
  ('후불 협의','후불 방식은 별도 계약 조건과 청구 주기를 확인해야 합니다. 계약 체결 여부, 이용 기록의 확인 방법, 청구·이의 처리 경로를 담당 부서와 협의합니다.'),
  ('납부 안내','고지된 금액과 납부기한, 고지 식별번호를 확인하고 실제 납부 경로는 발행 기관의 안내를 따릅니다. 이 누리집에서는 계약이나 요금 결제가 처리되지 않습니다.')]),
 ('support-lease-guide','임대시설 이용 안내서',[
  ('시설 확인','공항과 시설명, 위치, 이용 목적, 운영 시간과 공용구역 이동 동선을 먼저 확인합니다. 제공되는 공간 목록은 임대 가능 여부나 계약 상태를 뜻하지 않습니다.'),
  ('이용 조건 검토','사용 기간과 관리 범위, 반입 장비, 안전·보안 요건 및 원상회복 조건을 확인합니다. 구체적인 금액과 적용 조건은 담당 부서와 협의합니다.'),
  ('입주와 변경','이용 전 시설 상태를 확인하고 필요한 작업의 일정과 안전대책을 협의합니다. 용도나 시설 변경이 필요하면 사전 확인을 받고 그 결과를 기록합니다.'),
  ('종료 확인','종료 일정, 시설 점검, 비품 반환과 정산 항목을 확인합니다. 업체별 계약서와 내부 작업 보고서는 공개 자료실에 등록하지 않습니다.')]),
 ('support-movement-guide','이동지역 안전과 장애물 관리 안내서',[
  ('이동지역의 범위','항공기 이동과 지상조업이 이루어지는 구역은 일반 공용구역과 구분합니다. 작업자와 차량은 해당 구역의 출입 요건과 운영 지침을 먼저 확인해야 합니다.'),
  ('작업 전 점검','작업 장소와 시간, 이동 경로, 차량·장비 및 현장 담당자를 확인하고 관련 기관의 허가 절차를 따릅니다. 작업 물품이 항공기 이동을 방해하지 않도록 관리합니다.'),
  ('장애물 확인','시설물이나 장비의 위치·높이·설치 기간이 영향을 주는지 담당 부서와 검토합니다. 실제 제한 기준과 허용 여부는 현장 확인 및 관계기관의 판단을 따릅니다.'),
  ('계류장과 운항 안전','계류장 진입이나 장비 이동은 현장 통제와 담당자의 지시에 따릅니다. 이 문서는 운항 지시나 무선 통신 절차를 대신하지 않습니다.')]),
 ('support-safety-guide','공항 안전관리 안내서',[
  ('안전관리 체계','안전 방침에 따라 위험요인을 찾고, 위험을 평가하고, 개선한 뒤 결과를 다시 확인합니다. 경영진과 현장 조직은 각자의 역할과 책임을 공유합니다.'),
  ('위험요인 확인','정기 점검, 현장 의견, 운영 변화와 사건 정보를 함께 살핍니다. 발견한 상황은 장소와 시점, 영향 범위를 구체적으로 기록합니다.'),
  ('평가와 개선','발생 가능성과 영향의 정도를 검토하고 우선순위를 정합니다. 담당자와 조치 기한을 지정한 뒤 조치 결과와 추가 위험을 확인합니다.'),
  ('공유와 학습','결과는 필요한 사람에게 공유하되 개인정보와 보안정보는 보호합니다. 긴급한 위험은 현장의 공식 신고·대응 체계에 즉시 전달합니다.')]),
 ('support-safety-metrics-guide','안전성과지표 관리 안내서',[
  ('지표의 목적','안전성과지표는 운영 중인 안전활동의 추세를 확인하고 개선이 필요한 부분을 찾는 데 사용합니다. 지표 하나만으로 전체 안전 수준을 단정하지 않습니다.'),
  ('지표 정의','지표명, 산식, 자료 출처, 측정 주기와 담당 부서를 정합니다. 비율을 산출할 때는 분자·분모의 범위와 단위를 함께 기록합니다.'),
  ('검토와 조치','같은 기간과 기준의 데이터를 비교하고 자료 누락 또는 기준 변경을 확인합니다. 변화의 원인을 검토해 담당자와 후속 조치를 정합니다.'),
  ('공개 시 유의사항','개인이나 특정 업체를 식별할 수 있는 세부정보는 제외합니다. 이 안내서는 실제 수치나 달성 실적을 제시하지 않습니다.')]),
 ('support-report-guide','안전 제보 기록 작성 안내서',[
  ('먼저 현장 안전 확보','긴급 사고나 즉시 위험이 있는 경우 현장 담당자와 공식 긴급 대응 체계에 먼저 알립니다. 이 문서와 누리집은 긴급 신고를 접수하지 않습니다.'),
  ('상황 기록','관찰한 일시와 장소, 관련 설비 또는 작업, 위험이 발생한 상황을 사실 중심으로 정리합니다. 직접 확인한 내용과 추정은 구분합니다.'),
  ('제보 내용 정리','이미 취한 조치, 예상되는 영향, 추가 확인이 필요한 사항을 작성합니다. 증빙은 권한과 공개 범위를 확인한 뒤 적절한 경로로 전달합니다.'),
  ('비밀 보호','다른 사람의 개인 연락처, 출입정보 또는 계정 정보는 불필요하게 적지 않습니다. 제출 채널과 처리·보호 방식은 담당 부서의 별도 안내를 확인합니다.')]),
 ('support-technology-guide','공항기술 협력 안내서',[
  ('기술 소개','공항 현장의 안내, 시설 점검, 이동 편의와 같은 과제를 중심으로 활용 가능한 기술의 개요를 살펴봅니다.'),
  ('협력 검토','기술의 목적, 적용 대상, 필요한 시설 조건과 운영 환경을 정리하고 담당 부서와 활용 가능성을 논의합니다. 실제 적용 전 현장 조건과 권리 관계를 확인합니다.'),
  ('자료 작성','기술 설명에는 해결하려는 문제, 작동 개요, 필요한 자원 및 유지관리 사항을 포함합니다. 미공개 도면과 업체의 비밀정보는 공개 자료에 넣지 않습니다.'),
  ('권리 확인','공개 기술 소개는 등록 특허나 기술 이전 계약의 존재를 의미하지 않습니다. 등록 여부와 계약 조건은 별도의 확인이 필요합니다.')]),
 ('support-fire-guide','공항소방 예방 및 대피 안내서',[
  ('평상시 확인','이용 구역의 비상구와 피난 경로, 안내표지 및 비상설비 위치를 미리 확인합니다. 비상구와 이동통로에는 물건을 쌓지 않습니다.'),
  ('위험 발견 시','연기나 화재 등 긴급 상황을 발견하면 현장의 공식 신고 체계 또는 119에 알리고 안내 방송과 현장 요원의 지시에 따릅니다.'),
  ('대피 원칙','안전한 경로를 따라 침착하게 이동하고, 연기와 위험 구역을 피합니다. 도움이 필요한 사람에게는 현장 요원의 안내에 따라 협조합니다.'),
  ('사후 확인','위험 구역에 임의로 다시 들어가지 않고 현장 통제가 해제될 때까지 안내를 기다립니다. 이 자료는 실제 대응 지휘나 전문 훈련을 대체하지 않습니다.')]),
 ('support-billing-guide','전자고지와 정기권 확인 안내서',[
  ('고지 내용 확인','고지 대상과 이용 기간, 금액, 납부기한과 식별번호를 확인합니다. 금액이나 이용 기간에 차이가 있으면 결제 전에 담당 부서에 문의합니다.'),
  ('정기권 이용 검토','적용 시설과 이용 기간, 이용 조건, 갱신 및 종료 기준을 확인합니다. 시설별 정기권 조건과 납부 방법은 해당 안내를 따릅니다.'),
  ('정보 보호','고지 정보를 확인할 때 본인의 계정과 권한 범위만 사용합니다. 고지서나 화면에 표시된 개인 정보를 제3자에게 공유하지 않습니다.'),
  ('납부 경로','이 누리집은 실제 고지 발송, 정기권 발급 또는 결제를 처리하지 않습니다. 실제 고지·납부에 관한 사항은 담당 기관의 별도 절차를 확인합니다.')]),
 ('support-rules-guide','사규 열람 및 개정 의견 안내서',[
  ('사규 확인','규정명과 담당 부서, 시행일, 개정 이력과 적용 범위를 확인합니다. 서로 다른 시점의 문서를 비교할 때는 기준일을 먼저 확인합니다.'),
  ('제개정 예정 자료','예정안은 의견 수렴을 위한 문서이며 확정된 시행 규정과 다를 수 있습니다. 공개된 일정과 의견 제출 범위는 해당 공지의 내용을 기준으로 살펴봅니다.'),
  ('의견 정리','해당 조항과 현행 내용, 변경 제안, 이유 및 예상 영향을 구분해 작성합니다. 다른 자료를 인용한다면 출처와 작성일을 함께 기록합니다.'),
  ('제출 경로','작성 서식은 의견을 정리하기 위한 자료입니다. 이 누리집은 사규 개정 의견의 공식 접수를 제공하지 않으므로 제출 방법은 별도 공지를 확인합니다.')]),
]
forms=[
 ('support-access-checklist','출입 업무 준비 체크리스트','출입이 필요한 업무의 목적과 준비 항목을 정리합니다. 신청 및 승인 방법은 담당 부서 안내를 확인합니다.', [('업무명 / 장소',''),('필요 구역 / 기간',''),('담당 부서 / 확인일','')], ['출입 목적과 범위를 확인했다','출입 요건과 필요 교육을 확인했다','작업 일정 및 동행 여부를 협의했다','종료 후 반납 절차를 확인했다'], '출입증 신청이나 허가를 대신하지 않습니다.'),
 ('support-facility-check-form','시설사용 확인 서식','시설 이용 전 범위와 조건을 검토하고 담당 부서에 확인할 사항을 기록합니다.', [('공항 / 시설명',''),('이용 목적',''),('이용 기간',''),('담당 부서 / 확인일','')], ['시설 위치와 사용 범위','시설 운영시간과 반입 장비','사용료 산정 단위 및 정산 시점','안전 조건과 이용 종료 확인'], '계약 체결 또는 시설사용 승인 서류가 아닙니다.'),
 ('support-report-form','안전 제보 메모 서식','관찰한 위험 상황과 후속 확인 사항을 사실 중심으로 정리합니다.', [('관찰 일시 / 장소',''),('관련 시설 / 작업',''),('작성일','')], ['직접 관찰한 상황','예상되는 영향과 위험','현장에서 취한 조치','추가로 확인할 사항'], '긴급 상황은 현장의 공식 신고 체계에 즉시 알립니다. 이 서식과 누리집은 신고를 접수하지 않습니다.'),
 ('support-rules-comment-form','사규 개정 의견 정리 서식','공개된 규정 또는 개정 예정안의 조항과 의견을 구분해 정리합니다.', [('규정명 / 조항',''),('문서 기준일',''),('작성일','')], ['현행 또는 예정안 내용','변경 제안','제안 이유','예상 영향과 참고 자료'], '이 서식은 의견 정리용이며 공식 의견 접수를 제공하지 않습니다.'),
]

pdfmetrics.registerFont(TTFont('SupportGuide','/System/Library/Fonts/Supplemental/AppleGothic.ttf'))
body=ParagraphStyle('body',fontName='SupportGuide',fontSize=10.5,leading=18,textColor=colors.HexColor('#283745'),wordWrap='CJK',spaceAfter=7)
title=ParagraphStyle('title',parent=body,fontSize=20,leading=29,textColor=colors.HexColor('#142d40'),spaceAfter=14)
heading=ParagraphStyle('heading',parent=body,fontSize=12,leading=18,textColor=colors.HexColor('#95193d'),spaceBefore=11,spaceAfter=4)
small=ParagraphStyle('small',parent=body,fontSize=9,leading=14,textColor=colors.HexColor('#647988'))
def footer(canvas,doc):
 canvas.setStrokeColor(colors.HexColor('#dce2e6'));canvas.line(48,48,A4[0]-48,48)
 canvas.setFont('SupportGuide',8);canvas.setFillColor(colors.HexColor('#657484'))
 canvas.drawString(48,32,'하늘공항공사  |  업무지원');canvas.drawRightString(A4[0]-48,32,str(doc.page))
def make_pdf(key,label,sections):
 doc=SimpleDocTemplate(str(OUT/(key+'.pdf')),pagesize=A4,leftMargin=50,rightMargin=50,topMargin=48,bottomMargin=65,title=label,author='하늘공항공사')
 story=[Paragraph('HANEUL AIRPORT CORPORATION  /  업무지원',small),Spacer(1,10),Paragraph(escape(label),title)]
 meta=Table([[Paragraph('자료 구분',small),Paragraph('업무 안내',body),Paragraph('작성일',small),Paragraph('2026-10-29',body)]],colWidths=[78,160,65,173])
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
