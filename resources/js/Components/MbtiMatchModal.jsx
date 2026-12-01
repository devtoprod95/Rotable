import { useEffect, useRef, useState } from 'react';
import useBodyScrollLock from '@/useBodyScrollLock';

/** 영문 4글자 MBTI 면 대문자로, 아니면 null. */
export function normalizeMbti(value) {
    const v = String(value ?? '').trim().toUpperCase();
    return /^[EI][SN][TF][JP]$/.test(v) ? v : null;
}

/**
 * 지표별(E/I · S/N · T/F · J/P) 궁합 문구. 모두 "내 입장에서 이 사람을 연인으로 만났을 때" 관점이다.
 * texts 키 = 내 글자 + 상대 글자 (예: 'EI' = 나 E, 상대 I). 값은 상대 호칭(r: 여자친구/남자친구)을 받아 문구를 만든다.
 * sameScore / diffScore 는 재미용 가산점.
 */
const AXES = [
    {
        index:     0,
        title:     '에너지 (E/I)',
        sameScore: 18,
        diffScore: 22,
        texts: {
            EE: (r) => ({
                good: `나도 ${r}도 밖에서 노는 걸 좋아해서, 맛집·핫플·모임 데이트를 같이 신나게 즐길 수 있어요.`,
                bad:  `둘 다 말하느라 바빠서, 정작 ${r}의 속마음을 차분히 들어줄 틈이 부족할 수 있어요.`,
            }),
            II: (r) => ({
                good: `나도 ${r}도 조용한 데이트를 좋아해서, 집 데이트·산책처럼 둘만의 편안한 시간을 오래 즐길 수 있어요.`,
                bad:  '둘 다 먼저 다가가길 망설여서, 관계가 진전되려면 내가 한 번 더 용기를 내야 할 수 있어요.',
            }),
            EI: (r) => ({
                good: `내가 데이트를 이끌면 ${r}는 차분히 들어주고 챙겨줘서, 내 이야기를 잘 받아주는 든든한 연인이 돼요.`,
                bad:  `내가 친구 모임에 같이 가자고 하거나 연락을 자주 하면 ${r}는 지칠 수 있어요. 혼자 쉬는 시간을 존중해 주세요.`,
            }),
            IE: (r) => ({
                good: `${r}가 먼저 다가오고 데이트를 이끌어줘서, 내가 애쓰지 않아도 새로운 경험이 많아져요.`,
                bad:  `${r}의 잦은 약속·연락이 나에겐 부담일 수 있고, 내가 쉬고 싶어 하면 ${r}는 "관심 없나?" 서운해할 수 있어요.`,
            }),
        },
    },
    {
        index:     1,
        title:     '인식 (S/N)',
        sameScore: 25,
        diffScore: 12,
        texts: {
            SS: (r) => ({
                good: `나도 ${r}도 현실적이라 데이트 장소·약속·돈 계획 같은 이야기가 척척 맞아요.`,
                bad:  '둘 다 현실적인 얘기만 하다 보면 연애가 조금 밋밋해질 수 있어요. 가끔은 낭만도 챙겨보세요.',
            }),
            NN: (r) => ({
                good: `나도 ${r}도 상상력이 풍부해서 "만약에~" 같은 이야기로 밤새 대화가 끊기지 않아요.`,
                bad:  '둘 다 이상만 꿈꾸다 보면 현실적인 데이트 계획이나 생활 문제를 서로 미룰 수 있어요.',
            }),
            SN: (r) => ({
                good: `${r}가 내가 생각 못 한 낭만적인 데이트 아이디어를 꺼내 줘서 연애에 설렘이 더해져요.`,
                bad:  `${r}의 엉뚱한 상상 이야기에 내가 "그래서 결론이 뭐야?"라고 하면 ${r}는 서운해할 수 있어요.`,
            }),
            NS: (r) => ({
                good: `${r}가 현실 감각이 좋아서, 내가 꿈꾸는 데이트를 실제로 이뤄지게 챙겨줘요.`,
                bad:  `내가 꺼낸 상상 이야기에 ${r}가 현실적으로만 반응하면, 내가 김이 샌다고 느낄 수 있어요.`,
            }),
        },
    },
    {
        index:     2,
        title:     '판단 (T/F)',
        sameScore: 20,
        diffScore: 18,
        texts: {
            TT: (r) => ({
                good: `나도 ${r}도 솔직하고 논리적이라, 문제가 생기면 돌려 말하지 않고 깔끔하게 해결해요.`,
                bad:  '둘 다 감정 표현이 서툴러서, 다툰 뒤 서로 먼저 "미안해"를 꺼내기 어려울 수 있어요.',
            }),
            FF: (r) => ({
                good: `나도 ${r}도 공감을 잘해서, 내가 힘들 때 ${r}가 진심으로 내 편이 되어줘요.`,
                bad:  '둘 다 상처를 잘 받아서, 작은 말 한마디에 생긴 서운함이 오래갈 수 있어요.',
            }),
            TF: (r) => ({
                good: `${r}가 따뜻하게 공감해 줘서, 무뚝뚝한 내 연애에 다정함이 채워져요.`,
                bad:  `${r}가 고민을 털어놓을 때 내가 해결책부터 말하면, ${r}는 "공감이 먼저야"라며 서운해할 수 있어요.`,
            }),
            FT: (r) => ({
                good: `${r}가 감정에 휩쓸리지 않고 차분하게 판단해 줘서, 내가 흔들릴 때 든든한 기둥이 돼요.`,
                bad:  `내가 위로받고 싶을 때 ${r}가 해결책부터 말하면, 내 마음을 몰라준다고 느낄 수 있어요.`,
            }),
        },
    },
    {
        index:     3,
        title:     '생활 (J/P)',
        sameScore: 20,
        diffScore: 16,
        texts: {
            JJ: (r) => ({
                good: `나도 ${r}도 계획파라 약속 시간·데이트 코스·여행 일정이 스트레스 없이 착착 맞아요.`,
                bad:  '둘 다 자기 계획이 확고해서, 코스가 어긋나면 누구 계획대로 할지 신경전이 생길 수 있어요.',
            }),
            PP: (r) => ({
                good: `나도 ${r}도 즉흥파라 "지금 갈까?" 한마디로 떠나는 자유로운 데이트가 잘 맞아요.`,
                bad:  '둘 다 계획을 미루다 보면 예약을 놓치거나 기념일 준비가 허술해질 수 있어요.',
            }),
            JP: (r) => ({
                good: `${r}가 즉흥적인 재미를 더해 줘서, 내가 짠 데이트 코스가 더 특별해져요.`,
                bad:  `${r}가 "만나서 정하자"고 하거나 약속을 자주 바꾸면, 계획파인 나는 답답할 수 있어요.`,
            }),
            PJ: (r) => ({
                good: `${r}가 데이트 코스와 예약을 꼼꼼하게 챙겨줘서, 나는 몸만 가도 즐거운 데이트가 돼요.`,
                bad:  `${r}가 세운 계획을 내가 즉흥으로 바꾸면, ${r}는 서운하거나 답답해할 수 있어요.`,
            }),
        },
    },
];

/** 흔히 "찰떡궁합"으로 꼽히는 조합 (재미용 가산점). 순서 무관. */
const BEST_PAIRS = [
    ['INFP', 'ENFJ'], ['INFP', 'ENTJ'], ['ENFP', 'INFJ'], ['ENFP', 'INTJ'],
    ['INFJ', 'ENTP'], ['INTJ', 'ENTP'], ['INTP', 'ENTJ'], ['INTP', 'ESTJ'],
    ['ISFP', 'ENFJ'], ['ISFP', 'ESFJ'], ['ISFP', 'ESTJ'], ['ESFP', 'ISFJ'],
    ['ESFP', 'ISTJ'], ['ISTP', 'ESFJ'], ['ISTP', 'ESTJ'], ['ESTP', 'ISFJ'],
];

const isBestPair = (a, b) => BEST_PAIRS.some(([x, y]) => (x === a && y === b) || (x === b && y === a));

/**
 * 재미로 보는 MBTI 궁합 계산. 문구는 "내 입장"에서 상대를 본 관점이다.
 *
 * @param {string} mine    내 MBTI (정규화된 값)
 * @param {string} partner 상대 MBTI (정규화된 값)
 * @param {string} role    상대 호칭 ('여자친구' | '남자친구')
 * @returns {{score:number, best:boolean, items:Array<{title:string, same:boolean, myLetter:string, partnerLetter:string, score:number, good:string, bad:string}>}}
 */
export function mbtiCompatibility(mine, partner, role) {
    const items = AXES.map((axis) => {
        const myLetter      = mine[axis.index];
        const partnerLetter = partner[axis.index];
        const same          = myLetter === partnerLetter;
        const { good, bad } = axis.texts[myLetter + partnerLetter](role);

        return {
            title: axis.title,
            same,
            myLetter,
            partnerLetter,
            score: same ? axis.sameScore : axis.diffScore,
            good,
            bad,
        };
    });

    const best  = isBestPair(mine, partner);
    const score = Math.min(100, items.reduce((sum, i) => sum + i.score, 0) + (best ? 15 : 0));

    return { score, best, items };
}

/**
 * 점수 구간별 연인 관점 요약 (2줄 분량). role 은 상대가 여자면 "여자친구", 남자면 "남자친구".
 */
function summary(score, role) {
    if (score >= 90) {
        return `${role}로 만나면 천생연분 느낌이에요! 말하지 않아도 마음이 통하는 순간이 많아서 금방 가까워질 수 있어요. ` +
            '서로 다른 부분까지 매력으로 느껴지는, 오래 만날수록 더 편해지는 커플이 될 가능성이 높아요 💘';
    }
    if (score >= 80) {
        return `${role}로서 잘 맞는 편이에요. 함께 있으면 편하면서도 은근히 설레는 조합이라 데이트가 즐거워요. ` +
            '다른 점이 조금 있지만 오히려 서로를 채워주는 매력 포인트가 될 거예요 😊';
    }
    if (score >= 70) {
        return `${role}로서 무난하게 잘 어울리는 조합이에요. 처음엔 살짝 낯설 수 있지만 대화를 나눌수록 공통점이 보여요. ` +
            '서로의 방식을 조금만 이해해 주면 충분히 좋은 커플이 될 수 있어요 🙂';
    }
    return `${role}로서는 서로 다른 점이 많은 조합이에요. 그만큼 처음 보는 매력에 끌리고 배울 점도 많아요. ` +
        '차이를 존중하고 맞춰가는 재미가 있는, 알아갈수록 흥미로운 커플이 될 수 있어요 ✨';
}

/**
 * MBTI 궁합 모달 (홈 전용). 내 MBTI 와 상대 MBTI 로 좋은 점 / 아쉬운 점을 보여준다.
 *
 * @param {object}  member  상대 회원 정보 (transformMember 결과)
 * @param {string}  myMbti  내 MBTI
 * @param {'female'|'male'} tone 상대 성별 톤
 * @param {Function} onClose 닫기 핸들러
 */
export default function MbtiMatchModal({ member, myMbti, tone, onClose }) {
    useBodyScrollLock(true);

    // 스크롤 안내: 본문이 넘치고 아직 끝까지 내리지 않았으면 아래쪽에 그라데이션 + "아래로 더 보기"를 보여준다. (표시만, 클릭 동작 없음)
    const bodyRef                   = useRef(null);
    const [moreBelow, setMoreBelow] = useState(false);
    const checkScroll = () => {
        const el = bodyRef.current;
        if (!el) return;
        setMoreBelow(el.scrollHeight - el.scrollTop - el.clientHeight > 8);
    };
    useEffect(() => {
        checkScroll();
        window.addEventListener('resize', checkScroll);
        return () => window.removeEventListener('resize', checkScroll);
    }, [member]);

    const mine    = normalizeMbti(myMbti);
    const partner = normalizeMbti(member?.mbti);

    if (!member || !mine || !partner) return null;

    const headCls = tone === 'female' ? 'bg-rose-50' : 'bg-sky-100';
    const role    = tone === 'female' ? '여자친구' : '남자친구';

    const { score, best, items } = mbtiCompatibility(mine, partner, role);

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
                <div className={`shrink-0 px-5 py-4 ${headCls}`}>
                    <div className="flex items-center gap-2">
                        <span className="text-lg font-extrabold text-secondary-800">🔮 MBTI 케미</span>
                        <button
                            type="button"
                            onClick={onClose}
                            className="ml-auto flex h-8 w-8 items-center justify-center rounded-full bg-white/70 text-secondary-500 transition hover:bg-white"
                            aria-label="닫기"
                        >
                            ✕
                        </button>
                    </div>
                    <div className="mt-2 flex items-center justify-center gap-2 text-sm font-extrabold text-secondary-700">
                        <span className="rounded-full bg-white/80 px-3 py-1">나 · {mine}</span>
                        <span>❤️</span>
                        <span className="rounded-full bg-white/80 px-3 py-1">{member.name}호 · {partner}</span>
                    </div>
                </div>

                <div className="relative flex min-h-0 flex-1 flex-col overflow-hidden">
                <div ref={bodyRef} onScroll={checkScroll} className="min-h-0 flex-1 overflow-y-auto overscroll-y-contain px-5 py-4">
                    {/* 점수 */}
                    <div className="rounded-2xl border border-primary/20 bg-primary/5 p-4 text-center">
                        <div className="text-[11px] font-bold text-secondary-400">MBTI 궁합 점수</div>
                        <div className="text-3xl font-extrabold text-primary">
                            {score}<span className="text-base text-secondary-400"> / 100점</span>
                        </div>
                        {best && (
                            <span className="mt-1 inline-block rounded-full bg-primary px-2 py-0.5 text-[11px] font-bold text-white">
                                ✨ 찰떡궁합으로 꼽히는 조합
                            </span>
                        )}
                        <p className="mt-2 text-left text-sm leading-relaxed text-secondary-700">{summary(score, role)}</p>
                    </div>

                    {/* 지표별 좋은 점 / 아쉬운 점 */}
                    <div className="mt-3 space-y-2">
                        {items.map((item) => (
                            <div key={item.title} className="rounded-2xl border border-secondary-100 bg-secondary-50 p-3">
                                <div className="flex items-center gap-1.5 text-xs font-bold text-secondary-500">
                                    {item.title}
                                    <span className="rounded-full bg-white px-1.5 py-0.5 text-[10px] text-secondary-400">
                                        나 {item.myLetter} · {role} {item.partnerLetter}
                                    </span>
                                </div>
                                <p className="mt-1.5 text-sm leading-relaxed text-secondary-700">👍 <b className="text-secondary-800">좋은 점</b> {item.good}</p>
                                <p className="mt-1 text-sm leading-relaxed text-secondary-500">🤏 <b className="text-secondary-600">아쉬운 점</b> {item.bad}</p>
                            </div>
                        ))}
                    </div>

                    {/* 안내 문구 */}
                    <p className="mt-3 rounded-2xl bg-amber-50 p-3 text-center text-[11px] leading-relaxed text-amber-700">
                        재미로만 보는 궁합이에요! 참고만 하고 진지하게 생각하지 마세요 😉<br />
                        진짜 궁합은 직접 대화해 보면서 알아가는 거예요.
                    </p>
                </div>
                {/* 스크롤 안내 (더 내릴 내용이 있을 때만) — 표시만 하고 클릭 동작은 없다 */}
                {moreBelow && (
                    <div className="pointer-events-none absolute inset-x-0 bottom-0 flex h-16 items-end justify-center bg-gradient-to-t from-white via-white/80 to-transparent pb-2">
                        <span className="flex animate-bounce items-center gap-1 rounded-full bg-secondary-800/85 px-3 py-1 text-[11px] font-bold text-white shadow">
                            아래로 더 보기 ↓
                        </span>
                    </div>
                )}
                </div>
            </div>
        </div>
    );
}
