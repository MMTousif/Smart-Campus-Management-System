/* =========================================
   Smart Campus Management System
   Main JavaScript
   ========================================= */

document.addEventListener("DOMContentLoaded", function () {
    initSidebarToggle();
    initActiveSidebarLink();
    initNotificationClick();
    initSearchBox();
    initTableActionButtons();
});

/* Sidebar Toggle for Mobile */
function initSidebarToggle() {
    const menuToggle = document.querySelector(".menu-toggle");
    const sidebar = document.querySelector(".sidebar");

    if (!menuToggle || !sidebar) return;

    menuToggle.addEventListener("click", function () {
        sidebar.classList.toggle("active");
    });

    document.addEventListener("click", function (event) {
        const isClickInsideSidebar = sidebar.contains(event.target);
        const isClickOnToggle = menuToggle.contains(event.target);

        if (!isClickInsideSidebar && !isClickOnToggle && window.innerWidth <= 992) {
            sidebar.classList.remove("active");
        }
    });
}

/* Auto Active Sidebar Link */
function initActiveSidebarLink() {
    const currentPage = window.location.pathname.split("/").pop();
    const sidebarLinks = document.querySelectorAll(".sidebar-menu a");

    sidebarLinks.forEach(function (link) {
        const linkPage = link.getAttribute("href")?.split("/").pop();

        if (linkPage === currentPage) {
            sidebarLinks.forEach(item => item.classList.remove("active"));
            link.classList.add("active");
        }
    });
}

/* Notification Icon Click */
function initNotificationClick() {
    const notificationIcon = document.querySelector(".notification-icon");

    if (!notificationIcon) return;

    notificationIcon.addEventListener("click", function () {
        showToast("You have new notifications.", "info");
    });
}

/* Search Box */
function initSearchBox() {
    const searchInputs = document.querySelectorAll(".search-box input");

    searchInputs.forEach(function (input) {
        input.addEventListener("input", function () {
            const searchText = input.value.toLowerCase();
            const rows = document.querySelectorAll(".data-table tbody tr");

            rows.forEach(function (row) {
                const rowText = row.textContent.toLowerCase();

                if (rowText.includes(searchText)) {
                    row.style.display = "";
                } else {
                    row.style.display = "none";
                }
            });
        });
    });
}

/* Table Button Demo Actions */
function initTableActionButtons() {
    document.addEventListener("click", function (event) {
        const target = event.target;

        if (!target.classList.contains("small-btn")) return;

        const actionText = target.textContent.trim().toLowerCase();

        if (actionText.includes("delete") || actionText.includes("reject")) {
            const confirmAction = confirm("Are you sure you want to continue?");

            if (!confirmAction) return;

            const row = target.closest("tr");

            if (row) {
                row.remove();
                showToast("Action completed successfully.", "success");
            }
        }

        if (actionText.includes("approve")) {
            const row = target.closest("tr");
            const statusBadge = row?.querySelector(".status-badge");

            if (statusBadge) {
                statusBadge.textContent = "Approved";
                statusBadge.className = "status-badge active";
            }

            showToast("Approved successfully.", "success");
        }

        if (actionText.includes("edit")) {
            showToast("Edit feature will connect with backend later.", "info");
        }

        if (actionText.includes("download") || actionText.includes("export")) {
            showToast("Download feature will be added with backend report generation.", "info");
        }
    });
}

/* Toast Message */
function showToast(message, type = "success") {
    const oldToast = document.querySelector(".custom-toast");

    if (oldToast) {
        oldToast.remove();
    }

    const toast = document.createElement("div");
    toast.className = `custom-toast ${type}`;
    toast.textContent = message;

    document.body.appendChild(toast);

    setTimeout(function () {
        toast.classList.add("show");
    }, 100);

    setTimeout(function () {
        toast.classList.remove("show");

        setTimeout(function () {
            toast.remove();
        }, 300);
    }, 3000);
}

/* Add Toast CSS Dynamically */
const toastStyle = document.createElement("style");

toastStyle.innerHTML = `
.custom-toast {
    position: fixed;
    right: 25px;
    bottom: 25px;
    background: #2563eb;
    color: #ffffff;
    padding: 14px 20px;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 700;
    box-shadow: 0 10px 30px rgba(15, 23, 42, 0.2);
    transform: translateY(20px);
    opacity: 0;
    transition: all 0.3s ease;
    z-index: 9999;
}

.custom-toast.show {
    transform: translateY(0);
    opacity: 1;
}

.custom-toast.success {
    background: #16a34a;
}

.custom-toast.error {
    background: #dc2626;
}

.custom-toast.info {
    background: #2563eb;
}

.custom-toast.warning {
    background: #f59e0b;
}
`;

document.head.appendChild(toastStyle);