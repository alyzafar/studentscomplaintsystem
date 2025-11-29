console.clear();

/* ============================================================================
   STUDENT LOGIN
============================================================================ */
const form = document.getElementById('loginForm');
const regInput = document.getElementById('regNo');
const pwdInput = document.getElementById('password');
const alertEl = document.getElementById('errorAlert');

const regPattern = /^\d{4}-KIU-[A-Za-z]{2}\d{4}$/i;

function showError(msg){
    alertEl.textContent = msg;
    alertEl.classList.remove('hidden');
    alertEl.classList.add('show');
}

function hideError(){
    alertEl.textContent = '';
    alertEl.classList.remove('show');
    alertEl.classList.add('hidden');
}

if (form){
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        hideError();

        const reg = regInput.value.trim();
        const pwd = pwdInput.value.trim();

        if (!regPattern.test(reg)) {
            showError("Registration format must be: 2022-KIU-BS1234");
            return;
        }

        if (!pwd) {
            showError("Please enter your password.");
            return;
        }

        const fd = new FormData();
        fd.append("regNo", reg);
        fd.append("password", pwd);

        try {
            const res = await fetch("php/login.php", {
                method: "POST",
                body: fd
            });

            const data = await res.json();

            if (data.status === "error") {
                showError(data.msg);
            } else if (data.status === "success") {
                window.location.href = "dashboard.php";
            }

        } catch (err) {
            showError("Server error. Please try again.");
        }
    });
}

/* ============================================================================
   ADMIN LOGIN
============================================================================ */
const adminForm = document.getElementById('adminLoginForm');
const adminEmail = document.getElementById('adminEmail');
const adminPwd = document.getElementById('adminPassword');
const adminAlert = document.getElementById('adminErrorAlert');

function showAdminError(msg) {
    adminAlert.textContent = msg;
    adminAlert.classList.remove('hidden');
    adminAlert.classList.add('show');
}

function hideAdminError() {
    adminAlert.textContent = '';
    adminAlert.classList.remove('show');
    adminAlert.classList.add('hidden');
}

if (adminForm) {
    adminForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        hideAdminError();

        const email = adminEmail.value.trim();
        const pwd = adminPwd.value.trim();

        // Email validation
        if (!email || !email.includes("@") || !email.includes(".")) {
            showAdminError("Please enter a valid email address.");
            return;
        }

        if (!pwd) {
            showAdminError("Please enter your password.");
            return;
        }

        const fd = new FormData();
        fd.append("email", email);
        fd.append("password", pwd);

        try {
            const res = await fetch("../php/adminlogin.php", {
                method: "POST",
                body: fd
            });

            const data = await res.json();

            if (data.status === "error") {
                showAdminError(data.msg);
            } else if (data.status === "success") {
                window.location.href = "../admin/dashboard.php";
            }

        } catch (err) {
            showAdminError("Server error. Please try again.", err);
        }
    });
}


// Responsive nav toggle and small dashboard helpers
document.addEventListener('DOMContentLoaded', () => {
	const toggle = document.querySelector('.nav-toggle');
	const mobileNav = document.getElementById('mobileNav');

	if (toggle && mobileNav){
		toggle.addEventListener('click', () => {
			const expanded = toggle.getAttribute('aria-expanded') === 'true';
			toggle.setAttribute('aria-expanded', String(!expanded));
			const nowHidden = mobileNav.getAttribute('aria-hidden') === 'true';
			mobileNav.setAttribute('aria-hidden', String(!nowHidden));
			mobileNav.style.display = nowHidden ? 'block' : 'none';
		});
	}


	// Notification bell dropdown
	const notifBell = document.getElementById('notifBell');
	const notifDropdown = document.getElementById('notifDropdown');
	const notifBadge = document.getElementById('notifBadge');
	const notifList = document.getElementById('notifList');

	// Sample notifications with viewed status
	const notifications = [
		{id:1, text:'Your complaint has been received', time:'2 hours ago', viewed:false},
		{id:2, text:'Status update: Complaint #2022-KIU-BS2347-001 is in progress', time:'1 day ago', viewed:false},
		{id:3, text:'Complaint #2022-KIU-BS2347-002 has been resolved', time:'3 days ago', viewed:true},
		{id:4, text:'New complaint form available with more details', time:'5 days ago', viewed:true}
	];

	function renderNotifications(){
		notifList.innerHTML = '';
		const unreadCount = notifications.filter(n => !n.viewed).length;
		if (unreadCount > 0){
			notifBadge.classList.add('show');
		} else {
			notifBadge.classList.remove('show');
		}

		notifications.forEach(notif => {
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
				renderNotifications();
			});
			notifList.appendChild(div);
		});
	}

	if (notifBell && notifDropdown){
		notifBell.addEventListener('click', () => {
			const expanded = notifBell.getAttribute('aria-expanded') === 'true';
			notifBell.setAttribute('aria-expanded', String(!expanded));
			notifDropdown.setAttribute('aria-hidden', String(expanded));
			notifDropdown.classList.toggle('show');
			if (!expanded) renderNotifications();
		});

		document.addEventListener('click', (e) => {
			if (!notifBell.contains(e.target) && !notifDropdown.contains(e.target)){
				notifBell.setAttribute('aria-expanded', 'false');
				notifDropdown.setAttribute('aria-hidden', 'true');
				notifDropdown.classList.remove('show');
			}
		});
	}

});














// ===================== ABOUT US TEAM CARDS =====================
document.addEventListener('DOMContentLoaded', () => {
    const teamGrid = document.getElementById('teamGrid');
    const teamGrida = document.getElementById('teamGrida');

    // Stop execution if neither container exists
    if (!teamGrid && !teamGrida) return;

    const teamMembers = [
        {
            name: 'Muzaffar Ali',
            role: 'Full Stack Developer',
            reg: '2022-KIU-BS2347',
            image: './assets/images/team-1.jpg',
            imagea: '../assets/images/team-1.jpg',
            description: 'Specialized in web development and system architecture. Focused on creating scalable and user-friendly applications.'
        },
        {
            name: 'Attiullah',
            role: 'UI/UX Designer',
            reg: '2022-KIU-BS2331',
            image: './assets/images/team-2.jpg',
            imagea: '../assets/images/team-2.jpg',
            description: 'Creative designer with expertise in modern interface design. Committed to delivering beautiful and intuitive user experiences.'
        },
        {
            name: 'Muhammad Aqeel',
            role: 'Backend Developer',
            reg: '2022-KIU-BS2345',
            image: './assets/images/team-3.jpg',
            imagea: '../assets/images/team-3.jpg',
            description: 'Expert in database management and API development. Ensures robust and secure backend infrastructure for seamless operations.'
        },
    ];

    // Reusable function to create a member card
    function createCard(member, imgPath) {
        const card = document.createElement('div');
        card.className = 'team-card';
        card.innerHTML = `
            <img src="${imgPath}" alt="${member.name}" class="team-card-image">
            <h3 class="team-card-name">${member.name}</h3>
            <p class="team-card-role">${member.role}</p>
            <p class="team-card-reg">${member.reg}</p>
            <p class="team-card-description">${member.description}</p>
        `;
        return card;
    }

    teamMembers.forEach(member => {
        if (teamGrid) teamGrid.appendChild(createCard(member, member.image));
        if (teamGrida) teamGrida.appendChild(createCard(member, member.imagea));
    });
});



// ============ ADMIN DASHBOARD ============ (keeps demo behavior)
document.addEventListener('DOMContentLoaded', () => {
	const adminToggle = document.querySelector('.nav-toggle');
	const adminMobileNav = document.getElementById('adminMobileNav');
	const adminNameEl = document.getElementById('adminName');
	const adminAvatarEl = document.getElementById('adminAvatar');

	if (adminToggle && adminMobileNav){
		adminToggle.addEventListener('click', () => {
			const expanded = adminToggle.getAttribute('aria-expanded') === 'true';
			adminToggle.setAttribute('aria-expanded', String(!expanded));
			const nowHidden = adminMobileNav.getAttribute('aria-hidden') === 'true';
			adminMobileNav.setAttribute('aria-hidden', String(!nowHidden));
			adminMobileNav.style.display = nowHidden ? 'block' : 'none';
		});
	}

	if (adminNameEl){
		const name = adminNameEl.textContent.trim() || 'Administrator';
		adminNameEl.textContent = name;
		const welcomeEl = document.getElementById('welcomeAdminName');
		if (welcomeEl) welcomeEl.textContent = name;
		if (adminAvatarEl){
			const parts = name.split(' ').filter(Boolean);
			const initials = parts.length === 1 ? parts[0].slice(0,2).toUpperCase() : (parts[0][0]+parts[1][0]).toUpperCase();
			adminAvatarEl.textContent = initials;
		}
	}

	// Admin notification bell
	const adminNotifBell = document.getElementById('adminNotifBell');
	const adminNotifDropdown = document.getElementById('adminNotifDropdown');
	const adminNotifBadge = document.getElementById('adminNotifBadge');
	const adminNotifList = document.getElementById('adminNotifList');

	const adminNotifications = [
		{id:1, text:'New complaint from student in CS101', time:'1 hour ago', viewed:false},
		{id:2, text:'Complaint #C003 needs admin review', time:'3 hours ago', viewed:false},
		{id:3, text:'System update scheduled for tonight', time:'1 day ago', viewed:true}
	];

	function renderAdminNotifications(){
		if (!adminNotifList || !adminNotifBadge) return;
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