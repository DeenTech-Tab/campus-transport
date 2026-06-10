<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin — Campus Transport</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="admin.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
</head>
<body>

<header class="header">
    <div class="header-inner">
        <div class="brand">
            <span class="brand-icon">🚌</span>
            <div>
                <h1 class="brand-name">Admin Panel</h1>
                <p class="brand-tagline">Campus Transport System</p>
            </div>
        </div>
        <nav class="main-nav">
            <a href="../index.php" class="nav-link">Dashboard</a>
            <a href="index.php" class="nav-link active">Admin</a>
            <a href="../driver/" class="nav-link">Driver</a>
        </nav>
    </div>
</header>

<main class="main">
    <div class="container">

        <!-- Tab Navigation -->
        <div class="tab-bar">
            <button class="tab-btn active" onclick="showTab('staff', this)">👥 Staff</button>
            <button class="tab-btn" onclick="showTab('trips', this)">🚌 Trips</button>
            <button class="tab-btn" onclick="showTab('scanner', this)">📲 QR Scanner</button>
        </div>

        <!-- Staff Tab -->
        <div class="tab-content" id="tab-staff">
            <div class="tab-header">
                <h2>Staff Management</h2>
                <div class="filter-bar">
                    <button class="filter-btn active" onclick="filterStaff('', this)">All</button>
                    <button class="filter-btn" onclick="filterStaff('teacher', this)">Teachers</button>
                    <button class="filter-btn" onclick="filterStaff('cafe_worker', this)">Cafe</button>
                    <button class="filter-btn" onclick="filterStaff('cleaner', this)">Cleaners</button>
                    <button class="filter-btn" onclick="filterStaff('security', this)">Security</button>
                    <button class="filter-btn" onclick="filterStaff('driver', this)">Drivers</button>
                </div>
            </div>
            <div id="staffContainer">
                <div class="loading"><div class="spinner"></div><p>Loading staff...</p></div>
            </div>
        </div>

        <!-- Trips Tab -->
        <div class="tab-content hidden" id="tab-trips">
            <div class="tab-header">
                <h2>Trip Management</h2>
                <button class="btn-primary" onclick="createTodayTrips()">+ Create Today's Trips</button>
            </div>
            <div id="tripsContainer">
                <div class="loading"><div class="spinner"></div><p>Loading trips...</p></div>
            </div>
        </div>

        <!-- Scanner Tab -->
        <div class="tab-content hidden" id="tab-scanner">
            <div class="scanner-box">
                <h2>📲 QR ID Scanner</h2>
                <p class="scanner-sub">Enter Staff ID manually or scan QR code</p>
                <div class="scanner-input-group">
                    <input type="text" id="scanInput" placeholder="Enter Staff ID (e.g. TCH001)" maxlength="20">
                    <select id="tripSelect">
                        <option value="">Select Trip</option>
                    </select>
                    <button class="btn-primary" onclick="processScan()">✓ Scan</button>
                </div>
                <div id="scanResult"></div>
                <div class="scan-history" id="scanHistory"></div>
            </div>
        </div>

    </div>
</main>

<div class="toast" id="toast"></div>

<script>
const roleIcons = {
    teacher:'👨‍🏫', cafe_worker:'👨‍🍳', cleaner:'🧹',
    security:'💂', admin:'⚙️', driver:'🚌'
};

function showToast(msg, type='') {
    const t = document.getElementById('toast');
    t.textContent = msg; t.className = `toast show ${type}`;
    setTimeout(() => t.className='toast', 3000);
}

function showTab(name, btn) {
    document.querySelectorAll('.tab-content').forEach(t => t.classList.add('hidden'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-'+name).classList.remove('hidden');
    btn.classList.add('active');
    if (name === 'trips')   loadTrips();
    if (name === 'scanner') loadTripsForScanner();
}

// ---- STAFF ----
let currentRole = '';
async function filterStaff(role, btn) {
    currentRole = role;
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    await loadStaff();
}

async function loadStaff() {
    const url = `../api/get_staff.php${currentRole ? '?role='+currentRole : ''}`;
    const res  = await fetch(url);
    const data = await res.json();
    const container = document.getElementById('staffContainer');

    if (!data.staff.length) {
        container.innerHTML = '<p class="empty-msg">No staff found.</p>';
        return;
    }

    container.innerHTML = `
        <div class="staff-grid">
            ${data.staff.map(s => `
                <div class="staff-card">
                    ${s.qr_code ? `<img src="../${s.qr_code}" class="qr-thumb" alt="QR">` : '<div class="qr-placeholder">No QR</div>'}
                    <div class="staff-info">
                        <div class="staff-name">${s.full_name}</div>
                        <div class="staff-id">${s.staff_id}</div>
                        <div class="staff-role">${roleIcons[s.role]||''} ${s.role.replace('_',' ')}</div>
                        <div class="staff-dept">${s.department || ''}</div>
                        ${s.shifts ? `<div class="staff-shifts">🕐 ${s.shifts}</div>` : ''}
                    </div>
                    <span class="status-badge ${s.status==='active'?'badge-ready':'badge-error'}">${s.status}</span>
                </div>
            `).join('')}
        </div>`;
}

// ---- TRIPS ----
async function loadTrips() {
    const res  = await fetch('../api/get_trips.php');
    const data = await res.json();
    const container = document.getElementById('tripsContainer');

    if (!data.trips.length) {
        container.innerHTML = '<p class="empty-msg">No trips today. Click "Create Today\'s Trips" to generate.</p>';
        return;
    }

    container.innerHTML = `
        <table class="scan-table">
            <thead>
                <tr>
                    <th>Shift</th><th>Route</th><th>Bus</th>
                    <th>Driver</th><th>Departure</th><th>Status</th><th>Boarded</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
                ${data.trips.map(t => `
                    <tr>
                        <td>${t.shift_name}</td>
                        <td>${t.route_name||'—'}</td>
                        <td>${t.bus_number}</td>
                        <td>${t.driver_name||'—'}</td>
                        <td>${t.departure_time?.substring(0,5)||'—'}</td>
                        <td><span class="status-badge badge-${t.status==='scheduled'?'pending':t.status==='ongoing'?'preparing':t.status==='completed'?'ready':'error'}">${t.status}</span></td>
                        <td>${t.boarded_count}/${t.capacity}</td>
                        <td>
                            ${t.status==='ongoing' ? `<button class="btn-small btn-green" onclick="completeTrip(${t.id})">Complete</button>` : ''}
                            ${t.status==='scheduled' ? `<button class="btn-small btn-blue" onclick="startTrip(${t.id})">Start</button>` : ''}
                        </td>
                    </tr>
                `).join('')}
            </tbody>
        </table>`;
}

async function createTodayTrips() {
    const res  = await fetch('../api/create_trips.php', { method: 'POST' });
    const data = await res.json();
    if (data.success) { showToast(`${data.created} trips created!`, 'success'); loadTrips(); }
    else showToast(data.error || 'Failed', 'error');
}

async function startTrip(id) {
    const res  = await fetch('../api/update_trip.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({trip_id: id, status: 'ongoing'})
    });
    const data = await res.json();
    if (data.success) { showToast('Trip started!', 'success'); loadTrips(); }
}

async function completeTrip(id) {
    const res  = await fetch('../api/update_trip.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({trip_id: id, status: 'completed'})
    });
    const data = await res.json();
    if (data.success) { showToast('Trip completed!', 'success'); loadTrips(); }
}

// ---- SCANNER ----
let scanLog = [];
async function loadTripsForScanner() {
    const res  = await fetch('../api/get_trips.php');
    const data = await res.json();
    const sel  = document.getElementById('tripSelect');
    sel.innerHTML = '<option value="">Select Trip</option>';
    data.trips.filter(t => ['scheduled','ongoing'].includes(t.status)).forEach(t => {
        sel.innerHTML += `<option value="${t.id}">${t.shift_name} — ${t.bus_number} (${t.departure_time?.substring(0,5)})</option>`;
    });
}

async function processScan() {
    const staffId = document.getElementById('scanInput').value.trim().toUpperCase();
    const tripId  = document.getElementById('tripSelect').value;
    const result  = document.getElementById('scanResult');

    if (!staffId) { showToast('Enter a Staff ID', 'error'); return; }
    if (!tripId)  { showToast('Select a trip', 'error'); return; }

    const res  = await fetch('../api/scan_qr.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({ staff_id: staffId, trip_id: parseInt(tripId) })
    });
    const data = await res.json();

    if (data.success) {
        result.innerHTML = `<div class="scan-success">✅ ${data.staff_name} (${data.staff_id}) — Boarded!</div>`;
        scanLog.unshift({ name: data.staff_name, id: data.staff_id, role: data.role, time: new Date().toLocaleTimeString() });
        document.getElementById('scanInput').value = '';
        showToast(`${data.staff_name} boarded!`, 'success');
    } else {
        result.innerHTML = `<div class="scan-error">❌ ${data.error}</div>`;
        showToast(data.error, 'error');
    }

    document.getElementById('scanHistory').innerHTML = scanLog.slice(0,10).map(s => `
        <div class="scan-log-item">
            <span class="scan-log-time">${s.time}</span>
            <span class="scan-log-name">${s.name}</span>
            <span class="id-badge">${s.id}</span>
        </div>
    `).join('');
}

document.getElementById('scanInput').addEventListener('keypress', e => {
    if (e.key === 'Enter') processScan();
});

loadStaff();
</script>
</body>
</html>