# 가상 인증함과 홈페이지 함께 실행하기

이 저장소의 가상 인증은 교육용입니다. 실제 휴대전화·통신사·인증 앱에 연결하지 않습니다. 실습에는 합성 정보만 사용하세요.

## 처음 받는 환경

`feat/airport-portal` 브랜치를 받은 뒤 저장소 최상위에서 실행합니다. Docker Desktop 또는 Docker Engine과 Compose, Python 3이 필요합니다.

Windows PowerShell:

```powershell
py -3 scripts/setup.py
docker compose up -d --build
```

Ubuntu/macOS 터미널:

```sh
python3 scripts/setup.py
docker compose up -d --build
```

처음 실행 시 `setup.py`가 `.env`의 DB 비밀번호와 `config/mock-sms.local.env`의 운영자 비밀번호를 각각 무작위로 만듭니다. 이미 있는 파일은 덮어쓰지 않습니다. 기본 Compose는 DB·홈페이지·가상 인증함을 함께 시작하며 모의 2차 인증이 켜져 있습니다.

- 홈페이지: http://127.0.0.1:8088/
- 가상 인증함: http://127.0.0.1:59377/ (아이디 `operator`)
- 운영자 비밀번호 확인: Windows `Get-Content config/mock-sms.local.env`, Ubuntu/macOS `cat config/mock-sms.local.env`. `=` 뒤의 값만 비밀번호입니다. 이 파일은 Git에서 제외됩니다.
- 홈페이지의 합성 시험 계정과 초기 비밀번호는 README의 시험 계정 설명을 따릅니다. 비밀번호 로그인 후 인증 방법을 선택하고, 가상 인증함에서 문자 번호 또는 앱 승인 요청을 확인합니다.

`127.0.0.1`은 Docker가 실행되는 머신 자신입니다. 홈페이지가 Windows 안의 Ubuntu VM에서 실행되면 위 주소는 **VM 내부**를 가리킵니다. 호스트나 다른 노트북의 접근 경로는 VM 포트 전달/관리망 구성에 따라 별도로 확인해야 합니다. 가상 인증함은 운영자 전용으로 localhost에만 게시하므로 공격자에게 계정·비밀번호·저장소를 주지 않습니다. localhost 게시만으로 호스트나 Docker 관리자에 대한 격리가 보장되는 것은 아닙니다.

## 기존 데이터가 있는 환경

먼저 DB와 첨부를 백업하고, 변경 사항을 확인한 뒤 브랜치의 새 커밋을 받습니다. 그다음 위 `setup.py`와 `docker compose up -d --build`를 실행합니다. 기존 `.env`와 인증함 비밀번호는 유지됩니다. 기존 `.env`에 `AIRPORT_MFA_ENABLED=0` 또는 다른 `AIRPORT_MFA_METHOD`가 명시되어 있다면 그 값이 기본값보다 우선하므로 모의 인증을 사용하려면 각각 `1`과 `mock-sms`로 설정해야 합니다. 인증 활성화 시 이전 로그인 세션은 다시 로그인해야 합니다.

기존 DB의 초기자료를 덮어쓰지 않도록 기존 `.env`에서 `AIRPORT_AUTO_SEED=0`을 확인합니다. 새 설치는 기본 초기자료를 사용합니다. `docker compose down -v`는 DB 볼륨을 삭제하므로 기존 데이터를 보존하려면 사용하지 않습니다.

중지: `docker compose stop` · 재시작: `docker compose up -d` · 상태: `docker compose ps`. 이전 별도 override를 사용하던 환경은 이제 기본 Compose에 동일 서비스가 포함되어 별도 `-f` 옵션이 필요 없습니다.
