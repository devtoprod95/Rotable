import { Head } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState } from 'react';
import ConfirmModal from '@/Components/ConfirmModal';
import MatchSaveBar from '@/Components/MatchSaveBar';
import Placeholder from '@/Components/Placeholder';
import ProfileDetailModal from '@/Components/ProfileDetailModal';
import ProfileSpecs from '@/Components/ProfileSpecs';
import useBodyScrollLock from '@/useBodyScrollLock';

/**
 * 1:1 로테이션 체험 데모 (공개, 비인증) — /public/demo/solo
 *
 * 참가자 앱 화면(홈 · 질문카드 · 매칭 결과 · 어필)을 가짜 데이터로 그대로 눌러 볼 수 있게 한다.
 * - 서버 요청·저장 없음. 모든 상태는 이 화면(메모리)에만 있고 새로고침하면 처음으로 돌아간다.
 * - 문구·버튼 이름은 Home.jsx / Votes.jsx / Notes.jsx / AppLayout.jsx 와 맞춘다. 앱 문구가 바뀌면 여기도 함께 고친다.
 * - 사용법 안내(/public/usage/solo) 맨 아래 "직접 해보기" 버튼으로 들어온다.
 * - 1번 째 로테이션부터 시작해 [(체험) 로테이션 진행]으로 턴을 넘기면, 앱처럼 방금 끝난 턴 상대를 묻는
 *   [패스] / [매칭 희망] 창이 뜬다. 행사를 끝내면 애프터 결과 창도 앱처럼 뜬다.
 */

const MAX_VOTES = 3;

/** 가짜 상대 (여자 4명). likesMe: 체험용 "상대도 나를 골랐다" 가정 */
const PARTNERS = [
    { id: 1, name: '4',  job: '디자이너', birth_year: 1995, height: 165, mbti: 'ENFP', region: '강남구', merit: '잘 웃고 리액션이 좋아요', hobby: '요즘 러닝에 빠졌어요', tmi: '민트초코 파입니다 🍫', likesMe: true },
    { id: 2, name: '7',  job: '회사원',   birth_year: 1996, height: 163, mbti: 'INFJ', region: '송파구', merit: '배려심이 깊어요',        hobby: '전시 보러 다녀요',     tmi: '길치예요',            likesMe: false },
    { id: 3, name: '9',  job: '간호사',   birth_year: 1994, height: 168, mbti: 'ESTJ', region: '분당구', merit: '성실하고 꾸준해요',      hobby: '요리에 재미 붙였어요', tmi: '물을 하루 2L 마셔요', likesMe: true },
    { id: 4, name: '12', job: '교사',     birth_year: 1997, height: 160, mbti: 'ISFP', region: '마포구', merit: '경청을 잘해요',          hobby: '여행 다니는 걸 좋아해요', tmi: '아침형 인간입니다',  likesMe: false },
];

const QUESTIONS = [
    { emoji: '☕', label: '가볍게 시작',     list: ['오늘 여기까지 오는 길은 어땠어요?', '주말엔 보통 어떻게 보내세요?'] },
    { emoji: '😂', label: '웃음 터지는 질문', list: ['나를 한 줄 광고 문구로 판다면요?', '깻잎 논쟁, OK예요 안 OK예요?'] },
    { emoji: '💘', label: '연애관',          list: ['연애할 때 가장 중요하게 보는 건 뭐예요?', '연락은 자주 하는 편이세요?'] },
];

const TABS = [
    { key: 'home',      icon: '🏠', label: '홈' },
    { key: 'questions', icon: '❓', label: '질문카드' },
    { key: 'result',    icon: '💝', label: '매칭 결과' },
    { key: 'note',      icon: '💌', label: '어필' },
];

/**
 * 체험 미션. 위에서부터 차례로만 진행한다. (순서 밖의 버튼은 눌러도 동작하지 않고 안내만 뜬다)
 *  - tab   : 이 미션을 하는 탭. 다른 탭에 있으면 먼저 그 탭으로 가라고 안내한다.
 *  - target: 이 미션에서 누를 수 있는 것. null 이면 탭에 들어가기만 하면 완료.
 */
const MISSIONS = [
    { key: 'rotate',    tab: 'home',      target: 'rotate',   text: '[(체험) 로테이션 진행] 버튼을 눌러보세요 (실제로는 운영진이 눌러요)' },
    { key: 'prompt',    tab: 'home',      target: 'prompt',   text: '뜬 창에서 [💘 매칭 희망] 또는 [패스]를 눌러보세요' },
    { key: 'rotateAll', tab: 'home',      target: 'rotate',   text: '마지막 로테이션까지 진행하고, 뜨는 창마다 답해보세요' },
    { key: 'pick',      tab: 'home',      target: 'card',     text: '선택을 바꾸고 싶으면 상대 카드를 눌러보세요' },
    { key: 'save',      tab: 'home',      target: 'save',     text: '아래 [매칭 선택 저장] 버튼을 눌러보세요' },
    { key: 'detail',    tab: 'home',      target: 'detail',   text: '카드의 [ℹ️ 상세]를 눌러 프로필을 봐보세요' },
    { key: 'questions', tab: 'questions', target: null,       text: '아래 [질문카드] 탭을 눌러보세요' },
    { key: 'after',     tab: 'home',      target: 'after',    text: '만난 상대 중 한 명의 카드에서 [☕ 애프터]를 눌러보세요' },
    { key: 'end',       tab: 'result',    target: 'end',      text: '"(체험) 행사 끝내기" 버튼을 눌러보세요' },
    { key: 'afterRes',  tab: 'home',      target: 'afterRes', text: '아래 [홈] 탭에서 애프터 결과 창을 확인하고 [닫기]를 눌러보세요' },
    { key: 'noteRead',  tab: 'note',      target: null,       text: '아래 [어필] 탭을 눌러 받은 어필을 확인해보세요' },
    { key: 'note',      tab: 'note',      target: 'noteSend', text: '아래 [어필 보내기]에서 💌 전달을 눌러 보내보세요' },
    { key: 'noteSent',  tab: 'note',      target: 'sentTab',  text: '[보낸 어필] 탭을 눌러 보낸 어필을 확인해보세요' },
];

/** 지금 눌러야 할 곳 강조 */
const HL = ' ring-4 ring-sky-400 ring-offset-2 animate-pulse';

export default function Demo() {
    const [tab, setTab]                 = useState('home');
    const [selected, setSelected]       = useState([]);
    const [savedIds, setSavedIds]       = useState([]);
    const [afterId, setAfterId]         = useState(null);
    const [afterTarget, setAfterTarget] = useState(null);
    const [detailMember, setDetail]     = useState(null);
    const [ended, setEnded]             = useState(false);
    const [sentNotes, setSentNotes]     = useState([]);
    const [pendingTab, setPendingTab]   = useState(null);
    const [done, setDone]               = useState({});
    const [round, setRound]             = useState(1);    // 지금 로테이션 (1 ~ PARTNERS.length)
    const [prompt, setPrompt]           = useState(null); // 턴 종료 매칭 선택 창 { roundNo, member }
    const [afterSeen, setAfterSeen]     = useState(false); // 애프터 결과 창을 닫았는지

    // 상단(체험 모드 + 할 일)은 fixed 로 고정한다. (html·body 가 overflow-x:hidden 이라 sticky 가 동작하지 않음)
    // 할 일 문구 길이에 따라 높이가 바뀌므로, 실제 높이만큼 본문을 아래로 내린다.
    const headerRef                       = useRef(null);
    const [headerHeight, setHeaderHeight] = useState(0);
    useEffect(() => {
        const el = headerRef.current;
        if (!el || typeof ResizeObserver === 'undefined') {
            return undefined;
        }
        const ro = new ResizeObserver(() => setHeaderHeight(el.offsetHeight));
        ro.observe(el);
        return () => ro.disconnect();
    }, []);

    const mark = (key) => setDone((prev) => (prev[key] ? prev : { ...prev, [key]: true }));

    const dirty = useMemo(
        () => [...selected].sort().join(',') !== [...savedIds].sort().join(','),
        [selected, savedIds],
    );

    const mission = MISSIONS.find((m) => !done[m.key]) ?? null;

    // ── 순서대로만 누르게 하는 안내 ──
    //  free(모두 완료) 이면 자유롭게. 아니면 지금 미션의 탭 · 대상만 동작하고, 나머지는 안내 토스트만 띄운다.
    const [nudge, setNudge] = useState(0); // 순서 밖을 누른 시각 (0 이면 안내 숨김)

    const free       = mission === null;
    const onRightTab = !free && tab === mission.tab;
    const guide      = {
        can:   (target) => free || (onRightTab && mission.target === target),
        hl:    (target) => !free && onRightTab && mission.target === target,
        block: () => setNudge(Date.now()),
    };
    const canTab     = (key) => free || key === mission.tab || key === tab;
    const hlTab      = (key) => !free && !onRightTab && key === mission.tab;
    const tabLabelOf = (key) => TABS.find((t) => t.key === key)?.label ?? '';

    useEffect(() => {
        if (!nudge) {
            return undefined;
        }
        const timer = setTimeout(() => setNudge(0), 1600);
        return () => clearTimeout(timer);
    }, [nudge]);

    const toggleSelect = (id) => {
        if (ended) {
            return;
        }
        if (!guide.can('card')) {
            guide.block();
            return;
        }
        setSelected((prev) => {
            if (prev.includes(id)) {
                return prev.filter((x) => x !== id);
            }
            if (prev.length >= MAX_VOTES) {
                return prev;
            }
            return [...prev, id];
        });
        mark('pick');
    };

    const save = () => {
        if (!guide.can('save')) {
            guide.block();
            return;
        }
        setSavedIds(selected);
        mark('save');
    };

    // 탭에 들어가기만 하면 끝나는 미션(target: null)은 그 탭에 들어갈 때 완료한다.
    const markEnter = (key) => {
        if (mission && mission.target === null && mission.tab === key) {
            mark(mission.key);
        }
    };

    // 저장 안 한 선택이 있으면 탭을 옮기기 전에 확인받는다. (앱의 나가기 확인과 같은 동작)
    const goTab = (key) => {
        if (key === tab) {
            return;
        }
        if (!canTab(key)) {
            guide.block();
            return;
        }
        if (tab === 'home' && dirty && !ended) {
            setPendingTab(key);
            return;
        }
        setTab(key);
        markEnter(key);
        window.scrollTo({ top: 0 });
    };

    const leaveWithoutSave = () => {
        setSelected(savedIds);
        const key = pendingTab;
        setPendingTab(null);
        setTab(key);
        markEnter(key);
    };

    const restart = () => {
        setTab('home');
        setSelected([]);
        setSavedIds([]);
        setAfterId(null);
        setEnded(false);
        setRound(1);
        setPrompt(null);
        setAfterSeen(false);
        setSentNotes([]);
        setDone({});
        window.scrollTo({ top: 0 });
    };

    // ── 로테이션 진행 체험 (앱: 관리자가 진행하면 방금 끝난 턴 상대를 묻는 창이 뜬다) ──
    const isLastRound = round >= PARTNERS.length;
    const votesFull   = savedIds.length >= MAX_VOTES;

    const rotate = () => {
        if (ended || isLastRound || prompt) {
            return;
        }
        if (!guide.can('rotate')) {
            guide.block();
            return;
        }
        setPrompt({ roundNo: round, member: PARTNERS[round - 1] });
        setRound(round + 1);
        mark('rotate');
    };

    // 창의 [패스] / [매칭 희망] / [닫기](3명 가득). 매칭 희망은 앱처럼 바로 저장된다.
    const answerPrompt = (wish) => {
        if (!prompt) {
            return;
        }
        if (wish && !votesFull) {
            const id = prompt.member.id;
            setSavedIds((prev) => (prev.includes(id) ? prev : [...prev, id]));
            setSelected((prev) => (prev.includes(id) ? prev : [...prev, id]));
        }
        setPrompt(null);
        mark('prompt');
        if (isLastRound) {
            mark('rotateAll');
        }
    };

    const afterResultOpen  = ended && afterId !== null && !afterSeen && tab === 'home';
    const closeAfterResult = () => {
        setAfterSeen(true);
        mark('afterRes');
    };

    useBodyScrollLock(prompt !== null || afterResultOpen);

    const matched    = PARTNERS.filter((p) => savedIds.includes(p.id) && p.likesMe);
    const afterMatch = afterId !== null && PARTNERS.find((p) => p.id === afterId)?.likesMe;
    const notMatched = PARTNERS.filter((p) => !matched.some((m) => m.id === p.id));

    return (
        <div className="min-h-screen bg-secondary-100 font-sans">
            <Head title="로테이블 체험하기" />
            <div className="relative mx-auto flex min-h-screen w-full max-w-[480px] flex-col bg-gray-50 shadow-xl">
                {/* 상단: 체험 모드 + 지금 할 일 */}
                <header ref={headerRef} className="fixed inset-x-0 top-0 z-30 mx-auto w-full max-w-[480px] bg-white/95 px-4 pb-2.5 pt-[calc(0.75rem+env(safe-area-inset-top))] shadow-sm backdrop-blur">
                    <div className="flex items-center justify-between">
                        <span className="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-extrabold text-amber-700">🧪 체험 모드 · 실제로 저장되지 않아요</span>
                        <button type="button" onClick={restart} className="text-xs font-bold text-secondary-400 underline">
                            처음부터
                        </button>
                    </div>
                    {mission ? (
                        <div key={mission.key} className="mt-2.5 flex items-center gap-3 rounded-2xl bg-sky-500 px-3.5 py-3 text-white shadow-lg shadow-sky-500/30 ring-4 ring-sky-200 animate-[pulse_1.6s_ease-in-out_3]">
                            <span className="flex h-11 w-11 shrink-0 flex-col items-center justify-center rounded-xl bg-white text-sky-600">
                                <span className="text-lg font-black leading-none">{MISSIONS.indexOf(mission) + 1}</span>
                                <span className="text-[10px] font-extrabold leading-none">/{MISSIONS.length}</span>
                            </span>
                            <span className="flex flex-col">
                                <span className="text-xs font-extrabold text-sky-100">📣 이대로 따라해 보세요!</span>
                                <span className="mt-0.5 text-base font-extrabold leading-snug">
                                    👉 {onRightTab || mission.target === null ? mission.text : `먼저 아래 [${tabLabelOf(mission.tab)}] 탭을 눌러 주세요`}
                                </span>
                            </span>
                        </div>
                    ) : (
                        <div className="mt-2.5 rounded-2xl bg-emerald-500 px-3.5 py-3 text-base font-extrabold text-white shadow-lg ring-4 ring-emerald-200">
                            🎉 체험 완료! 실제 행사에서도 똑같이 하면 돼요.
                        </div>
                    )}
                </header>

                {/* 순서 밖을 눌렀을 때 안내: 위 안내 표지 바로 아래에 붙여 띄운다 (가리키는 방향 👆 과 위치를 맞춤) */}
                {nudge > 0 && (
                    <div
                        style={{ top: headerHeight + 8 }}
                        className="fixed inset-x-0 z-40 mx-auto w-fit max-w-[calc(100%-2rem)] rounded-2xl bg-gray-900/90 px-4 py-2.5 text-center text-sm font-bold text-white shadow-xl"
                    >
                        👆 위 안내 순서대로 눌러 주세요
                    </div>
                )}

                <main
                    style={{ paddingTop: headerHeight + 20 }}
                    className={'flex flex-1 flex-col px-4 py-5 ' + (tab === 'home' && !ended ? 'pb-48' : 'pb-28')}
                >
                    {tab === 'home' && (
                        <HomeTab
                            selected={selected}
                            ended={ended}
                            savedIds={savedIds}
                            afterId={afterId}
                            afterMatch={afterMatch}
                            round={round}
                            onRotate={rotate}
                            onToggle={toggleSelect}
                            onDetail={(m) => { if (!guide.can('detail')) { guide.block(); return; } setDetail(m); mark('detail'); }}
                            onAfter={(m) => { if (!guide.can('after')) { guide.block(); return; } setAfterTarget(m); }}
                            guide={guide}
                        />
                    )}
                    {tab === 'questions' && <QuestionsTab />}
                    {tab === 'result' && (
                        <ResultTab
                            ended={ended}
                            matched={matched}
                            onEnd={() => { if (!guide.can('end')) { guide.block(); return; } setEnded(true); setSelected(savedIds); mark('end'); }}
                            guide={guide}
                        />
                    )}
                    {tab === 'note' && (
                        <NoteTab
                            ended={ended}
                            candidates={notMatched}
                            sent={sentNotes}
                            read={!!done.noteRead}
                            onRead={() => mark('noteRead')}
                            onSend={(m, body) => { setSentNotes([{ id: m.id, name: m.name, body, sent_at: '방금' }]); mark('note'); }}
                            onViewSent={() => mark('noteSent')}
                            guide={guide}
                        />
                    )}
                </main>

                {/* 매칭 선택 저장 바 (앱과 같은 컴포넌트, 탭 이동 확인은 이 화면이 직접 한다) */}
                {tab === 'home' && !ended && (
                    <MatchSaveBar
                        count={selected.length}
                        max={MAX_VOTES}
                        dirty={dirty}
                        saving={false}
                        onSave={save}
                        label="매칭 선택 저장"
                        guardLeave={false}
                    />
                )}

                {guide.hl('save') && (
                    <div className="pointer-events-none fixed inset-x-0 bottom-[calc(9.5rem+env(safe-area-inset-bottom))] z-40 mx-auto w-fit animate-bounce rounded-full bg-sky-500 px-4 py-1.5 text-sm font-extrabold text-white shadow-lg">
                        👇 여기를 눌러요
                    </div>
                )}

                {/* 하단 nav (앱과 같은 탭 4개) */}
                <div className="fixed inset-x-0 bottom-0 z-30">
                    <div className="mx-auto w-full max-w-[480px]">
                        <nav className="flex items-stretch justify-around rounded-t-3xl border-t-2 border-primary-200 bg-white px-2 pt-1.5 pb-[max(0.375rem,env(safe-area-inset-bottom))] shadow-[0_-4px_16px_-6px_rgba(207,47,76,0.25)]">
                            {TABS.map((t) => (
                                <button
                                    key={t.key}
                                    type="button"
                                    onClick={() => goTab(t.key)}
                                    className={
                                        'flex flex-1 flex-col items-center gap-0.5 rounded-2xl py-1.5 text-[11px] transition ' +
                                        (tab === t.key ? 'font-extrabold text-primary' : 'font-semibold text-secondary-400') +
                                        (hlTab(t.key) ? ' bg-sky-50 text-sky-600' + HL : '') +
                                        (!canTab(t.key) ? ' opacity-40' : '')
                                    }
                                >
                                    <span className="text-xl leading-6">{t.icon}</span>
                                    <span>{t.label}</span>
                                </button>
                            ))}
                        </nav>
                    </div>
                </div>
            </div>

            {/* 턴 종료 매칭 선택 창 (앱과 같은 문구·동작. 닫기 없음, 둘 중 하나를 눌러야 닫힘) */}
            {prompt && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-5">
                    <div className="w-full max-w-[380px] rounded-3xl bg-white p-5 shadow-xl">
                        <p className="text-center text-3xl">💘</p>
                        <p className="mt-2 text-center">
                            <span className="inline-block rounded-full bg-secondary-800 px-3 py-1 text-sm font-extrabold text-white">
                                {prompt.roundNo}번 째 로테이션이 끝났어요
                            </span>
                        </p>
                        <p className="mt-2 break-keep text-center text-lg font-extrabold leading-snug text-secondary-800">
                            방금 대화한{' '}
                            <span className="whitespace-nowrap">
                                <span className="text-primary">{prompt.member.name}호</span>님과
                            </span>
                            <br />
                            매칭을 희망하나요?
                        </p>
                        {votesFull ? (
                            <div className="mt-2 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2.5 text-center text-sm font-bold leading-relaxed text-rose-600">
                                ⚠️ 이미 {MAX_VOTES}명을 골랐어요.
                                <br />
                                바꾸려면 홈에서 다른 상대를 해제해 주세요.
                            </div>
                        ) : (
                            <>
                                <p className="mt-2 rounded-xl bg-primary/10 px-3 py-2 text-center text-sm font-bold text-primary">
                                    패스 또는 매칭 희망 중 하나를 꼭 눌러 주세요
                                </p>
                                <p className="mt-1.5 text-center text-xs text-gray-500">
                                    최대 {MAX_VOTES}명 · 종료 전까지 홈에서 바꿀 수 있어요
                                </p>
                            </>
                        )}

                        <div className="mt-3 rounded-xl border border-rose-100 bg-rose-50/60 p-3">
                            <div className="flex items-center gap-2">
                                <span className="text-base">👩</span>
                                <span className="shrink-0 whitespace-nowrap font-bold">{prompt.member.name}호</span>
                            </div>
                            <ProfileSpecs member={prompt.member} tone="female" variant="compact" />
                        </div>

                        <div className="mt-4 flex gap-2">
                            {votesFull ? (
                                <button
                                    type="button"
                                    onClick={() => answerPrompt(false)}
                                    className="flex-1 rounded-2xl bg-secondary-800 py-3 text-sm font-bold text-white"
                                >
                                    닫기
                                </button>
                            ) : (
                                <>
                                    <button
                                        type="button"
                                        onClick={() => answerPrompt(false)}
                                        className={'flex-1 rounded-2xl bg-secondary-100 py-3 text-sm font-bold text-secondary-600' + (guide.hl('prompt') ? HL : '')}
                                    >
                                        패스
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => answerPrompt(true)}
                                        className={'flex-1 rounded-2xl bg-primary py-3 text-sm font-bold text-white' + (guide.hl('prompt') ? HL : '')}
                                    >
                                        💘 매칭 희망
                                    </button>
                                </>
                            )}
                        </div>
                    </div>
                </div>
            )}

            {/* 애프터 결과 창 (앱과 같이 발표되면 모달로도 뜬다. 닫기만 있음) */}
            {afterResultOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-5">
                    <div className="w-full max-w-[360px] rounded-3xl bg-white p-5 text-center shadow-xl">
                        <p className="text-center">
                            <span className="inline-block rounded-full bg-secondary-800 px-3 py-1 text-sm font-extrabold text-white">
                                ☕ 애프터 결과
                            </span>
                        </p>
                        {afterMatch ? (
                            <>
                                <p className="mt-3 text-3xl">☕💘</p>
                                <p className="mt-2 break-keep text-lg font-extrabold leading-snug text-rose-600">
                                    <span className="whitespace-nowrap">{PARTNERS.find((p) => p.id === afterId)?.name}호님과</span>{' '}
                                    서로 애프터를 선택했어요!
                                </p>
                                <p className="mt-1 text-sm text-rose-500/90">먼저 연락해서 식사나 카페에 함께 가보세요 ☕🍽️</p>
                                <p className="mt-3 inline-block rounded-xl bg-rose-50 px-4 py-2 text-xl font-extrabold text-rose-600 ring-1 ring-rose-100">
                                    010-0000-000{afterId}
                                </p>
                                <p className="mt-1 text-[11px] text-gray-400">(체험용 가짜 번호예요)</p>
                            </>
                        ) : (
                            <>
                                <p className="mt-3 text-3xl">🍀</p>
                                <p className="mt-2 text-lg font-extrabold text-secondary-800">이번에는 서로 연결되지 않았어요</p>
                                <p className="mt-1 text-[11px] text-gray-400">(체험에서는 4호 · 9호를 고르면 서로 연결돼요)</p>
                            </>
                        )}
                        <p className="mt-3 text-xs text-gray-500">결과는 홈 화면에서도 다시 볼 수 있어요.</p>
                        <button
                            type="button"
                            onClick={closeAfterResult}
                            className={'mt-4 w-full rounded-2xl bg-secondary-800 py-3 text-sm font-bold text-white' + (guide.hl('afterRes') ? HL : '')}
                        >
                            닫기
                        </button>
                    </div>
                </div>
            )}

            {detailMember && <ProfileDetailModal member={detailMember} tone="female" onClose={() => setDetail(null)} />}

            {/* 애프터 확정 확인 (앱과 같은 문구) */}
            <ConfirmModal
                open={afterTarget !== null}
                icon="☕"
                title={afterTarget ? `${afterTarget.name}호님께 애프터를 신청할까요?` : ''}
                message="애프터는 딱 1명만 선택할 수 있고, 한 번 선택하면 바꿀 수 없어요. 서로 선택한 경우에만 번호가 공개돼요."
                confirmText="확정하기"
                cancelText="취소"
                onConfirm={() => { setAfterId(afterTarget.id); setAfterTarget(null); mark('after'); }}
                onClose={() => setAfterTarget(null)}
            />

            <ConfirmModal
                open={pendingTab !== null}
                icon="⚠️"
                title="저장하지 않은 선택이 있어요"
                message="지금 나가면 방금 고른 선택이 사라져요. 그래도 이동할까요?"
                confirmText="이동하기"
                cancelText="계속 선택하기"
                onConfirm={leaveWithoutSave}
                onClose={() => setPendingTab(null)}
            />
        </div>
    );
}

/** 홈: 로테이션별 만난 상대 카드 (최신 로테이션이 위) */
function HomeTab({ selected, ended, savedIds, afterId, afterMatch, round, onRotate, onToggle, onDetail, onAfter, guide }) {
    const afterPartner = PARTNERS.find((p) => p.id === afterId);
    const isLastRound  = round >= PARTNERS.length;
    const rounds       = PARTNERS.slice(0, round).map((p, i) => ({ no: i + 1, partner: p })).reverse();

    return (
        <>
            <h1 className="text-xl font-extrabold">3호님, 로테이션 기록표예요 👋</h1>
            <p className="mt-1.5 text-sm text-gray-500">
                {ended ? (
                    <>매칭 결과는 <b className="text-primary">매칭 결과</b> 탭에서 확인할 수 있어요.</>
                ) : (
                    <>
                        만난 상대 카드를 눌러 <b className="text-primary">마음에 든 상대</b>를 최대{' '}
                        <b className="text-primary">{MAX_VOTES}명</b>까지 선택하세요.
                        <br />
                        <b className="text-primary">로테이션이 끝날 때마다</b> 방금 만난 상대를 선택하는 창이 떠요.
                        <br />
                        로테이션이 종료되기 전까지 자유롭게 바꿀 수 있어요. 💘
                    </>
                )}
            </p>
            {!ended && (
                <div className="mt-2">
                    <span className="inline-block rounded-full bg-primary/10 px-2.5 py-1 text-xs font-bold text-primary">
                        선택한 상대 {selected.length}/{MAX_VOTES}명
                    </span>
                </div>
            )}

            {/* 체험용: 운영진의 [로테이션 진행] 버튼 대신. 누르면 방금 끝난 턴 상대를 묻는 창이 뜬다 */}
            {!ended && !isLastRound && (
                <button
                    type="button"
                    onClick={onRotate}
                    className={'mt-3 w-full rounded-2xl border-2 border-dashed border-sky-300 bg-sky-50 py-3 text-sm font-extrabold text-sky-700' + (guide.hl('rotate') ? HL : '')}
                >
                    ▶ (체험) 로테이션 진행
                    <span className="mt-0.5 block text-[11px] font-semibold text-sky-500">실제로는 운영진이 눌러요 · 지금 {round}번 째 로테이션</span>
                </button>
            )}

            {!ended && isLastRound && afterId === null && (
                <div className="mt-3 rounded-2xl border border-amber-200 bg-amber-50 p-3 text-xs leading-relaxed text-amber-800">
                    <p className="text-sm font-extrabold">☕ 애프터 신청이 열렸어요</p>
                    <p className="mt-1">
                        마지막 로테이션이에요. 지금까지 만난 상대 <b>누구든</b> 카드의 <b>☕ 애프터</b> 버튼으로 <b>딱 1명</b>만 선택할 수 있어요.
                    </p>
                </div>
            )}
            {/* 애프터: 운영과 같이 결과도 홈에 나온다. (선택 완료 → 운영진 발표(=행사 끝내기) 뒤 결과) */}
            {afterId !== null && !ended && (
                <div className="mt-3 rounded-2xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                    <p className="text-sm font-extrabold">☕ 애프터 선택을 완료했어요</p>
                    <p className="mt-1">결과는 운영진이 발표하면 이 화면에서 확인할 수 있어요.</p>
                </div>
            )}
            {afterId !== null && ended && afterMatch && afterPartner && (
                <div className="mt-3 rounded-2xl border border-rose-200 bg-gradient-to-br from-rose-50 to-pink-50 p-4 text-center shadow-sm">
                    <p className="text-2xl">☕💘</p>
                    <p className="mt-1 text-base font-extrabold text-rose-600">{afterPartner.name}호님과 서로 애프터를 선택했어요!</p>
                    <p className="mt-1 text-xs text-rose-500/90">먼저 연락해서 식사나 카페에 함께 가보세요 ☕🍽️</p>
                    <p className="mt-3 inline-block rounded-xl bg-white px-4 py-2 text-lg font-extrabold text-rose-600 shadow-sm ring-1 ring-rose-100">010-0000-000{afterPartner.id}</p>
                    <p className="mt-1 text-[10px] text-gray-400">(체험용 가짜 번호예요)</p>
                </div>
            )}
            {afterId !== null && ended && !afterMatch && (
                <div className="mt-3 rounded-2xl border border-gray-200 bg-white p-3.5 text-center text-xs leading-relaxed text-gray-500">
                    <p className="text-sm font-extrabold text-secondary-700">☕ 애프터 결과</p>
                    <p className="mt-1">이번에는 서로 연결되지 않았어요.🍀</p>
                    <p className="mt-1 text-[10px] text-gray-400">(체험에서는 4호 · 9호를 고르면 서로 연결돼요)</p>
                </div>
            )}

            <div className="mt-5 space-y-5">
                {rounds.map(({ no, partner }) => {
                    const isLast = no === PARTNERS.length;
                    const isSel  = ended ? savedIds.includes(partner.id) : selected.includes(partner.id);
                    const full   = !isSel && selected.length >= MAX_VOTES;
                    return (
                        <section key={no} className="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                            <div className="border-b border-gray-100 bg-gray-50/80 px-4 py-3">
                                <span className="inline-flex h-8 items-center rounded-lg bg-primary px-2 text-sm font-extrabold text-white">
                                    {isLast ? '마지막 로테이션' : `${no}번 째 로테이션`}
                                </span>
                            </div>
                            <div className="p-3">
                                <div
                                    role="button"
                                    tabIndex={0}
                                    onClick={() => onToggle(partner.id)}
                                    className={
                                        'block w-full rounded-xl border border-rose-100 bg-rose-50/60 p-3 text-left transition active:scale-[0.99]' +
                                        (isSel ? ' ring-2 ring-primary ring-offset-1' : '') +
                                        (guide.hl('card') ? HL : '')
                                    }
                                >
                                    <div className="flex items-center gap-2">
                                        <span className="text-base">👩</span>
                                        <span className="font-bold">{partner.name}호</span>
                                        <span
                                            role="button"
                                            tabIndex={0}
                                            onClick={(e) => { e.stopPropagation(); onDetail(partner); }}
                                            className={'rounded-full bg-secondary-100 px-2 py-0.5 text-[11px] font-bold text-secondary-600' + (guide.hl('detail') ? HL : '')}
                                        >
                                            ℹ️ 상세
                                        </span>
                                        {!ended && isLastRound && afterId === null && (
                                            <span
                                                role="button"
                                                tabIndex={0}
                                                onClick={(e) => { e.stopPropagation(); onAfter(partner); }}
                                                className={'rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-700' + (guide.hl('after') ? HL : '')}
                                            >
                                                ☕ 애프터
                                            </span>
                                        )}
                                        {afterId === partner.id && (
                                            <span className="rounded-full bg-amber-400 px-2 py-0.5 text-[10px] font-extrabold text-white">☕ 애프터 선택</span>
                                        )}
                                        {ended ? (
                                            isSel && <span className="ml-auto rounded-full bg-primary px-2 py-0.5 text-[10px] font-extrabold text-white">💘 내가 선택함</span>
                                        ) : (
                                            <span
                                                className={
                                                    'ml-auto flex h-7 w-7 items-center justify-center rounded-full border text-sm font-black ' +
                                                    (isSel
                                                        ? 'border-primary bg-primary text-white'
                                                        : full
                                                          ? 'border-dashed border-secondary-300 text-transparent'
                                                          : 'border-secondary-300 bg-white text-transparent')
                                                }
                                            >
                                                ✓
                                            </span>
                                        )}
                                    </div>
                                    <ProfileSpecs member={partner} tone="female" />
                                </div>
                            </div>
                        </section>
                    );
                })}
            </div>
        </>
    );
}

function QuestionsTab() {
    return (
        <>
            <h1 className="text-xl font-extrabold text-secondary-700">💬 질문카드</h1>
            <p className="mt-1 text-sm font-medium text-secondary-400">대화가 막힐 땐 마음에 드는 질문을 골라 물어보세요.</p>
            {QUESTIONS.map((cat) => (
                <section key={cat.label} className="mt-4 flex flex-col gap-2.5">
                    <h2 className="text-sm font-extrabold text-secondary-600">{cat.emoji} {cat.label}</h2>
                    {cat.list.map((q) => (
                        <div key={q} className="rounded-2xl border border-secondary-200 bg-white p-4 text-sm font-bold text-secondary-700 shadow-sm">
                            {q}
                        </div>
                    ))}
                </section>
            ))}
        </>
    );
}

function ResultTab({ ended, matched, onEnd, guide }) {
    if (!ended) {
        return (
            <div className="flex flex-1 flex-col gap-4">
                <Placeholder
                    icon="🔒"
                    title="아직 결과가 열리지 않았어요"
                    desc={<>매칭 결과는 모든 로테이션이 끝난 뒤<br />이 탭에서 확인할 수 있어요.</>}
                />
                <button
                    type="button"
                    onClick={onEnd}
                    className={'rounded-2xl border-2 border-dashed border-sky-300 bg-sky-50 py-3 text-sm font-extrabold text-sky-700' + (guide.hl('end') ? HL : '')}
                >
                    ⏩ (체험) 행사 끝내기 · 결과 보기
                </button>
            </div>
        );
    }

    return (
        <div className="flex flex-col gap-3">
            {matched.length > 0 ? (
                <div className="rounded-2xl border border-rose-200 bg-gradient-to-br from-rose-50 to-pink-50 p-4 text-center">
                    <p className="text-3xl">💘</p>
                    <p className="mt-1 text-base font-extrabold text-rose-600">축하해요! {matched.length}명과 서로 통했어요</p>
                    <p className="mt-1 text-xs text-rose-500">연락처를 확인하고 먼저 연락해 보세요 📞</p>
                    {matched.map((m) => (
                        <p key={m.id} className="mt-2 rounded-xl bg-white px-4 py-2 font-black text-rose-600 shadow-sm">
                            {m.name}호 · 010-0000-000{m.id}
                        </p>
                    ))}
                </div>
            ) : (
                <Placeholder icon="🍀" title="이번에는 매칭되지 않았어요" desc="(체험) 4호·9호를 골라 저장하면 매칭돼요. [처음부터]로 다시 해보세요." />
            )}
            <p className="text-center text-xs text-secondary-400">체험용 가짜 결과예요. 연락처도 가짜예요.</p>
        </div>
    );
}

/** 체험용 받은 어필 (매칭되지 않은 상대가 보냈다고 가정) */
const RECEIVED_NOTE = { name: '12', body: '오늘 대화 즐거웠어요! 제 번호는 010-1234-5678 이에요. 연락 주세요 :)', sent_at: '10분 전' };

/** 어필: 받은/보낸 탭 + 어필 보내기(1회, 번호표 공개). Notes.jsx · MessageSender 와 같은 모양 */
function NoteTab({ ended, candidates, sent, read, onRead, onSend, onViewSent, guide }) {
    const [tab, setTab]       = useState('received');
    const [target, setTarget] = useState(null);

    // 받은 탭이 보이면 읽음 처리 (앱과 같은 동작)
    useEffect(() => {
        if (ended && tab === 'received' && !read) {
            onRead();
        }
    }, [ended, tab, read]);

    if (!ended) {
        return (
            <Placeholder
                icon="🔒"
                title="아직 어필할 수 없어요"
                desc={<>어필은 <b>매칭이 종료된 뒤</b>에 이용할 수 있어요.<br />매칭 결과를 확인한 뒤,<br />이어지지 않은 상대에게 마음을 전해보세요.</>}
            />
        );
    }

    const changeTab = (key) => {
        if (key === tab) {
            return;
        }
        // 보낸 어필 탭은 마지막 미션에서만, 받은 어필로 돌아가기는 체험을 다 마친 뒤에만
        const allowed = key === 'sent' ? guide.can('sentTab') : guide.can('__free__');
        if (!allowed) {
            guide.block();
            return;
        }
        setTab(key);
        if (key === 'sent') {
            onViewSent();
        }
    };

    const remaining = sent.length > 0 ? 0 : 1;

    return (
        <>
            <h1 className="text-xl font-extrabold">어필 💌</h1>
            <p className="mt-1.5 text-sm text-gray-500">매칭이 이어지지 않은 상대에게 마음을 한 번 전해보세요. 내 번호표가 함께 보여요.</p>

            <div className="mt-4 flex gap-1 rounded-2xl bg-secondary-100 p-1">
                {[
                    { key: 'received', label: '받은 어필', badge: read ? 0 : 1 },
                    { key: 'sent',     label: '보낸 어필', badge: 0 },
                ].map((t) => (
                    <button
                        key={t.key}
                        type="button"
                        onClick={() => changeTab(t.key)}
                        className={
                            'flex flex-1 items-center justify-center gap-1.5 rounded-xl py-2 text-sm font-bold transition ' +
                            (tab === t.key ? 'bg-white text-primary shadow-sm' : 'text-secondary-400') +
                            (t.key === 'sent' && guide.hl('sentTab') ? HL : '')
                        }
                    >
                        {t.label}
                        {t.badge > 0 && <span className="rounded-full bg-primary px-1.5 py-0.5 text-[10px] font-bold leading-none text-white">{t.badge}</span>}
                    </button>
                ))}
            </div>

            <div className="mt-4 space-y-2.5">
                {tab === 'received' ? (
                    <div className="rounded-2xl border border-secondary-100 bg-secondary-50 p-3.5">
                        <div className="flex items-center justify-between">
                            <div className="flex items-center gap-2">
                                <span className="text-base">👩</span>
                                <span className="font-bold text-secondary-700">{RECEIVED_NOTE.name}호님의 어필</span>
                            </div>
                            <span className="text-[11px] font-medium text-gray-400">{RECEIVED_NOTE.sent_at}</span>
                        </div>
                        <p className="mt-2 whitespace-pre-wrap break-words text-sm leading-relaxed text-gray-700">{RECEIVED_NOTE.body}</p>
                    </div>
                ) : sent.length > 0 ? (
                    sent.map((n) => (
                        <div key={n.id} className="rounded-2xl border border-primary/15 bg-primary/5 p-3.5">
                            <div className="flex items-center justify-between">
                                <div className="flex items-center gap-2">
                                    <span className="text-base">💌</span>
                                    <span className="font-bold text-secondary-700">{n.name}호님에게</span>
                                    <span className="rounded-full bg-gray-100 px-1.5 py-0.5 text-[10px] font-bold text-gray-500">안읽음</span>
                                </div>
                                <span className="text-[11px] font-medium text-gray-400">{n.sent_at}</span>
                            </div>
                            <p className="mt-2 whitespace-pre-wrap break-words text-sm leading-relaxed text-gray-700">{n.body}</p>
                        </div>
                    ))
                ) : (
                    <div className="rounded-2xl border border-dashed border-gray-200 bg-white py-10 text-center text-sm text-gray-400">아직 보낸 어필이 없어요.</div>
                )}
            </div>

            {/* 어필 보내기 (매칭되지 않은 이성, 1회) */}
            <div className="mt-8">
                <h2 className="text-lg font-extrabold">어필 보내기</h2>
                <p className="mt-1 text-sm text-gray-500">매칭되지 않은 상대에게 딱 한 번, 내 번호표가 보이는 어필을 전할 수 있어요.</p>
                <span className="mt-2 inline-block rounded-full bg-primary/10 px-2.5 py-1 text-xs font-bold text-primary">남은 횟수 {remaining}/1회</span>
                {remaining === 0 && (
                    <div className="mt-2 rounded-xl bg-gray-100 p-3 text-xs font-bold text-gray-500">어필은 한 번만 보낼 수 있어요. 이미 보냈어요.</div>
                )}
                <div className="mt-3 flex flex-col gap-2.5">
                    {candidates.map((m) => (
                        <div key={m.id} className="rounded-xl border border-rose-100 bg-rose-50/60 p-3">
                            <div className="flex items-center gap-2">
                                <span>👩</span>
                                <span className="font-bold">{m.name}호</span>
                                <button
                                    type="button"
                                    disabled={remaining === 0}
                                    onClick={() => { if (!guide.can('noteSend')) { guide.block(); return; } setTarget(m); }}
                                    className={'ml-auto rounded-full bg-primary px-2.5 py-1 text-[11px] font-bold text-white disabled:opacity-40' + (guide.hl('noteSend') ? HL : '')}
                                >
                                    💌 전달
                                </button>
                            </div>
                            <ProfileSpecs member={m} tone="female" />
                        </div>
                    ))}
                </div>
            </div>

            {target && (
                <NoteSendModal
                    target={target}
                    onClose={() => setTarget(null)}
                    onSent={(body) => { onSend(target, body); setTarget(null); }}
                />
            )}
        </>
    );
}

/** 어필 전달 모달: 1단계 작성 → 2단계 확인 (MessageSender 의 SendModal 과 같은 흐름·문구, 서버 전송 없음) */
function NoteSendModal({ target, onClose, onSent }) {
    const [body, setBody]             = useState('');
    const [confirming, setConfirming] = useState(false);

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" onClick={onClose}>
            <div className="w-full max-w-[420px] rounded-3xl bg-white p-5 shadow-2xl" onClick={(e) => e.stopPropagation()}>
                <div className="flex items-center justify-between">
                    <h2 className="text-lg font-extrabold">어필 전달</h2>
                    <button type="button" onClick={onClose} className="rounded-full p-1 text-gray-400" aria-label="닫기">✕</button>
                </div>
                <div className="mt-3 flex items-center gap-2 rounded-xl bg-gray-50 p-3">
                    <span className="text-base">👩</span>
                    <span className="font-bold">{target.name}호</span>
                    <span className="text-xs text-gray-400">님에게</span>
                </div>
                <div className="mt-3 flex items-start gap-2 rounded-xl border border-primary/20 bg-primary/5 p-3 text-xs leading-relaxed text-primary-700">
                    <span className="text-sm">💌</span>
                    <span>어필에는 <b>내 번호표가 함께 보여요</b>.<br />남은 전송 횟수: <b>1회</b></span>
                </div>

                {!confirming ? (
                    <div className="mt-4 flex flex-col gap-3">
                        <textarea
                            value={body}
                            onChange={(e) => setBody(e.target.value)}
                            rows={4}
                            maxLength={1000}
                            autoFocus
                            placeholder="전달할 메시지를 입력하세요. (예: 제 번호는 010-0000-0000 이에요. 연락 주세요!)"
                            className="w-full resize-none rounded-xl border border-secondary-100 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-primary"
                        />
                        <div className="flex gap-2">
                            <button type="button" onClick={onClose} className="flex-1 rounded-full border border-secondary-100 py-3 text-sm font-bold text-secondary-600">취소</button>
                            <button
                                type="button"
                                disabled={!body.trim()}
                                onClick={() => setConfirming(true)}
                                className="flex-[2] rounded-full bg-primary py-3 text-sm font-bold text-white disabled:opacity-60"
                            >
                                다음
                            </button>
                        </div>
                    </div>
                ) : (
                    <div className="mt-4 flex flex-col gap-3">
                        <div className="rounded-xl border border-secondary-100 bg-gray-50 p-3">
                            <p className="text-[11px] font-bold text-gray-400">보낼 메시지</p>
                            <p className="mt-1 whitespace-pre-wrap break-words text-sm leading-relaxed text-gray-700">{body}</p>
                        </div>
                        <p className="text-center text-sm font-semibold text-secondary-700"><b className="text-primary">{target.name}호</b>님에게 이대로 전달할까요?</p>
                        <p className="text-center text-xs text-gray-400">전달 후에는 취소할 수 없어요.</p>
                        <div className="flex gap-2">
                            <button type="button" onClick={() => setConfirming(false)} className="flex-1 rounded-full border border-secondary-100 py-3 text-sm font-bold text-secondary-600">이전</button>
                            <button type="button" onClick={() => onSent(body.trim())} className="flex-[2] rounded-full bg-primary py-3 text-sm font-bold text-white">전달하기</button>
                        </div>
                    </div>
                )}
            </div>
        </div>
    );
}
