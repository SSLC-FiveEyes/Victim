# Apache·PHP·MySQL 배포

## Docker Compose (우선 검증 구성)

루트 README를 따릅니다. 소스는 이미지에 포함되므로 PHP/CSS 수정 후 `docker compose up -d --build web`으로 반영합니다. `storage/`는 로그·첨부·세션을 보존하고 MySQL은 프로젝트 전용 named volume을 사용합니다. 다른 ARTEX 컨테이너·전역 설정과 분리됩니다. 자동 재시작 정책은 넣지 않았습니다.

DB가 기존 상태이면 마이그레이션은 추가 테이블·역할 확장 마이그레이션을 적용하며 기존 seed는 사용자 존재 시 중단합니다. 운영자가 변경한 업무·계정을 강제로 초기화하지 않습니다. 초기 비밀번호나 seed 변경을 적용하려면 영향 범위를 이해한 뒤 앱 전용 초기화 명령을 사용합니다.

## Ubuntu 서버에 직접 설치할 경우

Apache 2.4, PHP 8.4 및 `pdo_mysql`, `mbstring`, `fileinfo`, MySQL 8.4 호환 환경을 준비합니다. 실제 패키지 저장소·버전은 서버 구축자가 선택합니다. `docker/apache.conf`와 `docker/php.ini`는 참고 설정입니다.

- 배치 경로 예시: `/var/www/airport`. Apache DocumentRoot는 `/var/www/airport/public`만 지정합니다.
- `app/`, `database/`, `.env`, `storage/`를 웹 경로에 노출하지 않습니다. 업로드는 `storage/documents`에 저장하고 권한 확인을 거친 다운로드에서만 읽습니다.
- PHP 프로세스에 `AIRPORT_DB_HOST/PORT/NAME/USER/PASSWORD`, `AIRPORT_LAB_MODE`를 전달합니다. 기본 DB 이름은 기존 스키마에 맞춘 `airport_portal`입니다. 원래 코드의 `/etc/airport-portal/db-password` fallback을 유지했습니다. `.env`는 Compose가 읽는 파일이며 수동 Apache 배치에서 자동으로 읽히지 않습니다.
- DB 관리자가 `airport_portal` 및 앱 전용 사용자를 생성하고 해당 DB 권한만 부여합니다. MySQL root 계정을 앱에 사용하지 않습니다.
- 앱 환경변수가 설정된 CLI로 `php scripts/migrate.php`, `php database/seed.php`, `php database/seed_portal.php`, `php database/seed_public.php`, `php database/seed_catalog.php`를 순서대로 실행합니다. seed 시 `AIRPORT_DEMO_PASSWORD`를 별도로 설정합니다.
- `storage/logs`, `storage/documents`, `storage/sessions`는 Apache 실행 사용자에게만 쓰기를 허용합니다. `777` 권한을 부여하지 않습니다.
- Apache/PHP 로그 경로와 DB 비밀정보 보관 권한을 확인합니다. HTTPS 환경에서는 세션 cookie Secure 설정을 실제 요청 경로에 맞춰 확인합니다.

## 실습망 전환과 로그 수집

로컬 개발은 `127.0.0.1:8088`입니다. Victim VM 배치 시 실제 Victim NIC 주소/포트만 열고 pfSense 경유를 검증합니다. 현재 프로젝트의 U/T/DMZ 주소 후보를 이 저장소가 자동 확정하지 않습니다. Docker 네트워크와 VMware 실습망은 별도입니다.

Splunk에는 Apache 파일 로그와 JSONL 감사 로그를 각각 수집하도록 관제팀이 설정합니다. 호스트의 시간대·시계 오차·요청 ID와 실제 공격측 출발지의 변환 여부를 확인합니다. 웹·DB 실행 성공은 IDS/IPS 차단 검증 완료가 아닙니다.
