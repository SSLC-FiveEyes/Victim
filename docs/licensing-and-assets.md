# 레퍼런스·저작권·이미지 기록

확인일: 2026-10-27. 목적은 실제 사이트의 모든 자산을 복제할 허락을 받았다고 판단하는 것이 아니라, 참고한 구조와 직접 작성한 결과물을 구분하는 것이다.

## 조사 결과와 적용

- **한국공항공사**의 공개 메뉴·업무 분류·CI 설명을 열람했다. 이 조사에서 사이트 전체의 HTML/CSS/JS·사진·본문·로고를 일괄 복제·수정·재배포할 수 있다는 포괄 허락은 확인하지 못했다. 공개 열람이나 다운로드 버튼이 있다는 사실만으로 프로젝트 재배포 허락을 확정하지 않는다. [대표 사이트](https://www.airport.co.kr/www/index.do), [CI·캐릭터 안내](https://www.airport.co.kr/www/cms/frCon/index.do?MENU_ID=440).
- **인천국제공항공사**의 별도 저작권 정책은 무단 복제·배포를 원칙적으로 제한하고 일부 이용에는 협의·허락을 요구한다. 이는 다른 기관의 정책이며 한국공항공사의 허락으로 대신 쓰지 않는다. 정책의 ‘10%’ 표현을 일반 저작권법의 보편적인 허용선으로 사용하지 않는다. [정책 원문](https://www.airport.kr/ap_ko/1033/subview.do).
- 공공누리는 개별 저작물의 표시와 조건을 확인해야 한다. 1유형은 출처, 2유형은 출처·상업적 이용금지, 3유형은 출처·변경금지, 4유형은 출처·상업적 이용금지·변경금지의 구분이 있다. 교육용·비공개 저장소라는 사정만으로 모든 복제가 허용된다고 판단하지 않았다. [한국저작권보호원 가이드북](https://www.kcopa.or.kr/download.do?uuid=706175f5-b924-4b91-b517-e070d79736f8.pdf). 공공누리 사이트는 이번 조회에서 접속 오류가 있어 그 페이지를 확인 완료로 기록하지 않았다.

**구현에서는 메뉴에서 파악한 서비스 목적·분류를 참고하고, 하늘공항공사 명칭·로고·문장·가상 데이터·HTML/CSS/PHP를 자체 구성했다. 실제 기관 사진·광고·본문·소스 묶음을 내려받아 포함하지 않았다.** 단순 명칭·업무 기능과 창작적인 표현의 경계에 대한 법적 결론을 보증하는 문서는 아니다. 특정 실물 자산을 추가하려면 그 자산의 이용 조건을 별도로 기록한다.

저장소의 원래 코드 이력은 보존했다. 이 문서는 기존 코드나 PHP/Apache/MySQL에 새로운 오픈소스 라이선스를 임의로 부여하지 않는다. 런타임 이미지는 각 프로젝트의 이용조건을 따른다.

## 현재 이미지 6종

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
