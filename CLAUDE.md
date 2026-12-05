# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

가족용 장보기 목록 웹앱. 요구사항은 [PRD.md](PRD.md), 만들 순서와 점검 결과는 [STEPS.md](STEPS.md)에 있다. 문서와 화면 문구는 한국어로 쓴다.

## 실행과 시험

빌드, 린트, 자동 테스트, 외부 의존성이 없다.

- 화면만 볼 때: `index.html`을 브라우저로 연다. `api.php`가 실행되지 않으므로 "목록을 불러오지 못했어요"가 뜨는 것이 정상이다.
- 화면 동작 시험: 연 페이지에서 `window.fetch`를 가짜 응답으로 바꾼 뒤 `document.dispatchEvent(new Event('visibilitychange'))`로 목록을 다시 불러온다.
- `api.php`와 DB: PHP와 MySQL이 있어야 한다. 개발 PC에는 PHP가 없었다. 가짜 응답 시험은 서버 동작의 확인이 아니다.

## 구조

```
index.html (화면: HTML·CSS·JS 전부) → api.php (PDO) → MySQL의 shopping 테이블
```

두 파일 사이의 약속:

| 요청 (POST는 form-encoded) | 성공 응답 |
|---|---|
| `GET api.php` | `{ok: true, items: [{id, name, done}]}` (id 순) |
| `POST action=add`, `name` | `{ok: true}` (201) |
| `POST action=check`, `id`, `done`=`0`\|`1` | `{ok: true}`, 없는 항목은 404 |
| `POST action=delete`, `id` | `{ok: true}` |

- 실패 응답은 `{ok: false, error}`이고, `error` 문구는 화면에 그대로 보인다.
- 화면은 추가·체크·삭제 뒤 목록 전체를 다시 불러온다. `latestLoad` 번호로 늦게 도착한 이전 응답을 버린다.
- 이름 길이 제한 `NAME_MAX`(100)는 `index.html`, `api.php`, 테이블의 `VARCHAR(100)`에 각각 있다. 빈 칸·공백 거절도 화면과 서버 양쪽에서 한다.
- 테이블은 `api.php`가 접속할 때 `CREATE TABLE IF NOT EXISTS`로 만든다. 이미 있는 테이블은 바뀌지 않으므로, 열을 바꾸려면 별도의 변경 작업이 필요하다.

## 지켜야 할 조건

- 화면은 `index.html` 파일 하나에 둔다. 입력한 글자는 `textContent`로만 보여 준다.
- 로그인은 의도적으로 없다. 서버는 읽기·추가·`done` 변경·한 항목 삭제만 제공한다. 만들지 않기로 한 기능은 PRD 8번에 있다.
- DB 접속 정보는 서버가 주입하는 환경변수 `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`(`DB_USERNAME` 아님), `DB_PASSWORD`로만 읽는다. `.env`, `Dockerfile`, docker-compose는 만들지 않는다. `index.html`에는 키를 넣지 않는다.
- DB 오류 원문은 `error_log`에만 남기고 응답에 넣지 않는다.
- 휴대폰 기준: 누르는 영역 높이 44px 이상, 입력칸 글자 16px 이상, 가로 스크롤 없음.

## 저장소와 배포

- DB와 배포는 cafe24 커넥터만 쓴다. 프로젝트는 `ghgh2469-marketlist`, 실행 환경 PHP, DB MySQL.
- 프로젝트의 source는 `github`이다(저장소 `parkhoyeon01-star/marketlist`, 공개, `main`). 갱신은 `external_repo`로 하며 `update_project`, `project_upload`는 쓰지 않는다. 호출 전에 `get_project_status`로 상태, source, 실행 환경, DB를 확인한다.
- 푸시와 배포는 사용자 확인을 받고 한다. `force` 재배포는 데이터가 모두 삭제될 수 있다고 먼저 알린다.
- git 사용자 설정이 없어, 지금까지의 커밋은 설정을 바꾸지 않고 `git -c user.name="parkhoyeon01-star" -c user.email="parkhoyeon01-star@users.noreply.github.com" commit`으로 했다.
