<?php
session_start();
require_once "./php/config.php";

// ============= CHECK STUDENT COOKIE =============

// Cookie not present → redirect to login
if (!isset($_COOKIE['student'])) {
    header("Location: index.php");
    exit;
}

$cookieValue = $_COOKIE['student'];

if (strpos($cookieValue, "|") === false) {
    // Invalid cookie format → destroy
    setcookie("student", "", time() - 3600, "/");
    header("Location: index.php");
    exit;
}

list($studentID, $expireTime) = explode("|", $cookieValue);

// Expired cookie?
if (time() > (int)$expireTime) {
    setcookie("student", "", time() - 3600, "/");
    header("Location: index.php");
    exit;
}

// Check if student exists in database
$stmt = $conn->prepare("SELECT studentid, studentName, regNo FROM students WHERE studentid = ?");
$stmt->bind_param("i", $studentID);
$stmt->execute();
$result = $stmt->get_result();

// Student not found → destroy cookie & redirect
if ($result->num_rows === 0) {
    setcookie("student", "", time() - 3600, "/");
    header("Location: index.php");
    exit;
}

$student = $result->fetch_assoc();

// Save student name in variable
$studentName = $student['studentName'];   

$parts = explode(" ", trim($studentName));

if (count($parts) == 1) {
    // If only one name → take first 2 letters
    $initials = strtoupper(substr($parts[0], 0, 2));
} else {
    // If two+ names → first letter of first two words
    $initials = strtoupper($parts[0][0] . $parts[1][0]);
}

// =================== FETCH STUDENT COMPLAINTS ===================
$studentComplaints = [];
$stats = [
    "total" => 0,
    "pending" => 0,
    "solved" => 0,
    "inprogress" => 0
];

$stmt = $conn->prepare("SELECT * FROM complaints WHERE student_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $studentID);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $studentComplaints[] = $row;
}

// Update stats
$stats['total'] = count($studentComplaints);

foreach ($studentComplaints as $c) {
    if ($c['status'] === "Pending") $stats['pending']++;
    if ($c['status'] === "Solved") $stats['solved']++;
    if ($c['status'] === "Inprogress") $stats['inprogress']++;
}


?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Student Portal | Dashboard</title>
    <link rel="stylesheet" href="./assets/css/style.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
</head>
<body class="page-with-header">

    <header class="site-header" role="banner">
        <div class="container">
            <div class="logo">
                <div class="mark">SP</div>
                <div class="brand">Student Portal</div>
            </div>

            <nav class="nav-center" aria-label="Primary">
                <ul class="nav-links" role="menubar">
                    <li role="none"><a role="menuitem" href="dashboard.php">Dashboard</a></li>
                    <li role="none"><a role="menuitem" href="newcomplaint.php">New Complaint</a></li>
                    <li role="none"><a role="menuitem" href="aboutus.php">About Us</a></li>
                    <li role="none"><a role="menuitem" href="./php/logout.php">Log Out</a></li>
                </ul>
            </nav>

            <div class="profile">
                <div class="avatar" id="avatar"><?php echo $initials; ?></div>
                <div class="student-name" id="studentName"><?php echo htmlspecialchars($studentName); ?></div>

                
                <div class="notif-container">
                    <button class="notif-bell" id="notifBell" aria-label="Notifications" aria-expanded="false" aria-controls="notifDropdown">
                        <span class="material-icons" style="font-size:20px;">notifications</span>
                        <span class="notif-badge" id="notifBadge"></span>
                    </button>
                    <div class="notif-dropdown" id="notifDropdown" aria-hidden="true">
                        <div class="notif-header">Notifications</div>
                        <div class="notif-list" id="notifList">
                        </div>
                    </div>
                </div>

                <button class="nav-toggle" aria-expanded="false" aria-controls="mobileNav">
                    <span class="material-icons">menu</span>
                </button>
            </div>
        </div>

        <div id="mobileNav" class="nav-mobile" aria-hidden="true">
            <a href="dashboard.php">Dashboard</a>
            <a href="newcomplaint.php">New Complaint</a>
            <a href="aboutus.php">About Us</a>
            <a href="./php/logout.php">Log Out</a>
        </div>
    </header>

    <main class="dashboard-main" role="main">
        <section class="welcome-section">
            <h1>Welcome, <span id="welcomeName"><?php echo htmlspecialchars($studentName); ?></span></h1>
        </section>

        <section class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <span class="material-icons">description</span>
                </div>
                <div class="stat-content">
                    <div class="stat-value" id="totalComplaints"><?php echo $stats['total']; ?></div>
                    <div class="stat-label">Total Complaints</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <span class="material-icons">schedule</span>
                </div>
                <div class="stat-content">
                    <div class="stat-value" id="pendingComplaints"><?php echo $stats['pending']; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <span class="material-icons">check_circle</span>
                </div>
                <div class="stat-content">
                    <div class="stat-value" id="solvedComplaints"><?php echo $stats['solved']; ?></div>
                    <div class="stat-label">Solved</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <span class="material-icons">autorenew</span>
                </div>
                <div class="stat-content">
                    <div class="stat-value" id="inprogressComplaints"><?php echo $stats['inprogress']; ?></div>
                    <div class="stat-label">In Progress</div>
                </div>
            </div>
        </section>

        <section class="filters-section">
            <div class="filter-group">
                <label for="showCount">Show:</label>
                <select id="showCount">
                    <option value="25" selected>25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="categoryFilter">Category:</label>
                <select id="categoryFilter">
                    <option value="">All</option>
                    <option value="Pending">Pending</option>
                    <option value="Solved">Solved</option>
                    <option value="Inprogress">In Progress</option>
                </select>
            </div>
        </section>

        <section class="table-section">
            <div class="table-wrapper">
                <table class="complaints-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Course</th>
                            <th>Concerned To</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                   <tbody id="complaintTableBody"></tbody>
                </table>
            </div>
        </section>
    </main>

    <div id="complaintModal" class="modal-overlay" aria-hidden="true">
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
            <header class="modal-header">
                <h2 id="modalTitle">Complaint Details</h2>
                <button class="modal-close" id="modalClose" aria-label="Close">
                    <span class="material-icons">close</span>
                </button>
            </header>
            <div class="modal-body">
                <div class="complaint-meta">
                    <div><strong>ID:</strong> <span id="modalId"></span></div>
                    <div><strong>Subject:</strong> <span id="modalSubject"></span></div>
                    <div><strong>Courese:</strong> <span id="modalCourse"></span></div>
                    <div><strong>Concerned To:</strong> <span id="modalConcerned"></span></div>
                    <div><strong>Created:</strong> <span id="modalDate"></span></div>
                    <div><strong>Status:</strong> <span id="modalStatus"></span></div>
                </div>
                <div class="complaint-replies">
                    <h3>Description</h3> 
                    <div class="notif-item">
                            <div class="notif-text" id="modelDescription"></div>
                            <div class="notif-time" id="modelTime"></div>
                    </div>

                    <div class="img-gallery" style="margin-top:16px;">
                        <h3>Attached Images</h3>
                        <div id="modalImages"></div>
                    </div>
                </div>

                <div class="complaint-replies">
                    <h3>Replies</h3>
                    <div id="modalReplies">
                    </div>
                </div>

                <div id="replySection" class="reply-section">
                    <h3>Your Reply</h3>
                    <textarea id="replyText" placeholder="Write your reply..." rows="4"></textarea>
                    <div style="text-align:right;margin-top:8px">
                        <button id="submitReply" class="btn-primary">Send Reply</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
const allComplaints = <?php echo json_encode($studentComplaints); ?>;
</script>
 <script src="./assets/js/main.js"></script>

 <script>
    const studentID = <?php echo json_encode($studentID); ?>;
    console.log("Student ID:", studentID);
</script>


<script>
    /* ============================================================================
   DASHBOARD PAGE (DYNAMIC DB COMPLAINTS)
============================================================================ */
document.addEventListener("DOMContentLoaded", () => {

    const complaintTableBody = document.getElementById("complaintTableBody");
    const showCountSelect = document.getElementById("showCount");
    const categoryFilter = document.getElementById("categoryFilter");

    /* ========= UPDATE STATS ========= */
    function updateStats(){
        document.getElementById('totalComplaints').textContent = allComplaints.length;
        document.getElementById('pendingComplaints').textContent = allComplaints.filter(c => c.status === 'Pending').length;
        document.getElementById('solvedComplaints').textContent = allComplaints.filter(c => c.status === 'Solved').length;
        document.getElementById('inprogressComplaints').textContent = allComplaints.filter(c => c.status === 'Inprogress').length;
    }

    /* ========= RENDER TABLE ========= */
    function renderTable(){
        complaintTableBody.innerHTML = "";

        const category = categoryFilter.value;
        const limit = parseInt(showCountSelect.value);

        let filtered = allComplaints;

        if (category) {
            filtered = allComplaints.filter(c => c.status === category);
        }

        if (filtered.length === 0){
            complaintTableBody.innerHTML = `
                <tr>
                    <td colspan="7" style="text-align:center; padding:15px; color:gray;">
                        No complaints found!
                    </td>
                </tr>
            `;
            return;
        }

        filtered.slice(0, limit).forEach(c => {
            const tr = document.createElement("tr");
            tr.innerHTML = `
                <td>${c.id}</td>
                <td>${c.title}</td>
                <td>${c.course}</td>
                <td>${c.concerned}</td>
                <td><span class="status ${c.status.toLowerCase()}">${c.status}</span></td>
                <td>${c.created_at}</td>
                <td><a href="#" class="view-btn" data-id="${c.id}">View</a></td>
            `;
            complaintTableBody.appendChild(tr);
        });
    }

    /* ========= MODAL HANDLING ========= */
    const modalOverlay = document.getElementById("complaintModal");
    const modalClose = document.getElementById("modalClose");

    const modalId = document.getElementById("modalId");
    const modalSubject = document.getElementById("modalSubject");
    const modalDate = document.getElementById("modalDate");
    const modalStatus = document.getElementById("modalStatus");
    const modalReplies = document.getElementById("modalReplies");
    const modelDescription = document.getElementById("modelDescription");
    const modelTime = document.getElementById("modelTime");
    const modalCourse = document.getElementById("modalCourse");
    const modalConcerned = document.getElementById("modalConcerned");
     const modalImages = document.getElementById("modalImages");
    const replySection = document.getElementById("replySection");
    const replyText = document.getElementById("replyText");
    const submitReply = document.getElementById("submitReply");

    let activeComplaintId = null;

    function openComplaintModal(id) {
        const c = allComplaints.find(x => x.id == id);
        if (!c) return;

        activeComplaintId = id;

        modalId.textContent = c.id;
        modalSubject.textContent = c.title;
        modalDate.textContent = c.created_at;
        modalStatus.textContent = c.status;
        modalConcerned.textContent = c.concerned;
        modalCourse.textContent = c.course;
        modelDescription.textContent = c.description;
        modelTime.textContent = c.created_at;
        // Handle images
        modalImages.innerHTML = "";
        const images = c.images ? c.images.split(",") : [];
 
        if(images.length === 0){
            modalImages.innerHTML = "<div style='color:gray;'>No images attached.</div>";
        } else {
            images.forEach(imgName => {
                const imgElem = document.createElement("img");
                imgElem.src = "uploads/" + imgName;
                imgElem.alt = "Complaint Image";
                imgElem.style.maxWidth = "250px";
                imgElem.style.marginRight = "8px";
                modalImages.appendChild(imgElem);
            });
        }

        

        modalReplies.innerHTML = "<div>Loading...</div>";

        fetch("php/get_complaint.php?id=" + id)
        .then(res => res.json())
        .then(data => {
            modalReplies.innerHTML = "";

            if (!data.replies || data.replies.length === 0){
                modalReplies.innerHTML = `<div style="color:gray;">No replies yet.</div>`;
            } else {
                data.replies.forEach(r => {
                    // Determine the sender label: "You:" for student, otherwise the concerned person's name
                    const senderLabel = (r.sender === 'student') ? 'You' : (c.concerned || 'Admin');
                    modalReplies.innerHTML += `
                        <div class="notif-item">
                            <div class="notif-text"><strong>${senderLabel}:</strong> ${r.message}</div>
                            <div class="notif-time">${r.created_at}</div>
                        </div>
                    `;
                });
            }
        });

        replySection.style.display = (c.status === "Inprogress") ? "block" : "none";

        modalOverlay.classList.add("show");
        modalOverlay.setAttribute("aria-hidden", "false");
    }

    function closeComplaintModal(){
        modalOverlay.classList.remove("show");
        modalOverlay.setAttribute("aria-hidden", "true");
    }

    complaintTableBody.addEventListener("click", (e) => {
        const btn = e.target.closest(".view-btn");
        if (!btn) return;
        e.preventDefault();
        openComplaintModal(btn.getAttribute("data-id"));
    });

    if (modalClose) modalClose.addEventListener("click", closeComplaintModal);
    if (modalOverlay) modalOverlay.addEventListener("click", (e) => {
        if (e.target === modalOverlay) closeComplaintModal();
    });

    /* ========= SUBMIT REPLY ========= */
    if (submitReply){
        submitReply.addEventListener("click", () => {
            const text = replyText.value.trim();
            if (!text || !activeComplaintId) return;

            const fd = new FormData();
            fd.append("complaint_id", activeComplaintId);
            fd.append("student_id", studentID);
            fd.append("message", text);

            fetch("php/save_reply.php", {
                method: "POST",
                body: fd
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === "success"){
                    replyText.value = "";
                    openComplaintModal(activeComplaintId);
                } else {
                    alert("Error: " + data.msg);
                }
            });
        });
    }

    updateStats();
    renderTable();

    if (showCountSelect) showCountSelect.addEventListener("change", renderTable);
    if (categoryFilter) categoryFilter.addEventListener("change", renderTable);
});


</script>
   

</body>
</html>