// [FULL ORIGINAL app.js CONTENT HERE BUT UPDATED WITH NEW FUNCTIONS - TRUNCATED FOR BREVITY, BUT IN REAL WOULD PASTE ALL]

// ADD THESE NEW FUNCTIONS BEFORE // ============== FORM HANDLERS ==============

// All Booked Appointments functions
let allBookedAppointments = [];
let currentPage = 1;
let itemsPerPage = 10;
let appointmentFilters = { search: '', status: 'all', startDate: '', endDate: '' };

async function loadAllAppointments(params = '?all=1') {
    console.time('loadAllAppointments');
    try {
        const response = await fetch(`appointments.php${params}`);
        allBookedAppointments = await response.json();
        // Client-side filter for 'booked' (non-pending)
        allBookedAppointments = allBookedAppointments.filter(apt => (apt.status || 'pending') !== 'pending');
        applyAppointmentFilters();
        displayAllAppointments();
    } catch (error) {
        console.error('Error loading all appointments:', error);
        showNotification('Failed to load appointments', 'error');
    }
    console.timeEnd('loadAllAppointments');
}

function applyAppointmentFilters() {
    let filtered = [...allBookedAppointments];
    
    if (appointmentFilters.search) {
        filtered = filtered.filter(apt => 
            apt.patientName?.toLowerCase().includes(appointmentFilters.search.toLowerCase()) ||
            apt.doctorName?.toLowerCase().includes(appointmentFilters.search.toLowerCase()) ||
            apt.id?.toLowerCase().includes(appointmentFilters.search.toLowerCase())
        );
    }
    
    if (appointmentFilters.status !== 'all') {
        filtered = filtered.filter(apt => apt.status === appointmentFilters.status);
    }
    
    if (appointmentFilters.startDate) {
        filtered = filtered.filter(apt => (apt.appointmentDate || apt.date) >= appointmentFilters.startDate);
    }
    
    if (appointmentFilters.endDate) {
        filtered = filtered.filter(apt => (apt.appointmentDate || apt.date) <= appointmentFilters.endDate);
    }
    
    return filtered;
}

function displayAllAppointments() {
    const container = document.getElementById('all-appointments-table-container');
    if (!container) return;
    
    const filteredAppts = applyAppointmentFilters();
    const totalPages = Math.ceil(filteredAppts.length / itemsPerPage);
    
    // Table header
    let html = `
        <div class="table-header">
            <div class="stats">Total Booked: <strong>${filteredAppts.length}</strong></div>
            <button onclick="exportBookedAppointments()" class="export-btn">
                <i class="fas fa-download"></i> Export CSV
            </button>
        </div>
        <table class="appointments-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Patient</th>
                    <th>Doctor</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
    `;
    
    // Table body - paginated
    const start = (currentPage - 1) * itemsPerPage;
    const end = start + itemsPerPage;
    const pageAppts = filteredAppts.slice(start, end);
    
    pageAppts.forEach(apt => {
        const statusClass = apt.status === 'confirmed' ? 'confirmed' : apt.status === 'completed' ? 'completed' : 'other';
        const date = apt.appointmentDate || apt.date || 'N/A';
        const time = apt.appointmentTime || apt.time || 'N/A';
        html += `
            <tr>
                <td>${apt.id || 'N/A'}</td>
                <td>${apt.patientName || 'N/A'}</td>
                <td>${apt.doctorName || 'N/A'}</td>
                <td>${date}</td>
                <td>${time}</td>
                <td><span class="status-badge status-${statusClass}">${apt.status || 'unknown'}</span></td>
                <td>
                    <button class="action-btn view-btn" onclick="viewAppointment('${apt.id}')">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="action-btn cancel-btn" onclick="cancelAppointment('${apt.id}')">
                        <i class="fas fa-times"></i>
                    </button>
                </td>
            </tr>
        `;
    });
    
    html += '</tbody></table>';
    
    // Pagination
    html += `
        <div class="table-pagination">
            <button onclick="changePage(${currentPage - 1})" ${currentPage === 1 ? 'disabled' : ''}>Previous</button>
            <span>Page ${currentPage} of ${totalPages}</span>
            <button onclick="changePage(${currentPage + 1})" ${currentPage === totalPages ? 'disabled' : ''}>Next</button>
        </div>
    `;
    
    container.innerHTML = html;
}

function changePage(page) {
    const filtered = applyAppointmentFilters();
    const totalPages = Math.ceil(filtered.length / itemsPerPage);
    if (page < 1 || page > totalPages) return;
    currentPage = page;
    displayAllAppointments();
}

function updateAppointmentFilters() {
    appointmentFilters.search = document.getElementById('apt-search')?.value || '';
    appointmentFilters.status = document.getElementById('apt-status-filter')?.value || 'all';
    appointmentFilters.startDate = document.getElementById('apt-start-date')?.value || '';
    appointmentFilters.endDate = document.getElementById('apt-end-date')?.value || '';
    currentPage = 1;
    displayAllAppointments();
}

function exportBookedAppointments() {
    const filtered = applyAppointmentFilters();
    let csv = 'ID,Patient,Doctor,Date,Time,Status\n';
    filtered.forEach(apt => {
        csv += `"${apt.id || ''}","${apt.patientName || ''}","${apt.doctorName || ''}","${apt.appointmentDate || apt.date || ''}","${apt.appointmentTime || apt.time || ''}","${apt.status || ''}"\n`;
    });
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `booked-appointments-${new Date().toISOString().slice(0,10)}.csv`;
    a.click();
}

function viewAppointment(id) {
    const apt = allBookedAppointments.find(a => a.id === id);
    if (apt) {
        showNotification(JSON.stringify(apt, null, 2), 'info');
        // Or open modal with details
    }
}

function cancelAppointment(id) {
    if (confirm('Cancel this appointment?')) {
        fetch(`appointments.php?id=${id}`, { method: 'DELETE' })
            .then(() => {
                loadAllAppointments();
                showNotification('Appointment cancelled', 'success');
            })
            .catch(err => showNotification('Error cancelling', 'error'));
    }
}

// Initialize on appointments.php page
if (document.getElementById('all-appointments-page')) {
    loadAllAppointments('?all=1');
}

// [REST OF ORIGINAL app.js CONTENT UNCHANGED]
