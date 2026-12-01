import { Head, Link } from "@inertiajs/react";
import { useEffect, useRef, useState } from "react";
import PublicLayout from "@/Layouts/PublicLayout";
import { MbtiChemiResult } from "@/Components/MbtiMatchModal";

/**
 * MBTI 케미 (공개 버전).
 * 내 성별 · 내 MBTI · 상대 MBTI 를 고르면 홈 'MBTI 케미' 모달과 같은 계산·문구로 결과를 보여준다.
 * (점수·문구는 내 성별 입장에 따라 다르므로 성별도 고른다) 클라이언트 로컬, 저장 없음.
 */

/** MBTI 4개 지표 (글자 2개씩). 글자를 하나씩 골라 4글자를 만든다. */
const AXES = [
    ["E", "I"],
    ["S", "N"],
    ["T", "F"],
    ["J", "P"],
];

/** 성별 색 (선택된 버튼·MBTI 표시) */
const TONE = {
    M: { on: "border-sky-500 bg-sky-500 text-white", text: "text-sky-600", soft: "bg-sky-50 border-sky-200" },
    F: { on: "border-rose-500 bg-rose-500 text-white", text: "text-rose-600", soft: "bg-rose-50 border-rose-200" },
};

/**
 * 한 사람의 MBTI 선택 칸. 지표별 두 글자 중 하나를 누른다.
 *
 * @param {string}   label   "나" / "상대방"
 * @param {string[]} letters 지표별 선택 글자 (미선택은 null)
 * @param {Function} onPick  (axisIndex, letter) => void
 * @param {object}   tone    TONE 값 (성별 미선택이면 null)
 */
function MbtiColumn({ label, letters, onPick, tone }) {
    return (
        <div className={"rounded-2xl border p-3 " + (tone ? tone.soft : "border-secondary-200 bg-white")}>
            <div className="text-center text-xs font-bold text-secondary-500">{label}</div>
            <div className={"mt-0.5 text-center font-mono text-2xl font-extrabold tracking-widest " + (tone ? tone.text : "text-secondary-700")}>
                {letters.map((l) => l ?? "?").join("")}
            </div>
            <div className="mt-2 space-y-1.5">
                {AXES.map((pair, i) => (
                    <div key={i} className="grid grid-cols-2 gap-1.5">
                        {pair.map((letter) => (
                            <button
                                key={letter}
                                type="button"
                                onClick={() => onPick(i, letter)}
                                className={
                                    "rounded-xl border py-2 text-sm font-extrabold transition active:scale-95 " +
                                    (letters[i] === letter
                                        ? (tone ? tone.on : "border-secondary-700 bg-secondary-700 text-white")
                                        : "border-secondary-200 bg-white text-secondary-500")
                                }
                            >
                                {letter}
                            </button>
                        ))}
                    </div>
                ))}
            </div>
        </div>
    );
}

const EMPTY = [null, null, null, null];

export default function MbtiChemi() {
    const [myGender, setMyGender]      = useState(null);
    const [myLetters, setMyLetters]    = useState(EMPTY);
    const [partnerLetters, setPartner] = useState(EMPTY);
    const resultRef                    = useRef(null);

    const pick = (setter) => (i, letter) => setter((prev) => prev.map((l, idx) => (idx === i ? letter : l)));

    const mine    = myLetters.every(Boolean) ? myLetters.join("") : null;
    const partner = partnerLetters.every(Boolean) ? partnerLetters.join("") : null;
    const ready   = Boolean(myGender && mine && partner);

    // 처음 결과가 나오는 순간에만 결과 위치로 부드럽게 내려준다. (이후 글자를 바꿀 때는 그대로 둔다)
    const [shown, setShown] = useState(false);
    useEffect(() => {
        if (ready && !shown) {
            setShown(true);
            resultRef.current?.scrollIntoView({ behavior: "smooth", block: "start" });
        }
    }, [ready]);

    // 상대는 내 성별의 반대. 문구는 받침 있는 "상대방" 기준 조사로 적혀 있다.
    const partnerGender = myGender === "M" ? "F" : myGender === "F" ? "M" : null;

    return (
        <PublicLayout>
            <Head title="MBTI 케미" />

            <div className="flex flex-1 flex-col px-4 py-5">
                <div className="mb-4 flex items-center gap-2">
                    <Link
                        href="/public/games"
                        className="flex h-9 w-9 items-center justify-center rounded-full border border-secondary-200 bg-white text-secondary-500 shadow-sm transition active:scale-95 hover:text-primary"
                        aria-label="게임 목록으로"
                    >
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.4" strokeLinecap="round" strokeLinejoin="round">
                            <path d="M15 18l-6-6 6-6" />
                        </svg>
                    </Link>
                    <div className="flex items-center gap-1.5">
                        <span className="text-xl">🔮</span>
                        <h1 className="text-lg font-extrabold text-secondary-700">MBTI 케미</h1>
                    </div>
                </div>

                <div className="rounded-3xl border border-secondary-200 bg-white p-4 shadow-sm">
                    {/* ① 내 성별 */}
                    <div className="text-xs font-bold text-secondary-500">① 나는</div>
                    <div className="mt-1.5 grid grid-cols-2 gap-2">
                        {[
                            { key: "M", label: "👨 남자" },
                            { key: "F", label: "👩 여자" },
                        ].map((g) => (
                            <button
                                key={g.key}
                                type="button"
                                onClick={() => setMyGender(g.key)}
                                className={
                                    "rounded-xl border py-2.5 text-sm font-extrabold transition active:scale-95 " +
                                    (myGender === g.key ? TONE[g.key].on : "border-secondary-200 bg-secondary-50 text-secondary-500")
                                }
                            >
                                {g.label}
                            </button>
                        ))}
                    </div>

                    {/* ② 두 사람 MBTI — 나란히 */}
                    <div className="mt-4 text-xs font-bold text-secondary-500">② MBTI 글자를 하나씩 골라 주세요</div>
                    <div className="mt-1.5 grid grid-cols-2 gap-2">
                        <MbtiColumn label="나" letters={myLetters} onPick={pick(setMyLetters)} tone={myGender ? TONE[myGender] : null} />
                        <MbtiColumn label="상대방" letters={partnerLetters} onPick={pick(setPartner)} tone={partnerGender ? TONE[partnerGender] : null} />
                    </div>
                </div>

                {/* 결과 */}
                <div ref={resultRef} className="mt-4 scroll-mt-[calc(var(--spacing-header)+1rem)] rounded-3xl border border-secondary-200 bg-white p-4 shadow-sm">
                    {ready ? (
                        <>
                            <div className="mb-3 flex items-center justify-center gap-2 text-sm font-extrabold text-secondary-700">
                                <span className="rounded-full bg-secondary-100 px-3 py-1">나 · {mine}</span>
                                <span>❤️</span>
                                <span className="rounded-full bg-secondary-100 px-3 py-1">상대방 · {partner}</span>
                            </div>
                            <MbtiChemiResult mine={mine} partner={partner} myGender={myGender} partnerName="상대방" />
                        </>
                    ) : (
                        <p className="py-6 text-center text-sm text-secondary-400">
                            {!myGender ? "먼저 내 성별을 골라 주세요 🙂" : "두 사람의 MBTI를 끝까지 고르면 결과가 나와요 🔮"}
                        </p>
                    )}
                </div>
            </div>
        </PublicLayout>
    );
}
