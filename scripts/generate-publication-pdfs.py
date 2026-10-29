from reportlab.pdfgen import canvas
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.pdfbase import pdfmetrics
from reportlab.lib.colors import HexColor, white
from reportlab.lib.pagesizes import A4
from reportlab.lib.utils import ImageReader
from reportlab.platypus import Paragraph
from reportlab.lib.styles import ParagraphStyle
from pathlib import Path
import os, tempfile
from PIL import Image

root=Path(__file__).resolve().parent.parent
temp_images=Path(tempfile.mkdtemp(prefix='haneul-pdf-'))
for name in ['airport-hero.png','airport-interior.png','haneul-meeting-a-v1.webp','airport-coast.png']:
    im=Image.open(root/'public/assets/images'/name).convert('RGB')
    im.thumbnail((1100,750))
    im.save(temp_images/name,format='JPEG',quality=80,optimize=True)
out=root/'database/seed-assets'
font_path=os.environ.get('HANEUL_KOREAN_FONT','/System/Library/Fonts/Supplemental/AppleGothic.ttf')
pdfmetrics.registerFont(TTFont('Korean',font_path))
W,H=A4
items=[
('magazine','하늘이음','2026 가을호 · 사람과 공간을 잇다','airport-hero.png',[
 ('공항의 하루를 잇는 사람들','공항은 출발과 도착이 만나는 곳입니다. 안내 직원과 시설 담당자, 협력업체, 지역의 문화 기획자가 각자의 자리에서 이용자의 하루를 준비합니다. 이 소식지는 그 과정과 공간의 이야기를 기록합니다.'),
 ('가족과 함께 쉬어가는 공간','가족휴게공간에는 낮은 테이블과 유모차 대기 구역을 마련했습니다. 이동 동선을 확인하고 필요한 시설을 미리 찾아보면 여유로운 공항 이용에 도움이 됩니다.'),
 ('공항에서 만나는 지역 문화','공용 문화공간에서는 작은 공연과 전시를 가상으로 소개합니다. 지역의 이야기와 여행의 설렘이 만나는 시간을 상상해 보세요.')]),
('traveler','공항이용 길잡이','처음 방문하는 여행자를 위한 안내','airport-interior.png',[
 ('출발 전 확인하기','출발 시간과 공항 도착 계획을 미리 확인하세요. 이 사이트의 운항 정보와 예약 상품은 교육용 가상 예시이며 실제 발권이나 실시간 운항을 제공하지 않습니다.'),
 ('교통과 주차','교통·주차 메뉴에서 가상 주차 구역과 예시 요금을 살펴볼 수 있습니다. 이용 시간과 차량 유형을 선택하면 예상 금액을 확인할 수 있습니다.'),
 ('터미널 편의시설','대합실 안내와 가족휴게실 등 시설 정보를 살펴보고, 불편하거나 궁금한 점은 고객의 소리를 통해 문의할 수 있습니다.')]),
('partners','협력업무 길잡이','업무 배정부터 결과 제출까지','haneul-meeting-a-v1.webp',[
 ('업무 시작','협력업체 계정으로 로그인한 뒤 배정된 작업의 시설, 기간, 담당 부서를 확인합니다. 이 안내서의 업체와 업무는 모두 가상 예시입니다.'),
 ('점검과 보고','현장에서 확인한 사항과 조치 내용을 정리해 업무 화면에 제출합니다. 보고서는 지정된 형식과 용량을 확인한 후 첨부해 주세요.'),
 ('검토와 인수인계','공사 담당자는 제출 내용을 검토하고 필요한 보완을 요청합니다. 담당자가 변경될 때 미완료 업무와 자료 위치를 함께 전달합니다.')]),
('sustainability','지속가능경영 요약','환경 · 지역협력 · 책임경영','airport-coast.png',[
 ('환경을 생각하는 공항','에너지 사용과 자원 순환을 살피고, 시설 운영에서 줄일 수 있는 부분을 찾아 개선합니다. 수치와 사례는 실제 성과가 아닌 교육용 가상 예시입니다.'),
 ('지역과 함께하는 공항','지역의 문화 활동과 교육 프로그램을 연계해 공항의 공용 공간이 더 많은 사람의 만남을 돕도록 합니다.'),
 ('책임 있는 운영','이용자 의견을 듣고, 점검 결과와 후속 조치를 기록합니다. 업무 담당자가 바뀌어도 필요한 정보가 이어지도록 인수인계를 중요하게 생각합니다.')]),
]
style=ParagraphStyle('body',fontName='Korean',fontSize=11,leading=20,wordWrap='CJK',textColor=HexColor('#263747'))
for slug,title,subtitle,image,sections in items:
 p=out/(slug+'.pdf'); c=canvas.Canvas(str(p),pagesize=A4); c.setTitle(title); c.setAuthor('하늘공항공사 교육용 가상기관')
 c.setFillColor(HexColor('#073568'));c.rect(0,0,W,H,fill=1,stroke=0)
 c.drawImage(ImageReader(str(temp_images/image)),0,H-420,width=W,height=420, preserveAspectRatio=False,mask='auto')
 c.setFillColor(HexColor('#073568'));c.rect(0,0,W,H-420,fill=1,stroke=0)
 c.setFillColor(HexColor('#a9d6ec'));c.setFont('Korean',12);c.drawString(44, H-469,'HANEUL AIRPORT CORPORATION')
 c.setFillColor(white);c.setFont('Korean',34);c.drawString(44,H-526,title)
 c.setFont('Korean',14);c.drawString(46,H-559,subtitle)
 c.setFillColor(HexColor('#d4e5f0'));c.setFont('Korean',10);c.drawString(46,75,'하늘공항공사  |  교육용 가상 발행물  |  2026')
 c.showPage();c.setFillColor(HexColor('#f5f8fa'));c.rect(0,H-115,W,115,fill=1,stroke=0)
 c.setFillColor(HexColor('#087da0'));c.setFont('Korean',10);c.drawString(48,H-48,'HANEUL AIRPORT CORPORATION  /  PUBLICATION')
 c.setFillColor(HexColor('#073568'));c.setFont('Korean',24);c.drawString(48,H-87,title)
 y=H-154
 for index,(heading,body) in enumerate(sections,1):
  c.setFillColor(HexColor('#087da0'));c.setFont('Korean',10);c.drawString(48,y,f'0{index}')
  c.setFillColor(HexColor('#102d4a'));c.setFont('Korean',16);c.drawString(83,y-2,heading)
  para=Paragraph(body,style); _,height=para.wrap(W-136,300);para.drawOn(c,83,y-20-height);y-=height+68
 c.setStrokeColor(HexColor('#d4e2e9'));c.line(48,70,W-48,70)
 c.setFillColor(HexColor('#667c8b'));c.setFont('Korean',9);c.drawString(48,49,'이 문서는 실습을 위해 자체 제작한 가상의 공항공사 자료입니다.')
 c.drawRightString(W-48,49,'02');c.showPage();c.save()
 print(p)
