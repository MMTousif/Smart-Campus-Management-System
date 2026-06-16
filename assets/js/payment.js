/* =========================================
   Payment JavaScript
   Online / Offline Payment Validation
   ========================================= */

document.addEventListener("DOMContentLoaded", function () {
    initPaymentValidation();
    initPaymentMethodChange();
    initPaymentApproveReject();
});

/* Payment Method Change */
function initPaymentMethodChange() {
    const paymentMethod = document.getElementById("paymentMethod");

    if (!paymentMethod) return;

    paymentMethod.addEventListener("change", function () {
        const method = paymentMethod.value;

        if (method === "bkash" || method === "nagad" || method === "rocket") {
            showToast(`You selected ${method.toUpperCase()} payment method.`, "info");
        }

        if (method === "card") {
            showToast("Card payment gateway will open after backend integration.", "info");
        }
    });
}

/* Payment Form Validation */
function initPaymentValidation() {
    const paymentForms = document.querySelectorAll('form[action*="pay_fees"]');

    paymentForms.forEach(function (form) {
        form.addEventListener("submit", function (event) {
            const amountInput = form.querySelector('input[name="amount"]');
            const transactionInput = form.querySelector('input[name="transaction_id"]');
            const slipInput = form.querySelector('input[name="payment_slip"]');

            if (amountInput) {
                const amount = Number(amountInput.value);

                if (amount <= 0) {
                    event.preventDefault();
                    showToast("Payment amount must be greater than zero.", "error");
                    return;
                }

                if (amount > 100000) {
                    event.preventDefault();
                    showToast("Payment amount is too high. Please check again.", "warning");
                    return;
                }
            }

            if (transactionInput && transactionInput.value.trim().length < 5) {
                event.preventDefault();
                showToast("Please enter a valid transaction/slip number.", "error");
                return;
            }

            if (slipInput && slipInput.files.length > 0) {
                const file = slipInput.files[0];
                const allowedTypes = ["image/jpeg", "image/png", "application/pdf"];
                const maxSize = 5 * 1024 * 1024;

                if (!allowedTypes.includes(file.type)) {
                    event.preventDefault();
                    showToast("Only JPG, PNG or PDF payment slip allowed.", "error");
                    return;
                }

                if (file.size > maxSize) {
                    event.preventDefault();
                    showToast("Payment slip size must be less than 5MB.", "error");
                    return;
                }
            }

            showToast("Payment request submitted successfully.", "success");
        });
    });
}

/* Admin Payment Approve / Reject Demo */
function initPaymentApproveReject() {
    document.addEventListener("click", function (event) {
        const target = event.target;

        if (!target.classList.contains("small-btn")) return;

        const actionText = target.textContent.trim().toLowerCase();

        if (!actionText.includes("approve") && !actionText.includes("reject")) return;

        const row = target.closest("tr");
        const statusBadge = row?.querySelector(".status-badge");

        if (!statusBadge) return;

        if (actionText.includes("approve")) {
            statusBadge.textContent = "Verified";
            statusBadge.className = "status-badge active";
            showToast("Payment verified successfully.", "success");
        }

        if (actionText.includes("reject")) {
            statusBadge.textContent = "Rejected";
            statusBadge.className = "status-badge danger";
            showToast("Payment rejected.", "error");
        }
    });
}

/* Toast Fallback */
if (typeof showToast !== "function") {
    function showToast(message) {
        alert(message);
    }
}