# 화면·업무·실행 레퍼런스

확인일: 2026-10-27. 실제 기관의 소스·로고·사진·내부 시스템을 복제하지 않았습니다. 공항 풍경 SVG와 브랜드는 프로젝트에서 직접 구성한 가상 디자인입니다. 외부 CDN·폰트·이미지에 실행을 의존하지 않습니다.

- [한국공항공사 공식 홈페이지](https://www.airport.co.kr/www/index.do): 공공기관의 메뉴 체계, 업무지원·공지·이용안내 관계를 참고. 실제 기관의 기술 스택이나 취약점 근거가 아닙니다.
- [인천공항 입주자 가이드북](https://www.airport.kr/sites/co_ko/down/tenant_guide_book.pdf): 업체 계정과 담당자 승인·작업 신고의 업무 관계를 참고. 한국공항공사와 다른 기관이며 이 앱의 세부 정책은 가상으로 정의했습니다.
- [KRDS UI/UX 가이드](https://v04.krds.go.kr/guide/index.html): 명확한 탐색, 입력 레이블, 목록·상태 표시, 접근성 기준을 설계에 참고. 공식 인증/준수 심사를 받은 서비스라는 뜻이 아닙니다.
- [PHP 공식 Docker 이미지](https://hub.docker.com/_/php), [MySQL 공식 Docker 이미지](https://hub.docker.com/_/mysql): 공식 이미지의 Apache 변형, PHP 확장, DB 초기화와 멀티아키텍처 지원을 참고. Dockerfile·Compose에 digest를 고정했습니다.
- [Netgate Snort 인터페이스 설정](https://docs.netgate.com/pfsense/en/latest/packages/snort/interface-settings.html): 관제 측 경보/Block Offenders/차단 예외와 실제 차단의 구분을 참고.

시나리오 연구·기사 R1–R19의 전체 서지는 팀 Notion의 공항공사 시나리오 참고자료집에서 관리합니다. 화면 레퍼런스를 해당 기관의 실제 침해·관리 부실 주장으로 사용하지 않습니다.

이용자·공개 메뉴의 상세 근거는 [이용자 조사](user-journeys.md), 원문 복제와 자체 작성의 구분 및 생성 이미지 기록은 [저작권·이미지](licensing-and-assets.md)를 따른다.

- 2026-10-29 [EUROCONTROL Airport Collaborative Decision Making](https://www.eurocontrol.int/concept/airport-collaborative-decision-making): A-CDM의 참여자 간 운항 정보 공유와 협업 개념을 참고했다. 누리집이 실제 A-CDM 운영망에 연결되었다는 의미는 아니다.
