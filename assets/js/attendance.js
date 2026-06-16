/* =========================================
   Attendance JavaScript
   QR / Manual Attendance
   ========================================= */

document.addEventListener("DOMContentLoaded", function () {
    initAttendanceDate();
    initQRScannerDemo();
    initAttendanceFormValidation();
});

/* Auto Set Today's Date */
function initAttendanceDate() {
    const attendanceDate = document.getElementById("attendanceDate");

    if (!attendanceDate) return;

    const today = new Date().toISOString().split("T")[0];
    attendanceDate.value = today;
}

let qrStream = null;

/* QR Scanner Camera Button */
function initQRScannerDemo() {
    const qrButtons = document.querySelectorAll(".qr-box .auth-btn");

    qrButtons.forEach(function (button) {
        const buttonText = button.textContent.toLowerCase();

        if (!buttonText.includes("qr")) return;

        button.addEventListener("click", function () {
            const qrCamera = document.querySelector(".qr-camera");

            if (!qrCamera) return;

            if (qrCamera.dataset.active === "true") {
                stopQRScanner();
                return;
            }

            qrCamera.innerHTML = `
                <video id="qrVideo" autoplay playsinline muted></video>
                <div class="qr-camera-overlay">
                    <p>Starting camera...</p>
                </div>
            `;

            button.innerHTML = `<i class="fa-solid fa-stop"></i> Stop QR Scanner`;
            button.classList.add("scanner-active");

            navigator.mediaDevices.getUserMedia({
                video: { facingMode: "environment" },
                audio: false
            })
            .then(function (stream) {
                qrStream = stream;
                const video = document.getElementById("qrVideo");

                if (video) {
                    video.srcObject = stream;
                    video.onloadedmetadata = function () {
                        video.play();
                    };
                }

                qrCamera.dataset.active = "true";
                const overlay = qrCamera.querySelector(".qr-camera-overlay p");
                if (overlay) {
                    overlay.textContent = "Camera is running. Point at your QR code.";
                }
            })
            .catch(function (error) {
                qrCamera.innerHTML = `
                    <i class="fa-solid fa-camera"></i>
                    <p>Unable to access camera.</p>
                `;
                button.innerHTML = `<i class="fa-solid fa-qrcode"></i> Start QR Scanner`;
                button.classList.remove("scanner-active");
                showToast("Camera access denied or not supported: " + error.message, "error");
            });
        });
    });
}

function stopQRScanner() {
    const qrCamera = document.querySelector(".qr-camera");
    const qrButton = document.querySelector(".qr-box .auth-btn");

    if (qrStream) {
        qrStream.getTracks().forEach(function (track) {
            track.stop();
        });
        qrStream = null;
    }

    if (qrCamera) {
        qrCamera.dataset.active = "false";
        qrCamera.innerHTML = `
            <i class="fa-solid fa-camera"></i>
            <p>QR Scanner Preview</p>
        `;
    }

    if (qrButton) {
        qrButton.innerHTML = `<i class="fa-solid fa-qrcode"></i> Start QR Scanner`;
        qrButton.classList.remove("scanner-active");
    }
}

/* Manual Attendance Form Validation */
function initAttendanceFormValidation() {
    const attendanceForms = document.querySelectorAll('form[action*="attendance"]');

    attendanceForms.forEach(function (form) {
        form.addEventListener("submit", function (event) {
            const requiredFields = form.querySelectorAll("[required]");

            for (let field of requiredFields) {
                if (field.value.trim() === "") {
                    event.preventDefault();
                    showToast("Please fill all required attendance fields.", "error");
                    field.focus();
                    return;
                }
            }

            const classCode = document.getElementById("classCode");

            if (classCode && classCode.value.trim().length < 4) {
                event.preventDefault();
                showToast("Class attendance code must be at least 4 characters.", "error");
                classCode.focus();
                return;
            }

            showToast("Attendance form submitted successfully.", "success");
        });
    });
}

/* Approve Attendance Demo */
document.addEventListener("click", function (event) {
    const target = event.target;

    if (!target.classList.contains("small-btn")) return;

    const text = target.textContent.trim().toLowerCase();

    if (text.includes("approve")) {
        const row = target.closest("tr");

        if (!row) return;

        const statusBadge = row.querySelector(".status-badge");

        if (statusBadge) {
            statusBadge.textContent = "Verified";
            statusBadge.className = "status-badge active";
        }

        showToast("Attendance verified successfully.", "success");
    }
});

/* Toast Fallback */
if (typeof showToast !== "function") {
    function showToast(message) {
        alert(message);
    }
}