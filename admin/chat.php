<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$key = (string) ($_GET['key'] ?? '');
if ($key !== '') {
    $st = $conn->prepare('UPDATE messages SET is_read_by_admin=1 WHERE conversation_key=? AND sender_type IN (\'visitor\',\'student\')');
    $st->bind_param('s', $key);
    $st->execute();
}

$pageTitle = 'Live chat';
$active = 'chat';
require_once dirname(__DIR__) . '/includes/admin-layout.php';

$threads = $conn->query("
    SELECT conversation_key,
           MAX(created_at) AS last_at,
           SUM(CASE WHEN is_read_by_admin=0 AND sender_type IN ('visitor','student') THEN 1 ELSE 0 END) AS unread
    FROM messages
    GROUP BY conversation_key
    ORDER BY last_at DESC
")->fetch_all(MYSQLI_ASSOC);
?>
<div class="grid" style="grid-template-columns:minmax(240px,320px) 1fr;gap:1rem;align-items:start">
    <div class="card">
        <h3 style="margin-top:0;font-family:var(--font-display)">Conversations</h3>
        <div class="grid" style="gap:0.5rem">
            <?php foreach ($threads as $t): ?>
                <a class="card" style="padding:0.75rem;text-decoration:none;border-color:<?= ($t['conversation_key'] === $key) ? 'var(--accent)' : 'var(--border)' ?>"
                   href="<?= e(url('admin/chat.php?key=' . rawurlencode((string) $t['conversation_key']))) ?>">
                    <div style="font-weight:700;font-size:0.85rem;word-break:break-all"><?= e((string) $t['conversation_key']) ?></div>
                    <div style="color:var(--muted);font-size:0.8rem"><?= e(date('M j, H:i', strtotime((string) $t['last_at']))) ?></div>
                    <?php if ((int) $t['unread'] > 0): ?>
                        <span class="badge badge-pending"><?= (int) $t['unread'] ?> new</span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
            <?php if (!$threads): ?>
                <p style="color:var(--muted)">No messages yet.</p>
            <?php endif; ?>
        </div>
    </div>
    <div class="card">
        <?php if ($key === ''): ?>
            <p style="color:var(--muted);margin:0">Select a conversation to read and reply. Visitors and students appear here in chronological order.</p>
        <?php else: ?>
            <div id="adminChatBox" class="grid" style="gap:0.75rem;max-height:min(440px,58vh);overflow-y:auto">
                <?php
                $st = $conn->prepare('SELECT * FROM messages WHERE conversation_key=? ORDER BY created_at ASC');
                $st->bind_param('s', $key);
                $st->execute();
                $msgs = $st->get_result()->fetch_all(MYSQLI_ASSOC);
                foreach ($msgs as $m) {
                    $who = (string) $m['sender_type'];
                    $cls = $who === 'admin' ? 'msg me' : 'msg them';
                    echo '<div class="' . e($cls) . '" data-mid="' . (int) $m['id'] . '"><strong>' . e((string) $m['sender_name']) . '</strong> · <span style="color:var(--muted);font-size:0.75rem">' . e(date('H:i', strtotime((string) $m['created_at']))) . '</span><div>' . nl2br(e((string) $m['body'])) . '</div></div>';
                }
                ?>
            </div>
            <form id="adminReplyForm" class="grid" style="gap:0.65rem;margin-top:1rem">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="conversation_key" value="<?= e($key) ?>">
                <div>
                    <label class="label">Your name (shown to user)</label>
                    <input class="input" name="sender_name" value="<?= e((string) ($_SESSION['admin_name'] ?? $_SESSION['admin_username'] ?? 'Admin')) ?>" required>
                </div>
                <div>
                    <label class="label">Reply</label>
                    <textarea class="input" name="body" rows="3" required placeholder="Type a reply…" maxlength="4000"></textarea>
                </div>
                <button class="btn btn-primary" type="submit">Send reply</button>
            </form>
            <script>
            (function () {
                const box = document.getElementById('adminChatBox');
                const convKey = <?= json_encode($key, JSON_THROW_ON_ERROR) ?>;
                const fetchBase = <?= json_encode(url('api/chat-fetch.php'), JSON_THROW_ON_ERROR) ?>;
                const sendUrl = <?= json_encode(url('api/chat-send.php'), JSON_THROW_ON_ERROR) ?>;
                let lastId = 0;
                box.querySelectorAll('[data-mid]').forEach(function (el) {
                    const id = parseInt(el.getAttribute('data-mid'), 10) || 0;
                    if (id > lastId) lastId = id;
                });
                function esc(s) {
                    return String(s).replace(/[&<>"']/g, function (c) {
                        return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c] || c;
                    });
                }
                function append(list) {
                    (list || []).forEach(function (m) {
                        const id = parseInt(m.id, 10) || 0;
                        if (id && box.querySelector('[data-mid="' + id + '"]')) return;
                        const admin = m.sender_type === 'admin';
                        const div = document.createElement('div');
                        div.setAttribute('data-mid', String(id));
                        div.className = admin ? 'msg me' : 'msg them';
                        const t = (m.created_at || '').toString().slice(11, 16);
                        div.innerHTML = '<strong>' + esc(m.sender_name) + '</strong> · <span style="color:var(--muted);font-size:0.75rem">' + esc(t) + '</span><div>' + esc(m.body).replace(/\n/g, '<br>') + '</div>';
                        box.appendChild(div);
                        if (id > lastId) lastId = id;
                    });
                    box.scrollTop = box.scrollHeight;
                }
                async function poll() {
                    try {
                        const sep = fetchBase.indexOf('?') >= 0 ? '&' : '?';
                        const url = fetchBase + sep + 'conversation_key=' + encodeURIComponent(convKey) + '&since_id=' + encodeURIComponent(String(lastId));
                        const r = await fetch(url, { credentials: 'same-origin' });
                        const j = await r.json();
                        if (!j.ok) return;
                        append(j.messages || []);
                        if (j.max_id) lastId = Math.max(lastId, parseInt(j.max_id, 10) || 0);
                    } catch (e) {}
                }
                document.getElementById('adminReplyForm').addEventListener('submit', async function (ev) {
                    ev.preventDefault();
                    const form = ev.target;
                    const fd = new FormData(form);
                    const res = await fetch(sendUrl, { method: 'POST', body: fd, credentials: 'same-origin' });
                    const j = await res.json();
                    if (!j.ok) { alert(j.error || 'Failed'); return; }
                    const ta = form.querySelector('textarea[name="body"]');
                    if (ta) ta.value = '';
                    await poll();
                });
                setInterval(poll, 2200);
            })();
            </script>
        <?php endif; ?>
    </div>
</div>
<?php require_once dirname(__DIR__) . '/includes/admin-layout-footer.php';
