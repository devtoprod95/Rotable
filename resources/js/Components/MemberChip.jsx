import ProfileSpecs from '@/Components/ProfileSpecs';

function MemberAction({ icon, label, member, onClick, className, fullWidth = false }) {
    return (
        <button
            type="button"
            aria-label={`${member.name}호 ${label}`}
            onClick={() => onClick(member)}
            className={
                'flex min-h-11 cursor-pointer items-center justify-center gap-1 rounded-xl border bg-linear-to-b px-1 py-2 text-[13px] font-extrabold tracking-tight whitespace-nowrap shadow-sm transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-secondary-700 hover:brightness-110 active:translate-y-0.5 active:shadow-none active:brightness-95 ' +
                (fullWidth ? 'basis-full ' : 'flex-[1_1_8.25rem] ') +
                className
            }
        >
            <span aria-hidden="true" className="text-base leading-none">{icon}</span>
            {label}
            <svg aria-hidden="true" className="size-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round">
                <path d="m6 3 5 5-5 5" />
            </svg>
        </button>
    );
}

/** 홈 · 매칭 · 메시지 · 체험 화면의 상대 카드. 매칭 선택 영역과 각 기능 버튼은 독립적으로 동작한다. */
export default function MemberChip({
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
    highlights = {},
    matched = false,
    resultBadge,
    children,
}) {
    const toneCls   = matched
        ? 'border-rose-300 bg-linear-to-br from-rose-50 to-pink-50 shadow-md shadow-rose-100 ring-1 ring-rose-200'
        : tone === 'female' ? 'border-rose-100 bg-rose-50' : 'border-sky-100 bg-sky-50';
    const clickable = selectable && !(selectDisabled && !selected);
    const showAfter = afterSelectable && !afterChosen && !!onAfter;

    return (
        <div
            className={
                `w-full rounded-xl border text-left transition ${toneCls}` +
                ((selected || votedBadge) ? ' ring-2 ring-primary ring-offset-1' : '') +
                (highlights.card || '')
            }
        >
            <div className="relative flex items-start gap-2 p-3">
                {selectable && (
                    <button
                        type="button"
                        aria-label={`${member.name}호 매칭 선택`}
                        aria-pressed={selected}
                        disabled={!clickable}
                        title={!clickable ? '최대 인원을 골랐어요. 다른 상대를 해제하면 고를 수 있어요.' : undefined}
                        onClick={() => onToggleSelect(member.id)}
                        className="absolute inset-0 size-full cursor-pointer rounded-xl focus-visible:outline-2 focus-visible:outline-primary enabled:active:bg-primary/5 disabled:cursor-default"
                    />
                )}
                <div className="flex min-w-0 flex-1 flex-wrap items-center gap-x-1.5 gap-y-1">
                    <span className="inline-flex shrink-0 items-center gap-1 text-base font-bold whitespace-nowrap">
                        {tone === 'female' ? '👩' : '👨'} {member.name}호
                    </span>
                    <ProfileSpecs member={member} tone={tone} variant="inline" />
                    {resultBadge}
                    {!selectable && votedBadge && (
                        <span className="rounded-full bg-primary px-2 py-0.5 text-[10px] font-extrabold whitespace-nowrap text-white shadow-sm">
                            💘 내가 선택함
                        </span>
                    )}
                    {afterChosen && (
                        <span className="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-900">
                            ✓ 애프터 선택 완료
                        </span>
                    )}
                    {onSend && (
                        <button
                            type="button"
                            onClick={() => onSend(member)}
                            disabled={sendDisabled}
                            className={'relative flex shrink-0 items-center gap-1 rounded-full bg-primary px-2.5 py-1 text-[11px] font-bold text-white transition hover:bg-primary-600 disabled:cursor-not-allowed disabled:opacity-40' + (highlights.send || '')}
                        >
                            💌 전달
                        </button>
                    )}
                </div>
                {selectable && (
                    <span
                        aria-hidden="true"
                        className={
                            'flex size-6 shrink-0 items-center justify-center rounded-full border text-sm font-bold ' +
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
            {children}
            {(onDetail || onMbti || showAfter) && (
                <div className="flex flex-wrap gap-2 px-3 pb-3">
                    {onDetail && (
                        <MemberAction
                            icon="ℹ️"
                            label="상세 보기"
                            member={member}
                            onClick={onDetail}
                            className={'border-slate-700 from-slate-600 to-slate-700 text-white shadow-slate-900/20' + (highlights.detail || '')}
                        />
                    )}
                    {onMbti && (
                        <MemberAction
                            icon="🔮"
                            label="MBTI 케미 보기"
                            member={member}
                            onClick={onMbti}
                            className={'border-violet-700 from-violet-600 to-violet-700 text-white shadow-violet-900/20' + (highlights.mbti || '')}
                        />
                    )}
                    {showAfter && (
                        <MemberAction
                            icon="☕"
                            label="애프터 선택하기"
                            member={member}
                            onClick={onAfter}
                            fullWidth
                            className={'border-amber-500 from-amber-300 to-amber-400 text-amber-950 shadow-amber-900/20' + (highlights.after || '')}
                        />
                    )}
                </div>
            )}
        </div>
    );
}
