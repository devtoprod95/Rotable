import { useLayoutEffect } from 'react';

let lockCount   = 0;
let restoreBody = null;

/** 모바일 Chrome 에서도 배경이 움직이지 않도록 body 를 고정하고 원래 위치로 복원할 함수를 반환한다. */
function lockBody() {
    const scrollY = window.scrollY;
    const html    = document.documentElement;
    const body    = document.body;
    const prev    = {
        htmlOverflow: html.style.overflow,
        bodyOverflow: body.style.overflow,
        bodyPosition: body.style.position,
        bodyTop:      body.style.top,
        bodyWidth:    body.style.width,
    };

    html.style.overflow = 'hidden';
    body.style.overflow = 'hidden';
    body.style.position = 'fixed';
    body.style.top      = `-${scrollY}px`;
    body.style.width    = '100%';

    return () => {
        html.style.overflow = prev.htmlOverflow;
        body.style.overflow = prev.bodyOverflow;
        body.style.position = prev.bodyPosition;
        body.style.top      = prev.bodyTop;
        body.style.width    = prev.bodyWidth;
        window.scrollTo(0, scrollY);
    };
}

/**
 * 실시간 알림 등으로 모달이 겹치면 열린 순서와 다르게 닫힐 수 있다.
 * 첫 모달만 원래 상태를 저장하고 마지막 모달이 닫힐 때 복원한다.
 *
 * @param {boolean} active 모달 표시 여부
 */
export default function useBodyScrollLock(active) {
    useLayoutEffect(() => {
        if (!active) return undefined;

        if (lockCount === 0) {
            restoreBody = lockBody();
        }
        lockCount += 1;

        return () => {
            lockCount -= 1;
            if (lockCount === 0) {
                restoreBody();
                restoreBody = null;
            }
        };
    }, [active]);
}
