@include('admin.rotation._votersModal')
@include('admin.rotation._votedModal')
@include('admin.rotation._memberDetailModal', ['event' => $event, 'isSuperAdmin' => $isSuperAdmin ?? false])

<script>
    $(function () {
        function eventIdFor(button) {
            return $(button).closest('[data-member-row]').data('event-id');
        }

        // ===== 상세: 받은 투표수(나를 선택한 사람) 모달 =====
        $(document).on('click', '.btn-voters', function(){
            var memberId = $(this).data('member-id');
            var label    = $(this).data('member-label') || '';
            var who      = label || '회원';
            VotersModal.open(eventIdFor(this), memberId, who + ' 님을 선택한 사람');
        });

        // ===== 상세: 보낸 투표(이 회원이 선택한 상대) 모달 =====
        $(document).on('click', '.btn-voted', function(){
            var memberId = $(this).data('member-id');
            var label    = $(this).data('member-label') || '';
            var who      = label || '회원';
            VotedModal.open(eventIdFor(this), memberId, who + ' 님이 선택/매칭한 상대');
        });

        // ===== 상세: 보낸 메시지 모달 (특정 회원이 보낸 것만) =====
        $(document).on('click', '.btn-sent-messages', function(){
            var memberId = $(this).data('member-id');
            var label    = $(this).data('member-label') || '';
            var who      = label || '회원';
            MessagesModal.open(eventIdFor(this), who + ' 님이 보낸 메시지', { senderId: memberId });
        });

        // ===== 상세: 보낸 요청 모달 (특정 회원이 보낸 것만) =====
        $(document).on('click', '.btn-sent-requests', function(){
            var memberId = $(this).data('member-id');
            var label    = $(this).data('member-label') || '';
            var who      = label || '회원';
            RequestsModal.open(eventIdFor(this), who + ' 님이 보낸 요청', { memberId: memberId });
        });

        // ===== 상세: 회원 상세정보 모달 =====
        $(document).on('click', '.btn-member-detail', function(){
            var member = $(this).data('member');
            MemberDetailModal.open(member);
        });
    });
</script>
