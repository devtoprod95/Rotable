import { useEffect, useRef, useState } from 'react';
import useBodyScrollLock from '@/useBodyScrollLock';

/** 영문 4글자 MBTI 면 대문자로, 아니면 null. */
export function normalizeMbti(value) {
    const v = String(value ?? '').trim().toUpperCase();
    return /^[EI][SN][TF][JP]$/.test(v) ? v : null;
}

/**
 * 지표별(E/I · S/N · T/F · J/P) 궁합 점수·문구. "내 성별 입장에서 이 사람을 연인으로 만났을 때" 관점이다.
 *
 * - 키: [내 성별 M|F][내 글자 + 상대 글자] (예: M.EI = 나는 남자·E, 상대 여자·I)
 * - 문구의 {p} 는 화면에서 상대 호칭("N호님")으로 바뀐다.
 * - 같은 두 사람이라도 남자 쪽과 여자 쪽은 점수·문구가 다르다. (재미용 기준, 과학적 근거 없음)
 * - score: 지표별 점수. 네 지표 합 + 찰떡궁합 가산점(15) 을 100 점 상한으로 자른다.
 */
const AXES = [
    {
        index: 0,
        title: '에너지 (E/I)',
        M: {
            EE: { score: 18, good: '{p}과 노는 템포가 비슷해서, 핫플·모임 데이트를 같이 신나게 즐기며 금방 친해져요.', bad: '둘 다 말이 많아서, {p}이 진짜 하고 싶은 얘기를 내가 놓치고 지나갈 수 있어요.' },
            II: { score: 17, good: '{p}과 조용한 데이트 취향이 맞아서, 둘만 있는 시간이 어색하지 않고 편안해요.', bad: '둘 다 먼저 연락하길 망설여서, 썸이 길어지다 흐지부지될 수 있어요. 한 번 더 용기 내 보세요.' },
            EI: { score: 21, good: '내가 대화를 이끌면 {p}이 차분히 리액션해 줘서, 함께 있을 때 내 매력이 잘 살아나요.', bad: '내가 약속을 자주 잡으면 {p}이 지칠 수 있어요. 혼자 쉬는 시간을 꼭 남겨 주세요.' },
            IE: { score: 20, good: '{p}이 먼저 말을 걸고 분위기를 띄워줘서, 낯가리는 나도 금방 편해져요.', bad: '{p}의 넓은 인간관계에 내가 괜히 서운하거나 소외감을 느낄 수 있어요.' },
        },
        F: {
            EE: { score: 17, good: '{p}과 에너지가 비슷해서, 즉석 약속·여행도 "좋아, 가자!" 하고 바로 즐길 수 있어요.', bad: '둘 다 밖으로만 돌다 보면, 둘만의 깊은 대화 시간이 부족하다고 느낄 수 있어요.' },
            II: { score: 18, good: '{p}이 조용히 곁에 있어 주는 스타일이라, 말없이 있어도 편안한 연애를 할 수 있어요.', bad: '서로 표현을 아껴서, 내가 마음을 확인하고 싶을 때 답답함을 느낄 수 있어요.' },
            EI: { score: 20, good: '{p}이 내 이야기를 끝까지 들어줘서, 나를 진심으로 궁금해한다는 느낌을 받아요.', bad: '내가 친구들과 어울리자고 하면 {p}은 부담스러워할 수 있어요. 둘만의 약속도 챙겨 주세요.' },
            IE: { score: 22, good: '{p}이 데이트 코스와 대화를 먼저 이끌어 줘서, 나는 편하게 따라가며 즐길 수 있어요.', bad: '{p}의 잦은 모임과 연락이 나에겐 피곤할 수 있어요. 쉬고 싶을 땐 솔직히 말해 주세요.' },
        },
    },
    {
        index: 1,
        title: '인식 (S/N)',
        M: {
            SS: { score: 24, good: '{p}과 현실 감각이 비슷해서, 데이트 계획·돈 쓰는 기준이 잘 맞아 다툴 일이 적어요.', bad: '현실적인 얘기만 오가다 보면, {p}이 설렘이 부족하다고 느낄 수 있어요.' },
            NN: { score: 25, good: '{p}과 "만약에~" 같은 상상 대화가 잘 통해서, 만날 때마다 이야기가 끝이 없어요.', bad: '둘 다 큰 그림만 그리다 보면, 정작 다음 데이트 예약은 아무도 안 할 수 있어요.' },
            SN: { score: 13, good: '{p}이 내가 생각 못 한 감성적인 아이디어를 꺼내 줘서, 연애가 훨씬 새롭게 느껴져요.', bad: '{p}의 상상 이야기에 내가 현실적으로만 답하면, 대화가 끊긴다고 느낄 수 있어요.' },
            NS: { score: 12, good: '{p}이 현실 감각이 좋아서, 내 엉뚱한 계획을 실제 데이트로 만들어 줘요.', bad: '내 상상 이야기에 {p}이 "그래서?"라고 하면, 내가 괜히 김이 샐 수 있어요.' },
        },
        F: {
            SS: { score: 25, good: '{p}이 약속·계획을 현실적으로 챙겨서, 믿고 만날 수 있는 안정감이 있어요.', bad: '둘 다 일상 얘기 위주라, 가끔은 특별한 이벤트가 그리워질 수 있어요.' },
            NN: { score: 24, good: '{p}과 취향·가치관 이야기가 깊게 통해서, "이 사람 나랑 진짜 잘 맞는다" 느낌이 빨리 와요.', bad: '둘 다 이상이 높아서, 현실 문제 앞에서는 서로 기대만 하다 실망할 수 있어요.' },
            SN: { score: 12, good: '{p}이 새로운 관점과 아이디어를 보여줘서, 내 일상이 더 다채로워져요.', bad: '{p}이 뜬구름 잡는 이야기를 길게 하면, 내가 "요점이 뭐야?" 하고 답답할 수 있어요.' },
            NS: { score: 14, good: '{p}이 꼼꼼하고 현실적이라, 내가 꿈꾸던 데이트를 하나씩 실제로 이뤄줘요.', bad: '내가 감성적인 이야기를 꺼냈을 때 {p} 반응이 담백하면, 서운할 수 있어요.' },
        },
    },
    {
        index: 2,
        title: '판단 (T/F)',
        M: {
            TT: { score: 17, good: '{p}과 돌려 말하지 않고 솔직하게 이야기해서, 오해가 쌓이지 않아요.', bad: '둘 다 맞는 말만 하다 보면, 다툰 뒤 먼저 "미안해" 하기가 어려울 수 있어요.' },
            FF: { score: 20, good: '{p}과 서로 감정을 잘 알아줘서, 작은 표현에도 사랑받는 느낌이 커요.', bad: '둘 다 상처를 잘 받아서, 사소한 말에 생긴 서운함이 오래갈 수 있어요.' },
            TF: { score: 21, good: '{p}이 내 무뚝뚝한 부분을 다정함으로 채워줘서, 연애가 한결 따뜻해져요.', bad: '{p}이 고민을 말할 때 해결책부터 말하면 서운해할 수 있어요. 먼저 "그랬구나"로 공감해 주세요.' },
            FT: { score: 16, good: '{p}이 침착하게 판단해 줘서, 내가 흔들릴 때 중심을 잡아줘요.', bad: '내가 위로받고 싶을 때 {p}이 분석부터 하면, 내 마음을 몰라준다고 느낄 수 있어요.' },
        },
        F: {
            TT: { score: 16, good: '{p}과 감정 소모 없이 문제를 깔끔하게 해결해서, 연애가 피곤하지 않아요.', bad: '둘 다 표현이 담백해서, 가끔은 "나 사랑하긴 해?" 하는 마음이 들 수 있어요.' },
            FF: { score: 21, good: '{p}이 내 기분을 먼저 알아채고 챙겨줘서, 존중받는 연애를 할 수 있어요.', bad: '둘 다 눈치를 보다 보면, 진짜 하고 싶은 말을 서로 참게 될 수 있어요.' },
            TF: { score: 15, good: '{p}이 내 감정을 잘 헤아려줘서, 내가 미처 못 챙긴 부분까지 따뜻하게 채워줘요.', bad: '내가 직설적으로 말하면 {p}이 상처받을 수 있어요. 말투를 조금 부드럽게 해 주세요.' },
            FT: { score: 22, good: '{p}이 현실적인 해결책을 같이 고민해 줘서, 힘든 일이 생겨도 든든해요.', bad: '내가 공감을 바랄 때 {p}이 해결책부터 말하면, 서운함이 쌓일 수 있어요.' },
        },
    },
    {
        index: 3,
        title: '생활 (J/P)',
        M: {
            JJ: { score: 19, good: '{p}과 약속 시간·데이트 코스 감각이 같아서, 준비부터 끝까지 손발이 척척 맞아요.', bad: '둘 다 자기 계획이 확고해서, 코스가 어긋나면 누구 뜻대로 할지 신경전이 생길 수 있어요.' },
            PP: { score: 18, good: '{p}과 "지금 갈까?" 한마디로 떠나는 즉흥 데이트가 잘 맞아서 늘 새로워요.', bad: '둘 다 미루는 편이라, 기념일 예약이나 준비를 놓쳐 아쉬울 수 있어요.' },
            JP: { score: 17, good: '{p}이 즉흥적인 재미를 더해 줘서, 내가 짠 데이트가 훨씬 특별해져요.', bad: '{p}이 약속을 자주 바꾸면, 계획파인 나는 답답하고 서운할 수 있어요.' },
            PJ: { score: 18, good: '{p}이 데이트 일정과 예약을 꼼꼼히 챙겨줘서, 함께 다니면 편하고 든든해요.', bad: '내가 즉흥으로 계획을 바꾸면 {p}이 속상해할 수 있어요. 바뀔 땐 미리 알려 주세요.' },
        },
        F: {
            JJ: { score: 20, good: '{p}이 약속을 정확히 지키고 미리 계획해 줘서, 믿음이 가는 연애를 할 수 있어요.', bad: '둘 다 원하는 방식이 뚜렷해서, 여행 일정 하나로도 의견이 부딪힐 수 있어요.' },
            PP: { score: 17, good: '{p}과 계획 없이도 즐겁게 놀 수 있어서, 데이트가 부담 없고 자유로워요.', bad: '둘 다 정하지 않다 보면, "그래서 우리 어디 가?"만 반복하다 시간이 흐를 수 있어요.' },
            JP: { score: 18, good: '{p}이 뜻밖의 즉흥 이벤트로 일상에 설렘을 더해줘요.', bad: '{p}이 "만나서 정하자"고만 하면, 계획을 세우고 싶은 나는 불안할 수 있어요.' },
            PJ: { score: 16, good: '{p}이 데이트 코스를 알아서 짜 줘서, 나는 몸만 가도 즐거운 데이트가 돼요.', bad: '{p}이 세운 계획을 내가 즉흥으로 바꾸면, 서운해하거나 답답해할 수 있어요.' },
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
 * 재미로 보는 MBTI 궁합 계산. 점수·문구 모두 "내 성별 입장"에서 계산한다.
 *
 * @param {string}   mine     내 MBTI (정규화된 값)
 * @param {string}   partner  상대 MBTI (정규화된 값)
 * @param {'M'|'F'}  myGender 내 성별
 * @returns {{score:number, best:boolean, items:Array<{title:string, myLetter:string, partnerLetter:string, score:number, good:string, bad:string}>}}
 */
export function mbtiCompatibility(mine, partner, myGender) {
    const items = AXES.map((axis) => {
        const myLetter      = mine[axis.index];
        const partnerLetter = partner[axis.index];
        const rule          = axis[myGender][myLetter + partnerLetter];

        return {
            title: axis.title,
            myLetter,
            partnerLetter,
            score: rule.score,
            good:  rule.good,
            bad:   rule.bad,
        };
    });

    const best  = isBestPair(mine, partner);
    const score = Math.min(100, items.reduce((sum, i) => sum + i.score, 0) + (best ? 15 : 0));

    return { score, best, items };
}

/**
 * 점수 구간별 연인 관점 요약 (2줄 분량). 내 성별 입장에서 쓴 문구를 고른다.
 */
const SUMMARIES = {
    M: [
        [90, '{p}과 연인이 되면 천생연분 느낌이에요! 내가 하는 말에 {p}이 잘 반응해 줘서 대화할수록 더 끌리게 돼요. 서로 다른 부분까지 매력으로 느껴지는, 오래 만날수록 편해지는 커플이 될 가능성이 높아요 💘'],
        [80, '{p}과는 연인으로서 잘 맞는 편이에요. 함께 있으면 편하면서도 은근히 설레서 데이트가 기다려지는 조합이에요. 조금 다른 부분은 내가 먼저 맞춰 주면 오히려 매력 포인트가 될 거예요 😊'],
        [70, '{p}과는 연인으로서 무난하게 잘 어울려요. 처음엔 조금 조심스러울 수 있지만, 대화를 나눌수록 공통점이 하나씩 보여요. {p}의 방식을 조금만 이해해 주면 충분히 좋은 커플이 될 수 있어요 🙂'],
        [0,  '{p}은 연인으로서 나와 다른 점이 많은 조합이에요. 그만큼 내가 몰랐던 매력에 끌리고 배울 점도 많아요. 차이를 존중하며 맞춰가는 재미가 있는, 알아갈수록 흥미로운 커플이 될 수 있어요 ✨'],
    ],
    F: [
        [90, '{p}과 연인이 되면 천생연분 느낌이에요! 내 마음을 말하지 않아도 알아채 주는 순간이 많아 금방 마음이 열려요. 함께할수록 더 편하고 든든해지는, 오래 만나고 싶은 커플이 될 가능성이 높아요 💘'],
        [80, '{p}과는 연인으로서 잘 맞는 편이에요. 같이 있으면 마음이 편하면서도 설레는 순간이 자주 찾아오는 조합이에요. 조금 다른 부분도 서로 채워주는 매력 포인트가 될 거예요 😊'],
        [70, '{p}과는 연인으로서 무난하게 잘 어울려요. 처음엔 살짝 낯설 수 있지만 만날수록 의외의 공통점이 보여요. 서로의 속도를 조금만 맞춰 가면 충분히 좋은 커플이 될 수 있어요 🙂'],
        [0,  '{p}은 연인으로서 나와 다른 점이 많은 조합이에요. 그래서 새로운 세계를 보여 줄 수 있는 상대이기도 해요. 차이를 이해하고 맞춰가는 재미가 있는, 알아갈수록 흥미로운 커플이 될 수 있어요 ✨'],
    ],
};

/** 점수 구간 한마디 (5점 단위). 점수 아래에 따로 표시한다. 요약 문구(SUMMARIES)는 10점 단위 4구간. */
const TIERS = [
    [95, '💖 운명 같은 커플'],
    [90, '💘 천생연분'],
    [85, '💞 찰떡 케미'],
    [80, '😊 잘 맞는 편'],
    [75, '🙂 꽤 잘 어울려요'],
    [70, '🌱 맞춰가면 좋은 사이'],
    [65, '🧩 서로 채워주는 사이'],
    [0,  '✨ 서로 다른 매력'],
];

const tierLabel = (score) => TIERS.find(([min]) => score >= min)[1];

function summary(score, myGender) {
    return SUMMARIES[myGender].find(([min]) => score >= min)[1];
}

/** 문구의 {p} 자리에 상대 호칭("N호님")을 넣는다. (받침 있는 "님" 기준으로 조사를 적어 두었다) */
const withName = (text, name) => text.replaceAll('{p}', name);

/**
 * MBTI 케미 결과(안내 문구 · 점수 · 지표별 좋은 점 / 아쉬운 점).
 * 홈 MBTI 케미 모달과 공개 MBTI 케미 페이지가 같이 쓴다. (계산·표시를 한 곳에서 관리)
 *
 * @param {string}  mine        내 MBTI (정규화된 값)
 * @param {string}  partner     상대 MBTI (정규화된 값)
 * @param {'M'|'F'} myGender    내 성별
 * @param {string}  partnerName 문구에 들어갈 상대 호칭 (받침 있는 말: "12호님", "상대방")
 */
export function MbtiChemiResult({ mine, partner, myGender, partnerName }) {
    const { score, best, items } = mbtiCompatibility(mine, partner, myGender);

    return (
        <>
            {/* 안내 문구 (최상단) */}
            <p className="rounded-2xl bg-amber-50 p-3 text-center text-[11px] leading-relaxed text-amber-700">
                재미로만 보는 궁합이에요!<br />
                참고만 하고 진지하게 생각하지 마세요 😉<br />
                진짜 궁합은 직접 대화해 보면서 알아가는 거예요.
            </p>

            {/* 점수 */}
            <div className="mt-3 rounded-2xl border border-primary/20 bg-primary/5 p-4 text-center">
                <div className="text-[11px] font-bold text-secondary-400">MBTI 궁합 점수</div>
                <div className="text-3xl font-extrabold text-primary">
                    {score}<span className="text-base text-secondary-400"> / 100점</span>
                </div>
                {/* 점수 구간 한마디 (항상) + 찰떡궁합 조합 배지 (해당할 때만) */}
                <div className="mt-1.5 flex flex-wrap items-center justify-center gap-1">
                    <span className="inline-block rounded-full border border-primary/30 bg-white px-2.5 py-0.5 text-xs font-extrabold text-primary">
                        {tierLabel(score)}
                    </span>
                    {best && (
                        <span className="inline-block rounded-full bg-primary px-2 py-0.5 text-[11px] font-bold text-white">
                            ✨ 찰떡궁합으로 꼽히는 조합
                        </span>
                    )}
                </div>
                <p className="mt-2 text-left text-sm leading-relaxed text-secondary-700">{withName(summary(score, myGender), partnerName)}</p>
            </div>

            {/* 지표별 좋은 점 / 아쉬운 점 */}
            <div className="mt-3 space-y-2">
                {items.map((item) => (
                    <div key={item.title} className="rounded-2xl border border-secondary-100 bg-secondary-50 p-3">
                        <div className="flex items-center gap-1.5 text-xs font-bold text-secondary-500">
                            {item.title}
                            <span className="rounded-full bg-white px-1.5 py-0.5 text-[10px] text-secondary-400">
                                나 {item.myLetter} · {partnerName} {item.partnerLetter}
                            </span>
                        </div>
                        <p className="mt-1.5 text-sm leading-relaxed text-secondary-700">👍 <b className="text-secondary-800">좋은 점</b> {withName(item.good, partnerName)}</p>
                        <p className="mt-1 text-sm leading-relaxed text-secondary-500">🤏 <b className="text-secondary-600">아쉬운 점</b> {withName(item.bad, partnerName)}</p>
                    </div>
                ))}
            </div>
        </>
    );
}

/**
 * MBTI 궁합 모달 (홈 전용). 내 성별·MBTI 와 상대 MBTI 로 점수와 좋은 점 / 아쉬운 점을 보여준다.
 *
 * @param {object}  member  상대 회원 정보 (transformMember 결과)
 * @param {string}  myMbti  내 MBTI
 * @param {'female'|'male'} tone 상대 성별 톤
 * @param {Function} onClose 닫기 핸들러
 */
export default function MbtiMatchModal({ member, myMbti, tone, onClose }) {
    const mine    = normalizeMbti(myMbti);
    const partner = normalizeMbti(member?.mbti);
    const open    = !!(member && mine && partner);

    useBodyScrollLock(open);

    // 스크롤 안내: 본문이 넘치고 아직 끝까지 내리지 않았으면 아래쪽에 그라데이션 + "아래로 더 보기"를 보여준다.
    const bodyRef                   = useRef(null);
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
    }, [member, open]);

    if (!open) return null;

    // tone 은 상대 성별 톤이다. 상대가 여자(female)면 나는 남자(M).
    const myGender    = tone === 'female' ? 'M' : 'F';
    const headCls     = tone === 'female' ? 'bg-rose-50' : 'bg-sky-100';
    const partnerName = `${member.name}호님`;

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
                    <MbtiChemiResult mine={mine} partner={partner} myGender={myGender} partnerName={partnerName} />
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
