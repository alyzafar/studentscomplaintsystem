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
$regNo = $student['regNo'];   

$parts = explode(" ", trim($studentName));

if (count($parts) == 1) {
    // If only one name → take first 2 letters
    $initials = strtoupper(substr($parts[0], 0, 2));
} else {
    // If two+ names → first letter of first two words
    $initials = strtoupper($parts[0][0] . $parts[1][0]);
}


// Fetch all admins
$admins = [];
$courses = [];

$adminStmt = $conn->prepare("SELECT adminid, adminName, courese FROM admin");
$adminStmt->execute();
$adminResult = $adminStmt->get_result();

while ($row = $adminResult->fetch_assoc()) {
    $admins[] = $row;
    if (!in_array($row['courese'], $courses)) {
        $courses[] = $row['courese']; // unique courses
    }
}

?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Student Portal | New Complaint</title>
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
        <section style="max-width:900px;margin:0 auto;">
            <div style="background:var(--bg-secondary);border-radius:var(--radius-lg);padding:28px;box-shadow: var(--shadow-sm);border:1px solid var(--border-light);">
                <h1 style="font-size:24px;font-weight:600;color:var(--text-primary);margin-bottom:24px;">New Complaint</h1>
                <form id="newComplaintForm" enctype="multipart/form-data" autocomplete="off" novalidate>
                    <div style="display:flex;gap:16px;flex-wrap:wrap;margin-bottom:18px;">
                        <div style="flex:1;min-width:220px;">
                            <label for="ncStudentName">Student Name</label>
                            <input type="text" id="ncStudentName" name="studentName" value="<?php echo htmlspecialchars($studentName); ?>" readonly>
                        </div>
                        <div style="flex:1;min-width:220px;">
                            <label for="ncRegNo">Registration Number</label>
                            <input type="text" id="ncRegNo" name="regNo" value="<?php echo htmlspecialchars($regNo); ?>" readonly>
                            <input type="hidden" id="stid" name="student_id" value="<?php echo htmlspecialchars($studentID); ?>" style="display:none;">
                        </div>
                    </div>

                    <div style="margin-bottom:18px;">
                        <label for="complaintTitle">Complaint Title *</label>
                        <input type="text" id="complaintTitle" name="title" placeholder="Enter a short title" required>
                    </div>

                    <div style="display:flex;gap:16px;flex-wrap:wrap;margin-bottom:18px;">
                        <div style="flex:1;min-width:220px;">
                            <label for="activeCourse">Active Course *</label>
                            <select id="activeCourse" name="course" required>
    <option value="">Select a course</option>
    <?php foreach($courses as $course): ?>
        <option value="<?php echo htmlspecialchars($course); ?>"><?php echo htmlspecialchars($course); ?></option>
    <?php endforeach; ?>
</select>

                        </div>
                        <div style="flex:1;min-width:220px;display:none;" id="otherCourseWrap">
                            <label for="otherCourse">Please Specify Course</label>
                            <input type="text" id="otherCourse" name="otherCourse" placeholder="Enter course name">
                        </div>

                        <div style="flex:1;min-width:220px;">
                            <label for="concernedPerson">Concerned Teacher / Person *</label>
                           <select id="concernedPerson" name="concerned" required>
    <option value="">Select person</option>
    <?php foreach($admins as $admin): ?>
        <option value="<?php echo htmlspecialchars($admin['adminName']); ?>"><?php echo htmlspecialchars($admin['adminName']); ?></option>
    <?php endforeach; ?>
</select>

                        </div>
                    </div>

                    <div style="margin-bottom:18px;">
                        <label for="complaintDesc">Description *</label>
                        <textarea id="complaintDesc" name="description" placeholder="Describe the issue in detail..." required></textarea>
                    </div>

                    <div style="margin-bottom:24px;">
                        <label>Attach Image</label>
                        <input type="file" id="images" name="image" accept="image/*">
                        <div id="imagePreviews" class="image-previews"></div>
                        <div id="imageError" style="color:var(--danger);font-size:13px;margin-top:8px;display:none;">You can upload up to 3 images only.</div>
                    </div>

                    <div style="display:flex;justify-content:flex-end;gap:12px;padding-top:8px;">
                        <button type="reset">Reset</button>
                        <button type="submit" id="ncSubmit" class="btn-primary" style="padding:10px 24px;">Submit Complaint</button>
                    </div>
                </form>
            </div>
        </section>
    </main>

    <script>const studentID = document.getElementById('stid') ? document.getElementById('stid').value : null;
 console.log("Student ID:", studentID);
    // ===================== NEW COMPLAINT PAGE HANDLERS =====================
document.addEventListener('DOMContentLoaded', () => {
	const ncForm = document.getElementById('newComplaintForm');
	const ncStudent = document.getElementById('ncStudentName');
	const ncReg = document.getElementById('ncRegNo');
	const courseSelect = document.getElementById('activeCourse');
	const otherWrap = document.getElementById('otherCourseWrap');
	const otherInput = document.getElementById('otherCourse');
	const imagesInput = document.getElementById('images');
	const imagePreviews = document.getElementById('imagePreviews');
	const imageError = document.getElementById('imageError');

	// Create or get an alert element like login has
	let ncAlert = document.getElementById('ncErrorAlert');
	if (!ncAlert && ncForm) {
		ncAlert = document.createElement('div');
		ncAlert.id = 'ncErrorAlert';
		ncAlert.className = 'alert hidden';
		ncAlert.setAttribute('role','alert');
		ncForm.insertBefore(ncAlert, ncForm.firstChild);
	}

	function showNcError(msg){
		if (!ncAlert) { alert(msg); return; }
		ncAlert.textContent = msg;
		ncAlert.classList.remove('hidden');
		ncAlert.classList.add('show');
	}

	function hideNcError(){
		if (!ncAlert) return;
		ncAlert.textContent = '';
		ncAlert.classList.remove('show');
		ncAlert.classList.add('hidden');
	}

	// Prefill student info (should be server-rendered)
	if (ncStudent) ncStudent.value = document.getElementById('studentName') ? document.getElementById('studentName').textContent.trim() : 'John Doe';
	if (ncReg) ncReg.value = document.getElementById('ncRegNo') ? document.getElementById('ncRegNo').value : (document.getElementById('studentName') ? document.getElementById('studentName').textContent.trim() : '2022-KIU-BS2347');

	if (courseSelect){
		courseSelect.addEventListener('change', () =>{
			if (courseSelect.value === 'Other'){
				otherWrap.style.display = 'block';
				otherInput.required = true;
			} else {
				otherWrap.style.display = 'none';
				otherInput.required = false;
			}
		});
	}

	function clearPreviews(){
		while(imagePreviews && imagePreviews.firstChild) imagePreviews.removeChild(imagePreviews.firstChild);
	}

if (imagesInput) {
    imagesInput.addEventListener('change', () => {

        const file = imagesInput.files[0];

        if (!file) {
            clearPreviews();
            return;
        }

        clearPreviews();

        const slot = document.createElement('div');
        slot.className = 'slot';

        const img = document.createElement('img');
        img.src = URL.createObjectURL(file);
        img.onload = () => URL.revokeObjectURL(img.src);

        slot.appendChild(img);
        imagePreviews.appendChild(slot);
    });
}


	if (ncForm){
		ncForm.addEventListener('submit', async (e) =>{
			e.preventDefault();
			hideNcError();

			const title = (document.getElementById('complaintTitle') || {}).value?.trim() || '';
			const desc = (document.getElementById('complaintDesc') || {}).value?.trim() || '';
			const concerned = (document.getElementById('concernedPerson') || {}).value || '';
			const course = courseSelect ? (courseSelect.value === 'Other' ? (otherInput.value.trim() || '') : courseSelect.value) : '';
			const files = imagesInput ? Array.from(imagesInput.files || []) : [];

			// client-side validation
			if (!title || !desc || !course || !concerned){
				showNcError('Please fill required fields (title, course, concerned person, and description).');
				return;
			}

			if (files.length > 3){
				showNcError('You can upload up to 3 images only.');
				return;
			}

			// studentID must be present in page (rendered by server)
			if (typeof studentID === 'undefined' || !studentID) {
				showNcError(`Student identity missing. Please login again ${studentID} & Type of student ID:  ${typeof(studentID)}`);
				return;
			}

			// Prepare FormData (ncForm has file inputs)
			const fd = new FormData(ncForm);
            // alert("Student ID being sent: " + studentID);
			// ensure student id is appended (server will verify cookie)
			fd.append('student_id', studentID);

			// send to server
			try {
				const res = await fetch('php/save_complaint.php', {
					method: 'POST',
					body: fd
				});
				const data = await res.json();

				if (!data || data.status !== 'success') {
					showNcError(data?.msg || 'Server error saving complaint.');
					return;
				}

				// success
				alert('Complaint submitted successfully.');
				window.location.href = 'dashboard.php';
				ncForm.reset();
				clearPreviews();
				if (otherWrap) otherWrap.style.display = 'none';

				// Optionally redirect to dashboard or open newly created complaint
			} catch (err) {
				console.error(err);
				showNcError("Server Error: " + err);
			}
		});
	}
});
</script>
</body>
</html>