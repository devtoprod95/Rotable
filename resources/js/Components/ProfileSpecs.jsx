/** 상세 모달 타일 1칸. wide 면 한 줄 전체(항목명 왼쪽 · 값 오른쪽). sub 는 값 아래 작은 보조 문구. */
function SpecTile({ cls, label, value, sub = null, wide = false }) {
    return (
        <div
            className={
                `min-w-0 rounded-2xl border px-3 py-2.5 ${cls} ` +
                (wide ? 'col-span-3 flex items-center gap-3' : 'flex flex-col items-center justify-center text-center')
            }
        >
            <span className="shrink-0 text-[11px] font-bold text-secondary-400">{label}</span>
            <span className={'break-words font-extrabold text-secondary-800 ' + (wide ? 'text-sm' : 'mt-0.5 text-base')}>
                {value || '-'}
            </span>
            {sub && <span className="text-[11px] font-bold text-secondary-500">{sub}</span>}
        </div>
    );
}

/**
 * 상대 프로필의 기본 정보 4개(직업 · 나이 · 키 · MBTI) 표시.
 * 홈 카드 · 매칭하기 · 메시지 전달 · 상세 모달이 모두 이 컴포넌트를 쓴다. (표시 방식을 한 곳에서 관리)
 *
 * - variant="detail" : 상세 모달용. 직업은 한 줄 전체, 나이·키·MBTI 는 3칸 타일. 나이 칸에 "00세" 를 함께 보여준다.
 * - variant="compact": 카드용. 아이콘 칩 한 줄 (💼 직업 · 🎂 년생 · 📏 키 · 🧠 MBTI). 직업 칩만 조금 진하게.
 * - variant="inline" : 번호표와 같은 줄에서 칩 단위로 줄바꿈한다.
 *
 * @param {object} member  상대 회원 정보 (transformMember 결과)
 * @param {'female'|'male'} tone  상대 성별 톤 (색)
 * @param {'detail'|'compact'|'inline'} [variant]
 */
export default function ProfileSpecs({ member, tone, variant = 'compact' }) {
    if (!member) return null;

    const birth  = member.birth_year ? `${String(member.birth_year).slice(-2)}년생` : null;
    // 나이: 관리자 화면과 같은 기준 (올해 - 출생연도 + 1)
    const age    = member.birth_year ? `${new Date().getFullYear() - Number(member.birth_year) + 1}세` : null;
    const height = member.height ? `${member.height}cm` : null;
    const mbti   = member.mbti ? String(member.mbti).toUpperCase() : null;

    if (variant === 'detail') {
        const tileCls =
            tone === 'female'
                ? 'border-rose-100 bg-rose-50/60'
                : 'border-sky-100 bg-sky-50/70';

        return (
            <div className="grid grid-cols-3 gap-2">
                <SpecTile cls={tileCls} label="직업" value={member.job} wide />
                <SpecTile cls={tileCls} label="나이" value={birth} sub={age} />
                <SpecTile cls={tileCls} label="키" value={height} />
                <SpecTile cls={tileCls} label="MBTI" value={mbti} />
                {member.region && <SpecTile cls={tileCls} label="지역" value={member.region} wide />}
            </div>
        );
    }

    // compact: 카드용 아이콘 칩 (기본 정보 4개)
    const chips = [
        member.job && { icon: '💼', text: member.job, strong: true },
        birth      && { icon: '🎂', text: birth },
        height     && { icon: '📏', text: height },
        mbti       && { icon: '🧠', text: mbti },
    ].filter(Boolean);

    if (chips.length === 0) return null;

    const jobCls =
        tone === 'female'
            ? 'bg-rose-100 text-rose-800 ring-rose-200'
            : 'bg-sky-100 text-sky-800 ring-sky-200';

    return (
        <div className={variant === 'inline' ? 'contents' : 'mt-1.5 flex flex-wrap gap-1'}>
            {chips.map((c, i) => (
                <span
                    key={i}
                    className={
                        'inline-flex max-w-full items-center gap-0.5 rounded-full py-0.5 text-[11px] ring-1 ' +
                        (variant === 'inline' ? 'px-1.5 ' : 'px-2 ') +
                        (c.strong ? `font-extrabold ${jobCls}` : 'bg-white/90 font-semibold text-secondary-700 ring-secondary-200')
                    }
                >
                    <span aria-hidden="true">{c.icon}</span>
                    <span className="min-w-0 wrap-anywhere">{c.text}</span>
                </span>
            ))}
        </div>
    );
}
