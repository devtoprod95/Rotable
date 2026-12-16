import ConfirmModal from '@/Components/ConfirmModal';
import useUnsavedGuard from '@/useUnsavedGuard';

/**
 * 매칭 선택 저장 바 (하단 nav 바로 위 고정). 홈(1:1)·매칭하기(와인파티) 공통.
 *
 * - 저장 전 변경이 있으면 "저장 안 됨" 안내와 강조된 버튼을 보여주고, 다른 화면으로 나가려 하면 확인을 받는다.
 * - 저장된 상태(변경 없음 + 1명 이상 선택)는 "✓ 정상 저장 완료"로 보여준다.
 *
 * @param {number}   count     현재 선택한 수
 * @param {number}   max       최대 선택 수
 * @param {boolean}  dirty     저장되지 않은 변경 여부
 * @param {boolean}  saving    저장 요청 중 여부
 * @param {boolean}  canSave   저장 가능 기간인지 (false 면 버튼을 잠그고 notice 를 보여줌)
 * @param {Function} onSave    저장 핸들러
 * @param {string}   label     기본 버튼 문구 (예: '매칭 저장')
 * @param {string}   notice    저장할 수 없을 때 버튼 안에 보여줄 안내 (선택)
 * @param {boolean}  guardLeave 저장 전 화면 이동을 막고 확인받을지 (체험 데모처럼 화면이 직접 막을 땐 false)
 */
export default function MatchSaveBar({ count, max, dirty, saving, canSave = true, onSave, label, notice = '', guardLeave = true }) {
    const unsaved = canSave && dirty;
    const saved   = canSave && !dirty && count > 0;
    const guard   = useUnsavedGuard(guardLeave && unsaved);

    let text = `${label} (${count}/${max})`;
    if (saving) {
        text = '저장 중...';
    } else if (saved) {
        text = `✓ 정상 저장 완료 (${count}/${max})`;
    }

    return (
        <>
            <div className="fixed inset-x-0 bottom-[calc(5.5rem+env(safe-area-inset-bottom))] z-40 mx-auto w-full max-w-[480px] px-4">
                {unsaved && !saving && (
                    <div className="mb-1.5 animate-pulse rounded-xl bg-rose-500 px-3 py-1.5 text-center text-xs font-extrabold text-white shadow-lg">
                        ⚠️ 아직 저장 안 됨! 아래 버튼을 눌러야 반영돼요
                    </div>
                )}
                <button
                    type="button"
                    onClick={onSave}
                    disabled={!canSave || !dirty || saving}
                    className={
                        'w-full rounded-2xl py-3 text-center text-sm font-bold shadow-lg transition ' +
                        (unsaved && !saving
                            ? 'bg-primary text-white ring-4 ring-primary/30 hover:bg-primary-600 active:scale-[0.99]'
                            : saved
                              ? 'cursor-default bg-emerald-500 text-white'
                              : 'cursor-not-allowed bg-secondary-200 text-secondary-400')
                    }
                >
                    {text}
                    {!canSave && notice && <span className="mt-0.5 block text-[11px] font-medium">{notice}</span>}
                </button>
            </div>

            <ConfirmModal
                open={guard.pendingUrl !== null}
                icon="⚠️"
                title="저장하지 않은 선택이 있어요"
                message="지금 나가면 방금 고른 선택이 사라져요. 그래도 이동할까요?"
                confirmText="이동하기"
                cancelText="계속 선택하기"
                onConfirm={guard.confirmLeave}
                onClose={guard.cancelLeave}
            />
        </>
    );
}
