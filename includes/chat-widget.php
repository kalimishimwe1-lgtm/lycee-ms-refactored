<?php
declare(strict_types=1);
$chatMode = $chatMode ?? 'visitor';
$fetchUrl = url('api/chat-fetch.php');
$sendUrl = url('api/chat-send.php');
$csrf = csrf_token();
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<button type="button" class="chat-fab" id="chatFab" aria-label="Open chat"><i class="fas fa-comments"></i></button>
<div class="chat-panel" id="chatPanel" role="dialog" aria-label="Live chat">
    <div class="chat-head">
        <strong>Live chat</strong>
        <span style="color:var(--muted);font-size:0.75rem;font-weight:600">Replies in near real time</span>
        <button type="button" class="btn btn-ghost" id="chatClose" style="padding:0.25rem 0.5rem">&times;</button>
    </div>
    <div class="chat-messages" id="chatMessages"></div>
    <div class="chat-input-row">
        <div class="chat-name-row">
            <div class="chat-icon-center"><i class="fas fa-user"></i></div>
            <?php if ($chatMode === 'visitor'): ?>
                <input class="input" id="chatDisplayName" placeholder="Your name" autocomplete="name" maxlength="120" style="flex:1">
            <?php else: ?>
                <input class="input" id="chatDisplayName" value="<?= e((string) ($_SESSION['student_name'] ?? 'Student')) ?>" readonly style="flex:1">
            <?php endif; ?>
        </div>
        <div class="chat-compose">
            <div class="chat-icon-center"><i class="fas fa-comment-dots"></i></div>
            <textarea id="chatBody" placeholder="Message…" rows="2" maxlength="4000"></textarea>
        </div>
        <button class="btn btn-primary" type="button" id="chatSend" style="width:100%"><i class="fas fa-paper-plane"></i> Send</button>
    </div>
</div>
<script>
(function () {
    const panel = document.getElementById('chatPanel');
    const fab = document.getElementById('chatFab');
    const close = document.getElementById('chatClose');
    const box = document.getElementById('chatMessages');
    const bodyEl = document.getElementById('chatBody');
    const nameEl = document.getElementById('chatDisplayName');
    const fetchUrl = <?= json_encode($fetchUrl, JSON_THROW_ON_ERROR) ?>;
    const sendUrl = <?= json_encode($sendUrl, JSON_THROW_ON_ERROR) ?>;
    const csrf = <?= json_encode($csrf, JSON_THROW_ON_ERROR) ?>;
    let lastId = 0;

    fab.addEventListener('click', function () {
        panel.classList.toggle('open');
        if (panel.classList.contains('open')) loadFull();
    });
    close.addEventListener('click', function () {
        panel.classList.remove('open');
    });

    function esc(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c] || c;
        });
    }

    function appendMessages(list) {
        (list || []).forEach(function (m) {
            const id = parseInt(m.id, 10) || 0;
            if (id && box.querySelector('[data-mid="' + id + '"]')) return;
            const div = document.createElement('div');
            div.setAttribute('data-mid', String(id));
            const admin = m.sender_type === 'admin';
            div.className = 'msg ' + (admin ? 'them' : 'me');
            div.innerHTML = '<strong>' + esc(m.sender_name) + '</strong><div style="margin-top:4px">' + esc(m.body).replace(/\n/g, '<br>') + '</div>';
            box.appendChild(div);
            if (id > lastId) lastId = id;
        });
        box.scrollTop = box.scrollHeight;
    }

    async function loadFull() {
        try {
            const sep = fetchUrl.indexOf('?') >= 0 ? '&' : '?';
            const r = await fetch(fetchUrl + sep + 'since_id=0', {credentials: 'same-origin'});
            const j = await r.json();
            if (!j.ok) return;
            box.innerHTML = '';
            lastId = 0;
            appendMessages(j.messages || []);
            if (j.max_id) lastId = Math.max(lastId, parseInt(j.max_id, 10) || 0);
        } catch (e) {}
    }

    async function pollDelta() {
        if (!panel.classList.contains('open') || lastId <= 0) return;
        try {
            const sep = fetchUrl.indexOf('?') >= 0 ? '&' : '?';
            const r = await fetch(fetchUrl + sep + 'since_id=' + encodeURIComponent(String(lastId)), {credentials: 'same-origin'});
            const j = await r.json();
            if (!j.ok) return;
            appendMessages(j.messages || []);
            if (j.max_id) lastId = Math.max(lastId, parseInt(j.max_id, 10) || 0);
        } catch (e) {}
    }

    document.getElementById('chatSend').addEventListener('click', async function () {
        const fd = new FormData();
        fd.append('csrf', csrf);
        fd.append('body', bodyEl.value.trim());
        fd.append('sender_name', nameEl.value.trim());
        const res = await fetch(sendUrl, {method: 'POST', body: fd, credentials: 'same-origin'});
        const j = await res.json();
        if (!j.ok) {
            alert(j.error || 'Could not send');
            return;
        }
        bodyEl.value = '';
        await loadFull();
    });

    setInterval(pollDelta, 2200);
})();
</script>
