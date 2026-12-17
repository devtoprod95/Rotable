# 실시간(WebSocket) 가이드 — Laravel + Reverb + Inertia(React)

처음 보는 사람도 "코드가 어디에 있고, 한 번의 실시간 업데이트가 어떻게 흘러가는지" 따라갈 수 있게 코드 중심으로 설명합니다.

---

## 1. 먼저 큰 그림 (3줄 요약)

1. **Laravel(PHP)** 이 일을 처리하고 "바뀌었어!"라는 **이벤트**를 던집니다. (`broadcast(new XxxEvent(...))`)
2. **Reverb**(WebSocket 서버)가 그 이벤트를 **구독 중인 브라우저들에게 배달**합니다.
3. **브라우저(React)** 가 신호를 받으면 **Inertia로 서버에서 최신 데이터를 다시 받아** 화면을 갱신합니다.

| 용어 | 뜻 | 이 프로젝트에서 |
|---|---|---|
| **Reverb** | Laravel 공식 WebSocket 서버 (별도 프로세스) | `php artisan reverb:start` |
| **Echo** | 브라우저용 WebSocket 클라이언트 라이브러리 | `resources/js/echo.js` |
| **Channel(채널)** | 이벤트가 오가는 "방" 이름 | `chat.5`, `event-rotation.3` … |
| **Private 채널** | 입장 자격 검사가 있는 방 | `routes/channels.php`에서 규칙 정의 |
| **Public 채널** | 누구나 들을 수 있는 방 | 공개 게임, 관리자 알림 등 |
| **Event(이벤트)** | "어느 방에 / 어떤 이름으로 / 무슨 데이터를" 보낼지 담은 PHP 클래스 | `app/Events/*.php` |
| **Inertia** | 서버(Laravel)가 React 페이지에 props를 직접 내려주는 연결 도구 | `Inertia::render('Home', [...])` |

> 핵심: **WebSocket은 "신호 전달"만 합니다.** 저장·계산 같은 진짜 일은 일반 HTTP 요청으로 PHP에서 처리합니다.

---

## 1-1. 따라하기 튜토리얼 — "공지 알림" 실시간 기능을 직접 만들어 보기

아래 순서대로 하면 **"한 명이 공지를 보내면, 같은 행사에 로그인한 다른 사람 화면 위에 노란 공지 배너가 즉시 뜨는"** 기능이 완성됩니다. (새로고침 없음)

최종 결과 (미리보기):

```
[관리자/보내는 사람]  공지 입력 → [보내기] 클릭
                                    │
                                    ▼ (0.1초 이내)
[참가자 화면 Home]   ┌──────────────────────────────┐
                    │ 📢 7시 30분에 2차 이동합니다!   │  ← 새로고침 없이 나타남
                    └──────────────────────────────┘
```

> 이 예제용 코드(`NoticePosted` 등)는 아직 프로젝트에 없는 **연습용**입니다. 실제 기능을 만들 때 이름만 바꿔 같은 순서로 하면 됩니다.

### 준비물 확인 (이 프로젝트는 이미 되어 있음 ✅)

| 필요한 것 | 이 프로젝트 | 새 프로젝트라면 |
|---|---|---|
| Reverb 패키지 | `composer.json`의 `laravel/reverb` ✅ | `php artisan install:broadcasting` 한 번이면 Reverb·Echo 설치와 `.env` 키 생성까지 자동 |
| Echo/pusher JS | `package.json`의 `laravel-echo`, `pusher-js` ✅ | 위 명령이 같이 설치 |
| 채널 라우트 등록 | `bootstrap/app.php`에 `channels: routes/channels.php` ✅ | 위 명령이 등록 |
| `.env` 키 | `REVERB_APP_ID/KEY/SECRET`, `VITE_REVERB_*` | `.env.example` 참고 |
| CSRF meta 태그 | `resources/views/app.blade.php` ✅ | private 채널 인증에 필요 |
| Reverb 서버 실행 | 로컬: `docker compose up -d` 시 `reverb` 컨테이너가 자동 실행 | `php artisan reverb:start` |
| 프론트 빌드 | `npm run dev` (또는 `npm run build`) | 동일 |

**Step 0. 실행 확인**

```bash
docker compose up -d
docker compose exec php npm run dev     # 별도 터미널에서 켜 두기
```

기대 결과: `docker compose ps` 에 `reverb` 컨테이너가 `running` 으로 보입니다. 참가자로 로그인해 `http://localhost:9083/home` 에 들어간 상태로 다음 단계로 갑니다.

---

### Step 1. 이벤트 클래스 만들기 (서버: "무엇을 어디로 보낼지")

```bash
docker compose exec php php artisan make:event NoticePosted
```

생성된 `app/Events/NoticePosted.php` 를 아래처럼 바꿉니다.

```php
<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * 같은 행사 참가자 화면에 공지 배너를 띄운다.
 */
class NoticePosted implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public int $eventId,
        public string $title,
    ) {
    }

    /** 어느 방으로? → 행사 참가자 방 (이미 channels.php 에 규칙이 있음) */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('event-rotation.' . $this->eventId)];
    }

    /** 프론트가 들을 이벤트 이름 */
    public function broadcastAs(): string
    {
        return 'notice.posted';
    }

    /** 같이 보낼 데이터 */
    public function broadcastWith(): array
    {
        return ['title' => $this->title];
    }
}
```

이 단계에서 정한 3가지(방 이름, 이벤트 이름, 데이터)를 프론트가 그대로 맞춰야 합니다.

| 서버에서 정한 것 | 프론트에서 맞출 곳 |
|---|---|
| `event-rotation.{eventId}` | `realtime.js` 가 이미 구독 중 (새 방을 만들 때만 `channels.php` 에 추가) |
| `notice.posted` | `realtime.js` 이벤트 배열 + `useRealtimeEvent('notice.posted', ...)` |
| `['title' => ...]` | 핸들러의 `({ title })` |

기대 결과: 아직 화면에 변화 없음. (파일만 생김)

---

### Step 2. 프론트가 이 이벤트를 듣도록 등록

`resources/js/realtime.js` 의 배열에 이름 하나를 추가합니다.

```js
// 변경 전
const EVENT_ROTATION_EVENTS = ['rotation.updated', 'event.voting.opened', 'event.closed'];

// 변경 후
const EVENT_ROTATION_EVENTS = ['rotation.updated', 'event.voting.opened', 'event.closed', 'notice.posted'];
```

이 한 줄이 `echo.private('event-rotation.{id}').listen('.notice.posted', ...)` 를 만들어 줍니다. (이름 앞에 `.` 은 코드가 알아서 붙임)

기대 결과: 아직 화면 변화 없음. 하지만 이제 브라우저가 이 이벤트가 오면 받을 준비가 됐습니다.

---

### Step 3. 화면에서 받아서 보여주기

`resources/js/Pages/Home.jsx` 에 추가합니다. (`useState`, `useRealtimeEvent` 는 이미 import 되어 있는지 확인. `useRealtimeEvent` 는 `@/realtime` 에서 import)

```jsx
// 컴포넌트 함수 안, 다른 useRealtimeEvent 들 근처
const [notice, setNotice] = useState(null);
useRealtimeEvent('notice.posted', ({ title }) => setNotice(title));
```

```jsx
// return 안, 보이고 싶은 위치(예: 맨 위)
{notice && (
    <div className="m-4 rounded-xl bg-yellow-100 p-3 text-sm font-bold">
        📢 {notice}
    </div>
)}
```

기대 결과: 아직 변화 없음. (공지가 오면 배너가 뜰 준비 완료)

---

### Step 4. 서버에서 신호 한 번 쏴보기 (가장 먼저 성공을 확인하는 단계)

로그인한 참가자의 `event_id` 가 `1` 이라고 가정합니다. (다르면 그 값으로)

```bash
docker compose exec php php artisan tinker --execute 'broadcast(new App\Events\NoticePosted(1, "7시 30분에 2차 이동합니다!"));'
```

기대 결과:

- 열어둔 `/home` 화면 위에 **노란 배너 "📢 7시 30분에 2차 이동합니다!" 가 새로고침 없이 나타남**.
- 아무 일도 안 일어나면 아래 "문제 해결"로 갑니다.

브라우저 개발자도구 → Network → WS → `app/...` 연결의 Messages 에서 실제로 오간 내용을 볼 수 있습니다.

```
← {"event":"pusher_internal:subscription_succeeded","channel":"private-event-rotation.1"}   // 입장 성공
← {"event":"notice.posted","channel":"private-event-rotation.1","data":"{\"title\":\"7시 30분에 2차 이동합니다!\"}"}   // 공지 도착
```

(채널 이름 앞에 `private-` 이 붙어 보이는 것은 정상입니다.)

---

### Step 5. 진짜 기능처럼: 화면 버튼 → HTTP 요청 → 서버가 방송

지금까지는 터미널이 보냈습니다. 실제로는 **사용자가 버튼을 누르면 일반 HTTP 요청이 서버로 가고, 서버가 방송**합니다.

**5-1. 라우트** (`routes/web.php`, `auth:web` 그룹 안)

```php
Route::post('/notice-test', [MemberPageController::class, 'postNotice'])->name('notice.test');
```

**5-2. 컨트롤러** (`MemberPageController`)

```php
public function postNotice(Request $request): RedirectResponse
{
    $validated = $request->validate([
        'title' => 'required|string|max:100',
    ]);

    // 1) 보통은 여기서 DB 저장 등 "진짜 일"을 한다.
    // 2) 저장이 끝난 뒤에 방송한다.
    broadcast(new NoticePosted(auth('web')->user()->event_id, $validated['title']));

    return back()->with('success', '공지를 보냈어요.');
}
```

**5-3. 프론트 버튼** (`Home.jsx` 등, `router` 는 `@inertiajs/react` 에서 import)

```jsx
import { router } from '@inertiajs/react';

const [draft, setDraft] = useState('');
const sendNotice = () => router.post('/notice-test', { title: draft }, { preserveScroll: true });

<input value={draft} onChange={(e) => setDraft(e.target.value)} />
<button onClick={sendNotice}>공지 보내기</button>
```

기대 결과 (브라우저 2개로 테스트: 일반 창 + 시크릿 창에 각각 같은 행사 참가자로 로그인):

```
창 A: 입력 "점심 먹고 오세요" → [공지 보내기]
        │  POST /notice-test (HTTP)
        ▼
     Laravel: 검증 → broadcast(NoticePosted)
        ▼
     Reverb → event-rotation.1 구독자 전원
        ▼
창 A, 창 B 모두: 노란 배너 "📢 점심 먹고 오세요" 가 즉시 표시
```

- **보낸 사람 본인 화면에도 배너가 뜹니다.** (본인 제외를 원하면 `broadcast(...)->toOthers()` 를 쓰는데, 이 프로젝트에서는 쓰지 않습니다.)
- 다른 행사 참가자(event_id 가 다른 사람)는 `channels.php` 규칙에서 거절되어 받지 못합니다.

---

### Step 6. (선택) "내용은 서버에서 다시 받기" 패턴으로 바꾸기

공지 내용을 방송에 실어 보내는 대신, **"공지가 바뀌었다"는 신호만 보내고 화면은 Inertia로 서버에서 다시 받는** 방식입니다. 로테이션 진행, 메시지 수신 등 이 프로젝트 대부분의 기능이 이 방식입니다. (서버가 가공한 데이터를 프론트에서 또 가공할 필요가 없음)

```php
// 컨트롤러: 화면 데이터는 Inertia props 로 내려준다 (Home 을 내려주는 메서드에 추가)
return Inertia::render('Home', [
    // ... 기존 props ...
    'notice' => fn () => Cache::get("notice.{$event->id}"),   // 예: 저장된 최신 공지
]);
```

```jsx
// Home.jsx: props 로 받는다
export default function Home({ notice /* , ...기존 props */ }) {
    // 신호가 오면 notice 만 서버에서 다시 받는다 (부분 재조회)
    useRealtimeEvent('notice.posted', () => requestReload(['notice']));

    return notice ? <div>📢 {notice}</div> : null;
}
```

`requestReload(['notice'])` 는 내부적으로 `router.reload({ only: ['notice'] })` 를 보냅니다. 서버는 `notice` prop 만 다시 계산해 내려주고, 화면이 새로고침 없이 갱신됩니다.

| 방식 | 장점 | 언제 쓰나 |
|---|---|---|
| **A. payload 에 담아 보냄** (Step 3~5) | 서버 왕복이 없어 빠름 | 작은 데이터, 즉시 반영, 본인만의 상태(메시지 한 건 추가 등) |
| **B. 신호만 보내고 재조회** (Step 6) | 화면 계산 로직이 서버 한 곳에만 있음 | 좌석/매칭처럼 서버가 계산한 데이터 |

---

### 문제 해결: 안 보일 때 이 순서로 확인

| 순서 | 확인 | 방법 | 정상일 때 |
|---|---|---|---|
| 1 | Reverb 가 떠 있나 | `docker compose ps` | `reverb` running |
| 2 | 브라우저가 연결됐나 | 개발자도구 → Network → WS | `101 Switching Protocols` 연결이 보임 |
| 3 | 입장(인증)이 됐나 | Network 에서 `broadcasting/auth` | `200`. `403` 이면 `channels.php` 규칙 불일치(다른 행사/미로그인) |
| 4 | 방에 들어갔나 | WS Messages | `subscription_succeeded` 가 보임 |
| 5 | 신호가 도착했나 | WS Messages | `"event":"notice.posted"` 가 보임. 안 오면 서버 쪽(`broadcast` 호출·이벤트 이름·eventId) 문제 |
| 6 | 신호는 왔는데 화면이 그대로 | `realtime.js` 배열에 이름이 있나, `useRealtimeEvent` 이름 철자 | 철자가 `broadcastAs()` 와 정확히 같아야 함 |
| 7 | 코드를 고쳤는데 그대로 | `VITE_*`/JS 수정 후 `npm run dev` 재시작 또는 `npm run build` | 브라우저 강력 새로고침 |

Reverb 로그를 직접 보고 싶다면 (컨테이너 로그):

```bash
docker compose logs -f reverb
```

---

## 2. 전체 흐름 한눈에 (메시지 보내기 예시)

```
[보내는 사람 브라우저]                         [받는 사람 브라우저]
        │                                              ▲
        │ ① POST /messages (일반 HTTP)                  │ ④ WebSocket 으로 신호 도착
        ▼                                              │
  [Laravel Controller]                           [Reverb 서버]
   - DB 저장                                            ▲
   - ② broadcast(new MessageSent($message)) ───────────┘
                                                  ③ chat.{받는사람id} 방에 전달
```

받는 사람 브라우저에서는 이후 이렇게 됩니다.

```
④ 신호 도착 → ⑤ useRealtimeEvent 핸들러 실행 → ⑥ 화면 state 갱신 (또는 Inertia 재조회)
```

---

## 3. 서버 쪽 코드 (Laravel)

### 3-1. 이벤트 클래스 — "무엇을 어디로 보낼지" (`app/Events/MessageSent.php`)

```php
class MessageSent implements ShouldBroadcastNow   // Now = 큐를 거치지 않고 즉시 전송
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Message $message) {}

    // ① 어느 방으로? → 받는 사람의 개인 방
    public function broadcastOn(): array
    {
        return [new PrivateChannel('chat.' . $this->message->receiver_id)];
    }

    // ② 프론트에서 들을 이벤트 이름
    public function broadcastAs(): string
    {
        return 'message.sent';
    }

    // ③ 같이 보낼 데이터 (보낸 사람은 익명이라 넣지 않음)
    public function broadcastWith(): array
    {
        return [
            'id'      => $this->message->id,
            'body'    => $this->message->body,
            'is_read' => $this->message->read_at !== null,
            'sent_at' => $this->message->created_at?->format('Y/n/j H:i'),
        ];
    }
}
```

- `PrivateChannel` → 입장 검사가 있는 방, `Channel` → 누구나 들어올 수 있는 방.
- 이벤트 클래스는 "편지 봉투"입니다. 로직은 넣지 않습니다.

### 3-2. 이벤트 던지기 — 컨트롤러/서비스에서 (`MemberPageController`)

```php
// 저장이 끝난 뒤에 던진다
broadcast(new MessageSent($message));
```

이 프로젝트는 `broadcast(new ...)` 헬퍼를 씁니다. (`RotationService`, `SeatingService`, `AfterService` 등에서도 동일)

### 3-3. 방 입장 규칙 — `routes/channels.php`

private 채널은 구독할 때마다 Laravel이 "이 사람 들어와도 돼?"를 검사합니다.

```php
// 본인만 자기 방(chat.{id})에 들어올 수 있다
Broadcast::channel('chat.{memberId}', function (Member $member, int $memberId) {
    return (int) $member->id === $memberId;     // true 면 입장 허용
}, ['guards' => ['web']]);

// 같은 행사 회원만
Broadcast::channel('event-rotation.{eventId}', function (Member $member, int $eventId) {
    return (int) $member->event_id === $eventId;
}, ['guards' => ['web']]);

// 같은 행사 && 지금 그 테이블에 앉아 있는 회원만 (게임용)
Broadcast::channel('table-poll.{eventId}.{tableNo}', function (Member $member, int $eventId, int $tableNo) {
    return (int) $member->event_id === $eventId
        && $member->currentTableNo() === $tableNo;
}, ['guards' => ['web']]);
```

- `{memberId}` 같은 `{}` 부분이 클로저 인자로 들어옵니다.
- `Member $member` 는 로그인한 회원(세션)입니다. 로그인 안 했으면 거절됩니다.
- 같은 형태의 `table-halli.*`, `table-liar.*` 채널도 있습니다.

### 3-4. Inertia로 화면 데이터 내려주기 (`MemberPageController`)

```php
return Inertia::render('Home', [         // resources/js/Pages/Home.jsx 로 연결
    'rotations'   => $rotations,         // 이 값들이 React 컴포넌트의 props 가 됨
    'eventStatus' => $eventStatus,
    'myVotedIds'  => $myVotedIds,
]);
```

모든 페이지에 공통으로 필요한 값(로그인 정보, 안읽음 수 등)은 `app/Http/Middleware/HandleInertiaRequests.php`의 `share()` 에서 내려줍니다.

---

## 4. 프론트 쪽 코드 (React)

### 4-1. 연결 설정 — `resources/js/echo.js`

```js
const echo = new Echo({
    broadcaster: 'reverb',
    key:      import.meta.env.VITE_REVERB_APP_KEY,
    wsHost:   import.meta.env.VITE_REVERB_HOST,
    wsPort:   import.meta.env.VITE_REVERB_PORT ?? 80,
    wssPort:  import.meta.env.VITE_REVERB_PORT ?? 443,
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
    auth: { headers: { 'X-CSRF-TOKEN': /* meta 태그의 CSRF 토큰 */ } },  // private 채널 인증용
});
export default echo;
```

### 4-2. 구독은 딱 한 곳에서 — `resources/js/realtime.js` + `Layouts/AppLayout.jsx`

```jsx
// AppLayout.jsx (로그인 후 모든 화면을 감싸는 레이아웃)
useRealtimeConnection(auth?.user?.id ?? null, eventId);
```

```js
// realtime.js 안에서 하는 일 (요약)
const CHAT_EVENTS           = ['message.sent', 'message.read', 'request.read', 'request.replied'];
const EVENT_ROTATION_EVENTS = ['rotation.updated', 'event.voting.opened', 'event.closed'];

const channel = echo.private(`chat.${memberId}`);               // 내 개인 방 구독
CHAT_EVENTS.forEach((ev) => channel.listen(`.${ev}`, (payload) => emit(ev, payload)));

const channel2 = echo.private(`event-rotation.${eventId}`);     // 행사 방 구독
EVENT_ROTATION_EVENTS.forEach((ev) => channel2.listen(`.${ev}`, (payload) => emit(ev, payload)));
```

- `listen('.message.sent')` 의 **맨 앞 점(`.`)** 은 PHP `broadcastAs()` 로 정한 이름을 그대로 쓴다는 뜻입니다. 빼먹으면 안 들립니다.
- 받은 신호는 `emit()` 이 "이 이벤트에 관심 있는 화면들"에게 나눠줍니다.
- 이렇게 **한 곳에서만 구독**해서, 화면 하나가 채널을 끊어 다른 화면이 못 듣는 문제를 막았습니다.

### 4-3. 각 화면은 "이벤트만 받는다" — `useRealtimeEvent`

**방법 A. 데이터가 payload에 들어있을 때 → state 직접 갱신** (`Pages/Chats.jsx`)

```jsx
useRealtimeEvent('message.sent', (message) => {
    setMessages((prev) => [{ ...message, is_read: false }, ...prev]);   // 받은 메시지를 맨 위에 추가
});
useRealtimeEvent('message.read', ({ message_ids: ids = [] }) => {
    setSentMessages((prev) => prev.map((m) => (ids.includes(m.id) ? { ...m, is_read: true } : m)));
});
```

**방법 B. 신호만 오고 데이터는 서버에서 다시 받기 → `requestReload`** (`Pages/Home.jsx`, `Votes.jsx`, `AppLayout.jsx`)

```jsx
useRealtimeEvent('rotation.updated', () => requestReload());                       // 화면 props 전체 재조회
useRealtimeEvent('message.sent',     () => requestReload(['received', 'unreadCount'])); // 필요한 props 만 재조회
```

`requestReload` 는 내부에서 Inertia의 `router.reload()` 를 호출합니다.

```js
router.reload();                       // 전체 props 다시 받기
router.reload({ only: ['received'] }); // 특정 props 만 다시 받기
```

- 같은 순간에 여러 곳이 재조회를 요청하면 **한 번으로 합쳐서** 보냅니다.
- 서버가 `Inertia::render(...)` 로 최신 값을 다시 내려주므로, **화면 가공 로직을 프론트에 또 만들 필요가 없습니다.**
- 예: `RotationUpdated` 는 `eventId` 만 담고, 참가자 화면은 이 신호를 받아 서버에서 새 좌석을 다시 받아옵니다.

### 4-4. 끊김 보정 (`AppLayout.jsx`)

모바일에서 화면 잠금/네트워크 전환으로 WebSocket이 끊기면 그 사이 이벤트를 놓칩니다. 그래서 **연결 복구 또는 탭이 다시 보일 때 `router.reload()` 로 현재 화면을 서버 기준으로 따라잡습니다.** (너무 잦은 재조회는 3초 간격 제한)

---

## 5. 예외: 게임 화면은 직접 구독한다

테이블 게임(`Pages/Games/TablePoll.jsx`, `HalliGalli.jsx`, `LiarGame.jsx`)과 공개 페이지(`Pages/Public/*`)는 위 공통 구조를 쓰지 않고 `echo` 를 직접 씁니다. 해당 화면에 있는 동안에만 필요한 채널이기 때문입니다.

```jsx
// Games/TablePoll.jsx
useEffect(() => {
    const channelName = `table-poll.${eventId}.${tableNo}`;
    const channel = echo.private(channelName);

    channel.listen('.table-poll.voted', (payload) => {          // 누가 한 표 던졌다
        setCounts((prev) => payload.answer === 'yes'
            ? { ...prev, yes: prev.yes + 1 }
            : { ...prev, no:  prev.no  + 1 });
    });

    return () => echo.leave(`private-${channelName}`);          // 화면 떠날 때 반드시 해제
}, [eventId, tableNo]);
```

투표 버튼을 누르면:

```jsx
postJson('/games/table-poll/vote', { question_index: questionIndex, answer });  // ① HTTP 로 서버에 전송
```

서버는 Redis에 집계한 뒤 `broadcast(new TablePollVoted(...))` 를 던지고, **같은 테이블 사람들(나 포함)** 이 그 신호를 받아 카운트를 올립니다. (즉 "카운트는 방송 왕복으로 반영"됩니다.)

공개 페이지(`Public/Poll.jsx` 등)는 로그인 없이 보므로 `echo.channel('public-poll')` 처럼 **public 채널**을 씁니다.

---

## 6. 새 실시간 기능 추가하는 법 (체크리스트)

예: "관리자가 공지를 올리면 같은 행사 참가자 화면에 알림" 을 만든다고 가정합니다.

### Step 1. 이벤트 클래스 만들기

```bash
php artisan make:event NoticePosted
```

```php
class NoticePosted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public int $eventId, public string $title) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('event-rotation.' . $this->eventId)];  // 이미 있는 행사 방 재사용
    }

    public function broadcastAs(): string
    {
        return 'notice.posted';
    }

    public function broadcastWith(): array
    {
        return ['title' => $this->title];
    }
}
```

### Step 2. 새 채널이 필요하면 `routes/channels.php` 에 입장 규칙 추가
위 예처럼 기존 `event-rotation.{eventId}` 를 재사용하면 이 단계는 생략합니다.

### Step 3. 저장 후 이벤트 던지기

```php
broadcast(new NoticePosted($eventId, $title));
```

### Step 4. `realtime.js` 의 이벤트 목록에 이름 추가 (기존 채널을 쓸 때)

```js
const EVENT_ROTATION_EVENTS = ['rotation.updated', 'event.voting.opened', 'event.closed', 'notice.posted'];
```

### Step 5. 화면에서 받기

```jsx
useRealtimeEvent('notice.posted', ({ title }) => { /* state 갱신 */ });
// 또는 서버에서 다시 받기
useRealtimeEvent('notice.posted', () => requestReload(['notices']));
```

### 자주 하는 실수
- `broadcastAs()` 이름과 `listen('.이름')`, `CHAT_EVENTS` 배열 이름이 **한 글자라도 다르면** 안 들립니다.
- `listen` 에서 맨 앞 `.` 을 빼먹음.
- 채널 규칙이 없는 private 채널을 구독 → `/broadcasting/auth` 가 403.
- 컴포넌트에서 직접 구독했는데 `echo.leave(...)` 를 안 해서 중복 수신.

---

## 7. 인프라 구성 (참고)

```
브라우저 ──① HTTP──▶ nginx ──▶ PHP-FPM(Laravel) ──broadcast──▶ Reverb(:9997)
        ◀─② WSS────  nginx(location /app) ──proxy_pass 127.0.0.1:9997──▶ Reverb
```

- 브라우저의 WebSocket 접속(`/app`)은 nginx가 받아 Reverb로 넘깁니다. (`docker/nginx/conf.d/default-railway.conf`)
- 운영(Railway)은 한 컨테이너에서 supervisor가 `reverb:start --port=9997` 를 포함해 여러 프로세스를 띄웁니다. (`docker/supervisor-railway.conf`)
- 로컬은 `docker-compose.yml` 의 `reverb` 서비스가 따로 뜨고 호스트 `9997` 로 노출됩니다.
- private 채널 인증은 Echo가 `POST /broadcasting/auth` 를 호출해 PHP에서 `channels.php` 규칙으로 처리합니다. (CSRF 토큰 필요)

### 환경변수 (연결이 안 될 때 점검)

| 구분 | 키 | 비고 |
|---|---|---|
| 서버 | `BROADCAST_CONNECTION=reverb` | 브로드캐스터 드라이버 |
| 서버 | `REVERB_APP_ID/KEY/SECRET`, `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME` | PHP가 Reverb로 보낼 때 사용 |
| 브라우저 | `VITE_REVERB_APP_KEY/HOST/PORT/SCHEME` | **빌드 시점에 박힘 → 변경 후 `npm run build` 필수** |

1. `REVERB_APP_KEY` 와 `VITE_REVERB_APP_KEY` 가 같은가? (가장 흔한 원인)
2. Reverb가 떠 있고 nginx `/app` 프록시가 맞는가?
3. `VITE_*` 변경 후 다시 빌드했는가?
4. 운영 도메인이 HTTPS인가? (wss 필요)
5. private 채널이 안 되면 `/broadcasting/auth` 가 200인지 확인 (세션·CSRF)

---

## 8. 채널·이벤트 전체 지도

### 채널 (`routes/channels.php` + public)

| 채널 | 종류 | 누가 들어올 수 있나 |
|---|---|---|
| `chat.{memberId}` | private | 본인 |
| `event-rotation.{eventId}` | private | 그 행사 회원 |
| `table-poll.{eventId}.{tableNo}` | private | 같은 행사 && 현재 그 테이블 착석 회원 |
| `table-halli.{eventId}.{tableNo}` | private | 위와 동일 |
| `table-liar.{eventId}.{tableNo}` | private | 위와 동일 |
| `admin-requests` | public | 관리자 화면 (요청 알림) |
| `event-messages.{eventId}` | public | 관리자 메시지 조회 화면 |
| `event-drinks.{eventId}` | public | 음료 선택/서빙 알림 |
| `public-poll`, `public-liar`, `public-halli`, `public-connect-four` | public | 공개 게임 페이지 |

### 이벤트 (`app/Events/*`, 모두 `ShouldBroadcastNow`)

| 이벤트 | 채널 | 프론트 이름 | 언제 |
|---|---|---|---|
| `MessageSent` | `chat.{수신자}` | `message.sent` | 메시지 전송 |
| `MessageRead` | `chat.{발신자}` | `message.read` | 메시지 읽힘 |
| `AdminRequestRead` | `chat.{회원}` | `request.read` | 관리자가 요청 확인 |
| `AdminRequestReplied` | `chat.{회원}` | `request.replied` | 관리자가 요청에 답장 |
| `RotationUpdated` | `event-rotation.{행사}` | `rotation.updated` | 로테이션 턴 진행 |
| `EventVotingOpened` | `event-rotation.{행사}` | `event.voting.opened` | 매칭(투표) 시작 |
| `EventClosed` | `event-rotation.{행사}` | `event.closed` | 행사 종료 |
| `AdminRequestSent` | `admin-requests` | `request.sent` | 회원이 관리자에게 요청 |
| `EventMessageSent` | `event-messages.{행사}` | `message.sent` | 행사 단위 메시지(관리자용) |
| `MemberDrinkChosen` / `MemberDrinkServed` | `event-drinks.{행사}` | `drink.chosen` / `drink.served` | 음료 선택 / 서빙 |
| `TablePollVoted` / `TablePollQuestionChanged` | `table-poll.{행사}.{테이블}` | `table-poll.voted` / `table-poll.question` | Yes/No 게임 |
| `TableHalliUpdated` | `table-halli.{행사}.{테이블}` | `table-halli.updated` | 할리갈리 |
| `TableLiarUpdated` | `table-liar.{행사}.{테이블}` | `table-liar.updated` | 라이어 게임 |
| `PublicPollVoted` / `PublicPollQuestionChanged` / `PublicPollPresence` | `public-poll` | `public-poll.voted` / `.question` / `.presence` | 공개 투표 게임 |
| `PublicLiarUpdated` | `public-liar` | `public-liar.updated` | 공개 라이어 |
| `PublicHalliUpdated` | `public-halli` | `public-halli.updated` | 공개 할리갈리 |
| `PublicConnectFourUpdated` | `public-connect-four` | `public-connect-four.updated` | 공개 커넥트포 |

---

## 9. 관련 파일 빠른 참조

| 관심사 | 파일 |
|---|---|
| WebSocket 연결 설정 | `resources/js/echo.js` |
| 구독/이벤트 분배/재조회 | `resources/js/realtime.js` |
| 구독 호출 위치(레이아웃) + 끊김 보정 | `resources/js/Layouts/AppLayout.jsx` |
| 채널 정의 & 입장 권한 | `routes/channels.php` |
| 브로드캐스트 이벤트 | `app/Events/*.php` |
| 이벤트를 던지는 곳 | `MemberPageController`, `Services/Rotation/{RotationService,SeatingService,AfterService}` |
| Inertia 공통 props | `app/Http/Middleware/HandleInertiaRequests.php` |
| 참가자 화면 | `resources/js/Pages/{Home,Votes,Chats,Notes,Requests}.jsx`, `Pages/Games/*`, `Pages/Public/*` |
| Reverb 실행 | `docker/supervisor-railway.conf`(운영), `docker-compose.yml`(로컬) |
| nginx `/app` 프록시 | `docker/nginx/conf.d/default-railway.conf` |
