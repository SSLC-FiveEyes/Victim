# 시나리오와 관제 연결

일반 이용자·기업·구직자·지역사회·직원까지 넓힌 [이용자·방문 시점·확장 사건](user-journeys.md)을 함께 사용합니다. 아래 구형 자료실 사건은 협력업무 트랙입니다.

## 정상 업무와 정보 경계

가상 하늘공항공사의 직원이 시설 점검 작업을 협력업체에 배정합니다. 업체 A와 B는 서로의 비공개 업무자료에 접근할 수 없습니다. 공사 직원은 현재 담당 부서와 승인 권한을 함께 충족해야 검토할 수 있습니다. 작업·자료의 상세 조회도 서버에서 권한을 확인합니다.

기존 저장소의 부서·업체·사용자·시설·업무·배정·문서·승인·부여 권한 테이블과 시험 계정을 유지했습니다. 보고서 본문 및 공지 테이블은 추가 마이그레이션입니다. 신규 포털과 구형 자료실은 이 버전에서는 같은 Apache/PHP에서 경로와 `service_id`로 구분하는 논리 서비스입니다. 별도 VM/서버로 구축했다고 서술하지 않습니다.

## 비교할 사건

1. 공개 홈페이지·공지·이용안내에서 업무 포털과 이전 자료실의 존재를 파악합니다.
2. 합성 사전 유출을 가정해 제공한 `company_a` 시험 계정으로 이용합니다. 계정 획득·탈취는 재현하지 않습니다.
3. 자기 업체 자료 이용과 다른 업체 자료에 대한 접근을 비교합니다.
4. `baseline`에서는 신규·구형 자료실 모두 거부합니다. `legacy-authz`에서는 구형 다운로드에서 업체 범위 확인이 생략되어 합성 자료가 반환됩니다.
5. `moved01`은 현재 부서 밖 자료를 baseline에서 거부당합니다. 구형 실습 모드에서는 기존 seed의 이전 부서 부여 권한 레코드를 받아들이는 차이를 관측할 수 있습니다. 현재 포털의 승인 기능에는 이 결함을 전파하지 않았습니다.
6. 구형 경로 제한, 모드 변경 또는 애플리케이션 수정 후 같은 조건으로 접근을 재확인하고 정상 업체 업무도 함께 확인합니다.

웹 요청·자료 실제 수신·서버의 감사 기록을 함께 확인합니다. HTTP 응답이나 경보 한 줄로 서버 장악을 판정하지 않습니다. 외부 통신·명령 실행·DoS·SQLi·XSS와 최신 런타임 CVE는 이 구현의 검증 범위에 포함되지 않습니다.

## 로그

| 파일 | 내용 |
|---|---|
| `storage/logs/apache-access.log` | Apache Combined 형식 + `request_id` 확장. 정적 파일·404도 관측 |
| `storage/logs/apache-error.log` | Apache 오류 |
| `storage/logs/php-error.log` | 서버 PHP 오류. 제한 보관 |
| `storage/logs/audit.jsonl` | JSON 한 줄/이벤트. 인증·자료조회·제출·검토 결과 |

`service_id`는 공개 웹 `public-web`, 문의 `customer-center`, 가상 신청 `reservation-service`, 협력업무 `partner-portal`, 구형 자료실 `legacy-archive`로 구분한다. 같은 Apache의 논리 서비스이며 별도 서버 격리를 뜻하지 않는다.

감사 필드: `timestamp`(Asia/Seoul offset 포함), `request_id`, `service_id`, `event`, `outcome`, `actor_id`, `actor_role`, `actor_company_id`, `source_ip`, `method`, `path`, `policy_version`, `app_version`. 자료 접근에는 `object_id`, `owner_company_id`, `department_id`, `authz_decision`, `bytes`, `http_status`를 추가합니다. 제출/승인에는 변경 전후 상태를 남깁니다.

비밀번호·세션 값·CSRF 토큰·보고서 본문은 감사 로그에 기록하지 않습니다. `success`는 서버의 처리·반환 시작 기록이며 최종 수신까지 보장하지 않습니다. 공격측의 실제 파일 수신 근거와 대조합니다. 요청 ID는 서버가 생성하여 `X-Request-ID` 응답 헤더로 돌려주며 외부 입력값을 그대로 신뢰하지 않습니다.

Docker 브리지 안에서 `source_ip`는 호스트/게이트웨이 주소일 수 있습니다. 실제 설치에서 보이는 IP·NAT·프록시 경로를 검증합니다. X-Forwarded-For를 무조건 신뢰하는 처리는 넣지 않았습니다.

`docs/assets-initial.csv`는 구형 서비스가 빠진 **실습용 불완전 대장**입니다. `docs/assets-complete.csv`는 진행자가 가진 완전 목록입니다. 공격자·관제팀에 정답을 사전 배포해 성능을 측정하지 않습니다. 담당자·주소는 실제 기관 정보가 아닌 실습 역할/미확정 값입니다.

## 판정 분리

실제 자료 수신, 앱의 허용·거부, Snort 경보, pfSense 호스트 차단, 정상 업무 영향, 로그 수집 실패를 각각 판정합니다. 이 앱은 Splunk 수집기·Snort 룰·자동 방화벽 차단을 구현하지 않습니다. Block Offenders는 경보 후 호스트 차단으로 평가합니다.
