// 온라인 소개팅 서비스(rotable-online). 홈·매칭 화면 상단 홍보 배너가 연결된다.
export const ONLINE_URL = 'https://rotable-online-production.up.railway.app/?src=offline';

export default function OnlineBanner({ className = '' }) {
    return (
        <a
            href={ONLINE_URL}
            target="_blank"
            rel="noopener noreferrer"
            className={
                'flex items-center gap-3 rounded-2xl border border-primary/20 bg-gradient-to-r from-primary-50 to-rose-50 px-4 py-3 shadow-sm transition active:scale-[0.99] ' +
                className
            }
        >
            <span className="text-2xl">💘</span>
            <span className="min-w-0 flex-1 leading-snug">
                <span className="block text-sm font-extrabold text-secondary-800">
                    소개팅은 하고 싶은데 시간이 자유롭지 못하다면?
                </span>
                <span className="block text-xs text-gray-500">
                    언제 어디서든 내 취향에 맞는 상대를 소개받을 수 있어요
                </span>
            </span>
            <span className="shrink-0 rounded-full bg-primary px-3 py-1.5 text-[11px] font-bold text-white">
                보러가기
            </span>
        </a>
    );
}
