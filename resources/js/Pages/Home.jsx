import { Head, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import ClosingCountdownBanner, { useClosingCountdown } from '@/Components/ClosingCountdownBanner';
import { SendModal } from '@/Components/MessageSender';
import MbtiMatchModal, { normalizeMbti } from '@/Components/MbtiMatchModal';
import ProfileDetailModal from '@/Components/ProfileDetailModal';
import ProfileSpecs from '@/Components/ProfileSpecs';
import OnlineBanner from '@/Components/OnlineBanner';
import MatchSaveBar from '@/Components/MatchSaveBar';
import useBodyScrollLock from '@/useBodyScrollLock';
import { requestReload, useRealtimeEvent } from '@/realtime';

const ROUND_STATUS = {
    P: { label: '대기', cls: 'bg-amber-100 text-amber-700' },
    S: { label: '진행중', cls: 'bg-green-100 text-green-700' },
    V: { label: '매칭중', cls: 'bg-pink-100 text-pink-700' },
    X: { label: '종료', cls: 'bg-secondary-700 text-white' },
};

/**
 * 한 명의 회원 칩 (members 전체 정보 노출).
 *
 * - 와인파티: onSend(💌 전달) 버튼 노출.
 * - 1:1: selectable 이면 매칭 선택 토글(✓) 노출. 종료 전까지 자유롭게 선택/해제.
 */
function MemberChip({
    member,
    tone,
    onSend,
    sendDisabled,
    selectable = false,
    selected = false,
    selectDisabled = false,
    onToggleSelect,
    votedBadge = false,
    onDetail,
    onMbti,
    afterSelectable = false,
    afterChosen = false,
    onAfter,
}) {
    const toneCls =
        tone === 'female'
            ? 'border-rose-100 bg-rose-50'
            : 'border-sky-100 bg-sky-50';

    // 1:1 선택 가능 카드: 카드 전체 클릭으로 토글. 선택 시 primary 링 강조.
    const clickable = selectable && !(selectDisabled && !selected);
    const Wrapper = selectable ? 'button' : 'div';
    const wrapperProps = selectable
        ? {
              type: 'button',
              'aria-disabled': !clickable,
              onClick: () => {
                  if (clickable) {
                      onToggleSelect(member.id);
                  }
              },
          }
        : {};

    return (
        <Wrapper
            {...wrapperProps}
            className={
                `block w-full rounded-xl border p-3 text-left transition ${toneCls}` +
                (selectable && selected ? ' ring-2 ring-primary ring-offset-1' : '') +
                (!selectable && votedBadge ? ' ring-2 ring-primary ring-offset-1' : '') +
                // 최대 인원을 이미 골라 더 고를 수 없는 카드도 흐리게 하지 않는다. (상세·MBTI 버튼은 계속 쓸 수 있어 꺼진 것처럼 보이면 헷갈린다)
                // 대신 오른쪽 체크 표시만 점선·회색으로 바꿔 "지금은 선택 불가"를 알린다.
                (selectable ? (clickable ? ' active:scale-[0.99]' : ' cursor-default') : '')
            }
        >
            <div className="flex flex-wrap items-center gap-x-2 gap-y-1.5">
                <span className="text-base">{tone === 'female' ? '👩' : '👨'}</span>
                <span className="shrink-0 whitespace-nowrap font-bold">{member.name}호</span>
                {onDetail && (
                    <span
                        role="button"
                        tabIndex={0}
                        onClick={(e) => {
                            e.stopPropagation();
                            onDetail(member);
                        }}
                        className="flex shrink-0 items-center gap-1 rounded-full bg-secondary-100 px-2 py-0.5 text-[11px] font-bold text-secondary-600 transition hover:bg-secondary-200"
                    >
                        ℹ️ 상세
                    </span>
                )}
                {/* MBTI 궁합 (내 MBTI 와 상대 MBTI 가 모두 있을 때만) */}
                {onMbti && normalizeMbti(member.mbti) && (
                    <span
                        role="button"
                        tabIndex={0}
                        onClick={(e) => {
                            e.stopPropagation();
                            onMbti(member);
                        }}
                        className="flex shrink-0 items-center gap-1 rounded-full bg-primary/10 px-2 py-0.5 text-[11px] font-bold text-primary transition hover:bg-primary/20"
                    >
                        🔮 MBTI 케미
                    </span>
                )}
                {/* 종료 후: 내가 선택했던 상대 표시 */}
                {!selectable && votedBadge && (
                    <span className="inline-flex shrink-0 items-center gap-0.5 rounded-full bg-primary px-2 py-0.5 text-[10px] font-extrabold whitespace-nowrap text-white shadow-sm">
                        💘 내가 선택함
                    </span>
                )}
                {/* 애프터: 선택 가능한 기간엔 버튼, 이미 고른 상대면 배지 */}
                {afterSelectable && onAfter && (
                    <span
                        role="button"
                        tabIndex={0}
                        onClick={(e) => {
                            e.stopPropagation();
                            onAfter(member);
                        }}
                        className="flex shrink-0 items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-700 transition hover:bg-amber-200"
                    >
                        ☕ 애프터
                    </span>
                )}
                {afterChosen && (
                    <span className="inline-flex shrink-0 items-center gap-0.5 rounded-full bg-amber-400 px-2 py-0.5 text-[10px] font-extrabold text-white shadow-sm">
                        ☕ 애프터 선택
                    </span>
                )}
                {onSend && (
                    <button
                        type="button"
                        onClick={() => onSend(member)}
                        disabled={sendDisabled}
                        className="flex shrink-0 items-center gap-1 rounded-full bg-primary px-2.5 py-1 text-[11px] font-bold text-white transition hover:bg-primary-600 disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        💌 전달
                    </button>
                )}
                {selectable && (
                    <span
                        title={!clickable ? '최대 인원을 골랐어요. 다른 상대를 해제하면 고를 수 있어요.' : undefined}
                        className={
                            'ml-auto flex h-6 w-6 items-center justify-center rounded-full border text-sm font-bold ' +
                            (selected
                                ? 'border-primary bg-primary text-white'
                                : clickable
                                    ? 'border-secondary-200 text-transparent'
                                    : 'border-dashed border-gray-300 bg-gray-100 text-transparent')
                        }
                    >
                        ✓
                    </span>
                )}
            </div>
            {/* 직업(굵게) + 나이·키·MBTI·지역·흡연 아이콘 칩 (상세 모달과 같은 컴포넌트) */}
            <ProfileSpecs member={member} tone={tone} variant="compact" />
        </Wrapper>
    );
}

/** 로테이션 턴 섹션: 이 턴에 만난 상대들을 카드 그룹으로 표시 */
function RoundSection({
    round,
    partnerGender,
    onSend,
    sendDisabled,
    showTable = false,
    hideCount = false,
    selectable = false,
    selectedIds = [],
    selectDisabled = false,
    onToggleSelect,
    votedIds = [],
    onDetail,
    onMbti,
    afterOpen = false,
    afterChosenId = null,
    onAfter,
}) {
    const tone = partnerGender === 'F' ? 'female' : 'male';
    const partners = round.partners ?? [];

    return (
        <section className="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            {/* 턴 헤더: 좌측 컬러바 + 턴 번호 */}
            <div className="flex items-center justify-between border-b border-gray-100 bg-gray-50/80 px-4 py-3">
                <div className="flex items-center gap-2.5">
                    <span className="flex h-8 min-w-8 items-center justify-center rounded-lg bg-primary px-2 text-sm font-extrabold text-white">
                        {round.is_last ? '마지막 로테이션' : `${round.round_no}번 째 로테이션`}
                        {showTable && round.table_no ? ` (${round.table_no}번 테이블)` : ''}
                    </span>
                </div>
                <div className="flex items-center gap-2">
                    {!hideCount && (
                        <span className="text-xs font-medium text-gray-400">
                            만난 상대 {partners.length}명
                        </span>
                    )}
                </div>
            </div>

            {/* 턴 본문 */}
            <div className="p-3">
                {partners.length > 0 ? (
                    <div className="grid grid-cols-1 gap-2.5">
                        {partners.map((m) => (
                            <MemberChip
                                key={m.id}
                                member={m}
                                tone={tone}
                                onSend={onSend}
                                sendDisabled={sendDisabled}
                                selectable={selectable}
                                selected={selectedIds.includes(m.id)}
                                selectDisabled={selectDisabled}
                                onToggleSelect={onToggleSelect}
                                votedBadge={!selectable && votedIds.includes(m.id)}
                                onDetail={onDetail}
                                onMbti={onMbti}
                                afterSelectable={afterOpen}
                                afterChosen={afterChosenId === m.id}
                                onAfter={onAfter}
                            />
                        ))}
                    </div>
                ) : (
                    <div className="rounded-xl border border-dashed border-gray-200 bg-gray-50 py-6 text-center text-sm text-gray-400">
                        이 턴에 만난 상대가 없어요.
                    </div>
                )}
            </div>
        </section>
    );
}

export default function Home() {
    const {
        auth,
        adminImpersonating,
        rotations = [],
        partnerGender,
        sendLimit,
        eventTitle,
        eventTime,
        eventStatus,
        canSendMessage = false,
        // 1:1 매칭 선택용
        isOneToOne = false,
        matchSelectable = false,
        myVotedIds = [],
        maxVotes = 3,
        // 1:1 애프터 상태 (1:1 아니면 null)
        after = null,
        // 1:1 매칭 종료 예약 시 결과 발표까지 남은 초 (예약이 없으면 null)
        closingSecs = null,
        // 이번 종료 예약 식별값 (예약이 없으면 null)
        closingKey = null,
        // 이번 종료(X)의 식별값(종료 시각). 종료가 아니면 null. 매칭 결과 모달을 종료마다 1회 띄우는 데 쓴다.
        closedKey = null,
    } = usePage().props;

    // ── 1:1 결과 발표 카운트다운 ── (매칭 결과 탭과 같은 컴포넌트·훅을 쓴다)
    const isClosing = closingSecs !== null && closingSecs !== undefined;
    const { closingLeft, closingText } = useClosingCountdown(
        closingSecs,
        ['eventStatus', 'matchSelectable', 'after', 'closingSecs', 'closingKey', 'closedKey'],
    );

    const tone = partnerGender === 'F' ? 'female' : 'male';
    const remaining = sendLimit?.remaining ?? null;
    const limitReached = typeof remaining === 'number' && remaining <= 0;

    const [target, setTarget] = useState(null);

    // 상대 프로필 상세 모달 대상 (null 이면 닫힘)
    const [detailMember, setDetailMember] = useState(null);

    // MBTI 궁합 모달 대상 (null 이면 닫힘). 내 MBTI 가 없으면 버튼 자체를 숨긴다.
    const [mbtiMember, setMbtiMember] = useState(null);
    const myMbti = normalizeMbti(auth?.user?.mbti);

    // ── 1:1 매칭 선택 상태 ──
    const [selected, setSelected] = useState(() => myVotedIds.map(Number));
    const [saving, setSaving] = useState(false);

    // 서버 선택값이 바뀌면(저장 후 리로드/실시간 갱신) 동기화.
    useEffect(() => {
        setSelected(myVotedIds.map(Number));
    }, [myVotedIds.join(',')]);

    const toggleSelect = (id) => {
        setSelected((prev) => {
            if (prev.includes(id)) {
                return prev.filter((x) => x !== id);
            }
            if (prev.length >= maxVotes) {
                return prev;
            }
            return [...prev, id];
        });
    };

    const dirty = useMemo(() => {
        const a = [...selected].sort().join(',');
        const b = [...myVotedIds.map(Number)].sort().join(',');
        return a !== b;
    }, [selected, myVotedIds]);

    const saveMatch = () => {
        setSaving(true);
        router.post(
            '/votes',
            { target_ids: selected },
            {
                preserveScroll: true,
                onFinish: () => setSaving(false),
            },
        );
    };

    // ── 1:1 턴 종료 매칭 선택 창 ──
    // 로테이션이 진행되면 "방금 끝난 턴"의 상대를 한 명씩 보여주고 [패스] / [매칭 희망] 중 하나를 꼭 누르게 한다.
    // 이미 매칭 선택한 상대여도 무조건 다시 묻는다. (닫기 없음, 배경 클릭으로도 닫히지 않음)
    //  - 매칭 희망: 선택에 넣고 저장한다. (이미 선택돼 있으면 그대로)
    //  - 패스: 선택돼 있었다면 빼고 저장한다.
    //  - 관리자가 "매칭 종료"를 눌러 결과 발표 카운트다운이 시작되면 마지막 턴 상대를 묻는다.
    // 답한 기록은 "이번 질문 회차"(최신 턴 + 종료 예약) 단위로 localStorage 에 둔다.
    // 회차가 바뀌면(로테이션 진행·되돌리기·종료 예약) 기록이 자동으로 비워져 다시 묻는다.
    // 같은 회차 안에서는 새로고침·탭 이동 후에도 다시 묻지 않는다.
    const latestRound   = rotations[0]?.round_no ?? 0;
    const promptRound   = isClosing ? latestRound : latestRound - 1;
    const promptSession = `${latestRound}${isClosing ? `:c${closingKey}` : ''}`;
    const answeredKey   = `rotable:matchPrompt:${auth?.user?.event_id}:${auth?.user?.id}`;

    const readAnswered = () => {
        try {
            const saved = JSON.parse(localStorage.getItem(answeredKey) || 'null');
            return saved && saved.session === promptSession && Array.isArray(saved.ids) ? saved.ids : [];
        } catch (err) {
            return [];
        }
    };
    const [answered, setAnswered]         = useState(readAnswered);
    const [promptSaving, setPromptSaving] = useState(false);

    // 회차가 바뀌면 그 회차의 기록을 다시 읽는다. (다른 회차 기록이면 빈 목록)
    useEffect(() => {
        setAnswered(readAnswered());
    }, [promptSession]);

    const markAnswered = (memberId) => {
        setAnswered((prev) => {
            const ids = [...new Set([...prev, memberId])];
            try { localStorage.setItem(answeredKey, JSON.stringify({ session: promptSession, ids })); } catch (err) {}
            return ids;
        });
    };

    // 다음에 물어볼 상대: 방금 끝난 턴의 상대 중 이번 회차에 아직 답하지 않은 사람.
    const promptItem = useMemo(() => {
        if (!(isOneToOne && matchSelectable) || promptRound < 1) {
            return null;
        }
        const round = rotations.find((r) => r.round_no === promptRound);
        const next  = (round?.partners ?? []).find((m) => !answered.includes(m.id));

        return next ? { roundNo: promptRound, member: next } : null;
    }, [rotations, promptRound, answered, isOneToOne, matchSelectable]);

    const promptMember  = promptItem?.member ?? null;
    const promptRoundNo = promptItem?.roundNo ?? null;
    const savedIds      = myVotedIds.map(Number);
    const promptChosen  = promptMember !== null && savedIds.includes(promptMember.id);
    // 이미 고른 상대면 정원과 상관없이 매칭 희망을 유지할 수 있다.
    const votesFull     = savedIds.length >= maxVotes && !promptChosen;

    // 선택 목록을 바꿔 저장하고, 성공하면 이번 회차에 답한 것으로 남긴다. (바뀐 게 없으면 저장 없이 답함 처리)
    const answerPrompt = (nextIds) => {
        const member = promptMember;
        const same   = nextIds.length === savedIds.length && nextIds.every((id) => savedIds.includes(id));
        if (same) {
            markAnswered(member.id);
            return;
        }
        setPromptSaving(true);
        router.post(
            '/votes',
            { target_ids: nextIds },
            {
                preserveScroll: true,
                onSuccess: () => markAnswered(member.id),
                onFinish: () => setPromptSaving(false),
            },
        );
    };

    const passMatch = () => {
        if (!promptItem || promptSaving) {
            return;
        }
        answerPrompt(savedIds.filter((id) => id !== promptMember.id));
    };

    const wishMatch = () => {
        if (!promptItem || promptSaving || votesFull) {
            return;
        }
        answerPrompt([...new Set([...savedIds, promptMember.id])]);
    };

    // ── 1:1 애프터(1명 확정, 수정 불가) ──
    const [afterTarget, setAfterTarget] = useState(null); // 확인 모달 대상
    const [afterSaving, setAfterSaving] = useState(false);
    const [phoneCopied, setPhoneCopied] = useState(false);

    // ── 1:1 애프터 결과 모달 ──
    // 관리자가 애프터 선택을 마감하면 참가자 전원에게 모달로 보여준다. (서로 선택 / 연결 안 됨 / 선택 안 함, 닫기만 있음)
    // 닫으면 이 기기의 localStorage 에 "이번 마감(closed_at)을 봤음"을 남긴다.
    // 되돌리기 후 다시 마감하면 closed_at 이 바뀌어 다시 뜬다. (홈 결과 카드는 그대로 보인다)
    const afterSeenKey = `rotable:afterResultSeen:${auth?.user?.event_id}:${auth?.user?.id}`;
    const [afterSeenAt, setAfterSeenAt] = useState(() => {
        try {
            return localStorage.getItem(afterSeenKey);
        } catch (err) {
            return null;
        }
    });
    const afterClosedAt    = after?.closed_at != null ? String(after.closed_at) : null;
    const closeAfterResult = () => {
        try { localStorage.setItem(afterSeenKey, afterClosedAt ?? ''); } catch (err) {}
        setAfterSeenAt(afterClosedAt);
    };

    // 대리 로그인 중에는 회원의 선택·결과 모달을 띄우거나 답변·확인 기록을 남기지 않는다.
    const showMemberModals = !adminImpersonating;
    const canChooseAfter   = showMemberModals && !!after?.open;

    // 매칭 선택 창이 남아 있으면 그것부터 답하게 하고, 그다음 애프터 결과를 띄운다.
    const promptOpen      = showMemberModals && promptMember !== null;
    // 선택하지 않은 사람·서로 연결되지 않은 사람에게도 결과(마감 안내)를 보여준다.
    const afterResultOpen = showMemberModals && isOneToOne && !promptOpen && !!after?.closed && afterSeenAt !== afterClosedAt;

    // ── 매칭 결과 안내 모달 ──
    // 행사가 종료(X)되어 매칭 결과가 나오면 '매칭 결과' 탭으로 안내한다. 종료될 때마다 1회 뜬다.
    // 이동하면 이 기기의 localStorage 에 "이번 종료(closedKey = 종료 시각)를 봤음"을 남긴다.
    // 관리자가 종료를 되돌렸다가 다시 종료하면 종료 시각이 바뀌므로 다시 뜬다.
    // 1:1 은 매칭 선택 창·애프터 결과 모달을 먼저 처리한 뒤에 띄운다.
    const matchSeenKey = `rotable:matchResultSeen:${auth?.user?.event_id}:${auth?.user?.id}`;
    const [matchSeenAt, setMatchSeenAt] = useState(() => {
        try {
            return localStorage.getItem(matchSeenKey);
        } catch (err) {
            return null;
        }
    });
    const closedKeyText   = closedKey !== null && closedKey !== undefined ? String(closedKey) : null;
    const matchResultOpen = showMemberModals && eventStatus === 'X' && matchSeenAt !== closedKeyText && !promptOpen && !afterResultOpen;

    const goMatchResult = () => {
        try { localStorage.setItem(matchSeenKey, closedKeyText ?? ''); } catch (err) {}
        setMatchSeenAt(closedKeyText);
        router.visit('/votes');
    };

    // 모달이 떠 있는 동안 뒤 화면 스크롤을 막는다.
    useBodyScrollLock(promptOpen || afterResultOpen || matchResultOpen);

    const confirmAfter = () => {
        if (!afterTarget || afterSaving) {
            return;
        }
        setAfterSaving(true);
        router.post(
            '/after',
            { target_id: afterTarget.id },
            {
                preserveScroll: true,
                onSuccess: () => setAfterTarget(null),
                onFinish: () => setAfterSaving(false),
            },
        );
    };

    const copyAfterPhone = (phone) => {
        const done = () => {
            setPhoneCopied(true);
            setTimeout(() => setPhoneCopied(false), 1800);
        };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(phone).then(done).catch(done);
        } else {
            const ta = document.createElement('textarea');
            ta.value = phone;
            ta.style.position = 'fixed';
            ta.style.left = '-9999px';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); } catch (err) {}
            document.body.removeChild(ta);
            done();
        }
    };

    // ── 실시간: 관리자가 로테이션 진행/매칭 시작·종료 시 홈을 부분 리로드 ──
    // (채널 구독은 AppShell 이 하고, 여기서는 이벤트만 받는다. 재조회는 nav 갱신과 합쳐 한 번만 나간다)
    // 좌석/턴이 갱신되면 홈 데이터만 다시 받아온다. 로테이션 시작(P→S) 시 와인파티 '💌 전달' 버튼이
    // 바로 보이도록 canSendMessage/sendLimit 도 함께 갱신한다.
    // 애프터는 마지막 턴 도달/관리자 마감(RotationUpdated)으로 열리고 닫히므로 after 도 함께 갱신한다.
    useRealtimeEvent('rotation.updated', () => {
        requestReload(['rotations', 'eventStatus', 'matchSelectable', 'myVotedIds', 'canSendMessage', 'sendLimit', 'after', 'closingSecs', 'closingKey', 'closedKey']);
    });
    // 매칭이 종료되면 상태만 갱신(선택 UI가 닫히고 "매칭 결과" 탭에서 결과 확인).
    useRealtimeEvent('event.closed', () => {
        requestReload(['eventStatus', 'matchSelectable', 'after', 'closingSecs', 'closingKey', 'closedKey']);
    });
    // 관리자가 '매칭 시작(V)'하면 선택 UI가 열리도록 상태를 갱신한다. (와인파티는 V 에서도 메시지 전송 가능)
    useRealtimeEvent('event.voting.opened', () => {
        requestReload(['eventStatus', 'matchSelectable', 'myVotedIds', 'canSendMessage', 'sendLimit']);
    });

    // 1:1 매칭 선택 UI(카드 선택·선택 수·유의 안내·저장 바)는 대기(P)일 때도 보여주고 카드 선택도 허용한다.
    // 저장은 선택 가능 기간(matchSelectable)에만 열고, 그 전에는 저장 버튼을 비활성화한다.
    const canSelectMatch = isOneToOne && matchSelectable;
    const showSelectBar  = canSelectMatch || (isOneToOne && eventStatus === 'P');

    return (
        <AppLayout>
            <Head title="Rotable" />

            <div
                className={
                    'flex min-h-full flex-col bg-gray-50 px-4 py-5 ' +
                    (showSelectBar ? 'pb-32' : '')
                }
            >
                {/* 1:1 결과 발표 카운트다운 (관리자가 매칭 종료를 누른 뒤) — 매칭 결과 탭과 공용 */}
                {isOneToOne && <ClosingCountdownBanner closingLeft={closingLeft} closingText={closingText} />}

                <OnlineBanner className="mb-4" />

                {eventTitle && (
                    <div className="mb-2 flex flex-wrap items-center gap-1.5">
                        <span className="inline-flex items-center gap-1 rounded-full bg-primary/10 px-3 py-1 text-xs font-bold text-primary">
                            <span className="text-sm">❤️</span>
                            {eventTitle}
                        </span>
                        {eventTime && (
                            <span className="inline-flex items-center gap-1 rounded-full bg-secondary-100 px-2.5 py-1 text-xs font-semibold text-secondary-700">
                                <span>🗓️</span>
                                {eventTime}
                            </span>
                        )}
                        {eventStatus && (
                            <span className={`rounded-full px-2.5 py-1 text-xs font-semibold ${(ROUND_STATUS[eventStatus] ?? ROUND_STATUS.P).cls}`}>
                                {(ROUND_STATUS[eventStatus] ?? ROUND_STATUS.P).label}
                            </span>
                        )}
                    </div>
                )}
                <h1 className="mt-2 text-xl font-extrabold">
                    {auth?.user?.name}호님, 로테이션 기록표예요 👋
                </h1>

                {/* 안내 문구: 1:1(매칭 선택) vs 와인파티(메시지 전달) */}
                {isOneToOne ? (
                    <p className="mt-1.5 text-sm text-gray-500">
                        {matchSelectable ? (
                            <>
                                카드를 눌러 마음에 든 상대를 <b className="text-primary">최대 {maxVotes}명</b> 선택하세요. 💘
                                <br />
                                종료 전까지 바꿀 수 있어요.
                            </>
                        ) : (
                            <span>
                                매칭 결과는 모든 로테이션이 끝난 뒤
                                <br />
                                <b className="text-primary">매칭 결과</b> 탭에서 확인할 수 있어요.
                            </span>
                        )}
                    </p>
                ) : (
                    <p className="mt-1.5 text-sm text-gray-500">
                        {canSendMessage ? (
                            <>
                                만난 상대 카드의 <b className="text-primary">💌 전달</b> 버튼으로 익명 메시지를 보낼 수 있어요.
                            </>
                        ) : (
                            <span>로테이션 진행 중부터 매칭 기간까지 만난 상대에게<br />익명 메시지를 보낼 수 있어요.</span>
                        )}
                    </p>
                )}

                {/* 1:1 선택 수 안내 */}
                {showSelectBar && (
                    <div className="mt-2">
                        <span className="inline-block shrink-0 rounded-full bg-primary/10 px-2.5 py-1 text-xs font-bold text-primary">
                            선택한 상대 {selected.length}/{maxVotes}명
                        </span>
                    </div>
                )}

                {/* 1:1 마지막 턴: 다음 진행이 없어 선택 창이 뜨지 않으므로 홈에서 직접 선택하도록 안내 */}
                {canSelectMatch && rotations[0]?.is_last && (
                    <div className="mt-2.5 rounded-2xl border border-primary/20 bg-primary/5 p-3 text-xs leading-relaxed text-primary">
                        <b>마지막 로테이션이에요.</b> 이번 상대도 선택하고 저장해 주세요.
                    </div>
                )}

                {/* 1:1 연락처 공개 유의 안내 */}
                {showSelectBar && (
                    <div className="mt-2.5 flex items-start gap-2 rounded-2xl border border-rose-200 bg-rose-50 p-3 text-xs leading-relaxed text-rose-600">
                        <span className="text-sm leading-none">⚠️</span>
                        <span>
                            선택한 상대에게는 <b>매칭되지 않아도 내 연락처가 공개</b>될 수 있어요.
                        </span>
                    </div>
                )}

                {/* 1:1 애프터 안내/결과 */}
                {isOneToOne && after && (
                    <>
                        {canChooseAfter && (
                            <div className="mt-2.5 rounded-2xl border border-amber-200 bg-amber-50 p-3.5 text-xs leading-relaxed text-amber-800">
                                <p className="text-sm font-extrabold">☕ 애프터 신청이 열렸어요</p>
                                <p className="mt-1">
                                    카드의 <b>☕ 애프터</b>로 <b>1명만</b> 고를 수 있어요. <b>선택 후 변경 불가.</b>
                                </p>
                                <p className="mt-1">서로 고르면 번호가 공개돼요.</p>
                                <p className="mt-1">
                                    소개팅이 끝나고 <b>커피나 식사를 함께할 상대가 있을 때만</b> 선택해 주세요.
                                </p>
                            </div>
                        )}

                        {!after.open && after.chosen_id && !after.closed && (
                            <div className="mt-2.5 rounded-2xl border border-amber-200 bg-amber-50 p-3.5 text-xs leading-relaxed text-amber-800">
                                <p className="text-sm font-extrabold">☕ 애프터 선택을 완료했어요</p>
                                <p className="mt-1">결과는 운영진이 발표하면 이 화면에서 확인할 수 있어요.</p>
                            </div>
                        )}

                        {after.closed && after.result?.matched && after.result.partner && (
                            <div className="relative mt-2.5 rounded-2xl border border-rose-200 bg-gradient-to-br from-rose-50 to-pink-50 p-4 text-center shadow-sm">
                                <p className="text-2xl">☕💘</p>
                                <p className="mt-1 text-base font-extrabold text-rose-600">
                                    {after.result.partner.name}호님과 서로 애프터를 선택했어요!
                                </p>
                                <p className="mt-1 text-xs text-rose-500/90">먼저 연락해서 식사나 카페에 함께 가보세요 ☕🍽️</p>
                                <button
                                    type="button"
                                    onClick={() => copyAfterPhone(after.result.partner.phone)}
                                    className="mt-3 rounded-xl bg-white px-4 py-2 text-lg font-extrabold text-rose-600 shadow-sm ring-1 ring-rose-100"
                                >
                                    {after.result.partner.phone}
                                </button>
                                <p className="mt-1 text-[10px] text-gray-400">누르면 자동 복사돼요</p>
                                {phoneCopied && (
                                    <span className="pointer-events-none absolute right-3 top-3 rounded-full bg-primary px-2 py-0.5 text-[10px] font-bold text-white shadow-lg">
                                        복사되었습니다!
                                    </span>
                                )}
                            </div>
                        )}

                        {after.closed && after.result && !after.result.matched && (
                            <div className="mt-2.5 rounded-2xl border border-gray-200 bg-white p-3.5 text-center text-xs leading-relaxed text-gray-500">
                                <p className="text-sm font-extrabold text-secondary-700">☕ 애프터 결과</p>
                                <p className="mt-1">이번에는 서로 연결되지 않았어요.🍀</p>
                            </div>
                        )}
                    </>
                )}

                {/* 와인파티 메시지 전송 횟수 안내 */}
                {!isOneToOne && canSendMessage && sendLimit && (
                    <div className="mt-2">
                        <span
                            className={
                                'inline-block shrink-0 rounded-full px-2.5 py-1 text-xs font-bold ' +
                                (limitReached ? 'bg-gray-100 text-gray-400' : 'bg-primary/10 text-primary')
                            }
                        >
                            남은 전송 횟수 {remaining}/{sendLimit.max}회
                        </span>
                    </div>
                )}

                {rotations.length > 0 ? (
                    <div className="mt-5 space-y-5">
                        {rotations.map((round) => (
                            <RoundSection
                                key={round.id}
                                round={round}
                                partnerGender={partnerGender}
                                showTable={auth?.user?.gender === 'M'}
                                hideCount={isOneToOne}
                                onSend={!isOneToOne && canSendMessage ? setTarget : null}
                                sendDisabled={limitReached}
                                selectable={showSelectBar}
                                selectedIds={selected}
                                selectDisabled={selected.length >= maxVotes}
                                onToggleSelect={toggleSelect}
                                votedIds={isOneToOne ? myVotedIds.map(Number) : []}
                                onDetail={(m) => setDetailMember(m)}
                                onMbti={myMbti ? (m) => setMbtiMember(m) : null}
                                afterOpen={canChooseAfter}
                                afterChosenId={after?.chosen_id ?? null}
                                onAfter={(m) => setAfterTarget(m)}
                            />
                        ))}
                    </div>
                ) : (
                    <div className="mt-5 flex flex-1 flex-col items-center justify-center rounded-2xl border border-dashed border-gray-200 bg-white px-4 py-10 text-center">
                        <p className="text-4xl">🪑</p>
                        <p className="mt-3 text-base font-bold text-secondary-700">
                            아직 로테이션 기록이 없어요
                        </p>
                        <p className="mt-1.5 text-xs leading-relaxed text-gray-500">
                            행사가 시작되고 자리가 배정되면<br />
                            여기에서 만난 상대를 확인할 수 있어요.
                        </p>
                    </div>
                )}
            </div>

            {/* 1:1: 매칭 선택 저장 바 (하단 nav 바로 위 고정) */}
            {showSelectBar && (
                <MatchSaveBar
                    count={selected.length}
                    max={maxVotes}
                    dirty={dirty}
                    saving={saving}
                    canSave={canSelectMatch}
                    onSave={() => saveMatch()}
                    label="매칭 선택 저장"
                    notice="로테이션이 시작되면 저장할 수 있어요"
                />
            )}

            {/* 와인파티 메시지 전송 모달 */}
            {!isOneToOne && (
                <SendModal
                    target={target}
                    tone={tone}
                    remaining={remaining}
                    onClose={() => setTarget(null)}
                />
            )}

            {/* 애프터 확정 확인 모달 (선택 후 수정 불가) */}
            {showMemberModals && afterTarget && (
                <div
                    className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-6"
                    onClick={() => !afterSaving && setAfterTarget(null)}
                >
                    <div
                        className="w-full max-w-[340px] rounded-3xl bg-white p-5 text-center shadow-xl"
                        onClick={(e) => e.stopPropagation()}
                    >
                        <p className="text-3xl">☕</p>
                        <p className="mt-2 text-base font-extrabold text-secondary-800">
                            {afterTarget.name}호님께 애프터를 신청할까요?
                        </p>
                        <p className="mt-2 text-xs leading-relaxed text-gray-500">
                            애프터는 <b className="text-rose-500">딱 1명</b>만 선택할 수 있고,
                            <br />
                            <b className="text-rose-500"> 한 번 선택하면 바꿀 수 없어요.</b>
                            <br />
                            서로 선택한 경우에만 번호가 공개돼요.
                            <br />
                            매칭과는 별개로 바로 알려드려요. 소개팅이 끝나고{' '}
                            <b className="text-rose-500">커피나 식사를 함께할 상대가 있을 때만</b> 선택해 주세요.
                        </p>
                        <div className="mt-4 flex gap-2">
                            <button
                                type="button"
                                onClick={() => setAfterTarget(null)}
                                disabled={afterSaving}
                                className="flex-1 rounded-2xl bg-secondary-100 py-3 text-sm font-bold text-secondary-600 disabled:opacity-50"
                            >
                                취소
                            </button>
                            <button
                                type="button"
                                onClick={confirmAfter}
                                disabled={afterSaving}
                                className="flex-1 rounded-2xl bg-primary py-3 text-sm font-bold text-white disabled:opacity-50"
                            >
                                {afterSaving ? '저장 중...' : '확정하기'}
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* 1:1 턴 종료 매칭 선택 창: 방금 끝난 턴의 상대를 한 명씩 [패스] / [매칭 희망] */}
            {promptOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-5">
                    <div className="max-h-[85vh] w-full max-w-[380px] overflow-y-auto overscroll-y-contain rounded-3xl bg-white p-5 shadow-xl">
                        <p className="text-center text-3xl">💘</p>
                        {closingLeft !== null && (
                            <p className="mt-1 text-center text-xs font-bold text-primary">
                                ⏰ 결과 발표까지 <span className="tabular-nums">{closingLeft > 0 ? closingText + ' 남음' : '발표 중...'}</span>
                            </p>
                        )}
                        <p className="mt-2 text-center">
                            <span className="inline-block rounded-full bg-secondary-800 px-3 py-1 text-sm font-extrabold text-white">
                                {promptRoundNo}번 째 로테이션이 끝났어요
                            </span>
                        </p>
                        <p className="mt-2 break-keep text-center text-lg font-extrabold leading-snug text-secondary-800">
                            방금 대화한{' '}
                            <span className="whitespace-nowrap">
                                <span className="text-primary">{promptMember.name}호</span>님과
                            </span>
                            <br />
                            매칭을 희망하나요?
                        </p>
                        {votesFull ? (
                            <div className="mt-2 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2.5 text-center text-sm font-bold leading-relaxed text-rose-600">
                                ⚠️ 이미 {maxVotes}명을 골랐어요.
                                <br />
                                바꾸려면 홈에서 다른 상대를 해제해 주세요.
                            </div>
                        ) : (
                            <>
                                <p className="mt-2 rounded-xl bg-primary/10 px-3 py-2 text-center text-sm font-bold text-primary">
                                    {promptChosen
                                        ? '이미 고른 상대예요. 패스하면 선택이 빠져요'
                                        : '패스 또는 매칭 희망 중 하나를 꼭 눌러 주세요'}
                                </p>
                                <p className="mt-1.5 text-center text-xs text-gray-500">
                                    최대 {maxVotes}명 · 종료 전까지 홈에서 바꿀 수 있어요
                                </p>
                            </>
                        )}

                        <div className="mt-3">
                            <MemberChip
                                member={promptMember}
                                tone={tone}
                                onDetail={(p) => setDetailMember(p)}
                            />
                        </div>

                        <div className="mt-4 flex gap-2">
                            {votesFull ? (
                                // 3명을 다 골랐으면 고를 수 없으므로 닫기만 둔다. (닫으면 패스와 같이 "답함"으로 남겨 다시 묻지 않는다)
                                <button
                                    type="button"
                                    onClick={passMatch}
                                    className="flex-1 rounded-2xl bg-secondary-800 py-3 text-sm font-bold text-white"
                                >
                                    닫기
                                </button>
                            ) : (
                                <>
                                    <button
                                        type="button"
                                        onClick={passMatch}
                                        disabled={promptSaving}
                                        className="flex-1 rounded-2xl bg-secondary-100 py-3 text-sm font-bold text-secondary-600 disabled:opacity-50"
                                    >
                                        패스
                                    </button>
                                    <button
                                        type="button"
                                        onClick={wishMatch}
                                        disabled={promptSaving}
                                        className="flex-1 rounded-2xl bg-primary py-3 text-sm font-bold text-white disabled:opacity-40"
                                    >
                                        {promptSaving ? '저장 중...' : '💘 매칭 희망'}
                                    </button>
                                </>
                            )}
                        </div>
                    </div>
                </div>
            )}

            {/* 1:1 애프터 결과 모달 (닫기만 있음) */}
            {afterResultOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-5">
                    <div className="relative w-full max-w-[360px] rounded-3xl bg-white p-5 text-center shadow-xl">
                        <p className="text-center">
                            <span className="inline-block rounded-full bg-secondary-800 px-3 py-1 text-sm font-extrabold text-white">
                                ☕ 애프터 결과
                            </span>
                        </p>

                        {after.result?.matched && after.result.partner ? (
                            <>
                                <p className="mt-3 text-3xl">☕💘</p>
                                <p className="mt-2 break-keep text-lg font-extrabold leading-snug text-rose-600">
                                    <span className="whitespace-nowrap">{after.result.partner.name}호님과</span>{' '}
                                    서로 애프터를 선택했어요!
                                </p>
                                <p className="mt-1 text-sm text-rose-500/90">먼저 연락해서 식사나 카페에 함께 가보세요 ☕🍽️</p>
                                <button
                                    type="button"
                                    onClick={() => copyAfterPhone(after.result.partner.phone)}
                                    className="mt-3 rounded-xl bg-rose-50 px-4 py-2 text-xl font-extrabold text-rose-600 ring-1 ring-rose-100"
                                >
                                    {after.result.partner.phone}
                                </button>
                                <p className="mt-1 text-[11px] text-gray-400">누르면 자동 복사돼요</p>
                                {phoneCopied && (
                                    <span className="pointer-events-none absolute right-3 top-3 rounded-full bg-primary px-2 py-0.5 text-[10px] font-bold text-white shadow-lg">
                                        복사되었습니다!
                                    </span>
                                )}
                            </>
                        ) : after.result ? (
                            <>
                                <p className="mt-3 text-3xl">🍀</p>
                                <p className="mt-2 text-lg font-extrabold text-secondary-800">
                                    이번에는 서로 연결되지 않았어요
                                </p>
                            </>
                        ) : (
                            <>
                                <p className="mt-3 text-3xl">☕</p>
                                <p className="mt-2 text-lg font-extrabold text-secondary-800">
                                    애프터 선택이 마감되었어요
                                </p>
                                <p className="mt-1 text-sm text-gray-500">이번에는 애프터를 선택하지 않으셨어요.</p>
                            </>
                        )}

                        {after.result && <p className="mt-3 text-xs text-gray-500">결과는 홈 화면에서도 다시 볼 수 있어요.</p>}
                        <button
                            type="button"
                            onClick={closeAfterResult}
                            className="mt-4 w-full rounded-2xl bg-secondary-800 py-3 text-sm font-bold text-white"
                        >
                            닫기
                        </button>
                    </div>
                </div>
            )}

            {/* 매칭 결과 안내 모달 (종료 후 최초 1회) */}
            {matchResultOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-5">
                    <div className="w-full max-w-[360px] rounded-3xl bg-white p-5 text-center shadow-xl">
                        <p className="text-3xl">💌</p>
                        <p className="mt-2 text-lg font-extrabold text-secondary-800">매칭 결과가 나왔어요</p>
                        <p className="mt-1 text-sm text-gray-500">'매칭 결과' 탭에서 확인해 보세요.</p>
                        <button
                            type="button"
                            onClick={goMatchResult}
                            className="mt-4 w-full rounded-2xl bg-primary py-3 text-sm font-bold text-white"
                        >
                            결과 보러가기
                        </button>
                    </div>
                </div>
            )}

            {/* 상대 프로필 상세 모달 */}
            {detailMember && (
                <ProfileDetailModal
                    member={detailMember}
                    tone={tone}
                    onClose={() => setDetailMember(null)}
                />
            )}

            {/* MBTI 궁합 모달 (홈 전용) */}
            {mbtiMember && (
                <MbtiMatchModal
                    member={mbtiMember}
                    myMbti={myMbti}
                    tone={tone}
                    onClose={() => setMbtiMember(null)}
                />
            )}
        </AppLayout>
    );
}
