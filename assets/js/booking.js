/* =========================================
   Resource Booking JavaScript
   ========================================= */

document.addEventListener("DOMContentLoaded", function () {
    initBookingDate();
    initBookingValidation();
    initResourceTypeChange();
});

/* Minimum Booking Date Today */
function initBookingDate() {
    const bookingDate = document.getElementById("bookingDate");

    if (!bookingDate) return;

    const today = new Date().toISOString().split("T")[0];
    bookingDate.setAttribute("min", today);
}

/* Resource Type Wise Resource Name */
function initResourceTypeChange() {
    const resourceType = document.getElementById("resourceType");
    const resourceName = document.getElementById("resourceName");

    if (!resourceType || !resourceName) return;

    const resourceOptions = {
        "Classroom": ["Room 301", "Room 405", "Room 501"],
        "Computer Lab": ["Computer Lab 1", "Computer Lab 2", "Networking Lab"],
        "Seminar Hall": ["Seminar Hall A", "Seminar Hall B"],
        "Projector": ["Projector 01", "Projector 02"],
        "Equipment": ["Laptop Set", "Sound System", "Camera"]
    };

    resourceType.addEventListener("change", function () {
        const selectedType = resourceType.value;
        const options = resourceOptions[selectedType] || [];

        resourceName.innerHTML = `<option value="">Select Resource</option>`;

        options.forEach(function (item) {
            const option = document.createElement("option");
            option.value = item;
            option.textContent = item;
            resourceName.appendChild(option);
        });
    });
}

/* Booking Form Validation */
function initBookingValidation() {
    const bookingForm = document.querySelector('form[action*="book_resource"]');

    if (!bookingForm) return;

    bookingForm.addEventListener("submit", function (event) {
        const bookingDate = document.getElementById("bookingDate");
        const startTime = document.getElementById("startTime");
        const endTime = document.getElementById("endTime");
        const purpose = document.getElementById("purpose");

        if (!bookingDate.value || !startTime.value || !endTime.value) {
            event.preventDefault();
            showToast("Please select booking date and time.", "error");
            return;
        }

        if (startTime.value >= endTime.value) {
            event.preventDefault();
            showToast("End time must be greater than start time.", "error");
            return;
        }

        if (purpose && purpose.value.trim().length < 10) {
            event.preventDefault();
            showToast("Purpose must be at least 10 characters.", "error");
            return;
        }

        showToast("Booking request submitted successfully.", "success");
    });
}

/* Toast Fallback */
if (typeof showToast !== "function") {
    function showToast(message) {
        alert(message);
    }
}