<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$pageTitle = 'Student management';
$active = 'students';
$schools = active_schools($conn);
$apiUrl = url('api/students-manage.php');
$csrf = csrf_token();

require_once dirname(__DIR__) . '/includes/admin-layout.php';
?>
<div class="card" style="margin-bottom:1rem">
    <p style="color:var(--muted);margin:0 0 0.75rem">Approved students are synced with the database as you save or delete. No page reload is required.</p>
    <div style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center">
        <button type="button" class="btn btn-primary" id="btnReloadList"><i class="fas fa-rotate"></i> Refresh list</button>
        <span class="badge badge-approved" id="listStatus" style="display:none"></span>
    </div>
</div>

<div class="card" style="margin-bottom:1rem">
    <div class="table-wrap">
        <table class="data" id="studentsTable">
            <thead>
            <tr>
                <th>Code</th>
                <th>Name</th>
                <th>Email</th>
                <th>School</th>
                <th>Level</th>
                <th>Portal</th>
                <th style="min-width:200px">Actions</th>
            </tr>
            </thead>
            <tbody id="studentsTbody">
            <tr><td colspan="7" style="color:var(--muted)">Loading…</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="card" id="editPanel" style="display:none">
    <h3 style="margin-top:0;font-family:var(--font-display)">Edit student</h3>
    <p style="color:var(--muted);margin-top:0">All fields are validated on the server before changes are committed.</p>
    <form id="studentEditForm" class="grid grid-2" style="gap:0.75rem">
        <input type="hidden" name="registration_id" id="f_registration_id">
        <div><label class="label">Registration code</label><input class="input" id="f_registration_code" readonly></div>
        <div><label class="label">School</label>
            <select class="input" name="school_id" id="f_school_id" required>
                <?php foreach ($schools as $sc): ?>
                    <option value="<?= (int) $sc['id'] ?>"><?= e((string) $sc['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div><label class="label">First name</label><input class="input" name="first_name" id="f_first_name" required maxlength="80"></div>
        <div><label class="label">Last name</label><input class="input" name="last_name" id="f_last_name" required maxlength="80"></div>
        <div><label class="label">Email</label><input class="input" name="email" id="f_email" type="email" required maxlength="190"></div>
        <div><label class="label">Phone</label><input class="input" name="phone" id="f_phone" maxlength="40"></div>
        <div><label class="label">Level</label><input class="input" name="level" id="f_level" required maxlength="40"></div>
        <div><label class="label">Parent name</label><input class="input" name="parent_name" id="f_parent_name" maxlength="120"></div>
        <div><label class="label">Parent phone</label><input class="input" name="parent_phone" id="f_parent_phone" maxlength="40"></div>
        <div><label class="label">Province</label><input class="input" name="province" id="f_province" maxlength="80"></div>
        <div><label class="label">District</label><input class="input" name="district" id="f_district" maxlength="80"></div>
        <div><label class="label">Sector</label><input class="input" name="sector" id="f_sector" maxlength="80"></div>
        <div><label class="label">Cell</label><input class="input" name="cell" id="f_cell" maxlength="80"></div>
        <div><label class="label">Village</label><input class="input" name="village" id="f_village" maxlength="80"></div>
        <div style="grid-column:1/-1;display:flex;flex-wrap:wrap;gap:0.5rem">
            <button class="btn btn-primary" type="submit"><i class="fas fa-floppy-disk"></i> Save changes</button>
            <button class="btn" type="button" id="btnCancelEdit">Cancel</button>
        </div>
    </form>
    <div id="formErrors" class="flash flash-err" style="display:none;margin-top:1rem"></div>
</div>

<script>
window.LYCEE_STUDENTS = <?= json_encode(['apiUrl' => $apiUrl, 'csrf' => $csrf], JSON_THROW_ON_ERROR) ?>;
</script>
<script src="<?= e(url('assets/js/admin-students.js')) ?>"></script>
<p style="margin-top:1rem;margin-bottom:0"><a class="btn" href="<?= e(url('admin/registrations.php')) ?>">Approvals &amp; lifecycle</a></p>
<?php require_once dirname(__DIR__) . '/includes/admin-layout-footer.php';
