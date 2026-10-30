# 하늘공항공사 주요 경로와 에셋 등록 안내

2026-10-30 Mac의 `http://127.0.0.1:8088`에서 익명 GET 응답을 확인한 목록이다. Ubuntu VM의 주소와 배포 버전은 별도로 확인해야 한다. `127.0.0.1`은 요청을 보내는 컴퓨터 자신을 뜻하므로 다른 컴퓨터에서 VM을 등록할 때는 실제 VM 접속 주소·포트를 사용한다.

## 공개 페이지

| 용도 | 경로 |
|---|---|
| 메인 | `/` |
| HAC 소개 | `/section.php?id=intro` |
| 정보공개 | `/section.php?id=disclosure` |
| ESG 경영 | `/section.php?id=esg` |
| 열린경영 | `/section.php?id=management` |
| 업무지원 | `/section.php?id=support` |
| 뉴스·소식 | `/section.php?id=news` |
| 고객참여 | `/section.php?id=participation` |
| 이용안내 | `/section.php?id=guide` |
| 공사 소개·공항이용·시설 | `/about.php`, `/airport.php`, `/facilities.php` |
| 공개자료·공지 | `/information.php`, `/notices.php` |
| 간행물·사진 | `/content.php?kind=publication`, `/content.php?kind=photo` |
| 공지·보도·서식 자료 | `/content.php?kind=notice`, `/content.php?kind=press`, `/content.php?kind=form` |
| 뉴스 동영상 | `/news-videos.php` |
| 고객참여·공개 게시판 | `/customer/`, `/customer/board.php` |
| 예약 안내 | `/reservations/` |
| 데이터·검색·사이트맵·이용안내 | `/data.php`, `/search.php`, `/sitemap.php`, `/resources.php` |
| 로그인·가입·복구 | `/login.php`, `/register.php`, `/recover.php`, `/recover-question.php` |
| 예시 상세 페이지 | `/service.php?topic=news-2-1` |
| 상태 확인 | `/health.php` |
| 공개 데이터 JSON | `/api/data.php?dataset=facilities`, `/api/statistics.php` |

`/section.php`, `/content.php`, `/service.php`는 매개변수 값에 따라 다른 내용을 보여준다. 에셋 시스템이 경로와 쿼리를 따로 보관한다면 경로를 각각 등록하고, 위 값은 요청 예시나 매개변수로 기록한다. `/api/data.php`는 유효한 `dataset`이 필요하다.

## 로그인·권한이 필요한 경로

아래는 익명 접속 시 로그인 화면으로 이동하는 것을 확인한 경로다. 로그인 이후 역할·소속·작성자에 따라 접근 가능 범위가 달라진다.

| 용도 | 경로 |
|---|---|
| 내 계정 | `/account/`, `/account/profile.php`, `/account/question.php`, `/account/recovery.php`, `/account/reservations.php` |
| 나의 문의·담당 문의 | `/customer/tickets.php` |
| 협력업무 | `/portal/`, `/portal/jobs.php`, `/portal/documents.php` |
| 공개 콘텐츠 관리 | `/content-admin/`, `/content-admin/posts.php` |
| 이전 자료실 | `/legacy/` |
| 업무 문서 다운로드 | `/download.php` (유효한 문서 ID와 권한 필요) |

## 첨부파일과 작업 요청

- `/content-file.php?id=51`, `/post-file.php?id=68`은 확인 당시 Mac DB에서 PDF 다운로드가 된 예시다. 파일 ID는 DB에 따라 다르므로 VM에 그대로 존재한다고 가정하지 않는다.
- `/portal/action.php`, `/customer/action.php`, `/reservations/action.php`, `/logout.php`, `/content-admin/action.php`, `/content-admin/post-upload.php`는 소스에서 확인한 작업 처리 경로다. 양식 값·인증·POST가 필요하며 이번 목록 작업에서는 실행하지 않았다.
- `/api/chatbot.php`는 로컬 개발 소스에 있으나 현재 8088 실행 사이트에서 404였다. 검토 중인 변경이 배포된 환경에서만 등록한다.
- `/phpinfo.php`, `/admin`, `/config.php`는 8088에서 404였다. 소스 내부 설정 파일과 외부에서 접근 가능한 웹 경로는 다르다.

이 문서는 인벤토리이며 경로 등록이나 공격 실행을 수행하지 않는다.
