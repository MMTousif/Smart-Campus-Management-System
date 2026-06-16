/* =========================================
   API Helper JavaScript
   Frontend to PHP Backend Connection
   ========================================= */

/*
   Ei file ta backend PHP API connect korar jonno.
   Example:
   apiPost("../../backend/auth/login.php", formData)
*/

const API_CONFIG = {
    baseUrl: "",
    headers: {
        "X-Requested-With": "XMLHttpRequest"
    }
};

/* POST Request */
async function apiPost(url, data = {}) {
    try {
        const response = await fetch(url, {
            method: "POST",
            headers: API_CONFIG.headers,
            body: data
        });

        if (!response.ok) {
            throw new Error("Network response was not ok.");
        }

        return await response.json();

    } catch (error) {
        console.error("API POST Error:", error);
        showToast("Server connection failed.", "error");
        return null;
    }
}

/* GET Request */
async function apiGet(url) {
    try {
        const response = await fetch(url, {
            method: "GET",
            headers: API_CONFIG.headers
        });

        if (!response.ok) {
            throw new Error("Network response was not ok.");
        }

        return await response.json();

    } catch (error) {
        console.error("API GET Error:", error);
        showToast("Server connection failed.", "error");
        return null;
    }
}

/* Convert HTML Form to FormData */
function getFormData(formElement) {
    if (!formElement) {
        return new FormData();
    }

    return new FormData(formElement);
}

/* Convert FormData to Object */
function formDataToObject(formData) {
    const dataObject = {};

    formData.forEach(function (value, key) {
        dataObject[key] = value;
    });

    return dataObject;
}

/* Load Table Data Dynamically Demo */
function loadTableData(tableBodySelector, dataList, columns) {
    const tableBody = document.querySelector(tableBodySelector);

    if (!tableBody) return;

    tableBody.innerHTML = "";

    dataList.forEach(function (item) {
        const row = document.createElement("tr");

        columns.forEach(function (column) {
            const cell = document.createElement("td");
            cell.textContent = item[column] || "N/A";
            row.appendChild(cell);
        });

        tableBody.appendChild(row);
    });
}

/* Logout Helper */
function logoutUser() {
    const confirmLogout = confirm("Are you sure you want to logout?");

    if (!confirmLogout) return;

    window.location.href = "../../login.html";
}

/* Toast Fallback */
if (typeof showToast !== "function") {
    function showToast(message) {
        alert(message);
    }
}