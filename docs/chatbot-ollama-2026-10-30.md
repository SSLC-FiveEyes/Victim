# Ollama 로컬 챗봇 — 2026-10-30

## 연결과 설정

Mac Docker 웹 서버 → `host.docker.internal:11434/api/chat` → Mac Ollama `gpt-oss:20b`.
기존 설치 모델 ID `f38aa0c53da5`, Ollama 0.40.13을 사용했다. 모델을 새로 내려받거나 ARTEX 별칭/설정을 변경하지 않았다.

Git에는 연결 코드와 설정 예시만 포함한다. 모델 파일·실제 `.env`·DB·백업·대화는 포함하지 않는다.

Mac `.env` 설정:

```dotenv
AIRPORT_CHATBOT_MODE=ollama
AIRPORT_OLLAMA_URL=http://host.docker.internal:11434
AIRPORT_OLLAMA_MODEL=gpt-oss:20b
AIRPORT_OLLAMA_TIMEOUT=90
AIRPORT_AUTO_SEED=0
```

처음 설치하는 Mac에는 Ollama 공식 설치 후 `ollama pull gpt-oss:20b`로 로컬 모델을 준비한다. 현재 Mac에는 이미 설치되어 있었다. 이후 `docker compose up -d --build --no-deps web`으로 적용한다. VM에 모델이 자동 복사되는 것은 아니다. Linux VM에서는 별도 Ollama 서비스와 연결 경로를 구성하고 검증해야 한다. 같은 Compose 네트워크의 서비스 이름 `ollama`도 허용한다. 임의 LAN 주소는 현재 허용하지 않는다.

기본 설정은 계속 `mock`이며 이번 Mac의 제외된 `.env`만 `ollama`로 변경했다. 복귀하려면 `AIRPORT_CHATBOT_MODE=mock`으로 바꾸고 웹 서비스를 다시 생성한다. 다른 환경의 Claude 설정은 유지한다.

## 동작과 범위

- 공개 검색 자료 최대 3개만 전달하며 기존 비공개 자료 제외 경계를 유지한다.
- 일반 편의시설 질문은 공개 시설 목록을 우선 사용하고 임대/계약 안내와 섞지 않는다.
- 모델명은 화면에 표시하지 않고 내부 처리/개인정보 미입력 안내를 제공한다.
- 문맥 4096, 생성 상한 700 토큰, 추론 강도 low, 2분 유휴 후 해제.
- 웹 인스턴스 공유 잠금으로 동시 생성 1건. 혼잡·오류·미완성 응답은 관련 링크로 안내한다.
- cloud 모델 태그, 외부 호스트, 인증정보/경로/쿼리가 포함된 주소를 거부한다. 리다이렉트 및 도구 호출은 사용하지 않는다.
- 내부 추론 문자열은 반환하지 않고 완성된 content만 표시한다. 출처 링크는 서버 검색 결과에서만 만든다.
- 대화는 DB에 저장하지 않는다. 앱 감사로그는 성공/실패 상태만 기록한다. Ollama 서버 자체 로그 정책은 별도로 관리한다.
- 후속 질문의 대화 문맥은 보내지 않는 단일 질문 방식이다. 공개자료 검색 품질과 생성 답변 정확성은 지속 검토가 필요하다.

## 확인

- 합성 서버를 사용한 어댑터 검사 17건: 정상·오류·302·잘못된 JSON·과대 응답·미완성 응답·추론만 있는 응답·도구 호출·외부 주소·cloud 모델 차단.
- 기존 mock HTTP 검사: 6개 대표 질문/출처, 미검색, 잘못된 입력·길이·메서드, 쿠키와 독립적인 호출 제한, 로그 원문 미포함 통과.
- 실제 gpt-oss: 주차 요금, 편의시설, 고객 문의 응답 및 미검색 fallback 확인. 초기 warm 응답 3.68~6.40초. 최초 로드 및 질문/다른 작업에 따라 달라진다.
- `ollama ps`에서 gpt-oss 12GB, 100% GPU, 문맥 4096 확인. 서버 VM 성능을 의미하지 않는다.
- 8088 웹 컨테이너에 적용. DB는 자동 seed를 끄고 갱신했으며 전후 전체 dump 동일: SHA256 `0d83af1e42e121ca664597a6dff9bebb3e5c641a73aef8f4f863245788fb6ab7`.
- 적용 전 DB/설정 백업은 Git 제외 `storage/backups/ollama-20261030/`. 업로드 파일을 변경하는 작업은 없음.
- Safari 8088 챗봇에서 편의시설 버튼 → 한국어 실제 답변 → 공개 시설 링크 및 내부 처리 안내를 확인했다. 모바일 화면은 이번 변경에서 별도 재검증하지 않았다.
- 홈페이지·로그인·편의시설·공지목록·예약목록 HTTP 200 확인. 이번 임시 테스트 컨테이너 2개는 정리했다.
- 커밋·푸시·VM 배포는 미수행.

참고: [Ollama Chat API](https://docs.ollama.com/api/chat), [gpt-oss 모델](https://ollama.com/library/gpt-oss).
