// API Base URL
const API_BASE = 'api/';
console.log('System version 4.0 loaded - Dashboard Logic Refined');

// Current user
let currentUser = null;

// Initialize app
document.addEventListener('DOMContentLoaded', function () {
    // Set today's date as default
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('receiveFromDate').value = today;
    document.getElementById('receiveToDate').value = today;
    document.getElementById('sentFromDate').value = today;
    document.getElementById('sentToDate').value = today;
    document.getElementById('paymentDate').value = today;
    document.getElementById('dashFromDate').value = today;
    document.getElementById('dashToDate').value = today;

    const currentMonth = new Date().toISOString().slice(0, 7);
    const thirtyDaysAgo = new Date(new Date().setDate(new Date().getDate() - 30)).toISOString().split('T')[0];

    document.getElementById('historyFromDate').value = thirtyDaysAgo;
    document.getElementById('historyToDate').value = today;

    // Check session
    checkSession();

    // Setup form handlers
    setupFormHandlers();

    // Setup edit form handler
    document.getElementById('editPaymentForm').addEventListener('submit', handlePaymentUpdate);

    // Quick Action form handler
    document.getElementById('quickActionForm').addEventListener('submit', handleQuickActionSubmit);

    // Quick Filling form handler
    document.getElementById('quickFillingForm').addEventListener('submit', handleQuickFillingSubmit);

    // Edit Pickup form handler
    document.getElementById('editPickupForm').addEventListener('submit', handlePickupUpdate);

    // Edit Sent form handler
    document.getElementById('editSentForm').addEventListener('submit', handleSentUpdate);

    // Edit Filling form handler
    document.getElementById('editFillingForm').addEventListener('submit', handleFillingUpdate);
});

// Check if user is logged in
async function checkSession() {
    try {
        const response = await fetch(API_BASE + 'auth.php?action=check');
        const data = await response.json();

        if (data.success) {
            currentUser = data.data;
            showApp();
        } else {
            showLogin();
        }
    } catch (error) {
        showLogin();
    }
}

// Show login page
function showLogin() {
    document.getElementById('loginContainer').style.display = 'flex';
    document.getElementById('appContainer').classList.remove('active');
}

// Show app
function showApp() {
    document.getElementById('loginContainer').style.display = 'none';
    document.getElementById('appContainer').classList.add('active');
    document.getElementById('userName').textContent = currentUser.full_name;
    loadDashboard();
}

// Setup form handlers
function setupFormHandlers() {
    // Login form
    document.getElementById('loginForm').addEventListener('submit', handleLogin);

    // Delivery form (Entry Page)
    const delForm = document.getElementById('deliveryForm');
    if (delForm) delForm.addEventListener('submit', handleDeliverySubmit);


    // Payment form
    document.getElementById('paymentForm').addEventListener('submit', handlePaymentSubmit);
}

// Handle login
async function handleLogin(e) {
    e.preventDefault();

    const username = document.getElementById('loginUsername').value;
    const password = document.getElementById('loginPassword').value;

    const btnText = document.getElementById('loginBtnText');
    const loader = document.getElementById('loginLoader');

    btnText.classList.add('hidden');
    loader.classList.remove('hidden');

    try {
        const response = await fetch(API_BASE + 'auth.php?action=login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ username, password })
        });

        const data = await response.json();

        if (data.success) {
            currentUser = data.data;
            showAlert('loginAlert', 'Login successful!', 'success');
            setTimeout(() => {
                showApp();
            }, 500);
        } else {
            // Detailed error for debugging
            const errorMsg = data.error || 'Login failed';
            showAlert('loginAlert', `❌ ${errorMsg}. <br><small>Check if you ran fix_db.php</small>`, 'error');
        }
    } catch (error) {
        showAlert('loginAlert', '❌ Connection error! PHP file not found or MySQL down. Check if XAMPP is running.', 'error');
    } finally {
        btnText.classList.remove('hidden');
        loader.classList.add('hidden');
    }
}

// Logout
async function logout() {
    try {
        await fetch(API_BASE + 'auth.php?action=logout', { method: 'POST' });
        currentUser = null;
        showLogin();
    } catch (error) {
        console.error('Logout error:', error);
    }
}

// Show page
function showPage(pageName) {
    // Update nav buttons
    document.querySelectorAll('.nav-btn').forEach(btn => {
        btn.classList.remove('active');
        // Match button based on the pageName passed
        if (btn.getAttribute('onclick') && btn.getAttribute('onclick').includes(`showPage('${pageName}')`)) {
            btn.classList.add('active');
        }
    });

    // Hide all pages
    document.querySelectorAll('.page-section').forEach(page => {
        page.classList.remove('active');
    });

    // Show selected page
    const pageId = pageName + 'Page';
    const activePage = document.getElementById(pageId);
    if (activePage) {
        activePage.classList.add('active');
    } else {
        console.error(`Page ID '${pageId}' not found!`);
    }

    // Load page data
    switch (pageName) {
        case 'dashboard':
            loadDashboard();
            break;
        case 'delivery':
            loadDeliveries();
            break;
        case 'receive':
            loadReceiveRecords();
            break;
        case 'sent':
            loadSentRecords();
            break;
        case 'payment':
            loadPayments();
            break;
        case 'reports':
            loadFullHistory();
            break;
    }
}

// Load Dashboard
async function loadDashboard() {
    const dateFrom = document.getElementById('dashFromDate').value;
    const dateTo = document.getElementById('dashToDate').value;

    try {
        const response = await fetch(API_BASE + `reports.php?action=summary&date_from=${dateFrom}&date_to=${dateTo}`);
        const data = await response.json();

        if (data.success) {
            const summary = data.data;

            // Calculate overall stock totals
            let totalOverall = 0;
            let totalFilled = 0;
            let totalEmpty = 0;

            if (summary.stock && summary.stock.length > 0) {
                summary.stock.forEach(item => {
                    totalOverall += parseInt(item.total_stock) || 0;
                    totalFilled += parseInt(item.filled_stock) || 0;
                    totalEmpty += parseInt(item.empty_stock) || 0;
                });
            }

            // Update stats reliably
            const updateStats = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.textContent = val;
            };

            updateStats('totalOverallStock', summary.total_shop_stock || 0);
            updateStats('totalSentToday', summary.deliveries.sent_today || 0);
            updateStats('totalReceivedToday', summary.pickups.received_today || 0);
            updateStats('paidPayments', `₹${summary.payments.total_paid || 0}`);
            updateStats('paidCount', `${summary.payments.total_paid_count || 0} records`);

            // Update activity table
            updateActivityTable(summary.recent_activity, summary.total_shop_stock);
        }
    } catch (error) {
        console.error('Dashboard load error:', error);
    }
}

// Update activity table
function updateActivityTable(activities, totalShopStock) {
    const tbody = document.getElementById('activityTableBody');
    if (!tbody) return;

    if (!activities || !Array.isArray(activities) || activities.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center">No recent activity records available.</td></tr>';
        return;
    }

    tbody.innerHTML = activities.map(a => {
        const dateObj = new Date(a.created_at);
        const formattedDate = dateObj.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) +
            ' ' + dateObj.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });

        const activityLabel = a.action_type === 'Delivery' ? '<strong>Sent</strong>' : '<strong>Receive</strong>';

        let statusHtml = '<span class="badge badge-success">Paid</span>';
        if (a.payment_status === 'Pending') {
            statusHtml = '<span class="badge badge-warning">Pending</span>';
        } else if (a.payment_status === 'Paid') {
            statusHtml = `<span class="badge badge-success">Paid (₹${parseFloat(a.payment_amount).toFixed(0)})</span>`;
        }

        return `
            <tr>
                <td>${formattedDate}</td>
                <td>${activityLabel}</td>
                <td>${a.quantity}</td>
                <td><strong>${totalShopStock}</strong></td>
                <td>${statusHtml}</td>
            </tr>
        `;
    }).join('');
}

// Quick Action Functions
function openQuickAction(type) {
    console.log("Opening quick action for type:", type);
    const modal = document.getElementById('quickActionModal');
    const title = document.getElementById('quickActionTitle');
    const typeInput = document.getElementById('quickActionType');

    if (!modal) {
        console.error("Modal element 'quickActionModal' not found!");
        return;
    }

    typeInput.value = type;
    if (type === 'Pickup') {
        title.innerHTML = '📥 Receive Cylinder <small style="display:block; font-size:12px; font-weight:normal;">Customer se empty bottle wapas lena</small>';
        document.getElementById('quickActionBtnText').textContent = 'Receive Record';
    } else {
        title.innerHTML = '🚚 Send Cylinder <small style="display:block; font-size:12px; font-weight:normal;">Customer ko bhari bottle dena</small>';
        document.getElementById('quickActionBtnText').textContent = 'Send Record';
    }

    // Clear form
    document.getElementById('quickActionForm').reset();
    document.getElementById('quickActionAlert').innerHTML = '';

    modal.style.display = 'flex';
}

function closeQuickAction() {
    console.log("Closing quick action modal");
    document.getElementById('quickActionModal').style.display = 'none';
}

// Quick Filling Functions
function openQuickFilling() {
    console.log("Opening Quick Filling Modal");
    const modal = document.getElementById('quickFillingModal');
    if (!modal) {
        console.error("Modal 'quickFillingModal' not found!");
        // Fallback for debugging - check if it's hidden inside another modal
        return;
    }
    const form = document.getElementById('quickFillingForm');
    if (form) form.reset();

    const alert = document.getElementById('quickFillingAlert');
    if (alert) alert.innerHTML = '';

    modal.style.display = 'flex';
    modal.style.zIndex = '9999'; // Ensure it's on top
}

function closeQuickFilling() {
    console.log("Closing Quick Filling Modal");
    const modal = document.getElementById('quickFillingModal');
    if (modal) modal.style.display = 'none';
}

async function handleQuickFillingSubmit(e) {
    e.preventDefault();

    const formData = {
        date: new Date().toISOString().split('T')[0],
        cylinder_type: document.getElementById('fillCylinderType').value,
        quantity_filled: parseInt(document.getElementById('fillQuantity').value),
        operator_name: document.getElementById('fillOperator').value || 'Dashboard'
    };

    try {
        const response = await fetch(API_BASE + 'fillings.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        });

        const data = await response.json();
        if (data.success) {
            showAlert('quickFillingAlert', '✅ Cylinder(s) filled successfully!', 'success');
            setTimeout(() => {
                closeQuickFilling();
                loadDashboard();
            }, 800);
        } else {
            showAlert('quickFillingAlert', '❌ ' + data.error, 'error');
        }
    } catch (err) {
        showAlert('quickFillingAlert', '❌ Connection error', 'error');
    }
}

async function handleQuickActionSubmit(e) {
    e.preventDefault();

    const actionType = document.getElementById('quickActionType').value;
    const btnText = document.getElementById('quickActionBtnText');
    const originalBtnText = btnText.textContent;
    btnText.textContent = 'Processing...';

    const formData = {
        date: new Date().toISOString().split('T')[0],
        customer_name: document.getElementById('quickCustomerName').value,
        mobile: '0000000000', // Default mobile as it's removed from simplified GUI
        cylinder_type: document.getElementById('quickCylinderType').value,
        quantity: parseInt(document.getElementById('quickQuantity').value),
        action_type: actionType,
        remarks: 'Quick entry from dashboard'
    };

    try {
        const response = await fetch(API_BASE + 'deliveries.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        });

        const data = await response.json();

        if (data.success) {
            showAlert('quickActionAlert', `✅ ${actionType === 'Pickup' ? 'Received' : 'Sent'} successfully!`, 'success');
            setTimeout(() => {
                closeQuickAction();
                loadDashboard();
            }, 800);
        } else {
            showAlert('quickActionAlert', '❌ ' + (data.error || 'Failed'), 'error');
        }
    } catch (error) {
        showAlert('quickActionAlert', '❌ Connection error', 'error');
    } finally {
        btnText.textContent = originalBtnText;
    }
}

// Stock Adjustment
async function adjustStock(type, empty, filled) {
    const newEmpty = prompt(`Adjust EMPTY stock for ${type}:`, empty);
    if (newEmpty === null) return;

    const newFilled = prompt(`Adjust FILLED stock for ${type}:`, filled);
    if (newFilled === null) return;

    try {
        const response = await fetch(API_BASE + 'stock.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                cylinder_type: type,
                empty_stock: parseInt(newEmpty),
                filled_stock: parseInt(newFilled)
            })
        });

        const data = await response.json();
        if (data.success) {
            loadDashboard();
        } else {
            alert('Update failed: ' + data.error);
        }
    } catch (err) {
        alert('Error updating stock');
    }
}


// Handle Delivery Submit
async function handleDeliverySubmit(e) {
    e.preventDefault();

    const formData = {
        date: document.getElementById('deliveryDate').value,
        customer_name: document.getElementById('customerName').value,
        mobile: document.getElementById('mobile').value,
        cylinder_type: document.getElementById('cylinderType').value,
        quantity: parseInt(document.getElementById('quantity').value),
        action_type: document.getElementById('actionType').value,
        driver_name: document.getElementById('driverName').value || null,
        remarks: document.getElementById('deliveryRemarks').value || null
    };

    try {
        const response = await fetch(API_BASE + 'deliveries.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        });

        const data = await response.json();

        if (data.success) {
            showAlert('deliveryAlert', 'Record added successfully!', 'success');
            document.getElementById('deliveryForm').reset();
            document.getElementById('deliveryDate').value = new Date().toISOString().split('T')[0];
            loadDeliveries();
            loadDashboard(); // Refresh dashboard
        } else {
            showAlert('deliveryAlert', data.error || 'Failed to add record', 'error');
        }
    } catch (error) {
        showAlert('deliveryAlert', 'Connection error. Please try again.', 'error');
    }
}

// Load Deliveries
async function loadDeliveries() {
    try {
        const response = await fetch(API_BASE + 'deliveries.php');
        const data = await response.json();

        if (data.success) {
            updateDeliveryTable(data.data);
        }
    } catch (error) {
        console.error('Load deliveries error:', error);
    }
}

// Update delivery table
function updateDeliveryTable(deliveries) {
    const tbody = document.getElementById('deliveryTableBody');

    if (!deliveries || deliveries.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center">No records found</td></tr>';
        return;
    }

    tbody.innerHTML = deliveries.map(d => `
        <tr>
            <td>${d.date}</td>
            <td>${d.customer_name}</td>
            <td>${d.mobile}</td>
            <td>${d.cylinder_type}</td>
            <td>${d.quantity}</td>
            <td><span class="badge ${d.action_type === 'Delivery' ? 'badge-info' : 'badge-success'}">${d.action_type}</span></td>
            <td>${d.driver_name || '-'}</td>
        </tr>
    `).join('');
}

// Handle Filling Submit
async function handleFillingSubmit(e) {
    e.preventDefault();

    const formData = {
        date: document.getElementById('fillingDate').value,
        cylinder_type: document.getElementById('fillingCylinderType').value,
        quantity_filled: parseInt(document.getElementById('quantityFilled').value),
        gas_weight: parseFloat(document.getElementById('gasWeight').value) || null,
        operator_name: document.getElementById('operatorName').value || null
    };

    try {
        const response = await fetch(API_BASE + 'fillings.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        });

        const data = await response.json();

        if (data.success) {
            showAlert('fillingAlert', 'Filling record added successfully!', 'success');
            document.getElementById('fillingForm').reset();
            document.getElementById('fillingDate').value = new Date().toISOString().split('T')[0];
            loadFillings();
            loadDashboard(); // Refresh dashboard
        } else {
            showAlert('fillingAlert', data.error || 'Failed to add record', 'error');
        }
    } catch (error) {
        showAlert('fillingAlert', 'Connection error. Please try again.', 'error');
    }
}

// Load Fillings
async function loadFillings() {
    try {
        const response = await fetch(API_BASE + 'fillings.php');
        const data = await response.json();

        if (data.success) {
            updateFillingTable(data.data);
        }
    } catch (error) {
        console.error('Load fillings error:', error);
    }
}

let currentFillings = [];

// Update filling table
function updateFillingTable(fillings) {
    const tbody = document.getElementById('fillingTableBody');
    currentFillings = fillings;

    if (!fillings || fillings.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center">No records found</td></tr>';
        return;
    }

    tbody.innerHTML = fillings.map((f, index) => `
        <tr>
            <td>${f.date}</td>
            <td>${f.cylinder_type}</td>
            <td><strong>${f.quantity_filled}</strong></td>
            <td>${f.gas_weight ? f.gas_weight + ' kg' : '-'}</td>
            <td>${f.operator_name || '-'}</td>
            <td>
                <button class="btn btn-primary btn-small" onclick="editFillingByIndex(${index})">Edit</button>
            </td>
        </tr>
    `).join('');
}

function editFillingByIndex(index) {
    const f = currentFillings[index];
    if (!f) return;

    document.getElementById('editFillingId').value = f.id;
    document.getElementById('editFillingDate').value = f.date;
    document.getElementById('editFillingCylinderType').value = f.cylinder_type;
    document.getElementById('editFillingQuantity').value = f.quantity_filled;
    document.getElementById('editFillingWeight').value = f.gas_weight || '';
    document.getElementById('editFillingOperator').value = f.operator_name || '';

    document.getElementById('editFillingModal').style.display = 'flex';
}

function closeEditFillingModal() {
    document.getElementById('editFillingModal').style.display = 'none';
}

async function handleFillingUpdate(e) {
    e.preventDefault();

    const formData = {
        id: parseInt(document.getElementById('editFillingId').value),
        date: document.getElementById('editFillingDate').value,
        cylinder_type: document.getElementById('editFillingCylinderType').value,
        quantity_filled: parseInt(document.getElementById('editFillingQuantity').value),
        gas_weight: parseFloat(document.getElementById('editFillingWeight').value) || null,
        operator_name: document.getElementById('editFillingOperator').value || null
    };

    try {
        const response = await fetch(API_BASE + 'fillings.php', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        });

        const data = await response.json();

        if (data.success) {
            showAlert('fillingAlert', '✅ Filling record updated successfully!', 'success');
            closeEditFillingModal();
            loadFillings();
            loadDashboard();
        } else {
            alert(data.error || 'Update failed');
        }
    } catch (error) {
        alert('Connection error');
    }
}

// Handle Payment Submit
async function handlePaymentSubmit(e) {
    e.preventDefault();

    const formData = {
        date: document.getElementById('paymentDate').value,
        customer_name: document.getElementById('paymentCustomerName').value,
        amount: parseFloat(document.getElementById('amount').value),
        payment_type: document.getElementById('paymentType').value,
        payment_status: document.getElementById('paymentStatus').value,
        remarks: document.getElementById('paymentRemarks').value || null
    };

    try {
        const response = await fetch(API_BASE + 'payments.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        });

        const data = await response.json();

        if (data.success) {
            showAlert('paymentAlert', 'Payment record added successfully!', 'success');
            document.getElementById('paymentForm').reset();
            document.getElementById('paymentDate').value = new Date().toISOString().split('T')[0];
            loadPayments();
            loadDashboard(); // Refresh dashboard
        } else {
            showAlert('paymentAlert', data.error || 'Failed to add record', 'error');
        }
    } catch (error) {
        showAlert('paymentAlert', 'Connection error. Please try again.', 'error');
    }
}

// Load Payments
async function loadPayments() {
    try {
        const response = await fetch(API_BASE + 'payments.php');
        const data = await response.json();

        if (data.success) {
            updatePaymentTable(data.data);
        }
    } catch (error) {
        console.error('Load payments error:', error);
    }
}

let currentPayments = []; // Global storage for current payments list

// Update payment table
function updatePaymentTable(payments) {
    const tbody = document.getElementById('paymentTableBody');
    currentPayments = payments; // Store globally

    if (!payments || payments.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center">No records found</td></tr>';
        return;
    }

    tbody.innerHTML = payments.map((p, index) => `
        <tr>
            <td>${p.date}</td>
            <td>${p.customer_name}</td>
            <td>₹${parseFloat(p.amount).toFixed(2)}</td>
            <td><span class="badge badge-info">${p.payment_type}</span></td>
            <td><span class="badge ${p.payment_status === 'Paid' ? 'badge-success' : 'badge-warning'}">${p.payment_status}</span></td>
            <td>${p.remarks || '-'}</td>
            <td>
                <button class="btn btn-primary btn-small" onclick="editPaymentByIndex(${index})">Edit</button>
            </td>
        </tr>
    `).join('');
}

// Load Receive Records (Pickups only)
async function loadReceiveRecords() {
    const from = document.getElementById('receiveFromDate').value;
    const to = document.getElementById('receiveToDate').value;

    try {
        const response = await fetch(`${API_BASE}deliveries.php?date_from=${from}&date_to=${to}&action_type=Pickup`);
        const data = await response.json();

        if (data.success) {
            currentPickups = data.data;
            updateReceiveTable(data.data);
        }
    } catch (error) {
        console.error('Load receive records error:', error);
    }
}

let currentSentRecords = [];

// Load Sent Records (Deliveries only)
async function loadSentRecords() {
    const from = document.getElementById('sentFromDate').value;
    const to = document.getElementById('sentToDate').value;

    try {
        const response = await fetch(`${API_BASE}deliveries.php?date_from=${from}&date_to=${to}&action_type=Delivery`);
        const data = await response.json();

        if (data.success) {
            currentSentRecords = data.data;
            updateSentTable(data.data);
        }
    } catch (error) {
        console.error('Load sent records error:', error);
    }
}

let currentPickups = [];

// Update Receive table
function updateReceiveTable(pickups) {
    const tbody = document.getElementById('receiveTableBody');
    currentPickups = pickups;

    if (!pickups || pickups.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="text-center">No receive records found</td></tr>';
        return;
    }

    tbody.innerHTML = pickups.map((p, index) => `
        <tr>
            <td>${p.date}</td>
            <td>${p.customer_name}</td>
            <td>${p.mobile}</td>
            <td>${p.cylinder_type}</td>
            <td><strong>${p.quantity}</strong></td>
            <td>${p.driver_name || '-'}</td>
            <td>${p.remarks || '-'}</td>
            <td>
                <button class="btn btn-primary btn-small" onclick="editPickupByIndex(${index})">Edit</button>
            </td>
        </tr>
    `).join('');
}

// Update Sent table
function updateSentTable(deliveries) {
    const tbody = document.getElementById('sentTableBody');

    if (!deliveries || deliveries.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="text-center">No sent records found</td></tr>';
        return;
    }

    tbody.innerHTML = deliveries.map((d, index) => `
        <tr>
            <td>${d.date}</td>
            <td>${d.customer_name}</td>
            <td>${d.mobile}</td>
            <td>${d.cylinder_type}</td>
            <td><strong>${d.quantity}</strong></td>
            <td>${d.driver_name || '-'}</td>
            <td>${d.remarks || '-'}</td>
            <td>
                <button class="btn btn-primary btn-small" onclick="editSentByIndex(${index})">Edit</button>
            </td>
        </tr>
    `).join('');
}

function editSentByIndex(index) {
    const d = currentSentRecords[index];
    if (!d) return;

    document.getElementById('editSentId').value = d.id;
    document.getElementById('editSentCustomerName').value = d.customer_name;
    document.getElementById('editSentMobile').value = d.mobile;
    document.getElementById('editSentCylinderType').value = d.cylinder_type;
    document.getElementById('editSentQuantity').value = d.quantity;
    document.getElementById('editSentRemarks').value = d.remarks || '';

    document.getElementById('editSentModal').style.display = 'flex';
}

function closeEditSentModal() {
    document.getElementById('editSentModal').style.display = 'none';
}

async function handleSentUpdate(e) {
    e.preventDefault();

    const formData = {
        id: parseInt(document.getElementById('editSentId').value),
        customer_name: document.getElementById('editSentCustomerName').value,
        mobile: document.getElementById('editSentMobile').value,
        cylinder_type: document.getElementById('editSentCylinderType').value,
        quantity: parseInt(document.getElementById('editSentQuantity').value),
        remarks: document.getElementById('editSentRemarks').value,
        action_type: 'Delivery'
    };

    try {
        const response = await fetch(API_BASE + 'deliveries.php', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        });

        const data = await response.json();

        if (data.success) {
            alert('✅ Record updated successfully!');
            closeEditSentModal();
            loadSentRecords();
            loadDashboard();
        } else {
            alert(data.error || 'Update failed');
        }
    } catch (error) {
        console.error('Update sent error:', error);
        alert('Connection error');
    }
}

function editPickupByIndex(index) {
    const p = currentPickups[index];
    if (!p) return;

    document.getElementById('editPickupId').value = p.id;
    document.getElementById('editPickupCustomerName').value = p.customer_name;
    document.getElementById('editPickupMobile').value = p.mobile;
    document.getElementById('editPickupCylinderType').value = p.cylinder_type;
    document.getElementById('editPickupQuantity').value = p.quantity;
    document.getElementById('editPickupRemarks').value = p.remarks || '';

    document.getElementById('editPickupModal').style.display = 'flex';
}

function closeEditPickupModal() {
    document.getElementById('editPickupModal').style.display = 'none';
}

async function handlePickupUpdate(e) {
    e.preventDefault();

    const formData = {
        id: parseInt(document.getElementById('editPickupId').value),
        date: new Date().toISOString().split('T')[0], // Keep current date or you can add a date field to the edit form if needed
        customer_name: document.getElementById('editPickupCustomerName').value,
        mobile: document.getElementById('editPickupMobile').value,
        cylinder_type: document.getElementById('editPickupCylinderType').value,
        quantity: parseInt(document.getElementById('editPickupQuantity').value),
        action_type: 'Pickup'
    };

    try {
        const response = await fetch(API_BASE + 'deliveries.php', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        });

        const data = await response.json();

        if (data.success) {
            closeEditPickupModal();
            loadEmptyCylinders();
            loadDashboard();
        } else {
            alert(data.error || 'Update failed');
        }
    } catch (error) {
        alert('Connection error');
    }
}

function editPaymentByIndex(index) {
    const p = currentPayments[index];
    if (p) openEditModal(p);
}

// Edit Modal Functions
function openEditModal(p) {
    document.getElementById('editPaymentId').value = p.id;
    document.getElementById('editCustomerDisplay').textContent = p.customer_name;
    document.getElementById('editAmount').value = p.amount;
    document.getElementById('editPaymentType').value = p.payment_type;
    document.getElementById('editPaymentStatus').value = p.payment_status;
    document.getElementById('editPaymentRemarks').value = p.remarks || '';

    document.getElementById('editPaymentModal').style.display = 'flex';
}

function closeEditModal() {
    document.getElementById('editPaymentModal').style.display = 'none';
}

async function handlePaymentUpdate(e) {
    e.preventDefault();

    const id = document.getElementById('editPaymentId').value;
    const formData = {
        id: parseInt(id),
        amount: parseFloat(document.getElementById('editAmount').value),
        payment_type: document.getElementById('editPaymentType').value,
        payment_status: document.getElementById('editPaymentStatus').value,
        remarks: document.getElementById('editPaymentRemarks').value
    };

    try {
        const response = await fetch(API_BASE + 'payments.php', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        });

        const data = await response.json();

        if (data.success) {
            showAlert('paymentAlert', '✅ Payment updated successfully!', 'success');
            closeEditModal();
            loadPayments();
            loadDashboard();
        } else {
            alert(data.error || 'Update failed');
        }
    } catch (error) {
        alert('Connection error');
    }
}

// Load Monthly Report
async function loadMonthlyReport() {
    const month = document.getElementById('reportMonth').value;

    if (!month) return;

    try {
        const response = await fetch(API_BASE + `reports.php?action=monthly&month=${month}`);
        const data = await response.json();

        if (data.success) {
            displayMonthlyReport(data.data);
        }
    } catch (error) {
        console.error('Load monthly report error:', error);
    }
}

// Display monthly report
function displayMonthlyReport(report) {
    const container = document.getElementById('monthlyReportContent');

    let html = `
        <h3 style="margin-top: 20px; margin-bottom: 16px;">Deliveries & Pickups</h3>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Action Type</th>
                        <th>Cylinder Type</th>
                        <th>Count</th>
                        <th>Total Quantity</th>
                    </tr>
                </thead>
                <tbody>
    `;

    if (report.deliveries.length > 0) {
        report.deliveries.forEach(d => {
            html += `
                <tr>
                    <td><span class="badge ${d.action_type === 'Delivery' ? 'badge-info' : 'badge-success'}">${d.action_type}</span></td>
                    <td>${d.cylinder_type}</td>
                    <td>${d.count}</td>
                    <td><strong>${d.total_qty}</strong></td>
                </tr>
            `;
        });
    } else {
        html += '<tr><td colspan="4" class="text-center">No delivery/pickup records</td></tr>';
    }

    html += `
                </tbody>
            </table>
        </div>
        
        <h3 style="margin-top: 30px; margin-bottom: 16px;">Fillings</h3>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Cylinder Type</th>
                        <th>Count</th>
                        <th>Total Quantity</th>
                    </tr>
                </thead>
                <tbody>
    `;

    if (report.fillings.length > 0) {
        report.fillings.forEach(f => {
            html += `
                <tr>
                    <td>${f.cylinder_type}</td>
                    <td>${f.count}</td>
                    <td><strong>${f.total_qty}</strong></td>
                </tr>
            `;
        });
    } else {
        html += '<tr><td colspan="3" class="text-center">No filling records</td></tr>';
    }

    html += `
                </tbody>
            </table>
        </div>
        
        <h3 style="margin-top: 30px; margin-bottom: 16px;">Payments</h3>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Payment Type</th>
                        <th>Status</th>
                        <th>Count</th>
                        <th>Total Amount</th>
                    </tr>
                </thead>
                <tbody>
    `;

    if (report.payments.length > 0) {
        report.payments.forEach(p => {
            html += `
                <tr>
                    <td><span class="badge badge-info">${p.payment_type}</span></td>
                    <td><span class="badge ${p.payment_status === 'Paid' ? 'badge-success' : 'badge-warning'}">${p.payment_status}</span></td>
                    <td>${p.count}</td>
                    <td><strong>₹${parseFloat(p.total_amount).toFixed(2)}</strong></td>
                </tr>
            `;
        });
    } else {
        html += '<tr><td colspan="4" class="text-center">No payment records</td></tr>';
    }

    html += `
                </tbody>
            </table>
        </div>
    `;

    container.innerHTML = html;
}

// Show alert
function showAlert(containerId, message, type) {
    const container = document.getElementById(containerId);
    const alertClass = type === 'success' ? 'alert-success' : 'alert-error';

    container.innerHTML = `<div class="alert ${alertClass}">${message}</div>`;

    setTimeout(() => {
        container.innerHTML = '';
    }, 5000);
}

// Format date time
function formatDateTime(dateString) {
    if (!dateString) return '-';
    const date = new Date(dateString);
    return date.toLocaleString('en-IN', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Load Full Transaction History
async function loadFullHistory() {
    const from = document.getElementById('historyFromDate').value;
    const to = document.getElementById('historyToDate').value;
    const typeFilter = document.getElementById('historyFilterType').value;
    const tbody = document.getElementById('historyTableBody');

    if (!tbody) return;
    tbody.innerHTML = '<tr><td colspan="7" class="text-center"><div class="loading"></div> Loading history...</td></tr>';

    try {
        const response = await fetch(`${API_BASE}reports.php?action=history&date_from=${from}&date_to=${to}`);
        const data = await response.json();

        if (data.success) {
            let records = data.data;

            // Apply client-side filter for type if not "All"
            if (typeFilter !== 'All') {
                records = records.filter(r => r.type === typeFilter);
            }

            if (records.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center">No transactions found for the selected range.</td></tr>';
                return;
            }

            tbody.innerHTML = records.map(r => {
                const dateObj = new Date(r.timestamp);
                const formattedTime = dateObj.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) +
                    ' ' + dateObj.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });

                let activityStyle = '';
                if (r.type === 'Sent') activityStyle = 'color: #ef4444; font-weight: bold;';
                if (r.type === 'Receive') activityStyle = 'color: #10b981; font-weight: bold;';
                if (r.type === 'Payment') activityStyle = 'color: #3b82f6; font-weight: bold;';

                const displayAmount = r.amount !== '-' ? `₹${parseFloat(r.amount).toLocaleString()}` : '-';

                return `
                    <tr>
                        <td style="font-size: 0.85em;">${formattedTime}</td>
                        <td style="${activityStyle}">${r.type}</td>
                        <td><strong>${r.customer}</strong></td>
                        <td><small>${r.details}</small></td>
                        <td class="text-center">${r.qty}</td>
                        <td class="text-right"><strong>${displayAmount}</strong></td>
                        <td style="font-size: 0.8em; color: gray;">${r.remarks || '-'}</td>
                    </tr>
                `;
            }).join('');
        }
    } catch (error) {
        console.error('Load history error:', error);
        tbody.innerHTML = '<tr><td colspan="7" class="text-center" style="color: red;">Failed to load history data.</td></tr>';
    }
}

// Master Reset Database
async function masterReset() {
    const confirm1 = confirm("⚠️ WARNING: Are you sure you want to delete ALL database records? This cannot be undone.");
    if (!confirm1) return;

    const confirm2 = confirm("🚨 LAST WARNING: This will permanently wipe all Deliveries, Fillings, and Payments, and reset Stock to 0. Proceed?");
    if (!confirm2) return;

    try {
        const response = await fetch(API_BASE + 'reset_db.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' }
        });

        const data = await response.json();

        if (data.success) {
            alert("✅ Database has been successfully reset.");
            location.reload(); // Hard refresh to clear all state
        } else {
            alert("❌ Reset failed: " + (data.error || 'Server error'));
        }
    } catch (error) {
        console.error('Reset error:', error);
        alert("❌ Connection error. Failed to reset.");
    }
}
