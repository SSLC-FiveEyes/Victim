#!/usr/bin/env python3
"""Create original news reference PDFs and exact-body guarded attachment mappings."""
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
MANIFEST=ROOT/'database/news-post-attachments.json'
# Editorial context is independent of the older and newer post body variants.
REFERENCE={
'하늘공항 가족휴게공간 재개장 준비 소식':('가족휴게공간 이용 안내','수유실과 기저귀 교환대, 유모차 대기 공간은 시설별 이용 안내에서 위치와 이용 가능 여부를 확인합니다. 출입구부터 휴게공간까지의 이동 동선도 함께 살펴봅니다.','이용 전 확인','운영시간과 정비 일정은 달라질 수 있으므로 방문 당일 현장 안내를 우선 확인하고, 도움이 필요하면 안내데스크에 문의합니다.'),
'지역 청년과 함께하는 공항 안내학교 소식':('공항 안내학교 살펴보기','공항 안내학교는 여객 안내와 시설 이용 동선을 이해하고 상황에 맞는 안내 문장을 생각해 보는 프로그램입니다. 현장 안내와 고객 응대가 연결되는 과정을 살펴봅니다.','참여 전 확인','프로그램의 운영 여부와 대상, 일정은 관련 안내를 통해 확인하며, 참여 의견은 다음 프로그램을 검토할 때 참고할 수 있습니다.'),
'공용구역 안내표지 개선 추진 소식':('안내표지 확인 사항','공항 출입구에서 안내데스크, 화장실과 교통시설까지 이어지는 표지의 위치와 방향을 살펴봅니다. 이동 방향이 바뀌는 지점에서 필요한 정보가 명확한지 확인합니다.','이용 안내','표지의 문구와 배치는 현장 여건에 따라 달라질 수 있습니다. 길을 찾기 어렵거나 이동 지원이 필요하면 가까운 안내 직원에게 문의합니다.'),
'가을 여행객 맞이 교통안내 확대 소식':('공항 교통편 확인','출발 전 이용할 교통편의 운행 정보와 정류장 위치를 확인하고 공항 도착 후 교통광장 및 주차장 방향 표지를 살펴봅니다.','이동 시 유의사항','혼잡 시간에는 이동에 여유를 두고, 운행시간과 변경 여부는 해당 교통 운영처와 현장 안내를 통해 확인합니다.'),
'협력업체와 합동 시설점검 소식':('시설점검의 주요 범위','시설 점검에서는 조명과 안내표지의 상태, 작업 전 안전조치와 발견 사항의 기록 방법을 함께 살펴볼 수 있습니다. 점검 결과는 담당 업무 절차에 따라 관리합니다.','공개 범위','공통 안내와 업체별 세부 업무기록은 분리합니다. 개별 작업 내역과 내부 보고서는 권한이 있는 업무 공간에서 확인합니다.'),
'모바일 이용안내 개편 소식':('모바일 공항정보 이용','작은 화면에서 교통·주차, 편의시설과 고객문의 메뉴를 순서대로 확인할 수 있습니다. 필요한 안내를 찾은 뒤 상세 화면의 이용 조건을 살펴봅니다.','의견 전달','이용 중 메뉴나 정보가 불편한 경우 고객문의에서 관련 분야와 내용을 선택해 전달할 수 있습니다.'),
'교통약자 이동 동선 점검 소식':('이동 지원 정보','출입구부터 승강기와 안내데스크까지 이어지는 통로에서 경사 구간과 이동 공간을 살펴봅니다. 휠체어와 유모차 이용자는 시설 위치를 미리 확인할 수 있습니다.','방문 전 확인','이동 지원이 필요하면 공항 이용안내의 제공 범위를 살피고 방문 당일 현장 안내를 확인합니다.'),
'하늘공항 작은 음악회 개최 소식':('공항 문화공간 이용','공항 문화공간은 여행 중 잠시 머물며 공연과 전시를 살펴볼 수 있는 공간입니다. 이동 통로와 대기 구간을 구분하여 이용합니다.','일정 확인','공연 시간과 장소는 운영 여건에 따라 변경될 수 있으므로 방문 전 문화행사 안내와 현장 표지를 확인합니다.'),
'다회용 안내물 회수 캠페인 소식':('안내물 회수와 재사용','사용한 안내물은 지정된 회수 위치에 반납하고 담당자는 훼손 상태와 재사용 가능 여부를 확인합니다. 회수 위치와 이용 방법은 현장 안내를 살펴봅니다.','참여 시 유의사항','안내물이 젖거나 심하게 훼손된 경우 담당자의 분류 안내를 따릅니다. 이 자료에는 회수 실적 수치를 제시하지 않습니다.'),
'지역기업 기술교류회 운영 소식':('기술교류의 주요 주제','공항 이용환경과 시설 관리에서 발견한 불편을 공유하고 안내·점검 분야의 개선 아이디어를 검토합니다. 적용 대상과 운영 조건을 함께 살펴봅니다.','검토 범위','아이디어 교류와 검토 과정은 조달 공고나 계약 체결과 구분합니다. 개별 제안의 처리 여부는 관련 담당 절차를 통해 확인합니다.'),
'고객 의견으로 바뀐 대합실 소식':('대합실 이용환경','대합실 좌석 배치와 표지 위치를 확인할 때 이동하는 이용자와 대기하는 이용자의 동선을 함께 고려합니다. 통로와 비상 출입구 주변은 비워 두어야 합니다.','의견 처리','시설에 관한 의견은 관련 분야의 고객문의로 전달할 수 있습니다. 개별 문의 내용과 개인정보는 공개자료에 포함하지 않습니다.'),
'현장 중심 업무 인수인계 교육 소식':('인수인계에서 살펴볼 항목','진행 중인 업무와 미완료 조치, 다음 점검 일정, 관련 자료 위치와 담당 범위를 확인합니다. 협력업무에서는 배정된 작업과 후속 조치의 연결도 중요합니다.','자료 관리','인계 문서에는 비밀번호나 불필요한 개인정보를 기록하지 않고, 내부 문서는 업무 권한에 따라 별도로 관리합니다.'),
'주차장 보행안전 안내':('주차장 이동','차량 진입로와 보행 전용로를 구분하고 횡단 구간에서는 좌우 차량 움직임을 살핍니다. 주차된 차량 사이에서 갑자기 나오지 않도록 주의합니다.','동행자와 야간 이용','어린이의 손을 잡고 함께 이동하며 야간이나 비가 오는 날에는 밝은 보행 통로와 현장 표지를 확인합니다.'),
'겨울철 시설점검 사전 안내':('겨울철 이동','출입구와 연결통로에서는 물기나 결빙 가능성을 살피고 보행 속도를 줄입니다. 작업 표시가 있는 구간은 안내된 동선으로 우회합니다.','운영 확인','난방·배수 설비 점검과 이용 제한 여부는 현장 안내를 확인합니다. 실시간 기상이나 점검 정보는 제공하지 않습니다.'),
'가족 동반 이용 시 유의사항 안내':('가족 동반 이동','탑승구 주변과 에스컬레이터에서는 어린이와 가까이 이동합니다. 유모차는 승강기를 이용하고 출입문 주변의 통행 공간을 확보합니다.','편의시설 확인','가족휴게실과 수유실 위치는 공항 편의시설 안내에서 살펴보고, 이동 지원이 필요하면 현장 직원에게 요청합니다.'),
'대합실 이동통로 확보 안내':('통로 확보','이동통로와 출입구, 안내데스크 앞에 짐이나 카트를 방치하지 않습니다. 대기할 때에는 다른 이용자가 지나갈 공간을 남겨 둡니다.','혼잡 시 안내','혼잡이나 통행에 방해가 되는 시설을 발견하면 가까운 현장 직원에게 위치를 알리고 안내에 따라 이동합니다.'),
'분실물 발견 시 이용안내':('분실물 발견','공용구역에서 물건을 발견하면 임의로 열거나 이동하지 말고 가까운 안내 직원에게 발견 위치를 알립니다. 위험해 보이는 물품은 만지지 않습니다.','물건을 찾을 때','물건을 잃어버린 장소와 시간을 정리해 현장 안내를 받습니다. 이 자료는 분실물 신고 접수 기능을 제공하지 않습니다.'),
'안내시설 임시 이전 안내':('시설 위치 확인','안내시설이 정비 중일 때 기존 위치와 출입구에 게시된 표지를 확인해 대체 안내 위치를 찾습니다. 통행에 불편이 있으면 현장 직원에게 문의합니다.','운영시간 확인','임시 위치와 운영시간은 현장 여건에 따라 바뀔 수 있어 이용 당일 안내를 우선 확인합니다.'),
'교통광장 정비 일정 안내':('교통광장 보행','정비 중에는 차량 승하차 위치와 보행 동선이 달라질 수 있습니다. 임시 표지에 표시된 횡단 구간과 차량 진행 방향을 확인합니다.','이용 전 확인','정비 일정과 운영 위치는 현장 안내를 우선 확인합니다. 이 자료는 도로 통제를 실시간으로 제공하지 않습니다.'),
'현장 작업구역 안내':('작업구역 주변 이동','안전 표지와 출입 통제선을 지키고 작업 장비가 움직이는 곳에 접근하지 않습니다. 작업구역을 가로지르지 말고 지정된 보행 경로를 이용합니다.','위험 발견','이상 상황을 발견하면 현장 직원에게 알립니다. 긴급한 상황은 공식 신고·대응 체계를 이용해 즉시 전달합니다.'),
}

pdfmetrics.registerFont(TTFont('HaneulNews','/System/Library/Fonts/Supplemental/AppleGothic.ttf'))
body=ParagraphStyle('news-body',fontName='HaneulNews',fontSize=10.3,leading=17.5,textColor=colors.HexColor('#283a49'),wordWrap='CJK',spaceAfter=7)
title=ParagraphStyle('news-title',parent=body,fontSize=18,leading=27,textColor=colors.HexColor('#102a3b'),spaceAfter=12)
small=ParagraphStyle('news-small',parent=body,fontSize=8.5,leading=13,textColor=colors.HexColor('#637586'))
heading=ParagraphStyle('news-heading',parent=body,fontSize=11.4,leading=17,textColor=colors.HexColor('#a01841'),spaceBefore=9,spaceAfter=4)

def digest(s):return hashlib.sha256(s.encode('utf-8')).hexdigest()
def footer(c,d):
 c.setStrokeColor(colors.HexColor('#d9e2e8'));c.line(50,49,A4[0]-50,49)
 c.setFillColor(colors.HexColor('#637586'));c.setFont('HaneulNews',8);c.drawString(50,32,'하늘공항공사  |  뉴스·소식');c.drawRightString(A4[0]-50,32,str(d.page))
def generate(post, sections, filename):
 d=SimpleDocTemplate(str(filename),pagesize=A4,leftMargin=50,rightMargin=50,topMargin=48,bottomMargin=65,title=post['title'],author='하늘공항공사')
 story=[Paragraph('HANEUL AIRPORT CORPORATION  /  뉴스·소식',small),Spacer(1,10),Paragraph(escape(post['title']),title)]
 meta=[['자료 구분',post['category']+' 참고자료'],['게시일',post['published_on']]]
 t=Table([[Paragraph(escape(k),small),Paragraph(escape(v),body)] for k,v in meta],colWidths=[92,404]);t.setStyle(TableStyle([('BACKGROUND',(0,0),(-1,-1),colors.HexColor('#f1f5f7')),('VALIGN',(0,0),(-1,-1),'MIDDLE'),('LEFTPADDING',(0,0),(-1,-1),10),('TOPPADDING',(0,0),(-1,-1),6),('BOTTOMPADDING',(0,0),(-1,-1),3)]));story += [t,Spacer(1,14)]
 for h,p in sections: story.append(KeepTogether([Paragraph(escape(h),heading),Paragraph(escape(p),body)]))
 d.build(story,onFirstPage=footer,onLaterPages=footer)

def main():
 initial=json.loads((ROOT/'database/content.json').read_text())['posts']
 current=json.loads((ROOT/'database/news-reviewed-post-hashes.json').read_text())
 currentmap={(p['category'],p['title'],p['published_on']):p for p in current}
 old=[p for p in initial if p['title'] in REFERENCE and p['category'] in ('보도자료','안전알리미')]
 new=json.loads((ROOT/'database/news-posts-2026.json').read_text())
 assert len(old)==20 and len(new)==10 and len(REFERENCE)==20
 if MANIFEST.exists():raise RuntimeError('Manifest exists; refusing to overwrite')
 OUT.mkdir(parents=True,exist_ok=True)
 paths=[OUT/('news-press-%02d.pdf'%i) for i in range(1,13)]+[OUT/('news-safety-%02d.pdf'%i) for i in range(1,9)]+[OUT/('news-new-%02d.pdf'%i) for i in range(1,11)]
 if any(p.exists() for p in paths):raise RuntimeError('Output exists; refusing to overwrite')
 manifest=[]; seq={'보도자료':0,'안전알리미':0}
 for post in old:
  cat=post['category'];seq[cat]+=1; name=('news-press-%02d.pdf' if cat=='보도자료' else 'news-safety-%02d.pdf')%seq[cat]
  ref=REFERENCE[post['title']];sections=[(ref[0],ref[1]),(ref[2],ref[3])]
  generate(post,sections,OUT/name)
  item={'category':cat,'title':post['title'],'published_on':post['published_on'],'files':[{'label':post['title']+' 참고자료.pdf','path':'/files/post-attachments/'+name,'format':'PDF'}],'body_sha256':digest(post['body'])}
  reviewed=currentmap[(cat,post['title'],post['published_on'])]
  if reviewed['body_sha256']!=item['body_sha256']:item['alternate_body_sha256']=[reviewed['body_sha256']]
  manifest.append(item)
 for i,post in enumerate(new,1):
  name='news-new-%02d.pdf'%i
  paragraphs=[p.strip() for p in post['body'].split('\n\n') if p.strip()]
  if paragraphs and paragraphs[0].startswith('담당부서:'): paragraphs=paragraphs[1:]
  headings=['주요 내용','세부 안내','이용 시 확인']
  sections=[(headings[min(j,2)],text) for j,text in enumerate(paragraphs)]
  generate(post,sections,OUT/name)
  manifest.append({'category':post['category'],'title':post['title'],'published_on':post['published_on'],'files':[{'label':post['title']+' 자료.pdf','path':'/files/post-attachments/'+name,'format':'PDF'}],'body_sha256':digest(post['body'])})
 MANIFEST.write_text(json.dumps(manifest,ensure_ascii=False,indent=2)+'\n')
 print('Created %d PDF documents and guarded mappings'%len(manifest))
if __name__=='__main__':main()
