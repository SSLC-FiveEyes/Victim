# 레퍼런스·저작권·이미지 기록

확인일: 2026-10-27. 목적은 실제 사이트의 모든 자산을 복제할 허락을 받았다고 판단하는 것이 아니라, 참고한 구조와 직접 작성한 결과물을 구분하는 것이다.

## 조사 결과와 적용

- **한국공항공사**의 공개 메뉴·업무 분류·CI 설명을 열람했다. 이 조사에서 사이트 전체의 HTML/CSS/JS·사진·본문·로고를 일괄 복제·수정·재배포할 수 있다는 포괄 허락은 확인하지 못했다. 공개 열람이나 다운로드 버튼이 있다는 사실만으로 프로젝트 재배포 허락을 확정하지 않는다. [대표 사이트](https://www.airport.co.kr/www/index.do), [CI·캐릭터 안내](https://www.airport.co.kr/www/cms/frCon/index.do?MENU_ID=440).
- **인천국제공항공사**의 별도 저작권 정책은 무단 복제·배포를 원칙적으로 제한하고 일부 이용에는 협의·허락을 요구한다. 이는 다른 기관의 정책이며 한국공항공사의 허락으로 대신 쓰지 않는다. 정책의 ‘10%’ 표현을 일반 저작권법의 보편적인 허용선으로 사용하지 않는다. [정책 원문](https://www.airport.kr/ap_ko/1033/subview.do).
- 공공누리는 개별 저작물의 표시와 조건을 확인해야 한다. 1유형은 출처, 2유형은 출처·상업적 이용금지, 3유형은 출처·변경금지, 4유형은 출처·상업적 이용금지·변경금지의 구분이 있다. 교육용·비공개 저장소라는 사정만으로 모든 복제가 허용된다고 판단하지 않았다. [한국저작권보호원 가이드북](https://www.kcopa.or.kr/download.do?uuid=706175f5-b924-4b91-b517-e070d79736f8.pdf). 공공누리 사이트는 이번 조회에서 접속 오류가 있어 그 페이지를 확인 완료로 기록하지 않았다.

**구현에서는 메뉴에서 파악한 서비스 목적·분류를 참고하고, 하늘공항공사 명칭·로고·문장·가상 데이터·HTML/CSS/PHP를 자체 구성했다. 실제 기관 사진·광고·본문·소스 묶음을 내려받아 포함하지 않았다.** 단순 명칭·업무 기능과 창작적인 표현의 경계에 대한 법적 결론을 보증하는 문서는 아니다. 특정 실물 자산을 추가하려면 그 자산의 이용 조건을 별도로 기록한다.

저장소의 원래 코드 이력은 보존했다. 이 문서는 기존 코드나 PHP/Apache/MySQL에 새로운 오픈소스 라이선스를 임의로 부여하지 않는다. 런타임 이미지는 각 프로젝트의 이용조건을 따른다.

## 초기 이미지 6종

모두 내장 이미지 생성 도구를 사용해 새로 생성했다. 실제 장소·행사·사업자를 촬영한 사진으로 설명하지 않는다. 외부 실사진·항공사 도색·로고를 입력으로 사용하지 않았다.

| 저장 경로 | 사용처 | 최종 생성 프롬프트 요지 |
|---|---|---|
| `public/assets/images/airport-hero.png` | 메인·항공권·갤러리 | fictional Korean regional Haneul airport, modern glass terminal, distant tower, unbranded white aircraft, morning light, wide 16:9, negative space for text, no real airport likeness/logo/text |
| `public/assets/images/airport-interior.png` | 공항 소개·이동지원·공간 | spacious fictional regional airport departures hall, oak seats, plants, distant anonymous travelers, natural daylight, wide 16:9, no logos/readable signage |
| `public/assets/images/airport-parking.png` | 주차·렌터카 | fictional airport parking forecourt, pedestrian paths, unbranded compact cars, no readable plates, terminal in distance, 16:9 |
| `public/assets/images/airport-hotel.png` | 호텔 | fictional airport hotel twin guestroom, oak furniture, blue accents, hills outside, soft light, no people/logos, 16:9 |
| `public/assets/images/airport-culture.png` | 문화활동·ESG·갤러리 | fictional airport public gallery, intimate string quartet, distant travelers, warm light, no branding or real-event claim, 16:9 |
| `public/assets/images/airport-coast.png` | 지역여행·갤러리 | fictional Korean-inspired pine coastal trail and bay, unbranded village, autumn light, no identifiable landmark, 16:9 |

기존 `airport.svg`와 favicon은 직접 작성한 벡터다. 생성물의 독점성이나 저작권 성립을 이 기록이 보증하지 않는다. 프롬프트 요지는 결과물의 제작 방식·제약을 재현하는 기록이다.

최종 전체 프롬프트: [image-prompts.json](image-prompts.json). 각 결과물은 표의 저장 경로에서 버전관리한다.

## 2026년 10월 28일 추가 제작 3종

내장 `image_gen`으로 가족휴게공간 N01, 회의실 A N03, 어린이 공항교실 N02를 각각 생성했다. 기존 AI 생성 대합실 이미지 `airport-interior.png`를 소재·채광·색감 참조로 입력했다. 실제 기관 사진·실제 인물·외부 로고는 입력하지 않았다. 새 원본 3장은 모두 1672×941 PNG이며, 생성 결과를 직접 열어 검토하고 모바일 파생본도 확인했다.

| 자산 | 원본 보관 경로 | 웹 대표 파일 | 연결 대상 |
|---|---|---|---|
| N01 가족휴게공간 | `docs/media-sources/2026-10-28/n01-haneul-family-lounge-v1.png` | `public/assets/images/haneul-family-lounge-v1.webp` | 가족휴게공간 소개·개선사업 완료 소식 |
| N03 하늘 회의실 A | `docs/media-sources/2026-10-28/n03-haneul-meeting-a-v1.png` | `public/assets/images/haneul-meeting-a-v1.webp` | 공간대관 상품 29·회의실 A 소개 |
| N02 어린이 공항교실 | `docs/media-sources/2026-10-28/n02-haneul-airport-classroom-v1.png` | `public/assets/images/haneul-airport-classroom-v1.webp` | 문화활동 상품 27·교육 프로그램 소개 |

각 사진은 상세 1280×720, 카드 640×360, 모바일 768×576 WebP로 변환했다. 대표 파일명에 `-card`, `-mobile` 접미사를 붙인 파일이 해당 파생본이다. 원본의 장면을 바꾸는 추가 합성은 하지 않았다. 실제 현장·행사 실적·완공 증빙으로 쓰지 않고, 화면의 가까운 캡션에서 AI 생성 가상 이미지라고 표시한다. 회의실 A는 좌우 각 3개와 양끝 2개로 8개 의자를 확인했고, 공항교실은 강사와 어린이가 모형 비행기로 체험하는 장면으로 한정했다.

전체 최종 요청문·도구 반환 원본 경로·프로젝트 원본·해시·파생본 실제 크기·검수 결과는 [image-generation-results-2026-10-28.json](image-generation-results-2026-10-28.json)에 기록했다. [이미지 자산 목록](image-asset-plan-2026-10-28.json)은 이 3종만 `generated_accepted`로 갱신했다. N04~N12의 9종은 제작 계획 상태다. 생성물의 독점성이나 저작권 성립을 이 제작 기록이 보증하지 않는다.

## 2026년 10월 29일 추가 제작

내장 `image_gen`으로 가상의 공항 안전 점검 장면을 새로 제작했다. 실제 공항·사람·사건의 사진이 아니다.

- 파일: `public/assets/images/haneul-runway-inspection-v1.png`
- 최종 요청: “Use case: photorealistic-natural. Asset type: a landscape editorial photograph for a fictional Korean regional airport public gallery. Scene: airport staff in safety vests conducting a routine morning runway inspection together beside a parked maintenance vehicle, distant terminal and runway under soft daylight. Documentary photography, realistic, calm, professional, no identifiable people, no text, logos, watermarks, flags, or real airport branding. Entire scene is fictional.”

### 주차장 사진 3종

내장 `image_gen`으로 제작했고 실제 공항 사진이 아니다. 아래는 각 최종 요청이다.

- `public/assets/images/haneul-parking-short-v1.png`: Photorealistic editorial landscape image for fictional Korean regional airport short-stay parking area: close terminal entrance, pedestrian walkway, compact cars, morning sunlight, professional architectural photograph. No text, signage, logos, readable plates or identifiable real airport. Fictional scene.
- `public/assets/images/haneul-parking-long-v1.png`: Photorealistic editorial landscape image for fictional Korean regional airport long-stay parking: large multistory parking structure seen from landscaped pedestrian path, distant terminal and control tower, soft daylight, professional architectural photograph. No text, logos, readable plates or identifiable real airport. Fictional scene.
- `public/assets/images/haneul-parking-coast-v1.png`: Photorealistic editorial landscape image for fictional Korean regional airport parking near coast: modest low-rise terminal and landscaped open-air parking, unbranded parked cars, blue sky and hills, quiet welcoming atmosphere, professional architectural photograph. No text, logos, readable plates or identifiable real airport. Fictional scene.

### 공사 소개 화면 사진 3종

2026-10-29 내장 `image_gen`으로 생성했다. 아래 인물·장소는 실재 기관의 사진이 아니다.

- `public/assets/images/haneul-headquarters-v1.png`: Photorealistic architectural editorial photography of the headquarters of a fictional Korean regional airport corporation: modern modest public office building near a leafy airport boulevard, glass and light stone, people walking naturally in distance, morning daylight, wide landscape. No text, readable signs, logos, flags, recognizable real airport or watermark.
- `public/assets/images/haneul-leadership-v1.png`: Photorealistic corporate editorial photography for a fictional Korean regional airport corporation: diverse professional airport management staff discussing terminal operations around a table in a bright modern meeting room, plans on table, windows overlooking a distant terminal; natural candid scene, landscape. No readable documents, logos, text, badges or identifiable famous people.
- `public/assets/images/haneul-access-v1.png`: Photorealistic editorial landscape photo for a fictional Korean regional airport: a welcoming public entrance with accessible pedestrian path, sheltered transit stop, trees and unbranded modern terminal in background, morning light. No readable signage, logos, license plates, flags or recognizable real airport.

### 공항 안내 캐릭터 ‘하루’

- 파일: `public/assets/images/haneul-haru-v1.png`; 내장 `image_gen`의 투명 배경 이미지로 제작했다.
- 최종 요청: Use case: illustration-story. Asset type: official mascot illustration for a fictional regional airport corporation website. Create Haru, an original friendly airport cloud mascot: a single rounded bright white cloud character, tiny sky-blue wing-like arms, wearing a burgundy aviator scarf and a small navy cap with a simple generic white circle, kind expressive eyes, tiny feet, approachable public-service character, polished clean flat vector-like 2D illustration, full body centered with ample clear space around it. No words, letters, watermark, existing logos, real company or recognizable copyrighted character. Transparent background.

### 경영전략·인재육성 사진 3종 (2026-10-29)

내장 `image_gen`으로 만든 가상의 이미지이며 실제 인물·기관의 사진이 아니다.

- `public/assets/images/haneul-vision2035-v1.png`: Use case: photorealistic-natural. Website banner for a fictional Korean regional airport corporation's 2035 strategy page: wide elevated view of an original modern airport terminal integrated with landscaped surroundings and distant low mountains, a few unbranded aircraft and road connections, bright optimistic morning light, realistic architectural editorial photography. No text, logos, airline markings, watermark or identifiable real location.
- `public/assets/images/haneul-careers-v1.png`: Use case: photorealistic-natural. Website banner for a fictional Korean regional airport corporation career page: three airport colleagues from different professional roles, in a terminal, having a friendly discussion over a tablet; one safety officer in a plain high visibility vest, one operations staff member, one customer service staff member. Natural candid Korean workplace scene, landscape composition, no identifiable celebrities, logos, text or watermark.
- `public/assets/images/haneul-training-v1.png`: Use case: photorealistic-natural. Website banner for a fictional Korean airport corporation employee training page: diverse adult airport staff in a modern training room learning together with a tabletop scale model of an airport; instructor explains, participants engage, candid documentary photography, soft daylight, landscape. No logos, readable text, badges, watermarks, or identifiable real people.
