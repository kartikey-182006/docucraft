// Mouse follower & animations
const mouseFollower = document.getElementById("mouseFollower");
document.addEventListener("mousemove", (e) => {
  gsap.to(mouseFollower, { x: e.clientX, y: e.clientY, duration: 0.3, ease: "power2.out" });
});

window.addEventListener("load", () => {
  gsap.to(".sidebar", { x: 0, opacity: 1, duration: 1, ease: "power3.out" });
  gsap.to("main", { opacity: 1, y: 0, duration: 1.2, delay: 0.5, ease: "power3.out" });
  loadDashboardStats();
  loadApprovals('pending');
});

document.querySelectorAll(".tab-button").forEach(button => {
  button.addEventListener("click", () => {
    document.querySelectorAll(".tab-button").forEach(b => b.classList.remove("active"));
    button.classList.add("active");
    document.querySelectorAll(".tab-content").forEach(tab => tab.classList.remove("active"));
    const activeTab = document.getElementById(button.dataset.tab);
    activeTab.classList.add("active");
    gsap.fromTo(activeTab, { opacity: 0, y: 20 }, { opacity: 1, y: 0, duration: 0.5 });

    if (button.dataset.tab === 'approvals') loadApprovals('pending');
  });
});

document.querySelectorAll(".sub-tab").forEach(subTab => {
  subTab.addEventListener("click", () => {
    document.querySelectorAll(".sub-tab").forEach(b => b.classList.remove("active"));
    subTab.classList.add("active");
    document.querySelectorAll(".sub-tab-content").forEach(tab => tab.classList.remove("active"));
    const subContent = document.getElementById(subTab.dataset.subtab);
    subContent.classList.add("active");
    gsap.fromTo(subContent, { opacity: 0, y: 10 }, { opacity: 1, y: 0, duration: 0.4 });
    loadApprovals(subTab.dataset.subtab);
  });
});

// Digital Signing Modal
const signModal = document.getElementById("signModal");
const docNameEl = document.getElementById("docName");
const signerNameEl = document.getElementById("signerName");
const signTimeEl = document.getElementById("signTime");
const signIPEl = document.getElementById("signIP");

document.addEventListener("click", function (e) {
  if (e.target.classList.contains("sign-btn")) {
    const docName = e.target.dataset.doc;
    const docId = e.target.dataset.docid;
    docNameEl.textContent = "Document: " + docName;
    signerNameEl.textContent = localStorage.getItem("username") || "Authorized User";
    signTimeEl.textContent = new Date().toLocaleString();

    fetch("https://api.ipify.org?format=json")
      .then(res => res.json())
      .then(data => signIPEl.textContent = data.ip)
      .catch(() => signIPEl.textContent = "Unavailable");

    signModal.style.display = "flex";
    gsap.fromTo(".sign-modal-content", { scale: 0.7, opacity: 0 }, { scale: 1, opacity: 1, duration: 0.4 });

    document.getElementById("confirmSign").onclick = () => {
      signDocumentById(docId);
    };
  }
});

document.getElementById("closeSign").addEventListener("click", () => {
  gsap.to(".sign-modal-content", { scale: 0.7, opacity: 0, duration: 0.3, onComplete: () => {
    signModal.style.display = "none";
  }});
});

function signDocumentById(docId) {
  fetch('sign_document.php', {
    method: 'POST',
    body: new URLSearchParams({ doc_id: docId })
  })
  .then(r => r.json())
  .then(data => {
    if (data.status === 'success') {
      alert('Document signed!');
      signModal.style.display = 'none';
      loadDashboardStats();
      loadApprovals('approved');
    } else {
      alert('Sign failed: ' + data.message);
    }
  })
  .catch(err => {
    console.error(err);
    alert('Sign request failed');
  });
}

// Role-based access and logout
window.addEventListener("load", () => {
  const role = localStorage.getItem("role");
  if (role) {
    if (role !== "admin") {
      const uploadTab = document.querySelector('[data-tab="upload"]');
      if (uploadTab) uploadTab.style.display = "none";
    }
    if (role === "viewer") {
      const approvalTab = document.querySelector('[data-tab="approvals"]');
      if (approvalTab) approvalTab.style.display = "none";
    }
  } else {
    if (!window.location.href.includes("sign-in.html")) {
      window.location.href = "sign-in.html";
    }
  }

  const logoutBtn = document.getElementById("logoutBtn");
  if (logoutBtn) {
    logoutBtn.addEventListener("click", () => {
      localStorage.removeItem("role");
      localStorage.removeItem("username");
      fetch("logout.php").then(() => window.location.href = "sign-in.html");
    });
  }
});

// Dashboard Stats
async function loadDashboardStats() {
  try {
    const res = await fetch('get_dashboard_stats.php');
    const j = await res.json();
    if (j.status === 'success') {
      document.querySelector('.quick-stats .stat-box:nth-child(1) strong').textContent = j.pendingApprovals;
      document.querySelector('.quick-stats .stat-box:nth-child(2) strong').textContent = j.documentsToday;
      document.querySelector('.quick-stats .stat-box:nth-child(3) strong').textContent = j.activeUsers;
    }
  } catch (e) {
    console.error('Failed to load stats', e);
  }
}

// Approvals table loader
async function loadApprovals(filter = 'pending') {
  try {
    const res = await fetch(`get_approvals.php?filter=${encodeURIComponent(filter)}`);
    const j = await res.json();
    if (j.status !== 'success') return;

    const tableId = filter;
    const tbody = document.querySelector(`#${tableId} tbody`);
    if (!tbody) return;
    tbody.innerHTML = '';

    j.data.forEach(row => {
      const tr = document.createElement('tr');
      tr.dataset.doc = row.title;
      tr.dataset.docid = row.doc_id;
      tr.innerHTML = `
        <td>${escapeHtml(row.title)}</td>
        <td>${escapeHtml(row.uploaded_by || '—')}</td>
        <td class="status ${row.status}">${row.status}</td>
        <td>${escapeHtml(row.approver_name)}</td>
        <td>${escapeHtml(row.approved_at || '')}</td>
        <td>
          ${row.status === 'pending' ? `
            <button class="btn approve-btn" data-docid="${row.doc_id}">Approve</button>
            <button class="btn reject-btn" data-docid="${row.doc_id}">Reject</button>
          ` : ''}
          ${row.status === 'approved' ? `
            <button class="btn sign-btn" data-doc="${row.title}" data-docid="${row.doc_id}">Sign</button>
          ` : ''}
        </td>`;
      tbody.appendChild(tr);
    });
  } catch (e) {
    console.error(e);
  }
}

function escapeHtml(s) {
  if (!s && s !== 0) return '';
  return String(s).replace(/[&<>"']/g, function(m){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]; });
}

// Approve / Reject actions
document.addEventListener("click", function (e) {
  if (e.target.classList.contains("approve-btn")) {
    const docId = e.target.dataset.docid;
    const row = e.target.closest("tr");
    const approvedTable = document.querySelector("#approved table tbody");
    if (approvedTable) {
      approvedTable.appendChild(createApprovedRow(row.dataset.doc, docId));
    }
    updateStatusInDatabase(docId, "approved");
    row.remove();
  }

  if (e.target.classList.contains("reject-btn")) {
    const docId = e.target.dataset.docid;
    const row = e.target.closest("tr");

    const rejectedSection = document.getElementById("rejected");
    let table = rejectedSection.querySelector("table");
    if (!table) {
      table = document.createElement("table");
      table.innerHTML = "<thead><tr><th>Document</th><th>Status</th></tr></thead><tbody></tbody>";
      rejectedSection.innerHTML = "";
      rejectedSection.appendChild(table);
    }

    const tbody = table.querySelector("tbody");
    tbody.appendChild(createRejectedRow(row.dataset.doc));
    updateStatusInDatabase(docId, "rejected");
    row.remove();
  }
});

function createApprovedRow(docName, docId) {
  const row = document.createElement("tr");
  row.innerHTML = `<td>${docName}</td>
                   <td><button class="btn sign-btn" data-doc="${docName}" data-docid="${docId}">Sign</button></td>`;
  return row;
}

function createRejectedRow(docName) {
  const row = document.createElement("tr");
  row.innerHTML = `<td>${docName}</td><td>Rejected</td>`;
  return row;
}

function updateStatusInDatabase(docId, status) {
  fetch("update_status.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ doc_id: docId, status })
  }).then(res => res.json())
    .then(data => {
      if (data.status !== "success") {
        alert("Failed to update database: " + data.message);
      } else {
        loadDashboardStats();
      }
    }).catch(err => {
      console.error("Error updating status:", err);
      alert("Error communicating with server.");
    });
}
