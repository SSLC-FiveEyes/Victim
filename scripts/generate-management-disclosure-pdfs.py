#!/usr/bin/env python3
"""Generate original Haneul management disclosure seed documents."""
from pathlib import Path
import json
from xml.sax.saxutils import escape
from reportlab.lib import colors
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle, KeepTogether

ROOT=Path(__file__).resolve().parent.parent
OUT=ROOT/'database/seed-assets/post-attachments'
FONT='/System/Library/Fonts/Supplemental/AppleGothic.ttf'
pdfmetrics.registerFont(TTFont('Haneul',FONT))
styles={
 'eyebrow':ParagraphStyle('eyebrow',fontName='Haneul',fontSize=9,leading=14,textColor=colors.HexColor('#667b8c')),
 'title':ParagraphStyle('title',fontName='Haneul',fontSize=20,leading=29,textColor=colors.HexColor('#183449'),spaceAfter=14,wordWrap='CJK'),
 'body':ParagraphStyle('body',fontName='Haneul',fontSize=10.5,leading=18,textColor=colors.HexColor('#263747'),wordWrap='CJK',spaceAfter=5),
 'heading':ParagraphStyle('heading',fontName='Haneul',fontSize=12,leading=18,textColor=colors.HexColor('#a11a41'),spaceBefore=12,spaceAfter=5,wordWrap='CJK'),
 'small':ParagraphStyle('small',fontName='Haneul',fontSize=9,leading=14,textColor=colors.HexColor('#526a7b'),wordWrap='CJK'),
}

def footer(canvas,doc):
 canvas.setStrokeColor(colors.HexColor('#dce2e6')); canvas.line(48,48,A4[0]-48,48)
 canvas.setFont('Haneul',8); canvas.setFillColor(colors.HexColor('#667582'))
 canvas.drawString(48,32,'하늘공항공사  |  경영공시'); canvas.drawRightString(A4[0]-48,32,str(doc.page))

def main():
 catalog=json.loads((ROOT/'database/management-disclosure-2026.json').read_text())
 OUT.mkdir(parents=True,exist_ok=True)
 for entry in catalog:
  target=OUT/entry['filename']
  doc=SimpleDocTemplate(str(target),pagesize=A4,rightMargin=50,leftMargin=50,topMargin=48,bottomMargin=66,title=entry['title'],author='하늘공항공사')
  P=lambda text,style='body':Paragraph(escape(text),styles[style])
  story=[P('HANEUL AIRPORT CORPORATION  /  경영공시','eyebrow'),Spacer(1,10),P(entry['title'],'title')]
  data=[['담당부서','기획조정실'],['게시일',entry['published_on']],['자료 기준',entry['period']]]
  table=Table([[P(k,'small'),P(v)] for k,v in data],colWidths=[90,405],hAlign='LEFT')
  table.setStyle(TableStyle([('BACKGROUND',(0,0),(-1,-1),colors.HexColor('#f2f5f7')),('VALIGN',(0,0),(-1,-1),'TOP'),('LEFTPADDING',(0,0),(-1,-1),10),('TOPPADDING',(0,0),(-1,-1),6),('BOTTOMPADDING',(0,0),(-1,-1),3)]))
  story += [table,Spacer(1,10)]
  for section in entry['sections']:
   story.append(KeepTogether([P(section['heading'],'heading'),P(section['body'])]))
  story += [Spacer(1,12),P('자료 안내: 이 자료는 하늘공항공사의 공개 예시이며 실제 기관의 공시나 실적이 아닙니다.','small')]
  doc.build(story,onFirstPage=footer,onLaterPages=footer)
 print(f'{len(catalog)} PDF documents generated')
if __name__=='__main__':main()
