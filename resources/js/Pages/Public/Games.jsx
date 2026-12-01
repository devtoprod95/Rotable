import { Head, router, usePage } from "@inertiajs/react";
import { useEffect, useState } from "react";
import PublicLayout from "@/Layouts/PublicLayout";
import PenaltyRouletteModal from "@/Components/Public/PenaltyRouletteModal";
import { getCurrentPenalty, PENALTY_EVENT, PENALTY_FAIL } from "@/publicPenalty";

/**
 * 공개(비로그인) 게임 목록.
 * - 상단 탭으로 소개팅 / 술게임 분류를 전환한다.
 * - 카드를 누르면 /public/games/{slug} 로 이동한다.
 * - 술게임(🔞)은 자극적인 성인 콘텐츠로, 진입 시 성인 확인을 거친다.
 */

/**
 * @typedef {Object} GameItem
 * @property {string} slug
 * @property {"dating"|"drink"} category
 * @property {string} title
 * @property {string} players 적정 인원 표기 (예: "2인 이상")
 * @property {string} emoji
 * @property {string} desc
 * @property {number} spice   매운맛 1~3 (술게임은 모두 3=19금)
 * @property {string} tone    카드 배경 그라데이션/보더 클래스
 * @property {boolean} [ready] false 면 "준비중" (클릭 불가)
 */

/** @type {GameItem[]} */
const GAMES = [
    // ===== 소개팅 =====
    {
        slug: "connect-four",
        category: "dating",
        title: "커넥트 포(4목)",
        players: "2인",
        emoji: "🔴",
        desc: "번갈아 돌을 떨어뜨려 가로·세로·대각선으로 4개를 먼저 이으면 승리! 둘이서 한 판 붙어요.",
        spice: 1,
        tone: "from-red-50 to-yellow-50 border-red-200",
        ready: true,
    },
    {
        slug: "poll",
        category: "dating",
        title: "Yes or No",
        players: "2인 이상",
        emoji: "🙋",
        desc: "지금 이 게임에 접속한 사람끼리 익명으로 예/아니오 투표! 결과가 실시간으로 집계돼요.",
        spice: 2,
        tone: "from-violet-50 to-fuchsia-50 border-violet-200",
        ready: true,
    },
    {
        slug: "liar-game",
        category: "dating",
        title: "라이어 게임",
        players: "3인 이상",
        emoji: "🕵️",
        desc: "한 명만 제시어를 몰라요! 한 명씩 설명하고, 투표로 라이어를 찾아내요.",
        spice: 1,
        tone: "from-indigo-50 to-sky-50 border-indigo-200",
        ready: true,
    },
    {
        slug: "image-mild",
        category: "dating",
        title: "순한맛 이미지게임",
        players: "3인 이상",
        emoji: "🍯",
        desc: '"~한 사람?" 질문에 어울리는 사람을 다같이 지목! 가볍게 첫인상 몸풀기.',
        spice: 1,
        tone: "from-amber-50 to-orange-50 border-amber-200",
        ready: true,
    },
    {
        slug: "image-spicy",
        category: "dating",
        title: "매운맛 이미지게임",
        players: "3인 이상",
        emoji: "🌶️",
        desc: "조금 더 아찔하고 솔직한 질문으로 분위기를 확 달구는 지목 게임.",
        spice: 3,
        tone: "from-rose-50 to-red-50 border-rose-200",
        ready: true,
    },
    {
        slug: "balance",
        category: "dating",
        title: "밸런스 게임",
        players: "3인 이상",
        emoji: "⚖️",
        desc: "A vs B 둘 중 끌리는 쪽을 엄지로! 서로의 연애관·취향을 알아봐요.",
        spice: 2,
        tone: "from-sky-50 to-indigo-50 border-sky-200",
        ready: true,
    },
    {
        slug: "halli-galli",
        category: "dating",
        title: "할리갈리",
        players: "2인 이상",
        emoji: "🔔",
        desc: "각자 폰으로 카드를 뒤집다가 같은 과일이 딱 5개면 종을 쳐요! 가장 빠른 사람이 카드를 가져가요.",
        spice: 1,
        tone: "from-emerald-50 to-lime-50 border-emerald-200",
        ready: true,
    },
    {
        slug: "world-cup",
        category: "dating",
        title: "이상형 월드컵",
        players: "1인 이상",
        emoji: "🏆",
        desc: "음식, 포켓몬, 밈까지! 하나 골라 각자 해보고 결과를 비교해요. (새 탭으로 열려요)",
        spice: 1,
        tone: "from-yellow-50 to-amber-50 border-yellow-200",
        ready: true,
    },
    {
        slug: "mbti-chemi",
        category: "dating",
        title: "MBTI 케미",
        players: "1인 이상",
        emoji: "🔮",
        desc: "내 성별·MBTI와 상대 MBTI를 고르면 재미로 보는 케미 점수와 좋은 점·아쉬운 점을 알려줘요.",
        spice: 1,
        tone: "from-purple-50 to-pink-50 border-purple-200",
        ready: true,
    },

    // ===== 술게임 (🔞 성인) =====
    {
        slug: "drink-balance",
        category: "drink",
        title: "밸런스 게임 🔞",
        players: "3인 이상",
        emoji: "⚖️",
        desc: "A vs B 중 끌리는 쪽을 엄지로! 수위를 확 올린 19금 밸런스 게임.",
        spice: 3,
        tone: "from-rose-100 to-red-100 border-rose-300",
        ready: true,
    },
    {
        slug: "kings-game",
        category: "drink",
        title: "왕게임 🔞",
        players: "3인 이상",
        emoji: "👑",
        desc: "번호를 뽑아 왕이 되면 미션을 내려요! \"○번과 ○번, ~하기\" 자극적인 명령 게임.",
        spice: 3,
        tone: "from-amber-100 to-yellow-100 border-amber-300",
        ready: true,
    },
    {
        slug: "drink-image",
        category: "drink",
        title: "이미지게임 🔞",
        players: "3인 이상",
        emoji: "🥵",
        desc: "수위 확 올린 \"~할 것 같은 사람?\" 지목 게임. 지목 1위가 벌주 한 잔!",
        spice: 3,
        tone: "from-fuchsia-100 to-pink-100 border-fuchsia-300",
        ready: true,
    },
    {
        slug: "truth-game",
        category: "drink",
        title: "진실게임 🔞",
        players: "2인 이상",
        emoji: "🎭",
        desc: "온도를 서서히 올리는 단계별 질문! 솔직하게 답하거나, 못 하면 벌칙.",
        spice: 3,
        tone: "from-teal-100 to-emerald-100 border-teal-300",
        ready: true,
    },
    {
        slug: "spin-bottle",
        category: "drink",
        title: "병돌리기 🔞",
        players: "3인 이상",
        emoji: "🍾",
        desc: "병을 돌려 멈춘 방향의 사람과! 무엇을 할지는 운명에 맡겨요.",
        spice: 3,
        tone: "from-rose-100 to-pink-100 border-rose-300",
        ready: true,
    },
    {
        slug: "timing-stop",
        category: "drink",
        title: "타이밍 스톱 ⏱️",
        players: "2인 이상",
        emoji: "⏱️",
        desc: "목표 시간에 딱 맞춰 멈춰라! 돌아가며 기록을 쌓고, 오차 가장 큰 사람이 벌칙!",
        spice: 2,
        tone: "from-sky-100 to-cyan-100 border-sky-300",
        ready: true,
    },
];

/** @type {{ key: "dating"|"drink", label: string, emoji: string }[]} */
const TABS = [
    { key: "dating", label: "소개팅", emoji: "💘" },
    { key: "drink", label: "술게임", emoji: "🍻" },
];

/** 매운맛 정도를 고추 이모지로 표현 (1~3) */
function SpiceLevel({ level }) {
    return (
        <span className="flex items-center gap-0.5" title={`매운맛 ${level}단계`}>
            {[1, 2, 3].map((n) => (
                <span
                    key={n}
                    className={
                        "text-xs leading-none " +
                        (n <= level ? "opacity-100" : "opacity-20 grayscale")
                    }
                >
                    🌶️
                </span>
            ))}
        </span>
    );
}

function GameCard({ game, index }) {
    const disabled = game.ready === false;

    return (
        <button
            type="button"
            disabled={disabled}
            onClick={() => {
                if (disabled) {
                    return;
                }
                router.visit(`/public/games/${game.slug}`);
            }}
            className={
                "group relative flex w-full items-center gap-4 overflow-hidden rounded-3xl border-2 bg-gradient-to-br p-4 text-left shadow-sm transition " +
                (disabled
                    ? "cursor-not-allowed opacity-60 "
                    : "active:scale-[0.98] hover:-translate-y-0.5 hover:shadow-lg ") +
                game.tone
            }
        >
            <span
                aria-hidden="true"
                className="pointer-events-none absolute -bottom-4 -right-3 text-7xl opacity-10 transition group-hover:scale-110"
            >
                {game.emoji}
            </span>

            <span className="relative z-10 flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/80 text-3xl shadow-inner">
                {game.emoji}
            </span>

            <span className="relative z-10 flex min-w-0 flex-1 flex-col gap-1.5">
                <span className="flex items-center gap-2">
                    <span className="rounded-md bg-white/70 px-1.5 py-0.5 text-[10px] font-black text-secondary-400 shadow-inner">
                        {String(index + 1).padStart(2, "0")}
                    </span>
                    <span className="truncate text-lg font-extrabold leading-tight text-secondary-800">
                        {game.title}
                    </span>
                    {disabled && (
                        <span className="shrink-0 rounded-full bg-secondary-200 px-2 py-0.5 text-[10px] font-bold text-secondary-500">
                            준비중
                        </span>
                    )}
                </span>
                <span className="text-xs font-medium leading-relaxed text-secondary-500">
                    {game.desc}
                </span>
                <span className="flex items-center gap-2">
                    {game.category !== "drink" && (
                        <SpiceLevel level={game.spice} />
                    )}
                    {game.players && (
                        <span className="inline-flex items-center gap-0.5 rounded-full bg-white/70 px-2 py-0.5 text-[10px] font-bold text-secondary-500 shadow-inner">
                            👥 {game.players}
                        </span>
                    )}
                </span>
            </span>
        </button>
    );
}

export default function Games() {
    // 탭 상태는 로컬 state 가 아니라 Inertia 가 관리하는 현재 URL 쿼리(?tab=)에서 파생한다.
    // → 게임 상세로 갔다가 뒤로가기로 목록에 돌아오면 Inertia 가 ?tab=drink URL 로
    //   복원하므로 보던 탭이 그대로 유지된다. (로컬 state + replaceState 는 복원과 안 맞음)
    const { url } = usePage();
    const tab = (() => {
        const q = url.split("?")[1] ?? "";
        return new URLSearchParams(q).get("tab") === "drink" ? "drink" : "dating";
    })();

    // 탭 전환: Inertia 라우팅으로 URL 쿼리를 바꾼다(히스토리에 반영).
    // 같은 페이지 재방문이므로 상태/스크롤은 유지하고, 히스토리는 교체한다.
    const changeTab = (key) => {
        if (key === tab) {
            return;
        }
        router.get(
            "/public/games",
            key === "dating" ? {} : { tab: key },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    // 적정 인원에서 최소 인원 수를 뽑는다. (예: "2인 이상" → 2)
    const minPlayers = (game) => {
        const m = /\d+/.exec(game.players ?? "");
        return m ? Number(m[0]) : 99;
    };

    const visibleGames = GAMES.filter((game) => game.category === tab).sort(
        (a, b) => minPlayers(a) - minPlayers(b),
    );
    // 최소 인원이 같은 게임끼리 묶는다. (visibleGames 가 이미 인원순 정렬이라 순서대로 모으면 된다)
    const groups = visibleGames.reduce((acc, game) => {
        const min = minPlayers(game);
        const last = acc[acc.length - 1];
        if (last && last.min === min) {
            last.games.push(game);
        } else {
            acc.push({ min, games: [game] });
        }
        return acc;
    }, []);
    const isDrink = tab === "drink";

    // 공용 '현재 벌칙' — 상단 룰렛으로 정하면 모든 술게임에서 공유된다.
    const [showPenalty, setShowPenalty] = useState(false);
    const [penalty, setPenalty] = useState(null);

    useEffect(() => {
        setPenalty(getCurrentPenalty());
        const onChange = (e) => setPenalty(e.detail ?? getCurrentPenalty());
        window.addEventListener(PENALTY_EVENT, onChange);
        return () => window.removeEventListener(PENALTY_EVENT, onChange);
    }, []);

    return (
        <PublicLayout>
            <Head title="공개 게임" />

            <div className="flex flex-1 flex-col gap-4 px-4 py-5">
                {/* 히어로 배너 */}
                <div className="relative overflow-hidden rounded-3xl border border-primary/15 bg-gradient-to-br from-primary/10 via-rose-50 to-fuchsia-50 px-5 py-5">
                    <span
                        aria-hidden="true"
                        className="pointer-events-none absolute -right-2 -top-3 text-7xl opacity-15"
                    >
                        🎉
                    </span>
                    <div className="relative z-10 flex flex-col gap-1.5">
                        <span className="inline-flex w-fit items-center gap-1 rounded-full bg-white/70 px-2.5 py-0.5 text-[11px] font-black text-primary shadow-inner">
                            🎮 ROTABLE MINI GAMES
                        </span>
                        <p className="text-sm font-medium text-secondary-500">
                            설레는 분위기를 만드는 한 판! 함께 즐길 게임을 골라보세요.
                        </p>
                    </div>
                </div>

                {/* 분류 탭 */}
                <div className="flex gap-2 rounded-2xl bg-secondary-100 p-1">
                    {TABS.map((t) => {
                        const active = tab === t.key;
                        return (
                            <button
                                key={t.key}
                                type="button"
                                onClick={() => changeTab(t.key)}
                                className={
                                    "flex flex-1 items-center justify-center gap-1.5 rounded-xl py-2.5 text-sm font-extrabold transition active:scale-[0.98] " +
                                    (active
                                        ? "bg-white text-primary shadow-sm"
                                        : "text-secondary-400")
                                }
                            >
                                <span>{t.emoji}</span>
                                {t.label}
                            </button>
                        );
                    })}
                </div>

                {/* 분류별 안내 (소개팅 탭에서만) */}
                {!isDrink && (
                    <div className="rounded-2xl border border-primary/15 bg-primary/5 p-3.5">
                        <div className="flex items-start gap-2">
                            <span className="text-base leading-none">🍷</span>
                            <p className="text-xs font-medium leading-relaxed text-secondary-500">
                                <span className="font-bold text-primary">벌칙 안내</span>
                                <br />
                                벌칙은 함께하는 사람끼리 상의해서 자유롭게 정해주세요.
                                가볍게 한 잔 하셔도 좋고요! 🍷
                            </p>
                        </div>
                    </div>
                )}

                {/* 공용 벌칙 (술게임 탭 전용) — 룰렛으로 정해두면 모든 술게임에서 공유 */}
                {isDrink && (
                    <div className="rounded-2xl border border-indigo-200 bg-indigo-50/70 p-3.5">
                        <div className="flex items-center gap-2">
                            <span className="text-lg leading-none">🎯</span>
                            <div className="min-w-0 flex-1">
                                <p className="text-[11px] font-bold text-indigo-500">
                                    이번 벌칙
                                </p>
                                {penalty ? (
                                    <>
                                        <p className="truncate text-sm font-extrabold text-secondary-800">
                                            {penalty.text}
                                        </p>
                                        <p className="text-[11px] font-bold text-red-500">
                                            {PENALTY_FAIL}
                                        </p>
                                    </>
                                ) : (
                                    <p className="text-sm font-medium text-secondary-400">
                                        아직 안 정했어요. 룰렛을 돌려보세요!
                                    </p>
                                )}
                            </div>
                        </div>
                        <button
                            type="button"
                            onClick={() => setShowPenalty(true)}
                            className="mt-3 flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-indigo-500 to-purple-500 py-3 text-sm font-extrabold text-white shadow-md transition active:scale-[0.98] hover:brightness-105"
                        >
                            🎯 {penalty ? "벌칙 다시 돌리기" : "벌칙 룰렛 돌리기"}
                        </button>
                    </div>
                )}

                {/* 적정 인원별로 구역을 나눠 보여준다. (2인 이상 → 3인 이상 …) */}
                {groups.map((group) => (
                    <section key={group.min} className="flex flex-col gap-3">
                        <div className="flex items-center gap-2 px-1">
                            <span className="rounded-full bg-secondary-700 px-3 py-1 text-xs font-extrabold text-white">
                                {group.min === 2 ? "👫" : "👥"} {group.min}인 이상
                            </span>
                            <span className="h-px flex-1 bg-secondary-200" />
                            <span className="text-[11px] font-bold text-secondary-400">
                                {group.games.length}개
                            </span>
                        </div>
                        {group.games.map((game) => (
                            <GameCard
                                key={game.slug}
                                game={game}
                                index={visibleGames.indexOf(game)}
                            />
                        ))}
                    </section>
                ))}
            </div>

            {showPenalty && (
                <PenaltyRouletteModal onClose={() => setShowPenalty(false)} />
            )}
        </PublicLayout>
    );
}
