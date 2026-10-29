#!/usr/bin/env python3
"""Author two independent Haneul publications and their distinct cover thumbnails."""
from pathlib import Path
import os, shutil, tempfile, subprocess
from PIL import Image, ImageOps
from reportlab.pdfgen import canvas
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.pdfbase import pdfmetrics
from reportlab.lib.colors import HexColor, white
from reportlab.lib.pagesizes import A4
from reportlab.lib.utils import ImageReader
from reportlab.platypus import Paragraph
from reportlab.lib.styles import ParagraphStyle
from xml.sax.saxutils import escape

ROOT=Path(__file__).resolve().parent.parent
OUT=ROOT/'database/seed-assets/news-publications'
RENDER=os.environ.get('PDFTOPPM') or shutil.which('pdftoppm') or 'pdftoppm'
pdfmetrics.registerFont(TTFont('HaneulPublication','/System/Library/Fonts/Supplemental/AppleGothic.ttf'))
W,H=A4
ITEMS=[
 {'key':'news-accessibility','title':'모두를 위한 공항 이용 안내','subtitle':'이동의 시작부터 탑승구까지','eyebrow':'ACCESSIBLE AIRPORT GUIDE','color':'#153c60','accent':'#9ad6df','image':'airport-interior.png','category':'브로슈어','chapters':[
  ('01','방문을 준비합니다','출발 전 공항 이용안내에서 도착 경로와 편의시설을 살펴봅니다. 휠체어·유모차를 이용하거나 이동 지원이 필요한 경우 출입구, 승강기와 연결통로의 위치를 미리 확인하면 이동 계획을 세우는 데 도움이 됩니다.'),
  ('02','공항까지 이동합니다','교통광장과 주차장의 승하차 위치, 횡단 구간과 보행 전용로를 확인합니다. 대중교통 운행 여부와 이용 시간은 각 운영처의 최신 안내를 확인하고, 여유 시간을 두고 출발합니다.'),
  ('03','필요한 시설을 찾습니다','공항에 도착하면 현재 위치와 이동하려는 층을 확인하고 안내표지에 따라 승강기와 안내데스크를 찾습니다. 통로가 공사 등으로 제한될 때는 현장에 표시된 대체 경로를 이용합니다.'),
  ('04','가족과 함께 이용합니다','어린이 동반객은 이동 중 아이와 가까이 걷고 유모차는 승강기를 이용합니다. 가족휴게공간과 수유실의 위치 및 운영 여부는 편의시설 안내와 현장 표지에서 확인합니다.'),
  ('05','도움이 필요할 때','길찾기나 시설 이용에 도움이 필요하면 가까운 안내 직원에게 현재 위치와 필요한 지원을 구체적으로 알려 주세요. 안내 정보를 확인하기 어려웠던 지점은 고객문의에서 해당 분야를 선택해 전달할 수 있습니다.'),
  ('06','안전하게 마무리합니다','수하물과 카트가 보행 통로나 출입구를 막지 않도록 정리합니다. 긴급 상황은 현장의 공식 신고·대응 체계에 즉시 알리고 담당자의 대피 안내를 따릅니다. 이 자료는 실시간 시설 운영 정보를 제공하지 않습니다.')],
 },
 {'key':'news-local-stories','title':'공항과 지역의 이야기','subtitle':'사람과 장소를 잇는 공항의 일상','eyebrow':'AIRPORT & LOCAL STORIES','color':'#334e45','accent':'#e5d3a3','image':'airport-coast.png','category':'매거진','chapters':[
  ('01','여행의 문턱에서','공항은 출발과 도착이 이뤄지는 곳이면서 지역을 처음 만나는 공간입니다. 여행객을 위한 안내, 지역의 이동과 일상의 서비스가 서로 이어질 때 공항을 찾는 시간이 더 편안해집니다.'),
  ('02','지역을 만나는 공간','공항의 공용 공간은 지역 문화와 여행객이 만날 수 있는 장소이기도 합니다. 전시와 공연을 살펴볼 때에는 행사 안내와 이용 동선을 확인하고 출발 시간에 맞춰 이동합니다.'),
  ('03','지역과 배우는 공항','공항 안내와 시설 운영을 살펴보는 프로그램은 지역 청년과 이용자가 다양한 업무를 이해하는 계기가 될 수 있습니다. 안내표지, 편의시설과 이동 경로를 관찰하며 개선 의견을 나눕니다.'),
  ('04','함께 일하는 사람들','안내 직원, 시설 담당자와 협력업체는 각자 맡은 작업을 확인하고 필요한 내용을 공유합니다. 작업 시작 전 범위와 안전 유의사항을 확인하고 완료 후 결과와 미완료 사항을 정리합니다.'),
  ('05','다시 쓰는 자원','안내물을 다시 활용하려면 회수 위치와 반납 방법을 알기 쉽게 안내하고, 회수 후에는 훼손 상태와 재사용 가능 여부를 구분해야 합니다. 자원순환 활동은 현장 조건에 맞춰 개선할 수 있습니다.'),
  ('06','이야기를 이어가는 방법','지역 행사와 공항 소식은 뉴스·소식에서, 방문객을 위한 시설과 교통 안내는 공항이용 메뉴에서 확인합니다. 일정과 이용 가능 여부는 방문 당일 현장 안내를 우선해 살펴봅니다.')],
 },
]

style=ParagraphStyle('body',fontName='HaneulPublication',fontSize=11.4,leading=21,wordWrap='CJK',textColor=HexColor('#344451'))
def main():
 OUT.mkdir(parents=True,exist_ok=True)
 expected=[OUT/(x['key']+ext) for x in ITEMS for ext in ['.pdf','-cover.jpg']]
 if any(x.exists() for x in expected):raise RuntimeError('Publication asset already exists; refusing to overwrite')
 with tempfile.TemporaryDirectory(prefix='haneul-news-publications-') as temp:
  for item in ITEMS:
   image=Image.open(ROOT/'public/assets/images'/item['image']).convert('RGB')
   image=ImageOps.fit(image,(1200,1000),method=Image.Resampling.LANCZOS)
   ip=Path(temp)/(item['key']+'.jpg');image.save(ip,quality=90,optimize=True)
   pdf=OUT/(item['key']+'.pdf');c=canvas.Canvas(str(pdf),pagesize=A4,pageCompression=1);c.setTitle(item['title']);c.setAuthor('하늘공항공사')
   c.setFillColor(HexColor(item['color']));c.rect(0,0,W,H,fill=1,stroke=0)
   c.drawImage(ImageReader(str(ip)),0,H-450,width=W,height=450,mask='auto')
   c.setFillColor(HexColor(item['accent']));c.setFont('HaneulPublication',10);c.drawString(48,H-495,item['eyebrow'])
   c.setFillColor(white);c.setFont('HaneulPublication',29);c.drawString(48,H-548,item['title'])
   c.setFont('HaneulPublication',13);c.drawString(50,H-582,item['subtitle'])
   c.setFillColor(HexColor(item['accent']));c.setFont('HaneulPublication',10);c.drawString(50,55,'HANEUL AIRPORT CORPORATION  /  2026')
   c.showPage()
   for page in range(2):
    c.setFillColor(HexColor('#f2f6f7'));c.rect(0,H-108,W,108,fill=1,stroke=0)
    c.setFillColor(HexColor(item['color']));c.setFont('HaneulPublication',10);c.drawString(48,H-40,item['eyebrow'])
    c.setFont('HaneulPublication',21);c.drawString(48,H-77,item['title'])
    y=H-158
    for number,heading,body in item['chapters'][page*3:page*3+3]:
     c.setFillColor(HexColor(item['color']));c.setFont('HaneulPublication',10);c.drawString(48,y,number)
     c.setFont('HaneulPublication',15);c.drawString(83,y-2,heading)
     p=Paragraph(escape(body),style);_,h=p.wrap(W-136,350);p.drawOn(c,83,y-19-h);y-=h+66
    assert y>70,(item['key'],page,y)
    c.setStrokeColor(HexColor('#dbe3e5'));c.line(48,65,W-48,65)
    c.setFillColor(HexColor('#657b84'));c.setFont('HaneulPublication',9);c.drawString(48,43,'하늘공항공사  |  '+item['title']);c.drawRightString(W-48,43,str(page+2));c.showPage()
   c.save()
   prefix=Path(temp)/item['key'];subprocess.run([str(RENDER),'-f','1','-l','1','-singlefile','-r','110','-jpeg','-jpegopt','quality=90',str(pdf),str(prefix)],check=True,stdout=subprocess.DEVNULL,stderr=subprocess.PIPE)
   (OUT/(item['key']+'-cover.jpg')).write_bytes((prefix.with_suffix('.jpg')).read_bytes())
   print(item['title'])
if __name__=='__main__':main()
