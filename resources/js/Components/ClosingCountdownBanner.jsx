import { useEffect, useRef, useState } from 'react';
import { requestReload } from '@/realtime';

/**
 * 1:1 결과 발표 카운트다운 상태.
 *
 * 서버가 준 남은 초(closingSecs, 공유 prop)를 이 기기 시계 기준 종료 시각으로 바꿔 두고 1초마다 다시 계산한다.
 * (서버/기기 시계 차이의 영향을 받지 않는다)
 * 시간이 다 됐는데 종료 신호(실시간)를 놓쳤을 때를 대비해 3초마다 화면을 다시 받아온다.
 *
 * @param {number|null|undefined} closingSecs  결과 발표까지 남은 초. 예약이 없으면 null.
 * @param {string[]|undefined}    reloadKeys   0초가 됐을 때 다시 받아올 prop 목록. 없으면 화면 전체.
 * @returns {{ closingLeft: number|null, closingText: string }}
 */
export function useClosingCountdown(closingSecs, reloadKeys) {
    const isClosing                       = closingSecs !== null && closingSecs !== undefined;
    const [closingEndAt, setClosingEndAt] = useState(() => (isClosing ? Date.now() + closingSecs * 1000 : null));
    const [clockNow, setClockNow]         = useState(() => Date.now());

    useEffect(() => {
        setClosingEndAt(isClosing ? Date.now() + closingSecs * 1000 : null);
        setClockNow(Date.now());
    }, [closingSecs]);

    useEffect(() => {
        if (closingEndAt === null) {
            return undefined;
        }
        const timer = setInterval(() => setClockNow(Date.now()), 1000);
        return () => clearInterval(timer);
    }, [closingEndAt]);

    const closingLeft = closingEndAt === null ? null : Math.max(0, Math.ceil((closingEndAt - clockNow) / 1000));

    useEffect(() => {
        if (closingLeft !== 0) {
            return undefined;
        }
        const timer = setInterval(() => requestReload(reloadKeys), 3000);
        return () => clearInterval(timer);
    }, [closingLeft === 0]);

    // "8분 08초" 형태. 1분 미만이면 "45초".
    const closingText = closingLeft === null
        ? ''
        : (closingLeft >= 60
            ? Math.floor(closingLeft / 60) + '분 ' + String(closingLeft % 60).padStart(2, '0') + '초'
            : closingLeft + '초');

    return { closingLeft, closingText };
}

/**
 * 1:1 결과 발표 카운트다운 배너. (홈·매칭 결과 탭 공용)
 *
 * 헤더 바로 아래 화면에 고정(fixed)해 스크롤해도 항상 보이게 한다.
 * 배너 실제 높이를 재서 같은 높이의 빈 칸을 제자리에 두므로, 콘텐츠 맨 위에 두면 배너 아래 간격이 항상 일정하다.
 * (배너 top = 헤더 + 0.5rem, 콘텐츠 시작 = 헤더 + py-5(1.25rem) → 빈 칸 = 배너 높이면 배너 아래 0.75rem 간격)
 * 1분 이하면 깜빡여 더 눈에 띄게 한다.
 *
 * @param {{ closingLeft: number|null, closingText: string, spacer?: boolean }} props
 */
export default function ClosingCountdownBanner({ closingLeft, closingText, spacer = true }) {
    const bannerRef                       = useRef(null);
    const [bannerHeight, setBannerHeight] = useState(96);
    const shown                           = closingLeft !== null;

    useEffect(() => {
        const el = bannerRef.current;
        if (!shown || !el || typeof ResizeObserver === 'undefined') {
            return undefined;
        }
        const ro = new ResizeObserver(() => setBannerHeight(el.offsetHeight));
        ro.observe(el);
        setBannerHeight(el.offsetHeight);
        return () => ro.disconnect();
    }, [shown]);

    if (!shown) {
        return null;
    }

    return (
        <>
            <div className="fixed inset-x-0 top-[calc(var(--spacing-header)+env(safe-area-inset-top)+0.5rem)] z-20 px-3">
                <div
                    ref={bannerRef}
                    className={
                        'mx-auto w-full max-w-[456px] rounded-2xl border-4 border-yellow-300 bg-rose-600 px-4 py-3 text-white shadow-2xl ' +
                        (closingLeft > 0 && closingLeft <= 60 ? 'animate-pulse' : '')
                    }
                >
                    {closingLeft > 0 ? (
                        <>
                            <p className="text-center text-base font-extrabold">⏰ 결과 발표까지</p>
                            <p className="mt-1 flex items-baseline justify-center gap-1.5 whitespace-nowrap">
                                <span className="text-4xl font-black leading-none tabular-nums text-yellow-300">{closingText}</span>
                                <span className="text-lg font-extrabold">남음</span>
                            </p>
                            <p className="mt-2 text-center text-sm font-bold">
                                이 시간 안에 마지막 상대 선택을 마쳐 주세요!
                            </p>
                        </>
                    ) : (
                        <p className="py-2 text-center text-base font-extrabold">
                            ⏰ 결과를 집계하고 있어요. 잠시만 기다려 주세요.
                        </p>
                    )}
                </div>
            </div>
            {spacer && <div className="shrink-0" style={{ height: bannerHeight }} aria-hidden="true" />}
        </>
    );
}
