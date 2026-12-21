import { useEffect, useRef, useState } from 'react';
import useBodyScrollLock from '@/useBodyScrollLock';
import ProfileSpecs from '@/Components/ProfileSpecs';

/** 다중 선택 값(배열)을 "A, B" 문구로. 비어 있으면 null. */
function listText(list) {
    return Array.isArray(list) && list.length > 0 ? list.join(', ') : null;
}

/**
 * 상대 프로필 상세 모달.
 * 기본 스펙 + 추가 정보(장점/이상형/취미/TMI) + 현재 테이블을 보여준다. (모든 유형 공통)
 *
 * @param {object}  member   상대 회원 정보 (transformMember 결과)
 * @param {'female'|'male'} tone 상대 성별 톤 (female: 여자 상대, male: 남자 상대)
 * @param {Function} onClose 닫기 핸들러
 * @param {string}  [badge]  이름 옆에 붙일 작은 표시 (예: 내 카드면 '내 카드')
 */
export default function ProfileDetailModal({ member, tone, onClose, badge = null }) {
    // 모달이 열려 있는 동안 배경 스크롤을 잠근다. (공용 훅)
    useBodyScrollLock(!!member);

    // 스크롤 안내: 본문이 넘치고 아직 끝까지 내리지 않았으면 아래쪽에 그라데이션 + "아래로 더 보기"를 보여준다.
    const bodyRef = useRef(null);
    const [moreBelow, setMoreBelow] = useState(false);
    const checkScroll = () => {
        const el = bodyRef.current;
        if (!el) return;
        setMoreBelow(el.scrollHeight - el.scrollTop - el.clientHeight > 8);
    };
    // "더 있어요" 버튼: 보이는 높이의 70% 만큼 내리되, 남은 내용이 그보다 적으면 맨 아래(최대 스크롤 위치)까지만 내린다.
    const scrollMore = () => {
        const el = bodyRef.current;
        if (!el) return;
        const maxTop = el.scrollHeight - el.clientHeight;
        el.scrollTo({ top: Math.min(el.scrollTop + el.clientHeight * 0.7, maxTop), behavior: 'smooth' });
    };
    useEffect(() => {
        checkScroll();
        window.addEventListener('resize', checkScroll);
        return () => window.removeEventListener('resize', checkScroll);
    }, [member]);

    if (!member) return null;

    // 추가 정보 항목 (값이 있을 때만 노출) — 입장등록 폼과 같은 순서:
    // 종교 → 주량 → 평균 음주 횟수 → 친구 약속 빈도 → 애완동물 → 이상형 → 외적/내적 조건 → 나의 장점 → 취미 → TMI → 흡연
    const extras = [
        { icon: '🙏', label: '종교', value: member.religion },
        { icon: '🍶', label: '주량', value: member.drink_capacity },
        { icon: '🍻', label: '평균 음주 횟수', value: member.drink_frequency },
        { icon: '👫', label: '친구 약속 빈도', value: member.friend_meet_frequency },
        { icon: '🐾', label: '애완동물', value: member.has_pet == null ? null : (member.has_pet ? '있어요' : '없어요') },
        { icon: '💘', label: '이상형', value: member.ideal_type },
        { icon: '👀', label: '이상형 · 외적 조건', value: listText(member.outer_preference) },
        { icon: '💞', label: '이상형 · 내적 조건', value: listText(member.inner_preference) },
        { icon: '✨', label: '나의 장점', value: member.merit },
        { icon: '🎯', label: '취미 / 요즘 빠진 것', value: member.hobby },
        { icon: '💡', label: 'TMI', value: member.tmi },
        { icon: '🚬', label: '흡연 여부', value: member.is_smoker == null ? null : (member.is_smoker ? '흡연' : '비흡연') },
    ].filter((e) => e.value);

    const headCls = tone === 'female' ? 'bg-rose-50' : 'bg-sky-100';

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
            onClick={onClose}
        >
            <div
                className="flex max-h-full w-full max-w-md flex-col overflow-hidden rounded-3xl bg-white shadow-2xl"
                onClick={(e) => e.stopPropagation()}
            >
                {/* 헤더 */}
                <div className={`px-5 py-4 ${headCls}`}>
                    <div className="flex items-center gap-2">
                        <span className="text-2xl">{tone === 'female' ? '👩' : '👨'}</span>
                        <span className="text-lg font-extrabold text-secondary-800">{member.name}호</span>
                        {badge && (
                            <span className="rounded-full bg-white/80 px-2 py-0.5 text-[11px] font-bold text-primary">
                                {badge}
                            </span>
                        )}
                        <button
                            type="button"
                            onClick={onClose}
                            className="ml-auto flex h-8 w-8 items-center justify-center rounded-full bg-white/70 text-secondary-500 transition hover:bg-white"
                            aria-label="닫기"
                        >
                            ✕
                        </button>
                    </div>
                    {/* 현재 테이블 — 남녀 공통으로 "지금 어느 테이블에 있는지"만 표시.
                        current_table_no 는 현재 턴(current_round) 기준으로 서버가 계산해 내려준다.
                        (턴 번호는 혼동을 주므로 표시하지 않는다.) */}
                    {member.current_table_no != null && (
                        <div className="mt-2 flex flex-wrap gap-1.5">
                            <span className="rounded-full bg-white/80 px-2.5 py-0.5 text-[11px] font-bold text-secondary-700">
                                🪑 현재 {member.current_table_no}번 테이블
                            </span>
                        </div>
                    )}
                </div>

                <div className="relative flex min-h-0 flex-1 flex-col overflow-hidden">
                <div ref={bodyRef} onScroll={checkScroll} className="min-h-0 flex-1 overflow-y-auto overscroll-y-contain px-5 py-4">
                    {/* 기본 정보: 직업 · 나이 · 키 · MBTI (홈 카드·매칭·메시지와 같은 컴포넌트) */}
                    <ProfileSpecs member={member} tone={tone} variant="detail" />

                    {/* 추가 정보 */}
                    {extras.length > 0 ? (
                        <div className="mt-4 grid grid-cols-2 gap-2">
                            {extras.map((e, i) => (
                                <div key={i} className="min-w-0 rounded-2xl border border-secondary-100 bg-secondary-50 p-3">
                                    <div className="text-xs font-bold text-primary">
                                        {e.icon} {e.label}
                                    </div>
                                    <div className="mt-1 break-words text-sm leading-relaxed text-secondary-700">
                                        {e.value}
                                    </div>
                                </div>
                            ))}
                        </div>
                    ) : (
                        <div className="mt-4 rounded-2xl border border-dashed border-secondary-200 bg-secondary-50 p-4 text-center text-xs text-gray-400">
                            추가로 공유된 소개가 아직 없어요.
                        </div>
                    )}
                </div>
                {/* 스크롤 안내 (더 내릴 내용이 있을 때만) — 누르면 아래로 이동 */}
                {moreBelow && (
                    <div className="pointer-events-none absolute inset-x-0 bottom-0 flex h-16 items-end justify-center bg-gradient-to-t from-white via-white/80 to-transparent pb-2">
                        <button
                            type="button"
                            onClick={scrollMore}
                            className="pointer-events-auto flex animate-bounce items-center gap-1 rounded-full bg-secondary-800/85 px-3 py-1 text-[11px] font-bold text-white shadow"
                        >
                            아래로 더 보기 ↓
                        </button>
                    </div>
                )}
                </div>
            </div>
        </div>
    );
}
