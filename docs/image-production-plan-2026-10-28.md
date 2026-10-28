# 하늘공항공사 사진 배치와 이미지 제작 계획

작성일: 2026-10-27 · 작업 시작 예정일: 2026-10-28 · Asia/Seoul

2026-10-28 실행 기록: 우선 목표인 N01 가족휴게공간·N03 회의실 A·N02 어린이 공항교실 3종을 내장 이미지 도구로 제작·검토했다. 원본과 웹 파생본, 실제 최종 요청문은 [이미지 제작 실측 기록](image-generation-results-2026-10-28.json)에 보관한다. 아래 본문은 10/27에 세운 계획이며, 실제 완료 여부는 이미지 자산 목록의 상태와 실측 기록을 따른다.

현재 있는 사진 6종은 용도에 맞게 재사용하고, 서비스의 실제 모습을 보여주는 사진 12종을 순서대로 추가한다. 먼저 필요한 신규 사진은 가족휴게공간·어린이 공항교실·회의실 A와 B·이동지원·시설점검·안내데스크의 7종이다. 후속 5종은 여행키트·가족형 레지던스·렌터카 인도구역·가람공항 외관·누리공항 출입구다. 이 수량은 전체 제작 계획이며, 7종 또는 12종을 하루에 모두 완료한다는 일정은 아니다.

오늘 완료하는 산출물은 이미지별 배치·제작 지시서와 자산 목록이다. 실제 생성, 파일 변환, 사이트 코드 연결, 운영 자료 변경은 내일 이후 작업이다. 기계가 읽을 수 있는 동일 목록은 [docs/image-asset-plan-2026-10-28.json](/Users/iseunghyeon/rookies_final/Victim/docs/image-asset-plan-2026-10-28.json)에 둔다.

## 1. 현재 사진과 사용 방식

2026-10-27 소스와 파일 메타데이터를 확인하고 아래 6종을 직접 열어 구도와 피사체를 점검했다. 모두 기존 프로젝트의 AI 생성 가상 이미지다. 실제 기관·행사·호텔을 촬영한 사진으로 설명하지 않는다.

| ID와 사진 | 현재 원본 | 실측 크기 | 재사용 기준 |
|---|---|---|---|
| E01 하늘공항 전경 | `public/assets/images/airport-hero.png` | 1672×941 | 메인과 하늘공항 소개·하늘 출발 항공권의 대표 이미지에만 사용. 가람·누리의 실제 전경처럼 재사용하지 않음. |
| E02 공용 대합실 | `public/assets/images/airport-interior.png` | 1672×941 | 일반 대합실·기관 소개의 분위기 사진. 회의실·이동지원·면세품을 설명하는 상품 사진으로 사용하지 않음. |
| E03 주차장 보행 동선 | `public/assets/images/airport-parking.png` | 1672×941 | 하늘공항 주차 안내·주차 상품. 렌터카 차종 사진이나 가람·누리 주차장 실경으로 사용하지 않음. |
| E04 실내 작은 음악회 | `public/assets/images/airport-culture.png` | 1672×941 | 하늘 작은 음악회·문화공간 소개. 어린이 교실·워크숍의 활동 사진으로 사용하지 않음. |
| E05 공항 인근 트윈 객실 | `public/assets/images/airport-hotel.png` | 1672×941 | 트윈룸 상품의 대표 이미지로만. 더블룸·가족형 레지던스 사진으로 사용하지 않음. |
| E06 가상 해안 산책길 | `public/assets/images/airport-coast.png` | 1672×940 | 가람 바다 산책·지역여행 소개. 누리 숲길이나 공항 외관 사진으로 사용하지 않음. |

PNG 원본은 각각 약 2.3~3.3MiB다. 원본을 보존하고 상세·카드·모바일용 WebP를 따로 만들어 전달량을 줄인다. 용량 목표는 아래 검수 기준이며, 화질이 무너지면 압축률·표현 크기·불필요한 이미지를 먼저 조정한다.

현재 연결은 [app/site.php](/Users/iseunghyeon/rookies_final/Victim/app/site.php)의 `offer_image(kind)`가 상품 종류별 사진 한 장을 고르는 방식이다. [public/reservations/index.php](/Users/iseunghyeon/rookies_final/Victim/public/reservations/index.php)의 목록·상세가 같은 매핑을 쓰고, [public/service.php](/Users/iseunghyeon/rookies_final/Victim/public/service.php)의 사진과 동영상 메뉴가 같은 사진 6종을 나열한다. 메인 hero와 중간 소개 사진은 [public/index.php](/Users/iseunghyeon/rookies_final/Victim/public/index.php)에 연결되어 있다. [public/about.php](/Users/iseunghyeon/rookies_final/Victim/public/about.php)는 현재 사진이 아니라 기존 `airport.svg`를 사용한다.

다음 구현에서는 상품별 대표 이미지와 보조 이미지, 이미지의 촬영 대상·설명·초점값을 분리한다. 이 변화로 트윈룸 사진을 더블룸·가족형 객실에, 주차장 사진을 렌터카 차종에, 대합실 사진을 회의실에 일괄 적용하는 문제를 정리한다.

## 2. 화면 안에서 사진을 넣을 위치

사진은 장소와 활동을 이해하는 데 도움을 주는 곳에 둔다. 공고번호·마감일·요금·신청 버튼·처리 상태는 사진 밖의 HTML로 표시한다. 신청·결재 화면에서는 이미지가 입력 항목보다 먼저 시선을 가져가지 않도록 한다.

| 이미지 | 화면과 배치 위치 | 우선순위 |
|---|---|---|
| E01 하늘공항 전경 | `/` 첫 화면의 메인 문구 오른쪽 및 배경<br>`/airport.php` 하늘공항 소개의 공항 선택 뒤 하늘공항 요약<br>`/reservations/?kind=항공권` 하늘 출발 상품의 목록 대표 썸네일<br>`/service.php?topic=news-3-2` 사진의 공항 전경 갤러리 | P0 |
| E02 공용 대합실 | `/` ESG 소개의 현재 중단 공공가치 소개 이미지<br>`/about.php` 공사소개의 소개문 옆 기관 분위기 이미지<br>`/service.php?topic=intro-1-1` 공사소개의 사업범위 설명 다음<br>`/service.php?topic=news-3-2` 사진의 대합실 갤러리 | P0 |
| E03 주차장 보행 동선 | `/airport.php#parking` 주차 안내의 요금 계산기 위 주차장 위치·보행 설명<br>`/reservations/?id=5` 하늘공항 단기주차의 목록 및 상세 상단<br>`/reservations/?id=6` 하늘공항 장기주차의 분위기 보조사진<br>`/service.php?topic=news-3-2` 사진의 주차장 갤러리 | P0 |
| E04 실내 작은 음악회 | `/reservations/?id=25` 하늘 작은 음악회의 상품 카드와 상세 상단<br>`/section.php?id=esg` 지역·문화 활동의 대표 문화활동 카드<br>`/service.php?topic=news-3-2` 사진의 문화공연 갤러리 | P0 |
| E05 공항 인근 트윈 객실 | `/reservations/?id=14` 가람 시티 호텔 트윈룸의 상품 카드와 상세 상단<br>`/service.php?topic=news-3-2` 사진의 머무는 공간 갤러리 | P0 |
| E06 가상 해안 산책길 | `/reservations/?id=33` 가람 바다 산책의 상품 카드와 상세 상단<br>`/section.php?id=esg` 지역상생 여행의 지역여행 소개 보조사진<br>`/service.php?topic=news-3-2` 사진의 지역 풍경 갤러리 | P0 |
| N01 가족휴게공간 개선 완료 | `/facilities.php` 가족휴게공간의 시설 상세 첫 사진<br>`/information.php?category=보도자료` 가족휴게공간 재개장 소식의 본문 첫 사진 및 홈 소식 카드<br>`/` 공항의 변화의 사업 완료 대표 카드 | P1 |
| N02 어린이 공항교실 | `/reservations/?id=27` 어린이 공항교실의 목록 카드 및 상세 상단<br>`/service.php?topic=esg-3-2` 사회공헌의 어린이 교육 프로그램 카드 | P1 |
| N03 하늘 회의실 A | `/reservations/?id=29` 하늘 회의실 A의 목록 카드와 상세 상단<br>`/service.php?topic=support-2-3` 임대시설 사용안내의 공용 대관 공간 예시 | P1 |
| N04 하늘 회의실 B | `/reservations/?id=30` 하늘 회의실 B의 목록 카드와 상세 상단 | P1 |
| N05 공용구역 이동지원 안내 | `/airport.php#guide` 이동지원·가족 편의의 안내문 옆 대표 이미지<br>`/reservations/?id=21` 터미널 동행안내의 보조 사진<br>`/reservations/?id=22` 휠체어 이동보조의 목록 카드와 상세 상단 | P1 |
| N06 공용시설 정기점검 | `/facilities.php` 공용시설 관리의 점검 절차 소개<br>`/service.php?topic=esg-3-1` 산업안전보건의 공용구역 안전점검 소개<br>`/portal/` 업무지원 안내의 로그인 전 소개 또는 도움말 | P1 |
| N07 안내데스크 고객상담 | `/customer/` 고객참여 소개의 페이지 첫 안내문 오른쪽<br>`/service.php?topic=participation-2-1` 민원안내의 경로 존재·주제명 확인 후 도움말 보조사진 | P1 |
| N08 지역상생 여행키트 | `/reservations/?id=9` 하늘 트래블 파우치 세트의 상품 카드 및 상세 대표<br>`/reservations/?id=11` 시티 트래블 키트의 분위기 보조사진<br>`/service.php?topic=esg-3-4` 동반성장의 지역상품 소개 | P2 |
| N09 가족형 레지던스 객실 | `/reservations/?id=16` 하늘 패밀리 레지던스의 목록 카드와 상세 상단 | P2 |
| N10 렌터카 인도구역 | `/reservations/?kind=렌터카` 렌터카의 분류 소개 상단<br>`/reservations/?id=17` 시티 컴팩트의 인도 장소 보조사진<br>`/reservations/?id=18` 트래블 세단의 인도 장소 보조사진 | P2 |
| N11 가람공항 전면 외관 | `/airport.php` 공항 선택의 가람공항 카드 및 소개<br>`/service.php?topic=intro-1-1` 운영 공항의 가람공항 요약 카드 | P2 |
| N12 누리공항 출입구 접근 | `/airport.php` 공항 선택의 누리공항 카드 및 소개<br>`/service.php?topic=intro-1-1` 운영 공항의 누리공항 요약 카드 | P2 |

메인 화면의 권장 순서는 기존 E01 hero → 자주 찾는 서비스 → 운항·주차·시설의 짧은 정보 → 공지·입찰·채용 → N01 가족휴게공간 개선 소식과 N02 어린이 공항교실 카드 또는 E04 음악회 카드 → E02 공공가치 소개다. 큰 사진을 연속으로 배치하지 않고 정보·목록 사이에 넣는다. N01 카드와 홈 소식 연결은 새 게시물을 만들 때 확정된 게시물 ID에 연결한다.

신청 상세는 사진과 설명을 본문 왼쪽에, 이용 정보·입력·요금을 오른쪽에 둔다. 모바일에서는 제목·요약·핵심 이용정보를 먼저 보여주고 사진 1장과 신청 양식을 이어서 배치한다. 여러 이미지를 자동으로 넘기는 슬라이드 대신 대표 1장과 필요한 보조 사진만 사용한다.

갤러리는 사진의 주제와 캡션을 제공한다. `동영상` 메뉴에는 실제 재생할 영상이 없으면 사진을 영상처럼 표시하지 않고 “등록된 영상 없음”과 관련 사진 안내를 제공한다. 동영상 제작은 이 사진 계획의 범위에 포함하지 않는다.

## 3. 공통 미술 기준

- **기관과 공간:** 기존 하늘공항의 유리·밝은 돌·참나무·절제된 파란 패브릭을 기준으로 한다. 실용적인 지역 공항과 부속 공공시설의 규모를 유지한다.
- **빛과 색:** 과한 HDR·주황 필터·광택을 피하고 자연광과 중립적인 흰색을 사용한다. 사진에 사이트의 적갈색을 억지로 채우지 않고 제목·버튼에서 기존 색을 사용한다.
- **사람:** 활동과 동선이 중심이다. 실제 인물·기관장의 얼굴·개인 명찰을 참조하지 않는다. 중거리 또는 뒷모습을 기본으로 하고 손·시선·보조기구의 물리적 형태를 검수한다.
- **문구:** 기관명·일시·요금·시설번호·설명은 HTML로 표시한다. 이미지 안에는 한글 간판·가짜 텍스트·로고·워터마크를 생성하지 않는다.
- **장소 연결:** N01과 N06처럼 같은 공간을 표현할 때만 채택 이미지의 소재·배치를 참조한다. 공사 전후를 임의로 만들어 실제 증거처럼 연결하지 않는다.
- **공항 구분:** 가람의 바다 산책, 누리의 숲길 여행 상품은 확인된 콘텐츠다. 이를 근거로 가람공항이 반드시 해안에 있거나 누리공항이 숲에 있다는 입지를 확정하지 않는다. N11·N12는 중립적인 외관·접근 공간을 만들고 공항별로 고정한다.
- **표시:** 정보성 사진에는 구체적인 alt를 두고 가까운 캡션이나 고정 안내에서 AI 생성 가상 이미지임을 알린다. 같은 사진을 장식으로 반복하면 빈 alt로 처리한다.

## 4. 사진으로 만들지 않을 항목

| 항목 | 제작 방법 | 이유와 확인 기준 |
|---|---|---|
| 터미널 층별 지도·주차구역도 | HTML/SVG 도형과 텍스트, 장소 데이터로 직접 작성 | 시설명·층·출입구·우회 동선이 콘텐츠 기준과 일치해야 함. 생성 사진은 위치의 근거가 아님 |
| 조직도 | 부서 관계 데이터 + HTML/CSS | 실제 담당부서와 접근 가능한 연락 경로를 정확히 수정 가능해야 함 |
| 연혁·사업 일정 | HTML 타임라인 | 날짜·기간 변경이 내용에 바로 반영되어야 함 |
| 운항·주차 현황·ESG 실적 | 표·차트 | 수치의 출처·단위·가상 데이터 여부와 갱신 시각을 함께 표시 |
| 입찰공고·규정·서식 | 편집 가능한 본문·표·첨부문서 | 글자가 읽혀야 하고 문서번호·시행일·버전을 관리해야 함 |
| 아이콘·기관 심볼 | 기존 SVG 아이콘 체계를 확장 | 현재 로고·선 두께·색을 유지 |
| 임직원·구직자 정보 | 이름·직무 중심 텍스트 또는 기존 아이콘 | 업무에 필요하지 않은 인물 사진은 추가 제작하지 않음 |

## 5. 제작 순서와 검수

1. **기존 원본의 역할 확정:** E01~E06의 사용 범위를 적용하고 이미지를 잘못 공유하는 상품 매핑을 정리한다. 기존 PNG를 덮어쓰지 않는다.
2. **웹 파생본 준비:** 기존 사진부터 WebP 상세·카드·모바일 크기를 만든다. 얼굴·공간·의자의 의미가 흐려지지 않는지 확인한다.
3. **기준 장면 두 개 제작:** N01 가족휴게공간과 N03 회의실 A를 먼저 생성한다. 같은 공항의 소재·조명·실용적 규모가 맞는지 확인한 뒤 후속 장면의 참조로 사용한다.
4. **의존 장면 제작:** N03을 참고해 N04 회의실 B, N01을 참고해 N06 시설점검을 만든다. N02·N05·N07은 E02의 색감만 참고한다. 서로 다른 장면은 내장 `image_gen`을 장면별 한 번씩 요청한다.
5. **후속 장면 제작:** N08·N09·N10을 필요한 상품에 맞춰 만들고 N11을 채택한 다음 N12가 다른 공항으로 구분되는지 확인한다.
6. **채택과 기록:** 채택하지 않은 결과를 사이트에 연결하지 않는다. 같은 장면을 수정할 때는 한 가지 문제를 지정하고 기존 건축·피사체 등 유지할 조건을 함께 적는다.
7. **배치 검수:** 카드·상세·모바일에서 사진과 제목·설명·정원·공항명이 일치하는지 확인한다. 결과가 불확실한 상품은 관련 없는 사진으로 메우지 않고 사진 없는 정보 카드로 유지한다.

기본 생성 방식은 내장 `image_gen`이다. 별도 API 키를 요구하거나 CLI로 자동 전환하는 계획이 아니다. 로컬 이미지를 참조 또는 편집 대상으로 사용할 때는 먼저 `view_image`로 확인하고, 입력마다 “색감 참조”, “같은 공간 참조”, “편집 대상” 중 역할을 지정한다. 아래 요청문은 생성 지시서이며, 사용한 모델·반환 경로·생성일·성공 결과를 미리 만들어 기록하지 않는다.

원본은 도구가 반환한 실제 경로에서 확인한 뒤 프로젝트의 `docs/media-sources/2026-10-28/`로 복사할 계획이다. 현재 이 경로에 신규 원본이 있다는 뜻은 아니다. 확장자는 실제 반환 형식에 맞추고, 원본의 Git 포함 여부는 용량을 확인해 별도 결정한다. 웹에서 참조하는 최종 파생본은 `public/assets/images/` 아래에 저장하고 기본 PNG 원본과 분리한다. 생성이 실패하거나 내장 도구를 사용할 수 없으면 해당 자산을 미완료로 남기고, 별도 API·유료 스톡·외부 사진 구매로 임의 전환하지 않는다.

## 6. 출력과 접근성 기준

- 비율·해상도는 원하는 구도와 웹 출력의 목표다. 내장 도구의 출력 크기 옵션을 확정하는 값이 아니다. 먼저 가로 16:9 구도를 요청하고 실제 반환 해상도를 확인한다. 작은 원본을 무리하게 확대하지 않는다.
- 기본 상세 1280×720 / 180KiB 이하, 카드 640×360 / 80KiB 이하, 모바일 768×576 / 110KiB 이하를 목표로 한다. E01 hero는 현재 원본 범위 안에서 1600×900 / 280KiB 이하를 목표로 한다.
- 파일명은 대표 상세의 `이름-v1.webp` 또는 기존 파생본 `이름-v2.webp`를 기준으로 카드에 `-card`, 모바일에 `-mobile` 접미사를 붙인다. 예: `haneul-meeting-a-v1.webp`, `haneul-meeting-a-v1-card.webp`, `haneul-meeting-a-v1-mobile.webp`. 자산 JSON의 `variants[].target_path`가 각 출력의 정확한 계획 경로다.
- `srcset`·`sizes` 또는 동등한 선택을 사용해 카드에 큰 원본을 전송하지 않는다. `width`·`height` 또는 `aspect-ratio`를 지정해 이미지 로딩 때 화면이 뛰지 않게 한다.
- 첫 화면 E01 한 장은 지연 로딩하지 않고 우선 불러온다. 아래쪽 카드·갤러리는 지연 로딩한다. 모바일 첫 화면의 이미지 전달량은 E01 모바일 파일 기준 110KiB 내외를 1차 목표로 삼고, 이 수치를 전체 페이지 성능 보증으로 쓰지 않는다.
- 모바일 390px와 데스크톱 1440px에서 검수한다. 글자는 이미지와 겹치지 않거나 충분한 배경 대비를 갖춘다. 자동 크롭으로 얼굴·손·휠체어·8인 회의실의 좌석 관계가 잘리면 초점을 바꾸거나 전체 비율을 유지한다.
- 사진을 링크로 사용할 경우 접근 가능한 이름은 목적지·상품명으로 정한다. 같은 카드의 제목이 이미 링크명을 제공하면 이미지 alt를 중복 낭독하지 않도록 조정한다.
- 누락된 파일은 깨진 이미지 대신 고정된 빈 영역과 상품·시설명 텍스트로 처리한다. N 자산이 생성되기 전에는 “계획 이미지”를 실제 사진처럼 노출하지 않는다.

## 7. 이미지별 제작 지시서

아래 위치·alt·초점·요청문은 구현 시작 시 그대로 참조할 수 있는 계획값이다. 대상 상품 번호는 현재 초기 데이터의 배열 순서와 사이트에서 확인한 id 기준이며, 신규 초기화나 이관 후에는 실제 상품 키로 다시 확인한다. 새 사업 게시물 ID는 생성 후 연결한다.

### E01 하늘공항 전경

- 상태와 순서: 기존 원본 재사용·웹 파생본만 제작 · P0
- 배치: `/` → 첫 화면 → 메인 문구 오른쪽 및 배경 (현재 hero를 유지. 모바일은 문구 아래 독립 이미지); `/airport.php` → 하늘공항 소개 → 공항 선택 뒤 하늘공항 요약; `/reservations/?kind=항공권` → 하늘 출발 상품 → 목록 대표 썸네일; `/service.php?topic=news-3-2` → 사진 → 공항 전경 갤러리.
- 목적과 재사용 범위: 메인과 하늘공항 소개·하늘 출발 항공권의 대표 이미지에만 사용. 가람·누리의 실제 전경처럼 재사용하지 않음.
- 원본: `public/assets/images/airport-hero.png` (1672×941).
- 웹 대표 파일: `public/assets/images/airport-hero-v2.webp`. hero 1600×900 / 280KiB 이하 목표, mobile 768×576 / 110KiB 이하 목표.
- 구도·모바일: 16:9 웹 파생 구도; source 원본 비율 보존. 기준 초점 `object-position: 63% 60%`. 4:3로 자를 때 focal_point 중심. 중요 장면 손실 시 16:9 전체를 보여주고 주변 여백 허용.
- 대체텍스트: “터미널과 관제탑, 항공기가 어우러진 가상 하늘공항 전경”. 같은 내용을 바로 옆에서 설명하는 장식용 중복 썸네일은 빈 alt로 처리한다.
- 참조 역할: 추가 입력 이미지 없음. 현재 원본 자체를 보존해 사용.

### E02 공용 대합실

- 상태와 순서: 기존 원본 재사용·웹 파생본만 제작 · P0
- 배치: `/` → ESG 소개 → 현재 중단 공공가치 소개 이미지; `/about.php` → 공사소개 → 소개문 옆 기관 분위기 이미지 (기존 SVG 유지 여부는 화면 검토 후 결정); `/service.php?topic=intro-1-1` → 공사소개 → 사업범위 설명 다음; `/service.php?topic=news-3-2` → 사진 → 대합실 갤러리.
- 목적과 재사용 범위: 일반 대합실·기관 소개의 분위기 사진. 회의실·이동지원·면세품을 설명하는 상품 사진으로 사용하지 않음.
- 원본: `public/assets/images/airport-interior.png` (1672×941).
- 웹 대표 파일: `public/assets/images/airport-interior-v2.webp`. detail 1280×720 / 180KiB 이하 목표, card 640×360 / 80KiB 이하 목표, mobile 768×576 / 110KiB 이하 목표.
- 구도·모바일: 16:9 웹 파생 구도; source 원본 비율 보존. 기준 초점 `object-position: 55% 55%`. 4:3로 자를 때 focal_point 중심. 중요 장면 손실 시 16:9 전체를 보여주고 주변 여백 허용.
- 대체텍스트: “나무 좌석과 큰 창, 보행 통로가 있는 가상 하늘공항 대합실”. 같은 내용을 바로 옆에서 설명하는 장식용 중복 썸네일은 빈 alt로 처리한다.
- 참조 역할: 추가 입력 이미지 없음. 현재 원본 자체를 보존해 사용.

### E03 주차장 보행 동선

- 상태와 순서: 기존 원본 재사용·웹 파생본만 제작 · P0
- 배치: `/airport.php#parking` → 주차 안내 → 요금 계산기 위 주차장 위치·보행 설명; `/reservations/?id=5` → 하늘공항 단기주차 → 목록 및 상세 상단; `/reservations/?id=6` → 하늘공항 장기주차 → 분위기 보조사진 (실제 B구역 배치는 별도 코드 도면); `/service.php?topic=news-3-2` → 사진 → 주차장 갤러리.
- 목적과 재사용 범위: 하늘공항 주차 안내·주차 상품. 렌터카 차종 사진이나 가람·누리 주차장 실경으로 사용하지 않음.
- 원본: `public/assets/images/airport-parking.png` (1672×941).
- 웹 대표 파일: `public/assets/images/airport-parking-v2.webp`. detail 1280×720 / 180KiB 이하 목표, card 640×360 / 80KiB 이하 목표, mobile 768×576 / 110KiB 이하 목표.
- 구도·모바일: 16:9 웹 파생 구도; source 원본 비율 보존. 기준 초점 `object-position: 48% 59%`. 4:3로 자를 때 focal_point 중심. 중요 장면 손실 시 16:9 전체를 보여주고 주변 여백 허용.
- 대체텍스트: “가상 하늘공항 터미널 앞 주차장과 분리된 보행 통로”. 같은 내용을 바로 옆에서 설명하는 장식용 중복 썸네일은 빈 alt로 처리한다.
- 참조 역할: 추가 입력 이미지 없음. 현재 원본 자체를 보존해 사용.

### E04 실내 작은 음악회

- 상태와 순서: 기존 원본 재사용·웹 파생본만 제작 · P0
- 배치: `/reservations/?id=25` → 하늘 작은 음악회 → 상품 카드와 상세 상단; `/section.php?id=esg` → 지역·문화 활동 → 대표 문화활동 카드; `/service.php?topic=news-3-2` → 사진 → 문화공연 갤러리.
- 목적과 재사용 범위: 하늘 작은 음악회·문화공간 소개. 어린이 교실·워크숍의 활동 사진으로 사용하지 않음.
- 원본: `public/assets/images/airport-culture.png` (1672×941).
- 웹 대표 파일: `public/assets/images/airport-culture-v2.webp`. detail 1280×720 / 180KiB 이하 목표, card 640×360 / 80KiB 이하 목표, mobile 768×576 / 110KiB 이하 목표.
- 구도·모바일: 16:9 웹 파생 구도; source 원본 비율 보존. 기준 초점 `object-position: 43% 49%`. 4:3로 자를 때 focal_point 중심. 중요 장면 손실 시 16:9 전체를 보여주고 주변 여백 허용.
- 대체텍스트: “가상 하늘공항 공용 문화공간에서 현악 연주를 듣는 방문객”. 같은 내용을 바로 옆에서 설명하는 장식용 중복 썸네일은 빈 alt로 처리한다.
- 참조 역할: 추가 입력 이미지 없음. 현재 원본 자체를 보존해 사용.

### E05 공항 인근 트윈 객실

- 상태와 순서: 기존 원본 재사용·웹 파생본만 제작 · P0
- 배치: `/reservations/?id=14` → 가람 시티 호텔 트윈룸 → 상품 카드와 상세 상단 (가상 실내 예시이며 창밖을 실제 가람공항 위치 근거로 사용하지 않음); `/service.php?topic=news-3-2` → 사진 → 머무는 공간 갤러리.
- 목적과 재사용 범위: 트윈룸 상품의 대표 이미지로만. 더블룸·가족형 레지던스 사진으로 사용하지 않음.
- 원본: `public/assets/images/airport-hotel.png` (1672×941).
- 웹 대표 파일: `public/assets/images/airport-hotel-v2.webp`. detail 1280×720 / 180KiB 이하 목표, card 640×360 / 80KiB 이하 목표, mobile 768×576 / 110KiB 이하 목표.
- 구도·모바일: 16:9 웹 파생 구도; source 원본 비율 보존. 기준 초점 `object-position: 61% 58%`. 4:3로 자를 때 focal_point 중심. 중요 장면 손실 시 16:9 전체를 보여주고 주변 여백 허용.
- 대체텍스트: “침대 두 개와 창가 의자가 있는 가상의 트윈 객실”. 같은 내용을 바로 옆에서 설명하는 장식용 중복 썸네일은 빈 alt로 처리한다.
- 참조 역할: 추가 입력 이미지 없음. 현재 원본 자체를 보존해 사용.

### E06 가상 해안 산책길

- 상태와 순서: 기존 원본 재사용·웹 파생본만 제작 · P0
- 배치: `/reservations/?id=33` → 가람 바다 산책 → 상품 카드와 상세 상단; `/section.php?id=esg` → 지역상생 여행 → 지역여행 소개 보조사진; `/service.php?topic=news-3-2` → 사진 → 지역 풍경 갤러리.
- 목적과 재사용 범위: 가람 바다 산책·지역여행 소개. 누리 숲길이나 공항 외관 사진으로 사용하지 않음.
- 원본: `public/assets/images/airport-coast.png` (1672×940).
- 웹 대표 파일: `public/assets/images/airport-coast-v2.webp`. detail 1280×720 / 180KiB 이하 목표, card 640×360 / 80KiB 이하 목표, mobile 768×576 / 110KiB 이하 목표.
- 구도·모바일: 16:9 웹 파생 구도; source 원본 비율 보존. 기준 초점 `object-position: 41% 58%`. 4:3로 자를 때 focal_point 중심. 중요 장면 손실 시 16:9 전체를 보여주고 주변 여백 허용.
- 대체텍스트: “소나무와 바다가 이어지는 가상의 해안 산책길”. 같은 내용을 바로 옆에서 설명하는 장식용 중복 썸네일은 빈 alt로 처리한다.
- 참조 역할: 추가 입력 이미지 없음. 현재 원본 자체를 보존해 사용.

### N01 가족휴게공간 개선 완료

- 상태와 순서: 신규 생성 계획 · P1
- 배치: `/facilities.php` → 가족휴게공간 → 시설 상세 첫 사진 (개선사업 상세는 새 항목으로 연결할 계획); `/information.php?category=보도자료` → 가족휴게공간 재개장 소식 → 본문 첫 사진 및 홈 소식 카드 (새 게시물 ID는 DB 작성 후 연결); `/` → 공항의 변화 → 사업 완료 대표 카드.
- 목적과 재사용 범위: 같은 개선사업의 완료 소식·시설 안내·홈 소식 카드에 공유. 공사 전·실제 작업 증거로 사용하지 않음.
- 원본: 아직 없음. 생성 도구 반환 경로를 실제 결과로 기록한 다음 `docs/media-sources/2026-10-28/n01-haneul-family-lounge-v1.png`에 채택 원본을 보관할 계획.
- 웹 대표 파일: `public/assets/images/haneul-family-lounge-v1.webp`. detail 1280×720 / 180KiB 이하 목표, card 640×360 / 80KiB 이하 목표, mobile 768×576 / 110KiB 이하 목표.
- 구도·모바일: 가로 16:9 구도 요청; 반환 해상도 확인 후 웹 파생본 제작. 기준 초점 `object-position: 50% 58%`. 중앙 70% 안에 핵심 피사체 배치. 4:3 자르기에서 손·얼굴·휠체어·좌석의 의미가 잘리면 초점 조정 또는 16:9 전체 노출.
- 대체텍스트: “나무 좌석과 낮은 테이블, 유모차 대기 공간을 갖춘 가상 가족휴게공간”. 같은 내용을 바로 옆에서 설명하는 장식용 중복 썸네일은 빈 alt로 처리한다.
- 참조 역할: E02: reference image — 소재·채광·색감만 참고. 대합실 구조를 그대로 복제하지 않음.

내장 이미지 도구에 사용할 요청문:

```text
Use case: photorealistic-natural. Create one standalone editorial photograph for the fictional Haneul Airport Corporation training website, not an actual airport or documented event. Match a restrained public institution visual language: natural daylight, neutral whites, pale oak, soft blue accents, clean usable public spaces, believable regional-airport scale, realistic materials and anatomy. Do not render letters, numbers, logos, company badges, aircraft liveries, license plates, watermarks, UI, borders, collages, or embedded headlines. All titles, dates, prices, capacity labels and explanatory notices will be HTML outside the image. Aim for a landscape 16:9 composition with the subject inside the central 70 percent and room for a 4:3 mobile crop.

Primary request: show the newly improved family rest area on the second floor of fictional Haneul Airport's public terminal. Include pale oak modular seats, a low round family table, a clear unobstructed aisle, a modest stroller waiting bay and one leafy planter; keep the room empty so its layout is clear. Reference image E02 supplies only the daylight, oak and stone palette, not its exact floor plan. Frame from a public doorway at normal eye height, with seating near the center and clear circulation visible on the right. Calm, useful and everyday rather than luxury-hotel styling. This is a proposed completion illustration, not before/after documentation.
```

### N02 어린이 공항교실

- 상태와 순서: 신규 생성 계획 · P1
- 배치: `/reservations/?id=27` → 어린이 공항교실 → 목록 카드 및 상세 상단; `/service.php?topic=esg-3-2` → 사회공헌 → 어린이 교육 프로그램 카드.
- 메인 연결: `/`의 어린이 공항교실 카드에 사용하고 상품 id27로 연결한다. 음악회 카드의 E04와 프로그램을 구분한다.
- 목적과 재사용 범위: 어린이 공항교실(id27)과 그 프로그램 안내에만. 음악회·실제 관제실 체험처럼 쓰지 않음.
- 원본: 아직 없음. 생성 도구 반환 경로를 실제 결과로 기록한 다음 `docs/media-sources/2026-10-28/n02-haneul-airport-classroom-v1.png`에 채택 원본을 보관할 계획.
- 웹 대표 파일: `public/assets/images/haneul-airport-classroom-v1.webp`. detail 1280×720 / 180KiB 이하 목표, card 640×360 / 80KiB 이하 목표, mobile 768×576 / 110KiB 이하 목표.
- 구도·모바일: 가로 16:9 구도 요청; 반환 해상도 확인 후 웹 파생본 제작. 기준 초점 `object-position: 50% 55%`. 중앙 70% 안에 핵심 피사체 배치. 4:3 자르기에서 손·얼굴·휠체어·좌석의 의미가 잘리면 초점 조정 또는 16:9 전체 노출.
- 대체텍스트: “가상 공항교육실에서 모형 비행기와 안내 자료로 공항 서비스를 배우는 어린이들”. 같은 내용을 바로 옆에서 설명하는 장식용 중복 썸네일은 빈 alt로 처리한다.
- 참조 역할: E02: reference image — 목재·중립색의 공공시설 분위기만 참고.

내장 이미지 도구에 사용할 요청문:

```text
Use case: photorealistic-natural. Create one standalone editorial photograph for the fictional Haneul Airport Corporation training website, not an actual airport or documented event. Match a restrained public institution visual language: natural daylight, neutral whites, pale oak, soft blue accents, clean usable public spaces, believable regional-airport scale, realistic materials and anatomy. Do not render letters, numbers, logos, company badges, aircraft liveries, license plates, watermarks, UI, borders, collages, or embedded headlines. All titles, dates, prices, capacity labels and explanatory notices will be HTML outside the image. Aim for a landscape 16:9 composition with the subject inside the central 70 percent and room for a 4:3 mobile crop.

Primary request: a fictional children's airport service learning workshop inside a small public education classroom. Show one adult instructor and a small group of children from a respectful middle distance, using a large simple toy airplane and unlabeled tactile learning pieces on a low table. No close-up identifiable portrait, no personal paperwork, no access to airside or real controls. Reference E02 only for warm oak, neutral stone and daylight. Children and instructor are engaged in a believable hands-on lesson; keep all hands natural and the main activity centered. Provide clear circulation and a modest classroom setting, not a theatrical staged advertisement.
```

### N03 하늘 회의실 A

- 상태와 순서: 신규 생성 계획 · P1
- 배치: `/reservations/?id=29` → 하늘 회의실 A → 목록 카드와 상세 상단; `/service.php?topic=support-2-3` → 임대시설 사용안내 → 공용 대관 공간 예시.
- 목적과 재사용 범위: 하늘 회의실 A(id29) 전용. 회의실 B·30인 홀의 실내로 공유하지 않음.
- 원본: 아직 없음. 생성 도구 반환 경로를 실제 결과로 기록한 다음 `docs/media-sources/2026-10-28/n03-haneul-meeting-a-v1.png`에 채택 원본을 보관할 계획.
- 웹 대표 파일: `public/assets/images/haneul-meeting-a-v1.webp`. detail 1280×720 / 180KiB 이하 목표, card 640×360 / 80KiB 이하 목표, mobile 768×576 / 110KiB 이하 목표.
- 구도·모바일: 가로 16:9 구도 요청; 반환 해상도 확인 후 웹 파생본 제작. 기준 초점 `object-position: 50% 55%`. 중앙 70% 안에 핵심 피사체 배치. 4:3 자르기에서 손·얼굴·휠체어·좌석의 의미가 잘리면 초점 조정 또는 16:9 전체 노출.
- 대체텍스트: “8인용 회의 테이블과 의자를 갖춘 가상 하늘 회의실 A”. 같은 내용을 바로 옆에서 설명하는 장식용 중복 썸네일은 빈 alt로 처리한다.
- 참조 역할: E02: reference image — 공항 부속 공용공간의 목재·채광 톤만 참고.

내장 이미지 도구에 사용할 요청문:

```text
Use case: photorealistic-natural. Create one standalone editorial photograph for the fictional Haneul Airport Corporation training website, not an actual airport or documented event. Match a restrained public institution visual language: natural daylight, neutral whites, pale oak, soft blue accents, clean usable public spaces, believable regional-airport scale, realistic materials and anatomy. Do not render letters, numbers, logos, company badges, aircraft liveries, license plates, watermarks, UI, borders, collages, or embedded headlines. All titles, dates, prices, capacity labels and explanatory notices will be HTML outside the image. Aim for a landscape 16:9 composition with the subject inside the central 70 percent and room for a 4:3 mobile crop.

Primary request: an empty practical eight-seat meeting room A in fictional Haneul Airport support center. One rectangular pale oak table with eight simple chairs, a blank wall display, soft daylight and an uncluttered side aisle. Reference E02 only for material and color continuity. Photograph from one doorway with a straight vertical perspective; all eight chair positions should be understandable, and the table should remain inside a central mobile crop. The room is a bookable public support-center meeting room, not a terminal lounge, luxury boardroom or restricted operations center. Avoid tiny illegible screen content and excessive decorative objects.
```

### N04 하늘 회의실 B

- 상태와 순서: 신규 생성 계획 · P1
- 배치: `/reservations/?id=30` → 하늘 회의실 B → 목록 카드와 상세 상단.
- 목적과 재사용 범위: 하늘 회의실 B(id30) 전용. A 사진을 단순 확대·반전한 이미지 금지.
- 원본: 아직 없음. 생성 도구 반환 경로를 실제 결과로 기록한 다음 `docs/media-sources/2026-10-28/n04-haneul-meeting-b-v1.png`에 채택 원본을 보관할 계획.
- 웹 대표 파일: `public/assets/images/haneul-meeting-b-v1.webp`. detail 1280×720 / 180KiB 이하 목표, card 640×360 / 80KiB 이하 목표, mobile 768×576 / 110KiB 이하 목표.
- 구도·모바일: 가로 16:9 구도 요청; 반환 해상도 확인 후 웹 파생본 제작. 기준 초점 `object-position: 50% 55%`. 중앙 70% 안에 핵심 피사체 배치. 4:3 자르기에서 손·얼굴·휠체어·좌석의 의미가 잘리면 초점 조정 또는 16:9 전체 노출.
- 대체텍스트: “16인 규모의 모듈형 테이블과 발표 공간이 있는 가상 하늘 회의실 B”. 같은 내용을 바로 옆에서 설명하는 장식용 중복 썸네일은 빈 alt로 처리한다.
- 참조 역할: N03: reference image — N03 채택본 제작 후 동일 지원센터의 소재·채광 참고. 편집 대상이 아님.

내장 이미지 도구에 사용할 요청문:

```text
Use case: photorealistic-natural. Create one standalone editorial photograph for the fictional Haneul Airport Corporation training website, not an actual airport or documented event. Match a restrained public institution visual language: natural daylight, neutral whites, pale oak, soft blue accents, clean usable public spaces, believable regional-airport scale, realistic materials and anatomy. Do not render letters, numbers, logos, company badges, aircraft liveries, license plates, watermarks, UI, borders, collages, or embedded headlines. All titles, dates, prices, capacity labels and explanatory notices will be HTML outside the image. Aim for a landscape 16:9 composition with the subject inside the central 70 percent and room for a 4:3 mobile crop.

Primary request: an empty sixteen-person meeting room B in the same fictional airport support center as approved reference N03. Use its oak, neutral walls and daylight as a reference only, not an edit target. Make B visibly larger, with modular tables in two tidy rows providing sixteen seating positions, a clear central or side aisle and a small front presentation area with a blank display. Camera is at the back corner at eye level, with realistic room proportions and straight architectural lines. Keep the tables and front area within the central crop. Functional regional-airport meeting space, not a grand conference hall or operations center.
```

### N05 공용구역 이동지원 안내

- 상태와 순서: 신규 생성 계획 · P1
- 배치: `/airport.php#guide` → 이동지원·가족 편의 → 안내문 옆 대표 이미지; `/reservations/?id=21` → 터미널 동행안내 → 보조 사진; `/reservations/?id=22` → 휠체어 이동보조 → 목록 카드와 상세 상단.
- 목적과 재사용 범위: 하늘공항 이동지원 상품·이용안내. 가람·누리 현장이나 의료 서비스 실적으로 표현하지 않음.
- 원본: 아직 없음. 생성 도구 반환 경로를 실제 결과로 기록한 다음 `docs/media-sources/2026-10-28/n05-haneul-accessibility-support-v1.png`에 채택 원본을 보관할 계획.
- 웹 대표 파일: `public/assets/images/haneul-accessibility-support-v1.webp`. detail 1280×720 / 180KiB 이하 목표, card 640×360 / 80KiB 이하 목표, mobile 768×576 / 110KiB 이하 목표.
- 구도·모바일: 가로 16:9 구도 요청; 반환 해상도 확인 후 웹 파생본 제작. 기준 초점 `object-position: 50% 56%`. 중앙 70% 안에 핵심 피사체 배치. 4:3 자르기에서 손·얼굴·휠체어·좌석의 의미가 잘리면 초점 조정 또는 16:9 전체 노출.
- 대체텍스트: “가상 공항 공용 통로에서 안내 직원과 휠체어 이용자가 이동 경로를 확인하는 모습”. 같은 내용을 바로 옆에서 설명하는 장식용 중복 썸네일은 빈 alt로 처리한다.
- 참조 역할: E02: reference image — 공용 대합실의 소재·채광·시각적 연속성.

내장 이미지 도구에 사용할 요청문:

```text
Use case: photorealistic-natural. Create one standalone editorial photograph for the fictional Haneul Airport Corporation training website, not an actual airport or documented event. Match a restrained public institution visual language: natural daylight, neutral whites, pale oak, soft blue accents, clean usable public spaces, believable regional-airport scale, realistic materials and anatomy. Do not render letters, numbers, logos, company badges, aircraft liveries, license plates, watermarks, UI, borders, collages, or embedded headlines. All titles, dates, prices, capacity labels and explanatory notices will be HTML outside the image. Aim for a landscape 16:9 composition with the subject inside the central 70 percent and room for a 4:3 mobile crop.

Primary request: a respectful everyday scene in a fictional airport public concourse. A plain-uniform assistance staff member and an adult wheelchair user are paused side by side, discussing a clear public route at equal eye level; a companion may stand slightly behind. Show a wide, unobstructed path and an elevator entrance in the background without readable signage. Reference E02 for daylight, oak and stone only. The wheelchair, hands and interaction must be physically credible. No medical treatment, distress, identity paperwork, visible diagnosis, staged helplessness, restricted checkpoint or security equipment. Use a middle-distance editorial composition with people and route centered.
```

### N06 공용시설 정기점검

- 상태와 순서: 신규 생성 계획 · P1
- 배치: `/facilities.php` → 공용시설 관리 → 점검 절차 소개; `/service.php?topic=esg-3-1` → 산업안전보건 → 공용구역 안전점검 소개; `/portal/` → 업무지원 안내 → 로그인 전 소개 또는 도움말 (실제 제출 보고서의 증빙 이미지에 자동 첨부하지 않음).
- 작업 상세 연결: `/portal/job.php`에서 배정 작업 ID를 확정한 뒤 도움말·현장 참고 영역에 사용한다. 실제 제출·승인 증빙 첨부로 자동 전환하지 않는다.
- 목적과 재사용 범위: 시설관리 직무 소개·협력업무 안내의 설명 사진. 실제 승인 증빙이나 공사 전 현장기록으로 저장하지 않음.
- 원본: 아직 없음. 생성 도구 반환 경로를 실제 결과로 기록한 다음 `docs/media-sources/2026-10-28/n06-haneul-public-facility-inspection-v1.png`에 채택 원본을 보관할 계획.
- 웹 대표 파일: `public/assets/images/haneul-public-facility-inspection-v1.webp`. detail 1280×720 / 180KiB 이하 목표, card 640×360 / 80KiB 이하 목표, mobile 768×576 / 110KiB 이하 목표.
- 구도·모바일: 가로 16:9 구도 요청; 반환 해상도 확인 후 웹 파생본 제작. 기준 초점 `object-position: 52% 54%`. 중앙 70% 안에 핵심 피사체 배치. 4:3 자르기에서 손·얼굴·휠체어·좌석의 의미가 잘리면 초점 조정 또는 16:9 전체 노출.
- 대체텍스트: “가상 공항 공용 휴게공간에서 시설 상태를 확인하는 점검 담당자 두 명”. 같은 내용을 바로 옆에서 설명하는 장식용 중복 썸네일은 빈 alt로 처리한다.
- 참조 역할: N01: reference image — N01 채택본 제작 후 같은 휴게공간의 소재·배치만 참고.

내장 이미지 도구에 사용할 요청문:

```text
Use case: photorealistic-natural. Create one standalone editorial photograph for the fictional Haneul Airport Corporation training website, not an actual airport or documented event. Match a restrained public institution visual language: natural daylight, neutral whites, pale oak, soft blue accents, clean usable public spaces, believable regional-airport scale, realistic materials and anatomy. Do not render letters, numbers, logos, company badges, aircraft liveries, license plates, watermarks, UI, borders, collages, or embedded headlines. All titles, dates, prices, capacity labels and explanatory notices will be HTML outside the image. Aim for a landscape 16:9 composition with the subject inside the central 70 percent and room for a 4:3 mobile crop.

Primary request: two fictional facility staff calmly inspecting seating and a wall fitting in an airport's public family rest area. Reference approved N01 only for room materials and layout. They wear simple appropriate work clothing and plain safety vests; one visually checks a fixture while the other records a note on an unreadable tablet. The work is at normal standing height with no hazardous ladder scene, live electrical equipment or obstruction to passengers. Center the staff and inspected fixture, use realistic hands and tablet edges. This illustrates a normal inspection procedure, not a real dated incident, certified safety outcome or technical security installation.
```

### N07 안내데스크 고객상담

- 상태와 순서: 신규 생성 계획 · P1
- 배치: `/customer/` → 고객참여 소개 → 페이지 첫 안내문 오른쪽; `/service.php?topic=participation-2-1` → 민원안내 → 도움말 보조사진 (현재 topic과 민원안내 제목을 소스에서 확인).
- 목적과 재사용 범위: 고객참여 소개·FAQ·상담 절차. 실제 민원인 사례나 개별 문의 내용 사진으로 사용하지 않음.
- 원본: 아직 없음. 생성 도구 반환 경로를 실제 결과로 기록한 다음 `docs/media-sources/2026-10-28/n07-haneul-customer-desk-v1.png`에 채택 원본을 보관할 계획.
- 웹 대표 파일: `public/assets/images/haneul-customer-desk-v1.webp`. detail 1280×720 / 180KiB 이하 목표, card 640×360 / 80KiB 이하 목표, mobile 768×576 / 110KiB 이하 목표.
- 구도·모바일: 가로 16:9 구도 요청; 반환 해상도 확인 후 웹 파생본 제작. 기준 초점 `object-position: 50% 56%`. 중앙 70% 안에 핵심 피사체 배치. 4:3 자르기에서 손·얼굴·휠체어·좌석의 의미가 잘리면 초점 조정 또는 16:9 전체 노출.
- 대체텍스트: “가상 공항 안내데스크에서 직원과 방문객이 이용 안내를 나누는 모습”. 같은 내용을 바로 옆에서 설명하는 장식용 중복 썸네일은 빈 alt로 처리한다.
- 참조 역할: E02: reference image — 공용 대합실과 같은 중립색·목재·채광.

내장 이미지 도구에 사용할 요청문:

```text
Use case: photorealistic-natural. Create one standalone editorial photograph for the fictional Haneul Airport Corporation training website, not an actual airport or documented event. Match a restrained public institution visual language: natural daylight, neutral whites, pale oak, soft blue accents, clean usable public spaces, believable regional-airport scale, realistic materials and anatomy. Do not render letters, numbers, logos, company badges, aircraft liveries, license plates, watermarks, UI, borders, collages, or embedded headlines. All titles, dates, prices, capacity labels and explanatory notices will be HTML outside the image. Aim for a landscape 16:9 composition with the subject inside the central 70 percent and room for a 4:3 mobile crop.

Primary request: a fictional airport information desk in the public arrivals hall. One plain-uniform staff member and one adult visitor have a friendly, matter-of-fact conversation across a low accessible desk. Show a clean counter, a small blank-screen monitor facing away, and open public circulation behind them. Reference E02 for the terminal material palette and daylight only. The people should be at a natural middle distance, with no exaggerated advertising smile, identifying documents, boarding passes, payment card, readable screen content or personal data. Keep both participants and the accessible counter in the central 70 percent for mobile cropping.
```

### N08 지역상생 여행키트

- 상태와 순서: 신규 생성 계획 · P2
- 배치: `/reservations/?id=9` → 하늘 트래블 파우치 세트 → 상품 카드 및 상세 대표; `/reservations/?id=11` → 시티 트래블 키트 → 분위기 보조사진 (실제 세트 구성은 HTML 표로 구분); `/service.php?topic=esg-3-4` → 동반성장 → 지역상품 소개.
- 목적과 재사용 범위: 트래블 파우치 세트(id9)·시티 트래블 키트(id11)·지역상생 안내. 차 선물세트나 노트 상품의 정확한 제품사진으로 사용하지 않음.
- 원본: 아직 없음. 생성 도구 반환 경로를 실제 결과로 기록한 다음 `docs/media-sources/2026-10-28/n08-haneul-local-travel-kit-v1.png`에 채택 원본을 보관할 계획.
- 웹 대표 파일: `public/assets/images/haneul-local-travel-kit-v1.webp`. detail 1280×720 / 180KiB 이하 목표, card 640×360 / 80KiB 이하 목표, mobile 768×576 / 110KiB 이하 목표.
- 구도·모바일: 가로 16:9 구도 요청; 반환 해상도 확인 후 웹 파생본 제작. 기준 초점 `object-position: 50% 60%`. 중앙 70% 안에 핵심 피사체 배치. 4:3 자르기에서 손·얼굴·휠체어·좌석의 의미가 잘리면 초점 조정 또는 16:9 전체 노출.
- 대체텍스트: “가상 지역상생 매장의 나무 진열대에 놓인 무표기 여행 파우치와 소품”. 같은 내용을 바로 옆에서 설명하는 장식용 중복 썸네일은 빈 alt로 처리한다.
- 참조 역할: E02: reference image — 공용 상업공간의 목재·중립색 분위기만 참고.

내장 이미지 도구에 사용할 요청문:

```text
Use case: photorealistic-natural. Create one standalone editorial photograph for the fictional Haneul Airport Corporation training website, not an actual airport or documented event. Match a restrained public institution visual language: natural daylight, neutral whites, pale oak, soft blue accents, clean usable public spaces, believable regional-airport scale, realistic materials and anatomy. Do not render letters, numbers, logos, company badges, aircraft liveries, license plates, watermarks, UI, borders, collages, or embedded headlines. All titles, dates, prices, capacity labels and explanatory notices will be HTML outside the image. Aim for a landscape 16:9 composition with the subject inside the central 70 percent and room for a 4:3 mobile crop.

Primary request: a realistic small product display in a fictional regional airport's local collaboration shop. On a pale oak counter, arrange one coordinated unbranded travel pouch set and a few simple travel organizer accessories in neutral fabric and muted blue. Background shelves are softly out of focus, suggesting a modest community retail corner. Reference E02 only for oak and daylight. Use a medium product-focused editorial photograph, not a collage, luxury advertisement or exact depiction of a real retailer. No labels, brand marks, prices, packaging text or readable barcodes. The pouch set remains centered for both wide detail and mobile crops.
```

### N09 가족형 레지던스 객실

- 상태와 순서: 신규 생성 계획 · P2
- 배치: `/reservations/?id=16` → 하늘 패밀리 레지던스 → 목록 카드와 상세 상단.
- 목적과 재사용 범위: 하늘 패밀리 레지던스(id16) 전용. 기존 E05 트윈룸과 분리.
- 원본: 아직 없음. 생성 도구 반환 경로를 실제 결과로 기록한 다음 `docs/media-sources/2026-10-28/n09-haneul-family-residence-v1.png`에 채택 원본을 보관할 계획.
- 웹 대표 파일: `public/assets/images/haneul-family-residence-v1.webp`. detail 1280×720 / 180KiB 이하 목표, card 640×360 / 80KiB 이하 목표, mobile 768×576 / 110KiB 이하 목표.
- 구도·모바일: 가로 16:9 구도 요청; 반환 해상도 확인 후 웹 파생본 제작. 기준 초점 `object-position: 50% 56%`. 중앙 70% 안에 핵심 피사체 배치. 4:3 자르기에서 손·얼굴·휠체어·좌석의 의미가 잘리면 초점 조정 또는 16:9 전체 노출.
- 대체텍스트: “침실과 작은 거실이 함께 있는 가상의 가족형 레지던스 객실”. 같은 내용을 바로 옆에서 설명하는 장식용 중복 썸네일은 빈 alt로 처리한다.
- 참조 역할: E05: reference image — 중립색·참나무·파란 패브릭의 숙박 색감만 참고. 트윈룸 구조 복제 금지.

내장 이미지 도구에 사용할 요청문:

```text
Use case: photorealistic-natural. Create one standalone editorial photograph for the fictional Haneul Airport Corporation training website, not an actual airport or documented event. Match a restrained public institution visual language: natural daylight, neutral whites, pale oak, soft blue accents, clean usable public spaces, believable regional-airport scale, realistic materials and anatomy. Do not render letters, numbers, logos, company badges, aircraft liveries, license plates, watermarks, UI, borders, collages, or embedded headlines. All titles, dates, prices, capacity labels and explanatory notices will be HTML outside the image. Aim for a landscape 16:9 composition with the subject inside the central 70 percent and room for a 4:3 mobile crop.

Primary request: an empty family residence suite near a fictional regional airport. Show a distinct sleeping zone and a modest shared sitting area with a sofa, a low table and a small kitchenette visible through an open partition. Reference E05 only for its pale oak, neutral textiles and muted blue accents; do not reproduce its twin-bed layout. Frame from a natural corner so the family-use space is clear and can survive a central 4:3 crop. Normal comfortable accommodation, not an oversized luxury penthouse. No people, hotel brands, minibar labels, readable notices or specific landmark outside the window.
```

### N10 렌터카 인도구역

- 상태와 순서: 신규 생성 계획 · P2
- 배치: `/reservations/?kind=렌터카` → 렌터카 → 분류 소개 상단; `/reservations/?id=17` → 시티 컴팩트 → 인도 장소 보조사진; `/reservations/?id=18` → 트래블 세단 → 인도 장소 보조사진.
- 목적과 재사용 범위: 하늘공항 렌터카센터의 인도 절차 설명. 특정 소형차·SUV·전기차의 확정 차종사진으로 일괄 사용하지 않음.
- 원본: 아직 없음. 생성 도구 반환 경로를 실제 결과로 기록한 다음 `docs/media-sources/2026-10-28/n10-haneul-rental-pickup-v1.png`에 채택 원본을 보관할 계획.
- 웹 대표 파일: `public/assets/images/haneul-rental-pickup-v1.webp`. detail 1280×720 / 180KiB 이하 목표, card 640×360 / 80KiB 이하 목표, mobile 768×576 / 110KiB 이하 목표.
- 구도·모바일: 가로 16:9 구도 요청; 반환 해상도 확인 후 웹 파생본 제작. 기준 초점 `object-position: 50% 58%`. 중앙 70% 안에 핵심 피사체 배치. 4:3 자르기에서 손·얼굴·휠체어·좌석의 의미가 잘리면 초점 조정 또는 16:9 전체 노출.
- 대체텍스트: “가상 렌터카 인도구역의 무표기 승용차와 보행 통로”. 같은 내용을 바로 옆에서 설명하는 장식용 중복 썸네일은 빈 alt로 처리한다.
- 참조 역할: E03: reference image — 하늘공항 터미널 앞 소재·채광·지상 접근환경만 참고.

내장 이미지 도구에 사용할 요청문:

```text
Use case: photorealistic-natural. Create one standalone editorial photograph for the fictional Haneul Airport Corporation training website, not an actual airport or documented event. Match a restrained public institution visual language: natural daylight, neutral whites, pale oak, soft blue accents, clean usable public spaces, believable regional-airport scale, realistic materials and anatomy. Do not render letters, numbers, logos, company badges, aircraft liveries, license plates, watermarks, UI, borders, collages, or embedded headlines. All titles, dates, prices, capacity labels and explanatory notices will be HTML outside the image. Aim for a landscape 16:9 composition with the subject inside the central 70 percent and room for a 4:3 mobile crop.

Primary request: a fictional regional airport rental-car pickup area, clearly separate from an ordinary long-stay parking lot. Show two unbranded neutral passenger cars in a few orderly pickup bays beside a covered pedestrian route and a modest rental service building. Reference E03 only for light, pavement and terminal-area continuity. Photograph at ground level with believable car proportions and safe public pedestrian separation. Leave signs blank and plates unmarked; no real car badge, retailer logo, readable contract or document. Treat the cars as location examples, not guaranteed models, fleet inventory or a specific rental offer.
```

### N11 가람공항 전면 외관

- 상태와 순서: 신규 생성 계획 · P2
- 배치: `/airport.php` → 공항 선택 → 가람공항 카드 및 소개; `/service.php?topic=intro-1-1` → 운영 공항 → 가람공항 요약 카드.
- 목적과 재사용 범위: 가람공항 선택 카드·가람 소개 전용. 바다 여행상품을 공항 입지 증거로 취급하지 않음.
- 원본: 아직 없음. 생성 도구 반환 경로를 실제 결과로 기록한 다음 `docs/media-sources/2026-10-28/n11-garam-airport-exterior-v1.png`에 채택 원본을 보관할 계획.
- 웹 대표 파일: `public/assets/images/garam-airport-exterior-v1.webp`. detail 1280×720 / 180KiB 이하 목표, card 640×360 / 80KiB 이하 목표, mobile 768×576 / 110KiB 이하 목표.
- 구도·모바일: 가로 16:9 구도 요청; 반환 해상도 확인 후 웹 파생본 제작. 기준 초점 `object-position: 52% 56%`. 중앙 70% 안에 핵심 피사체 배치. 4:3 자르기에서 손·얼굴·휠체어·좌석의 의미가 잘리면 초점 조정 또는 16:9 전체 노출.
- 대체텍스트: “낮은 직선형 터미널과 전면광장이 있는 가상 가람공항 외관”. 같은 내용을 바로 옆에서 설명하는 장식용 중복 썸네일은 빈 alt로 처리한다.
- 참조 역할: E01: reference image — 가상 지역공항 규모·절제된 사진 색감만 참고. 같은 건물 편집 대상이 아님.

내장 이미지 도구에 사용할 요청문:

```text
Use case: photorealistic-natural. Create one standalone editorial photograph for the fictional Haneul Airport Corporation training website, not an actual airport or documented event. Match a restrained public institution visual language: natural daylight, neutral whites, pale oak, soft blue accents, clean usable public spaces, believable regional-airport scale, realistic materials and anatomy. Do not render letters, numbers, logos, company badges, aircraft liveries, license plates, watermarks, UI, borders, collages, or embedded headlines. All titles, dates, prices, capacity labels and explanatory notices will be HTML outside the image. Aim for a landscape 16:9 composition with the subject inside the central 70 percent and room for a 4:3 mobile crop.

Primary request: an original exterior view of fictional Garam regional airport, distinct from Haneul. Reference E01 only for regional-airport scale and restrained photographic color, not its building geometry. Create a compact two-level straight-edged terminal with pale stone and glass, a low canopy and a modest public forecourt. Camera faces the front facade obliquely from the pedestrian plaza at eye level. Do not establish a coast, river, mountain landmark or real geographical location. Sparse distant travelers may appear, no close-up faces. No large hub-airport extravagance, readable airport name, airline branding, signs, license plates or copied real-airport architecture.
```

### N12 누리공항 출입구 접근

- 상태와 순서: 신규 생성 계획 · P2
- 배치: `/airport.php` → 공항 선택 → 누리공항 카드 및 소개; `/service.php?topic=intro-1-1` → 운영 공항 → 누리공항 요약 카드.
- 목적과 재사용 범위: 누리공항 선택 카드·누리 접근 안내 전용. 누리 숲길 여행상품과 실제 공항 입지를 동일시하지 않음.
- 원본: 아직 없음. 생성 도구 반환 경로를 실제 결과로 기록한 다음 `docs/media-sources/2026-10-28/n12-nuri-airport-entrance-v1.png`에 채택 원본을 보관할 계획.
- 웹 대표 파일: `public/assets/images/nuri-airport-entrance-v1.webp`. detail 1280×720 / 180KiB 이하 목표, card 640×360 / 80KiB 이하 목표, mobile 768×576 / 110KiB 이하 목표.
- 구도·모바일: 가로 16:9 구도 요청; 반환 해상도 확인 후 웹 파생본 제작. 기준 초점 `object-position: 50% 56%`. 중앙 70% 안에 핵심 피사체 배치. 4:3 자르기에서 손·얼굴·휠체어·좌석의 의미가 잘리면 초점 조정 또는 16:9 전체 노출.
- 대체텍스트: “완만한 접근로와 낮은 캐노피가 있는 가상 누리공항 출입구”. 같은 내용을 바로 옆에서 설명하는 장식용 중복 썸네일은 빈 alt로 처리한다.
- 참조 역할: E01: reference image — 지역공항의 절제된 규모와 자연광만 참고; N11: reference image — 채택된 가람공항과 다른 외관·촬영 각도 확인용. 편집 대상 아님.

내장 이미지 도구에 사용할 요청문:

```text
Use case: photorealistic-natural. Create one standalone editorial photograph for the fictional Haneul Airport Corporation training website, not an actual airport or documented event. Match a restrained public institution visual language: natural daylight, neutral whites, pale oak, soft blue accents, clean usable public spaces, believable regional-airport scale, realistic materials and anatomy. Do not render letters, numbers, logos, company badges, aircraft liveries, license plates, watermarks, UI, borders, collages, or embedded headlines. All titles, dates, prices, capacity labels and explanatory notices will be HTML outside the image. Aim for a landscape 16:9 composition with the subject inside the central 70 percent and room for a 4:3 mobile crop.

Primary request: an original public entrance approach to fictional Nuri regional airport. Use E01 for modest regional scale and daylight; use approved N11 only to avoid duplicating Garam's straight facade. Show a low gently curved entrance canopy, broad glass doors without text, a smooth accessible approach and simple neutral paving. Frame closer to the entrance from a pedestrian angle, not a panoramic airside view. No fixed coastal, forest, river or landmark setting; airport geography remains unspecified. Keep the entrance and accessible path centered. No giant hub terminal, readable words, real airport likeness, brand marks, close-up identifiable faces or readable vehicle plates.
```


## 8. 완료 기록 양식

각 이미지가 채택됐을 때 다음 항목을 실제 값으로 채운다. 오늘은 미기입 상태다.

| 기록 항목 | 기록할 값 |
|---|---|
| 자산 ID | E01~E06 또는 N01~N12 |
| 제작 방식·날짜 | 기존 재사용 / 내장 생성 / 내장 편집, 실제 작업일 |
| 최종 요청문·입력 | 위 지시서에서 실제 변경한 내용, 입력 자산과 역할 |
| 도구 반환 원본 | 실제 반환 경로·픽셀 크기·형식 |
| 프로젝트 원본과 파생본 | 실제 파일 경로·크기·용량 |
| 연결 위치 | 최종 URL·상품/사업/시설 키 |
| 검수 | 구도·텍스트 없음·내용 일치·모바일·alt·파일 누락 처리 |
| 제작 기록 | 현재 자산 목록의 상태와 기존 권리·이미지 기록에 연결 |

기존 제작 근거는 [docs/licensing-and-assets.md](/Users/iseunghyeon/rookies_final/Victim/docs/licensing-and-assets.md)와 [docs/image-prompts.json](/Users/iseunghyeon/rookies_final/Victim/docs/image-prompts.json)에서 확인한다. 기존 문서는 생성 이력의 근거이며 신규 12종의 제작 완료 근거로 확대하지 않는다. 실제 기관의 사진을 새로 사용하게 되면 해당 자산의 출처·이용 조건을 확인해 기록하는 별도 작업으로 취급한다.
