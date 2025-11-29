<?php
// admin/dashboard.php
session_start();
require_once "../php/config.php"; // adjust if your path differs

// ----------------- CHECK ADMIN COOKIE -----------------
if (!isset($_COOKIE['administration'])) {
    header("Location: login.php"); // adjust login path
    exit;
}

$cookieValue = $_COOKIE['administration'];
if (strpos($cookieValue, "|") === false) {
    setcookie("administration", "", time() - 3600, "/");
    header("Location: login.php");
    exit;
}

list($adminID, $expireTime) = explode("|", $cookieValue);

if (time() > (int)$expireTime) {
    setcookie("administration", "", time() - 3600, "/");
    header("Location: login.php");
    exit;
}
$adminID = intval($adminID);

// Confirm admin exists and fetch admin info
$stmt = $conn->prepare("SELECT adminid, adminName, email FROM admin WHERE adminid = ?");
$stmt->bind_param("i", $adminID);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    setcookie("administration", "", time() - 3600, "/");
    header("Location: login.php");
    exit;
}
$admin = $result->fetch_assoc();
$adminName = $admin['adminName'] ?? "Administrator";

// ----------------- FETCH COMPLAINTS FOR THIS ADMIN -----------------
// We join students to show student name in table";
$stmt = $conn->prepare("SELECT * FROM complaints WHERE concerned = ? ORDER BY created_at DESC");
$stmt->bind_param("s", $adminName);
$stmt->execute();
$result = $stmt->get_result();

$adminComplaints = [];
while ($row = $result->fetch_assoc()) {
    $adminComplaints[] = $row;
}

// compute simple stats
$stats = [
    "total" => count($adminComplaints),
    "pending" => 0,
    "solved" => 0,
    "inprogress" => 0
];

foreach ($adminComplaints as $c) {
    if ($c['status'] === "Pending") $stats['pending']++;
    if ($c['status'] === "Solved") $stats['solved']++;
    if ($c['status'] === "Inprogress") $stats['inprogress']++;
}

?>
<!Doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin Portal | Dashboard</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
</head>
<body class="page-with-header admin-page">

<header class="site-header admin-header" role="banner">
    <div class="container">
        <div class="logo">
            <div class="mark admin-mark">AP</div>
            <div class="brand">Admin Portal</div>
        </div>

        <nav class="nav-center" aria-label="Primary">
            <ul class="nav-links" role="menubar">
                <li role="none"><a role="menuitem" href="dashboard.php">Dashboard</a></li>
                <li role="none"><a role="menuitem" href="aboutus.php">About Us</a></li>
                <li role="none"><a role="menuitem" href="../php/logoutadmin.php">Log Out</a></li>
            </ul>
        </nav>

        <div class="profile">
            <div class="avatar admin-avatar" id="adminAvatar"><?php echo strtoupper(substr($adminName,0,2)); ?></div>
            <div class="student-name" id="adminName"><?php echo htmlspecialchars($adminName); ?></div>

            <div class="notif-container">
                <button class="notif-bell" id="adminNotifBell" aria-label="Notifications" aria-expanded="false" aria-controls="adminNotifDropdown">
                    <span class="material-icons" style="font-size:20px;">notifications</span>
                    <span class="notif-badge" id="adminNotifBadge"></span>
                </button>
                <div class="notif-dropdown" id="adminNotifDropdown" aria-hidden="true">
                    <div class="notif-header">Notifications</div>
                    <div class="notif-list" id="adminNotifList">
                    </div>
                </div>
            </div>

            <button class="nav-toggle" aria-expanded="false" aria-controls="adminMobileNav">
                <span class="material-icons">menu</span>
            </button>
        </div>
    </div>

    <div id="adminMobileNav" class="nav-mobile" aria-hidden="true">
        <a href="dashboard.php">Dashboard</a>
        <a href="aboutus.php">About Us</a>
        <a href="../php/logoutadmin.php">Log Out</a>
    </div>
</header>

<main class="container dashboard-main" role="main">
    <!-- Welcome Section -->
    <section class="welcome-section">
        <h1>Welcome, <span id="welcomeAdminName"><?php echo htmlspecialchars($adminName); ?></span></h1>
    </section>

    <!-- Stats Cards -->
    <section class="stats-grid">
        <div class="stat-card admin-stat-card">
            <div class="stat-icon"><span class="material-icons">mail</span></div>
            <div class="stat-content">
                <div class="stat-value" id="totalReceived"><?php echo $stats['total']; ?></div>
                <div class="stat-label">Total Received</div>
            </div>
        </div>
        <div class="stat-card admin-stat-card">
            <div class="stat-icon"><span class="material-icons">schedule</span></div>
            <div class="stat-content">
                <div class="stat-value" id="adminPending"><?php echo $stats['pending']; ?></div>
                <div class="stat-label">Pending</div>
            </div>
        </div>
        <div class="stat-card admin-stat-card">
            <div class="stat-icon"><span class="material-icons">check_circle</span></div>
            <div class="stat-content">
                <div class="stat-value" id="adminSolved"><?php echo $stats['solved']; ?></div>
                <div class="stat-label">Solved</div>
            </div>
        </div>
        <div class="stat-card admin-stat-card">
            <div class="stat-icon"><span class="material-icons">autorenew</span></div>
            <div class="stat-content">
                <div class="stat-value" id="adminInprogress"><?php echo $stats['inprogress']; ?></div>
                <div class="stat-label">In Progress</div>
            </div>
        </div>
    </section>

    <!-- Filters -->
    <section class="filters-section">
        <div class="filter-group">
            <label for="adminShowCount">Show:</label>
            <select id="adminShowCount">
                <option value="25" selected>25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
        </div>
        <div class="filter-group">
            <label for="adminCategoryFilter">Category:</label>
            <select id="adminCategoryFilter">
                <option value="">All</option>
                <option value="Pending">Pending</option>
                <option value="Solved">Solved</option>
                <option value="Inprogress">In Progress</option>
            </select>
        </div>
    </section>

    <!-- Table -->
    <section class="table-section">
        <div class="table-wrapper">
            <table class="complaints-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Subject</th>
                        <th>Student</th>
                        <th>Reg No</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="adminComplaintTableBody"></tbody>
            </table>
        </div>
    </section>
</main>

<!-- Modal -->
<div id="adminComplaintModal" class="modal-overlay" aria-hidden="true">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="adminModalTitle">
        <header class="modal-header">
            <h2 id="adminModalTitle">Complaint Details</h2>
            <button class="modal-close" id="adminModalClose" aria-label="Close">✕</button>
        </header>
        <div class="modal-body">
            <div class="complaint-meta">
                <div><strong>ID:</strong> <span id="adminModalId"></span></div>
                <div><strong>Subject:</strong> <span id="adminModalSubject"></span></div>
                <div><strong>Student:</strong> <span id="adminModalStudent"></span></div>
                <div><strong>Reg No:</strong> <span id="adminModalRegNo"></span></div>
                <div><strong>Created:</strong> <span id="adminModalDate"></span></div>
                <div><strong>Current Status:</strong> <span id="adminModalStatus"></span></div>
            </div>

            <div class="complaint-replies">
                <h3>Description & Updates</h3>
                <div id="adminModalDescription" style="background:#f9fafb;padding:12px;border-radius:8px;margin-bottom:12px;line-height:1.6;"></div>
                <div class="img-gallery" style="margin-top:16px;">
                        <h3>Attached Images</h3>
                        <div id="modalImagesadmin"></div>
                    </div>
                <div id="adminModalReplies"></div>
            </div>

            <div id="adminReplySection" class="reply-section">
                <h3>Add Update/Reply</h3>
                <textarea id="adminReplyText" placeholder="Add your update or reply..." rows="4"></textarea>
                <div style="text-align:right;margin-top:8px;display:flex;gap:8px;justify-content:flex-end">
                    <button id="adminSubmitReply" class="btn-primary">Send Update</button>
                    <button id="adminMarkSolved" class="btn-solved">Mark as Solved</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
/* Inject server-side complaints into JS */
const allComplaints = <?php echo json_encode($adminComplaints, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP); ?>;
const adminID = <?php echo json_encode($adminID); ?>;
</script>

<script>
/* ================== ADMIN DASHBOARD JS ================== */

document.addEventListener("DOMContentLoaded", () => {
    const tableBody = document.getElementById('adminComplaintTableBody');
    const showCount = document.getElementById('adminShowCount');
    const categoryFilter = document.getElementById('adminCategoryFilter');

    const modal = document.getElementById('adminComplaintModal');
    const modalClose = document.getElementById('adminModalClose');
    const modalId = document.getElementById('adminModalId');
    const modalSubject = document.getElementById('adminModalSubject');
    const modalStudent = document.getElementById('adminModalStudent');
    const modalRegNo = document.getElementById('adminModalRegNo');    
    const modalDate = document.getElementById('adminModalDate');
    const modalStatus = document.getElementById('adminModalStatus');
    const modalDescription = document.getElementById('adminModalDescription');
    const modalReplies = document.getElementById('adminModalReplies');
    const replySection = document.getElementById('adminReplySection');
    const modalImages = document.getElementById('modalImagesadmin');
    const replyText = document.getElementById('adminReplyText');
    const submitReply = document.getElementById('adminSubmitReply');
    const markSolved = document.getElementById('adminMarkSolved');

    

    let activeComplaintId = null;

    function updateStatsCounts(){
        document.getElementById('totalReceived').textContent = allComplaints.length;
        document.getElementById('adminPending').textContent = allComplaints.filter(c => c.status === 'Pending').length;
        document.getElementById('adminSolved').textContent = allComplaints.filter(c => c.status === 'Solved').length;
        document.getElementById('adminInprogress').textContent = allComplaints.filter(c => c.status === 'Inprogress').length;
    }

    function renderTable(){
        tableBody.innerHTML = '';
        const cat = categoryFilter.value;
        const limit = parseInt(showCount.value, 10);

        let filtered = allComplaints;
        if (cat) filtered = filtered.filter(c => c.status === cat);

        if (filtered.length === 0){
            tableBody.innerHTML = `<tr><td colspan="6" style="text-align:center;color:gray;padding:16px;">No complaints found</td></tr>`;
            return;
        }

        filtered.slice(0, limit).forEach(c => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${c.id}</td>
                <td>${escapeHtml(c.title || c.subject || '')}</td>
                <td>${escapeHtml(c.studentName || '—')}</td>
                <td>${escapeHtml(c.regNo || '—')}</td>
                <td><span class="status ${String(c.status).toLowerCase()}">${escapeHtml(c.status)}</span></td>
                <td>${escapeHtml(c.created_at)}</td>
                <td><a href="#" class="admin-view" data-id="${c.id}">View</a></td>
            `;
            tableBody.appendChild(tr);
        });
    }

    function openModal(id){
        activeComplaintId = id;
        modalId.textContent = id;
        modalSubject.textContent = '';
        modalStudent.textContent = '';
        modalRegNo.textContent = '';
        modalDate.textContent = '';
        modalStatus.textContent = '';
        modalDescription.textContent = '';

 

        modalReplies.innerHTML = '<div>Loading...</div>';

        // fetch full complaint + replies from admin endpoint
        fetch(`../php/get_complaint.php?id=${id}`)
        .then(r => r.json())
        .then(data => {
            if (data.status !== 'success') {
                modalReplies.innerHTML = `<div style="color:red;">${data.msg || 'Failed to load'}</div>`;
                return;
            }
            const c = data.complaint;
            modalSubject.textContent = c.title || c.subject || '';
            modalStudent.textContent = (c.studentName || c.student || c.student_name || '—');
            modalRegNo.textContent = (c.regNo || c.reg_no || '—');
            modalDate.textContent = c.created_at;
            modalStatus.textContent = c.status;
            modalDescription.textContent = c.description || c.subject || '';

            // Handle images (admin page is in /admin so uploads are one level up)
            if (modalImages) {
                modalImages.innerHTML = "";
                const images = c.images ? String(c.images).split(",") : [];
                if (images.length === 0 || (images.length === 1 && images[0] === "")) {
                    modalImages.innerHTML = "<div style='color:gray;'>No images attached.</div>";
                } else {
                    images.forEach(imgName => {
                        imgName = imgName.trim();
                        if (!imgName) return;
                        const imgElem = document.createElement('img');
                        imgElem.src = "../uploads/" + imgName;
                        imgElem.alt = "Complaint Image";
                        imgElem.style.maxWidth = "250px";
                        imgElem.style.marginRight = "8px";
                        imgElem.style.marginBottom = "8px";
                        modalImages.appendChild(imgElem);
                    });
                }
            }

            // replies
            modalReplies.innerHTML = '';
            if (!data.replies || data.replies.length === 0){
                modalReplies.innerHTML = `<div style="color:gray;">No replies yet.</div>`;
            } else {
                data.replies.forEach(r => {
                    // Determine the sender label: "You:" for admin, otherwise the student's name
                    const studentName = c.studentName || c.student || c.student_name || 'Student';
                    const senderLabel = (r.sender === 'admin') ? 'You' : studentName;
                    const el = document.createElement('div');
                    el.className = 'notif-item';
                    el.innerHTML = `<div class="notif-text"><strong>${escapeHtml(senderLabel)}:</strong> ${escapeHtml(r.message)}</div>
                                    <div class="notif-time">${escapeHtml(r.created_at)}</div>`;
                    modalReplies.appendChild(el);
                });
            }

            // reply area shown for inprogress
            replySection.style.display = (c.status === 'Inprogress' || c.status === 'Pending') ? 'block' : 'none';
            modal.classList.add('show');
            modal.setAttribute('aria-hidden', 'false');
        })
        .catch(err => {
            modalReplies.innerHTML = `<div style="color:red;">Network error</div>`;
        });
    }

    function closeModal(){
        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
        activeComplaintId = null;
        replyText.value = '';
    }

    // handle table click
    tableBody.addEventListener('click', e => {
        const btn = e.target.closest('.admin-view');
        if (!btn) return;
        e.preventDefault();
        openModal(btn.dataset.id);
    });

    if (modalClose) modalClose.addEventListener('click', closeModal);
    if (modal) modal.addEventListener('click', (ev) => {
        if (ev.target === modal) closeModal();
    });

    // send reply
    if (submitReply){
        submitReply.addEventListener('click', () => {
            const msg = replyText.value.trim();
            if (!msg || !activeComplaintId) return;

            const fd = new FormData();
            fd.append('complaint_id', activeComplaintId);
            fd.append('message', msg);

            fetch('../php/save_replyadmin.php', { method: 'POST', body: fd })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success'){
                    replyText.value = '';
                    openModal(activeComplaintId); // refresh replies
                } else {
                    alert('Error: ' + (data.msg || 'Failed to send'));
                }
            }).catch(() => alert('Network error'));
        });
    }

    // mark solved
    if (markSolved){
        markSolved.addEventListener('click', () => {
            if (!activeComplaintId) return;
            if (!confirm('Mark this complaint as Solved?')) return;

            const fd = new FormData();
            fd.append('complaint_id', activeComplaintId);

            fetch('../php/mark_solved.php', { method: 'POST', body: fd })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    // update local copy status
                    const idx = allComplaints.findIndex(x => x.id == activeComplaintId);
                    if (idx !== -1) { allComplaints[idx].status = 'Solved'; }
                    updateStatsCounts();
                    renderTable();
                    openModal(activeComplaintId);
                } else {
                    alert('Error: ' + (data.msg || 'Failed to update'));
                }
            }).catch(() => alert('Network error'));
        });
    }

    // helpers
    function escapeHtml(s) {
        if (s === null || s === undefined) return '';
        return String(s)
            .replace(/&/g,'&amp;')
            .replace(/</g,'&lt;')
            .replace(/>/g,'&gt;')
            .replace(/"/g,'&quot;')
            .replace(/'/g,'&#39;');
    }

    updateStatsCounts();
    renderTable();

    showCount.addEventListener('change', renderTable);
    categoryFilter.addEventListener('change', renderTable);

    // Mobile nav toggle
    const adminToggle = document.querySelector('.nav-toggle');
    const adminMobileNav = document.getElementById('adminMobileNav');

    if (adminToggle && adminMobileNav){
        adminToggle.addEventListener('click', () => {
            const expanded = adminToggle.getAttribute('aria-expanded') === 'true';
            adminToggle.setAttribute('aria-expanded', String(!expanded));
            const nowHidden = adminMobileNav.getAttribute('aria-hidden') === 'true';
            adminMobileNav.setAttribute('aria-hidden', String(!nowHidden));
            adminMobileNav.style.display = nowHidden ? 'block' : 'none';
        });
    }

    // Notification bell dropdown
    const adminNotifBell = document.getElementById('adminNotifBell');
    const adminNotifDropdown = document.getElementById('adminNotifDropdown');
    const adminNotifBadge = document.getElementById('adminNotifBadge');
    const adminNotifList = document.getElementById('adminNotifList');

    const adminNotifications = [
        {id:1, text:'New complaint received', time:'2 hours ago', viewed:false},
        {id:2, text:'Complaint status update required', time:'1 day ago', viewed:false},
        {id:3, text:'Complaint resolved successfully', time:'3 days ago', viewed:true},
        {id:4, text:'System maintenance scheduled', time:'5 days ago', viewed:true}
    ];

    function renderAdminNotifications(){
        adminNotifList.innerHTML = '';
        const unreadCount = adminNotifications.filter(n => !n.viewed).length;
        if (unreadCount > 0){
            adminNotifBadge.classList.add('show');
        } else {
            adminNotifBadge.classList.remove('show');
        }

        adminNotifications.forEach(notif => {
            const div = document.createElement('div');
            div.className = `notif-item ${notif.viewed ? '' : 'unread'}`;
            div.innerHTML = `
                <div class="notif-text">${notif.text}</div>
                <div style="display:flex;gap:8px;align-items:center">
                    <span class="notif-time">${notif.time}</span>
                    ${!notif.viewed ? '<span class="notif-dot"></span>' : ''}
                </div>
            `;
            div.addEventListener('click', () => {
                notif.viewed = true;
                renderAdminNotifications();
            });
            adminNotifList.appendChild(div);
        });
    }

    if (adminNotifBell && adminNotifDropdown){
        adminNotifBell.addEventListener('click', () => {
            const expanded = adminNotifBell.getAttribute('aria-expanded') === 'true';
            adminNotifBell.setAttribute('aria-expanded', String(!expanded));
            adminNotifDropdown.setAttribute('aria-hidden', String(expanded));
            adminNotifDropdown.classList.toggle('show');
            if (!expanded) renderAdminNotifications();
        });

        document.addEventListener('click', (e) => {
            if (!adminNotifBell.contains(e.target) && !adminNotifDropdown.contains(e.target)){
                adminNotifBell.setAttribute('aria-expanded', 'false');
                adminNotifDropdown.setAttribute('aria-hidden', 'true');
                adminNotifDropdown.classList.remove('show');
            }
        });
    }
});
</script>

</body>
</html>
