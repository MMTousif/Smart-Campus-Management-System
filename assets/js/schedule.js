/* =========================================
   Schedule JavaScript
   AI Schedule / Conflict Checking Demo
   ========================================= */

document.addEventListener("DOMContentLoaded", function () {
    initScheduleValidation();
    initAIScheduleButton();
    initScheduleDownloadDemo();
});

/* Schedule Form Validation */
function initScheduleValidation() {
    const scheduleForms = document.querySelectorAll('form[action*="schedule"]');

    scheduleForms.forEach(function (form) {
        form.addEventListener("submit", function (event) {
            const startTime = form.querySelector('input[name="start_time"]');
            const endTime = form.querySelector('input[name="end_time"]');

            if (startTime && endTime && startTime.value >= endTime.value) {
                event.preventDefault();
                showToast("Schedule end time must be greater than start time.", "error");
                return;
            }

            const reason = form.querySelector('textarea[name="reason"]');

            if (reason && reason.value.trim().length < 10) {
                event.preventDefault();
                showToast("Please write a valid reason.", "error");
                return;
            }

            showToast("Schedule request submitted successfully.", "success");
        });
    });
}

/* AI Schedule Generate Demo */
function initAIScheduleButton() {
    const buttons = document.querySelectorAll(".auth-btn");

    buttons.forEach(function (button) {
        const buttonText = button.textContent.toLowerCase();

        if (!buttonText.includes("generate ai schedule")) return;

        button.addEventListener("click", function () {
            const aiBox = button.closest(".dashboard-box");
            const qrCamera = aiBox?.querySelector(".qr-camera");

            if (!qrCamera) return;

            button.disabled = true;
            button.textContent = "Generating...";

            qrCamera.innerHTML = `
                <i class="fa-solid fa-spinner fa-spin"></i>
                <p>AI is checking room, faculty and time conflicts...</p>
            `;

            setTimeout(function () {
                qrCamera.innerHTML = `
                    <i class="fa-solid fa-circle-check"></i>
                    <p>Conflict-free schedule generated successfully.</p>
                `;

                button.disabled = false;
                button.innerHTML = `<i class="fa-solid fa-wand-magic-sparkles"></i> Generate AI Schedule`;

                showToast("AI schedule generated successfully.", "success");
            }, 2500);
        });
    });
}

/* Download Demo */
function initScheduleDownloadDemo() {
    const buttons = document.querySelectorAll(".small-btn");

    buttons.forEach(function (button) {
        const text = button.textContent.toLowerCase();

        if (!text.includes("download") && !text.includes("export")) return;

        button.addEventListener("click", function () {
            showToast("Schedule download will be available after backend connection.", "info");
        });
    });
}

/* Toast Fallback */
if (typeof showToast !== "function") {
    function showToast(message) {
        alert(message);
    }
}