    /* 참여자 성별 탭: 터치하기 편한 높이, 데스크톱에선 폭 제한 */
    .member-gender-tabs .btn{ min-height:44px; font-weight:700; font-size:1rem; }
    @media (min-width: 768px){ .member-gender-tabs{ max-width:420px; } }
    /* 성별 탭 + 정렬 선택: 모바일은 위아래 전체 폭, 데스크톱은 한 줄 */
    .member-view-bar{ display:flex; flex-direction:column; gap:.5rem; }
    .member-view-bar .member-gender-tabs{ width:100%; }
    .member-sort-select{ min-height:44px; font-weight:600; }
    @media (min-width: 768px){
        .member-view-bar{ flex-direction:row; align-items:center; }
        .member-view-bar .member-gender-tabs{ flex:0 1 420px; }
        .member-sort-select{ flex:0 0 220px; width:220px; }
    }

    /* 참여자 카드: ① 번호표·라벨·플랫폼·방문  ② 항목명:값  ③ 활동 숫자(누르면 목록)  ④ 버튼 */
    .pm-grid{ display:grid; grid-template-columns:minmax(0, 1fr); gap:.75rem; }
    @media (min-width: 768px){ .pm-grid{ grid-template-columns:repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1200px){ .pm-grid{ grid-template-columns:repeat(3, minmax(0, 1fr)); } }
    /* 남/여 두 칸일 때는 각 칸이 좁으므로 카드를 한 줄에 하나씩. (한 성별만 볼 때는 위의 반응형 열 수를 쓴다) */
    .pm-col-head{ font-weight:800; font-size:1.05rem; padding:.45rem .75rem; border-radius:10px; margin-bottom:.6rem; }
    /* 남/여 칸 머리를 누르면 그 칸의 카드를 접고 편다. (접은 상태는 브라우저에 기억) */
    .pm-col-head[data-bs-toggle="collapse"]{ display:flex; align-items:center; gap:.35rem; cursor:pointer; user-select:none; }
    .pm-col-head[data-bs-toggle="collapse"] .ck-chevron{ margin-left:auto; }
    @media (min-width: 992px){ .pm-cols:not(.is-solo) .pm-grid{ grid-template-columns:minmax(0, 1fr); } }
    .pm-card{ display:flex; flex-direction:column; border:1px solid #e6e8eb; border-radius:14px; background:#fff; padding:.8rem .9rem; box-shadow:0 1px 3px rgba(0,0,0,.05); border-top:4px solid #206bc4; }
    .pm-card.is-f{ border-top-color:#d6336c; }
    .pm-head{ display:flex; align-items:flex-start; gap:.65rem; }
    .pm-ticket{ flex:0 0 auto; width:52px; height:52px; border-radius:12px; color:#fff; background:#206bc4; display:flex; flex-direction:column; align-items:center; justify-content:center; line-height:1.05; }
    .pm-card.is-f .pm-ticket{ background:#d6336c; }
    .pm-ticket small{ font-size:.7rem; font-weight:700; opacity:.85; }
    .pm-ticket b{ font-size:1.25rem; font-weight:800; }
    .pm-ticket.is-left b{ font-size:.85rem; }
    .pm-card .pm-ticket.is-left{ background:#fff0f0; color:#c92a2a; border:1px solid #ffc9c9; }
    .pm-who{ flex:1 1 auto; min-width:0; }
    .pm-name{ font-weight:800; font-size:1rem; line-height:1.3; overflow-wrap:anywhere; }
    /* 핵심 프로필 칸: 직업은 한 줄 전체, 나이·키·MBTI 는 3칸. 성별 색으로 살짝 물들인다. */
    .pm-spec{ display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:.35rem; margin-top:.65rem; }
    .pm-spec-item{ display:flex; flex-direction:column; align-items:center; justify-content:center; gap:.05rem; min-height:56px; padding:.35rem .3rem;
                   border:1px solid #d6e4f5; border-radius:10px; background:#f3f8fe; text-align:center; }
    .pm-card.is-f .pm-spec-item{ border-color:#f6cfdc; background:#fff5f8; }
    .pm-spec-item.is-job{ grid-column:1 / -1; flex-direction:row; justify-content:flex-start; gap:.5rem; min-height:44px; padding:.4rem .65rem; text-align:left; }
    .pm-spec-label{ font-size:.7rem; font-weight:700; color:#868e96; white-space:nowrap; }
    .pm-spec-val{ font-size:1.02rem; font-weight:800; color:#1f2937; line-height:1.2; overflow-wrap:anywhere; }
    .pm-spec-item.is-job .pm-spec-val{ font-size:.98rem; }
    .pm-spec-sub{ font-size:.72rem; font-weight:700; color:#6b7280; }
    .pm-info{ margin:.5rem 0 0; padding:.5rem .65rem; background:#f8f9fa; border-radius:10px; }
    .pm-info > div{ display:flex; gap:.5rem; font-size:.86rem; line-height:1.6; }
    .pm-info dt{ flex:0 0 52px; color:#868e96; font-weight:700; margin:0; }
    .pm-info dd{ flex:1 1 auto; margin:0; color:#343a40; overflow-wrap:anywhere; }
    .pm-stats{ display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:.35rem; margin-top:.6rem; }
    .pm-stat{ display:flex; flex-direction:column; align-items:center; justify-content:center; gap:.05rem; min-height:52px; padding:.3rem .2rem;
        border:1px solid #d6e4f5; border-radius:10px; background:#f3f8ff; color:#1d4ed8; cursor:pointer; }
    .pm-stat.is-pink{ border-color:#f6cfdc; background:#fff3f7; color:#c2255c; }
    .pm-stat.is-yellow{ border-color:#f5e3a3; background:#fffbea; color:#9a6b00; }
    .pm-stat:disabled{ border-color:#eceef1; background:#fafafa; color:#adb5bd; cursor:default; }
    .pm-stat-label{ font-size:.7rem; font-weight:700; white-space:nowrap; }
    .pm-stat-val{ font-size:1.15rem; font-weight:800; line-height:1.1; }
    .pm-actions{ display:flex; flex-wrap:wrap; gap:.4rem; margin-top:.6rem; }
    .pm-actions .btn{ flex:1 1 calc(50% - .4rem); min-height:40px; white-space:normal; }
