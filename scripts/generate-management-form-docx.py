#!/usr/bin/env python3
"""Build editable original procurement and contract handover documents."""
from pathlib import Path
from docx import Document
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.shared import Pt, Cm, RGBColor
from docx.oxml import OxmlElement
from docx.oxml.ns import qn

OUT=Path(__file__).resolve().parent.parent/'database/seed-assets/management-guides'
OUT.mkdir(parents=True,exist_ok=True)

def shade(cell,fill):
 tcPr=cell._tc.get_or_add_tcPr();shd=OxmlElement('w:shd');shd.set(qn('w:fill'),fill);tcPr.append(shd)

def configure(d):
 sec=d.sections[0];sec.page_width=Cm(21);sec.page_height=Cm(29.7);sec.top_margin=Cm(2);sec.bottom_margin=Cm(1.8);sec.left_margin=sec.right_margin=Cm(2.1)
 for name in ('Normal','Title','Heading 1'):
  f=d.styles[name].font;f.name='Apple SD Gothic Neo';f._element.rPr.rFonts.set(qn('w:eastAsia'),'Apple SD Gothic Neo');f.color.rgb=RGBColor.from_string('000000')
 d.styles['Normal'].font.size=Pt(10.5);d.styles['Normal'].paragraph_format.space_after=Pt(5)
 d.styles['Title'].font.size=Pt(21);d.styles['Title'].font.bold=True
 # Word's built-in Title style contains a decorative bottom border; keep the form plain.
 title_properties=d.styles['Title']._element.pPr
 if title_properties is not None:
  for border in title_properties.findall(qn('w:pBdr')): title_properties.remove(border)
 d.styles['Heading 1'].font.size=Pt(12);d.styles['Heading 1'].font.bold=True
 d.core_properties.author='하늘공항공사'

def info_table(d, rows):
 t=d.add_table(rows=0,cols=2);t.style='Table Grid';t.alignment=WD_TABLE_ALIGNMENT.CENTER;t.autofit=False
 t.columns[0].width=Cm(4);t.columns[1].width=Cm(12.5)
 for label,value in rows:
  c=t.add_row().cells;c[0].width=Cm(4);c[1].width=Cm(12.5);c[0].text=label;c[1].text=value;shade(c[0],'F1F4F6')
  for x in c:x.vertical_alignment=WD_CELL_VERTICAL_ALIGNMENT.CENTER
 return t

def build_bid():
 d=Document();configure(d);d.add_paragraph('입찰공고 검토 체크리스트',style='Title')
 d.add_paragraph('공고 내용과 자료를 검토하며 필요한 확인 사항을 기록합니다. 항목별 확인 결과와 후속 조치를 직접 작성해 주세요.')
 info_table(d,[('공고명','________________________________________'),('게시일 / 종료일','__________________ / __________________'),('검토 부서 / 검토일','__________________ / __________________')])
 d.add_heading('확인 항목',level=1)
 t=d.add_table(rows=1,cols=3);t.style='Table Grid';t.alignment=WD_TABLE_ALIGNMENT.CENTER;t.autofit=False
 for c,v in zip(t.rows[0].cells,['확인 내용','결과','기록 / 확인할 점']):c.text=v;shade(c,'F1F4F6')
 for item in ['공고 대상과 과업 범위','게시일 및 안내 종료일','현장 조건과 이용 동선','제공 자료 및 첨부파일','질의 사항과 담당 부서','작업 안전 및 개인정보']:
  c=t.add_row().cells;c[0].text=item;c[1].text='[ ] 확인';c[2].text='____________________'
 d.add_heading('검토 결과와 후속 조치',level=1)
 d.add_paragraph('________________________________________________________________________\n________________________________________________________________________')
 d.add_paragraph('이 서식은 공고 검토를 돕기 위한 문서입니다. 이 누리집에서는 실제 입찰서 제출이나 계약 체결을 제공하지 않습니다.')
 d.save(OUT/'management-bid-review-form.docx')

def build_handover():
 d=Document();configure(d);d.add_paragraph('계약 업무 인수인계서',style='Title')
 d.add_paragraph('진행 중인 계약 관련 업무의 상태와 다음 확인 사항을 정리합니다. 업무를 넘기는 사람과 이어받는 사람이 함께 내용을 확인해 주세요.')
 info_table(d,[('사업 / 업무명','________________________________________'),('담당 부서','________________________________________'),('인계일 / 확인일','__________________ / __________________'),('관련 공고 / 자료','________________________________________')])
 d.add_heading('업무 현황',level=1)
 info_table(d,[('현재 단계','________________________________________'),('완료한 사항','________________________________________'),('진행 중인 사항','________________________________________'),('미완료 / 후속 확인','________________________________________'),('예정 일정','________________________________________')])
 d.add_heading('자료 위치와 협의 사항',level=1)
 d.add_paragraph('자료 위치: ____________________________________________________________\n\n담당 부서와 협의할 사항: ______________________________________________')
 d.add_paragraph('계정 비밀번호, 개인 연락처와 공개할 수 없는 계약 자료는 이 서식에 기입하지 않습니다. 이 누리집은 계약 체결을 제공하지 않습니다.')
 d.save(OUT/'management-contract-handover-form.docx')

build_bid();build_handover();print('Created 2 editable management forms')
