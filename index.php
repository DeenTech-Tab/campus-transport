<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Transport System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
</head>
<body>

<header class="header">
    <div class="header-inner">
        <div class="brand">
            <span class="brand-icon">🚌</span>
            <div>
                <h1 class="brand-name">Campus Transport</h1>
                <p class="brand-tagline">Staff Transport Management System</p>
            </div>
        </div>
        <nav class="main-nav">
            <a href="index.php" class="nav-link active">Dashboard</a>
            <a href="admin/" class="nav-link">Admin</a>
            <a href="driver/" class="nav-link">Driver</a>
        </nav>
    </div>
</header>

<main class="main">
    <div class="container">

        <!-- Stats Bar -->
        <div class="stats-bar" id="statsBar">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-info">
                    <span class="stat-num" id="totalStaff">—</span>
                    <span class="stat-label">Total Staff</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🚌</div>
                <div class="stat-info">
                    <span class="stat-num" id="totalTrips">—</span>
                    <span class="stat-label">Today's Trips</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-info">
                    <span class="stat-num" id="presentToday">—</span>
                    <span class="stat-label">Present Today</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🛣️</div>
                <div class="stat-info">
                    <span class="stat-num" id="activeBuses">—</span>
                    <span class="stat-label">Active Buses</span>
                </div>
            </div>
        </div>

        <div class="dashboard-grid">

            <!-- Today's Trips -->
            <div class="dash-card">
                <div class="dash-card-header">
                    <h2>🚌 Today's Trips</h2>
                    <span id="todayDate" class="date-badge"></span>
                </div>
                <div id="tripsContainer">
                    <div class="loading"><div class="spinner"></div><p>Loading...</p></div>
                </div>
            </div>

            <!-- Live Bus Status -->
            <div class="dash-card">
                <div class="dash-card-header">
                    <h2>📍 Live Bus Status</h2>
                    <span class="live-badge">● LIVE</span>
                </div>
                <div id="busContainer">
                    <div class="loading"><div class="spinner"></div><p>Loading...</p></div>
                </div>
            </div>

            <!-- Recent Scans -->
            <div class="dash-card wide">
                <div class="dash-card-header">
                    <h2>📲 Recent Scans</h2>
                    <span class="refresh-note">Updates every 5s</span>
                </div>
                <div id="scansContainer">
                    <div class="loading"><div class="spinner"></div><p>Loading...</p></div>
                </div>
            </div>

            <!-- Staff by Role -->
            <div class="dash-card">
                <div class="dash-card-header">
                    <h2>👥 Staff by Role</h2>
                </div>
                <div id="roleContainer">
                    <div class="loading"><div class="spinner"></div><p>Loading...</p></div>
                </div>
            </div>

        </div>
    </div>
</main>

<div class="toast" id="toast"></div>

<script>
const roleIcons = {
    teacher: '👨‍🏫', cafe_worker: '👨‍🍳', cleaner: '🧹',
    security: '💂', admin: '⚙️', driver: '🚌'
};
const statusColors = {
    scheduled: 'badge-pending', ongoing: 'badge-preparing',
    completed: 'badge-ready', cancelled: 'badge-error'
};

function formatTime(t) {
    if (!t) return '—';
    return t.substring(0, 5);
}

function formatDateTime(ts) {
    if (!ts) return '—';
    return new Date(ts).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}

async function loadDashboard() {
    try {
        const res  = await fetch('api/get_dashboard.php');
        const data = await res.json();
        if (!data.success) return;

        // Stats
        document.getElementById('totalStaff').textContent   = data.total_staff;
        document.getElementById('totalTrips').textContent   = data.today_trips.length;
        document.getElementById('presentToday').textContent = data.attendance.present_today || 0;
        document.getElementById('activeBuses').textContent  = data.buses.length;
        document.getElementById('todayDate').textContent    = new Date().toLocaleDateString('en-US', { weekday:'long', month:'long', day:'numeric' });

        // Trips
        const tripsEl = document.getElementById('tripsContainer');
        if (data.today_trips.length === 0) {
            tripsEl.innerHTML = '<p class="empty-msg">No trips scheduled today</p>';
        } else {
            tripsEl.innerHTML = data.today_trips.map(t => `
                <div class="trip-item">
                    <div class="trip-time">${formatTime(t.departure_time)}</div>
                    <div class="trip-info">
                        <div class="trip-name">${t.shift_name}</div>
                        <div class="trip-route">${t.route_name || '—'} • ${t.bus_number}</div>
                    </div>
                    <div class="trip-right">
                        <span class="status-badge ${statusColors[t.status]}">${t.status}</span>
                        <span class="trip-count">${t.boarded}/${t.capacity || '—'}</span>
                    </div>
                </div>
            `).join('');
        }

        // Buses
        const busEl = document.getElementById('busContainer');
        busEl.innerHTML = data.buses.map(b => `
            <div class="bus-item">
                <div class="bus-icon">🚌</div>
                <div class="bus-info">
                    <div class="bus-name">${b.bus_number} <span class="plate">${b.plate_number}</span></div>
                    <div class="bus-driver">👤 ${b.driver_name || 'No driver'}</div>
                    <div class="bus-route">${b.route_name || 'No route'}</div>
                </div>
                <div class="bus-count">
                    <span class="onboard-num">${b.onboard}</span>
                    <span class="onboard-label">onboard</span>
                </div>
            </div>
        `).join('');

        // Recent Scans
        const scansEl = document.getElementById('scansContainer');
        if (data.recent_scans.length === 0) {
            scansEl.innerHTML = '<p class="empty-msg">No scans yet today</p>';
        } else {
            scansEl.innerHTML = `
                <table class="scan-table">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Staff</th>
                            <th>ID</th>
                            <th>Role</th>
                            <th>Shift</th>
                            <th>Bus</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${data.recent_scans.map(s => `
                            <tr>
                                <td>${formatDateTime(s.scanned_at)}</td>
                                <td>${s.full_name}</td>
                                <td><span class="id-badge">${s.staff_id}</span></td>
                                <td>${roleIcons[s.role] || ''} ${s.role.replace('_',' ')}</td>
                                <td>${s.shift_name}</td>
                                <td>${s.bus_number}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>`;
        }

        // Staff by role
        const roleEl = document.getElementById('roleContainer');
        roleEl.innerHTML = Object.entries(data.staff_by_role).map(([role, count]) => `
            <div class="role-item">
                <span class="role-icon">${roleIcons[role] || '👤'}</span>
                <span class="role-name">${role.replace('_',' ').replace(/\b\w/g, l => l.toUpperCase())}</span>
                <span class="role-count">${count}</span>
            </div>
        `).join('');

    } catch(e) {
        console.error('Dashboard error:', e);
    }
}

loadDashboard();
setInterval(loadDashboard, 5000);
</script>
</body>
</html>