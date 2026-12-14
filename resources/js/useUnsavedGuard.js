import { useEffect, useRef, useState } from 'react';
import { router } from '@inertiajs/react';

/**
 * 저장하지 않은 변경이 있을 때 다른 화면(탭)으로 나가거나 창을 닫으면 막고 확인을 받는다.
 *
 * - 앱 안 이동(Inertia GET 방문, 다른 경로): 이동을 멈추고 pendingUrl 에 담는다. 화면은 확인 모달을 띄우고
 *   confirmLeave() 로 이동하거나 cancelLeave() 로 남는다.
 * - 새로고침/창 닫기: 브라우저 기본 확인 창(beforeunload)을 띄운다.
 * - 같은 화면 안 데이터 재조회(실시간 갱신)와 저장 POST 는 막지 않는다.
 *
 * @param {boolean} active 변경 사항이 있어 막아야 하는지 여부
 * @returns {{ pendingUrl: string|null, confirmLeave: Function, cancelLeave: Function }}
 */
export default function useUnsavedGuard(active) {
    const [pendingUrl, setPendingUrl] = useState(null);
    const allowRef = useRef(false);

    useEffect(() => {
        if (!active) {
            return undefined;
        }

        const onBeforeUnload = (e) => {
            e.preventDefault();
            e.returnValue = '';
        };
        window.addEventListener('beforeunload', onBeforeUnload);

        const removeBefore = router.on('before', (event) => {
            const visit = event.detail.visit;
            if (allowRef.current || visit.method !== 'get') {
                return undefined;
            }
            const url = new URL(String(visit.url), window.location.origin);
            if (url.pathname === window.location.pathname) {
                return undefined;
            }
            setPendingUrl(url.pathname + url.search);
            return false;
        });

        return () => {
            window.removeEventListener('beforeunload', onBeforeUnload);
            removeBefore();
        };
    }, [active]);

    const confirmLeave = () => {
        const url = pendingUrl;
        setPendingUrl(null);
        allowRef.current = true;
        router.visit(url);
    };

    const cancelLeave = () => setPendingUrl(null);

    return { pendingUrl, confirmLeave, cancelLeave };
}
