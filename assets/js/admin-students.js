(function () {
  const cfg = window.LYCEE_STUDENTS || {};
  const apiUrl = cfg.apiUrl;
  const csrf = cfg.csrf;
  const tbody = document.getElementById("studentsTbody");
  const editPanel = document.getElementById("editPanel");
  const form = document.getElementById("studentEditForm");
  const formErrors = document.getElementById("formErrors");
  const listStatus = document.getElementById("listStatus");

  function showErrors(lines) {
    if (!lines || !lines.length) {
      formErrors.style.display = "none";
      formErrors.textContent = "";
      return;
    }
    formErrors.style.display = "block";
    formErrors.innerHTML = lines.map((l) => "<div>" + esc(l) + "</div>").join("");
  }

  function esc(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c] || c;
    });
  }

  async function api(action, payload) {
    const body = Object.assign({ action, csrf }, payload || {});
    const res = await fetch(apiUrl, {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(body),
    });
    const j = await res.json().catch(() => ({}));
    return { res, j };
  }

  function setListStatus(text, ok) {
    if (!text) {
      listStatus.style.display = "none";
      return;
    }
    listStatus.style.display = "inline-block";
    listStatus.textContent = text;
    listStatus.className = "badge " + (ok ? "badge-approved" : "badge-pending");
    setTimeout(function () {
      listStatus.style.display = "none";
    }, 2600);
  }

  function renderRow(r) {
    const portal = r.student_id
      ? '<span class="badge badge-approved">Active</span>'
      : '<span class="badge badge-pending">No portal row</span>';
    return (
      "<tr data-rid=\"" +
      esc(String(r.registration_id)) +
      "\" data-sid=\"" +
      esc(String(r.student_id || "")) +
      "\">" +
      "<td>" +
      esc(r.registration_code) +
      "</td>" +
      "<td>" +
      esc(r.first_name + " " + r.last_name) +
      "</td>" +
      "<td>" +
      esc(r.email) +
      "</td>" +
      "<td>" +
      esc(r.school_name) +
      "</td>" +
      "<td>" +
      esc(r.level) +
      "</td>" +
      "<td>" +
      portal +
      "</td>" +
      "<td>" +
      '<button type="button" class="btn btn-primary js-edit">Edit</button> ' +
      (r.student_id
        ? '<button type="button" class="btn js-remove-portal">Remove portal</button> '
        : "") +
      '<button type="button" class="btn js-delete" style="border-color:rgba(231,76,60,0.45)">Delete record</button>' +
      "</td>" +
      "</tr>"
    );
  }

  async function loadList() {
    const { res, j } = await api("list");
    if (!res.ok || !j.ok) {
      tbody.innerHTML =
        '<tr><td colspan="7" style="color:var(--danger)">Could not load students.</td></tr>';
      return;
    }
    const rows = j.students || [];
    if (!rows.length) {
      tbody.innerHTML =
        '<tr><td colspan="7" style="color:var(--muted)">No approved registrations yet.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map(renderRow).join("");
    wireTable();
  }

  function wireTable() {
    tbody.querySelectorAll(".js-edit").forEach(function (btn) {
      btn.addEventListener("click", function () {
        const tr = btn.closest("tr");
        if (!tr) return;
        openEdit(tr.dataset.rid);
      });
    });
    tbody.querySelectorAll(".js-delete").forEach(function (btn) {
      btn.addEventListener("click", function () {
        const tr = btn.closest("tr");
        if (!tr || !confirm("Permanently delete this registration and related data?")) return;
        deleteRow(tr.dataset.rid);
      });
    });
    tbody.querySelectorAll(".js-remove-portal").forEach(function (btn) {
      btn.addEventListener("click", function () {
        const tr = btn.closest("tr");
        if (!tr || !tr.dataset.sid) return;
        if (!confirm("Remove portal access while keeping the registration?")) return;
        removePortal(tr.dataset.sid, tr.dataset.rid);
      });
    });
  }

  function fillFormFromRow(r) {
    document.getElementById("f_registration_id").value = String(r.registration_id);
    document.getElementById("f_registration_code").value = r.registration_code || "";
    document.getElementById("f_school_id").value = String(r.school_id);
    document.getElementById("f_first_name").value = r.first_name || "";
    document.getElementById("f_last_name").value = r.last_name || "";
    document.getElementById("f_email").value = r.email || "";
    document.getElementById("f_phone").value = r.phone || "";
    document.getElementById("f_level").value = r.level || "";
    document.getElementById("f_parent_name").value = r.parent_name || "";
    document.getElementById("f_parent_phone").value = r.parent_phone || "";
    document.getElementById("f_province").value = r.province || "";
    document.getElementById("f_district").value = r.district || "";
    document.getElementById("f_sector").value = r.sector || "";
    document.getElementById("f_cell").value = r.cell || "";
    document.getElementById("f_village").value = r.village || "";
  }

  async function openEdit(registrationId) {
    const { j } = await api("list");
    if (!j.ok) return;
    const r = (j.students || []).find(function (x) {
      return String(x.registration_id) === String(registrationId);
    });
    if (!r) return;
    showErrors([]);
    fillFormFromRow(r);
    editPanel.style.display = "block";
    editPanel.scrollIntoView({ behavior: "smooth", block: "start" });
  }

  form.addEventListener("submit", async function (ev) {
    ev.preventDefault();
    showErrors([]);
    const rid = parseInt(document.getElementById("f_registration_id").value, 10);
    const payload = {
      registration_id: rid,
      school_id: parseInt(document.getElementById("f_school_id").value, 10),
      first_name: document.getElementById("f_first_name").value.trim(),
      last_name: document.getElementById("f_last_name").value.trim(),
      email: document.getElementById("f_email").value.trim(),
      phone: document.getElementById("f_phone").value.trim(),
      level: document.getElementById("f_level").value.trim(),
      parent_name: document.getElementById("f_parent_name").value.trim(),
      parent_phone: document.getElementById("f_parent_phone").value.trim(),
      province: document.getElementById("f_province").value.trim(),
      district: document.getElementById("f_district").value.trim(),
      sector: document.getElementById("f_sector").value.trim(),
      cell: document.getElementById("f_cell").value.trim(),
      village: document.getElementById("f_village").value.trim(),
    };
    const { res, j } = await api("update", payload);
    if (j.errors && j.errors.length) {
      showErrors(j.errors);
      return;
    }
    if (!res.ok || !j.ok) {
      showErrors([j.error || "Save failed"]);
      return;
    }
    setListStatus("Saved", true);
    const updated = j.student;
    const tr = tbody.querySelector('tr[data-rid="' + String(rid) + '"]');
    if (tr && updated) {
      tr.outerHTML = renderRow(updated);
      wireTable();
    } else {
      await loadList();
    }
    editPanel.style.display = "none";
  });

  document.getElementById("btnCancelEdit").addEventListener("click", function () {
    editPanel.style.display = "none";
    showErrors([]);
  });

  async function deleteRow(registrationId) {
    const { res, j } = await api("delete", { registration_id: parseInt(registrationId, 10) });
    if (!res.ok || !j.ok) {
      alert(j.error || "Delete failed");
      return;
    }
    const tr = tbody.querySelector('tr[data-rid="' + String(registrationId) + '"]');
    if (tr) tr.remove();
    setListStatus("Deleted", true);
    if (!tbody.querySelector("tr")) {
      tbody.innerHTML =
        '<tr><td colspan="7" style="color:var(--muted)">No approved registrations yet.</td></tr>';
    }
    editPanel.style.display = "none";
  }

  async function removePortal(studentId, registrationId) {
    const { res, j } = await api("remove_portal", { student_id: parseInt(studentId, 10) });
    if (!res.ok || !j.ok) {
      alert(j.error || "Could not remove portal access");
      return;
    }
    setListStatus("Portal removed", true);
    const { j: j2 } = await api("list");
    const r = (j2.students || []).find(function (x) {
      return String(x.registration_id) === String(registrationId);
    });
    const tr = tbody.querySelector('tr[data-rid="' + String(registrationId) + '"]');
    if (tr && r) {
      tr.outerHTML = renderRow(r);
      wireTable();
    } else {
      await loadList();
    }
  }

  document.getElementById("btnReloadList").addEventListener("click", function () {
    loadList();
    setListStatus("Refreshed", true);
  });

  loadList();
})();
