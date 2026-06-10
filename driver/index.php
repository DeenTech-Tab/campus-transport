<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Panel — Campus Transport</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
</head>
<body>

<header class="header">
    <div class="header-inner">
        <div class="brand">
            <span class="brand-icon">🚌</span>
            <div>
                <h1 class="brand-name">Driver Panel</h1>
                <p class="brand-tagline">Campus Transport System</p>
            </div>
        </div>
        <nav class="main-nav">
            <a href="../index.php" class="nav-link">Dashboard</a>
            <a href="../admin/" class="nav-link">Admin</a>
            <a href="index.php" class="nav-link active">Driver</a>
        </nav>
    </div>
</header>

<main class="main">
    <div class="container" style="max-width:800px">

        <div class="dash-card" style="margin-bottom:20px">
            <div class="dash-card-header">
                <h2>🚌 Today's Trips</h2>
                <span id="todayDate" class="date-badge"></span>
            </div>
            <div id="tripsContainer">
                <div class="loading"><div class="spinner"></div><p>Loading...</p></div>
            </div>
        </div>

        <div class="dash-card" id="passengerCard" style="display:none">
            <div class="dash-card-header">
                <h2>👥 Passenger List</h2>
                <span class="live-badge">● LIVE</span>
            </div>
            <div id="passengerContainer"></div>
        </div>

    </div>
</main>

<div class="toast" id="toast"></div>

<script>
let selectedTrip = null;

function showToast(msg, type='') {
    const t = document.getElementById('toast');
    t.textContent = msg; t.className = `toast show ${type}`;
    setTimeout(() => t.className='toast', 3000);
}

document.getElementById('todayDate').textContent =
    new Date().toLocaleDateString('en-US', { weekday:'long', month:'long', day:'numeric' });

async function loadTrips() {
    const res  = await fetch('../api/get_trips.php');
    const data = await res.json();
    const container = document.getElementById('tripsContainer');

    if (!data.trips.length) {
        container.innerHTML = '<p class="empty-msg">No trips scheduled today.</p>';
        return;
    }

    container.innerHTML = data.trips.map(t => `
        <div class="trip-item" style="cursor:pointer" onclick="selectTrip(${t.id}, '${t.shift_name}')">
            <div class="trip-time">${t.departure_time?.substring(0,5)}</div>
            <div class="trip-info">
                <div class="trip-name">${t.shift_name}</div>
                <div class="trip-route">${t.route_name||'—'} • ${t.bus_number} • Driver: ${t.driver_name||'—'}</div>
            </div>
            <div class="trip-right">
                <span class="status-badge badge-${t.status==='scheduled'?'pending':t.status==='ongoing'?'preparing':t.status==='completed'?'ready':'error'}">${t.status}</span>
                <span class="trip-count">${t.boarded_count} boarded</span>
            </div>
        </div>
    `).join('');
}

async function selectTrip(tripId, tripName) {
    selectedTrip = tripId;
    document.getElementById('passengerCard').style.display = 'block';
    document.getElementById('passengerCard').querySelector('h2').textContent = `👥 ${tripName} — Passengers`;
    await loadPassengers();
}

async function loadPassengers() {
    if (!selectedTrip) return;
    const res  = await fetch(`../api/get_passengers.php?trip_id=${selectedTrip}`);
    const data = await res.json();
    const container = document.getElementById('passengerContainer');

    if (!data.passengers.length) {
        container.innerHTML = '<p class="empty-msg">No passengers boarded yet.</p>';
        return;
    }

    container.innerHTML = `
        <div style="margin-bottom:12px;color:var(--text-muted);font-size:13px">
            ${data.passengers.length} passenger(s) boarded
        </div>
        <table class="scan-table">
            <thead>
                <tr><th>#</th><th>Name</th><th>ID</th><th>Role</th><th>Boarded At</th></tr>
            </thead>
            <tbody>
                ${data.passengers.map((p,i) => `
                    <tr>
                        <td>${i+1}</td>
                        <td>${p.full_name}</td>
                        <td><span class="id-badge">${p.staff_id}</span></td>
                        <td>${p.role.replace('_',' ')}</td>
                        <td>${new Date(p.scanned_at).toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'})}</td>
                    </tr>
                `).join('')}
            </tbody>
        </table>`;
}

loadTrips();
setInterval(() => { loadTrips(); if (selectedTrip) loadPassengers(); }, 5000);
</script>
</body>
</html>