// Driver Tracking System - JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Set current time for time_out field
    const timeOutField = document.getElementById('timeOut');
    if (timeOutField) {
        const now = new Date();
        const localDateTime = new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
        timeOutField.value = localDateTime;
    }
    
    // Auto-refresh dashboard every 30 seconds
    setInterval(refreshDashboard, 30000);
    
    // Setup form handlers
    setupFormHandlers();
});

// Modal functions
function showAddTripModal() {
    document.getElementById('addTripModal').style.display = 'block';
    refreshAvailableDrivers();
}

function showReportsModal() {
    document.getElementById('reportsModal').style.display = 'block';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    });
}

// Form handlers
function setupFormHandlers() {
    const addTripForm = document.getElementById('addTripForm');
    if (addTripForm) {
        addTripForm.addEventListener('submit', function(e) {
            e.preventDefault();
            submitTrip();
        });
    }
}

// Submit new trip
async function submitTrip() {
    const form = document.getElementById('addTripForm');
    const formData = new FormData(form);
    formData.append('action', 'add_trip');
    
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<span class="spinner"></span> Adding...';
    submitBtn.disabled = true;
    
    try {
        const response = await fetch('api.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Trip added successfully!', 'success');
            closeModal('addTripModal');
            form.reset();
            refreshDashboard();
        } else {
            showNotification(result.message || 'Error adding trip', 'error');
        }
    } catch (error) {
        showNotification('Network error. Please try again.', 'error');
        console.error('Error:', error);
    } finally {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    }
}

// Return driver
async function returnDriver(tripId, driverId) {
    if (!confirm('Mark this driver as returned?')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'return_driver');
    formData.append('trip_id', tripId);
    formData.append('driver_id', driverId);
    
    try {
        const response = await fetch('api.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Driver returned successfully!', 'success');
            refreshDashboard();
        } else {
            showNotification(result.message || 'Error returning driver', 'error');
        }
    } catch (error) {
        showNotification('Network error. Please try again.', 'error');
        console.error('Error:', error);
    }
}

// Refresh dashboard
async function refreshDashboard() {
    try {
        // Add subtle loading indicator
        const lastUpdatedElement = document.getElementById('lastUpdated');
        if (lastUpdatedElement) {
            lastUpdatedElement.innerHTML = '<i class="fas fa-sync-alt fa-spin"></i> Updating...';
        }
        
        // Fetch both driver status and recent activity
        const [driverResponse, activityResponse] = await Promise.all([
            fetch('api.php?action=get_driver_status'),
            fetch('api.php?action=get_recent_activity')
        ]);
        
        const driverResult = await driverResponse.json();
        const activityResult = await activityResponse.json();
        
        if (driverResult.success) {
            updateDriverCards(driverResult.drivers);
        }
        
        if (activityResult.success) {
            updateRecentActivity(activityResult.recent_trips);
        }
        
        updateLastUpdated();
    } catch (error) {
        console.error('Error refreshing dashboard:', error);
        // Still update the timestamp even if there's an error
        updateLastUpdated();
    }
}

// Update driver cards
function updateDriverCards(drivers) {
    const driversGrid = document.getElementById('driversGrid');
    if (!driversGrid) return;
    
    driversGrid.innerHTML = '';
    
    drivers.forEach(driver => {
        const card = createDriverCard(driver);
        driversGrid.appendChild(card);
    });
}

// Create driver card element
function createDriverCard(driver) {
    const card = document.createElement('div');
    card.className = `driver-card ${driver.status}`;
    card.setAttribute('data-driver-id', driver.id);
    
    let cardContent = `
        <div class="driver-header">
            <h3>${escapeHtml(driver.name)}</h3>
            <span class="status-badge ${driver.status}">
                ${driver.status.charAt(0).toUpperCase() + driver.status.slice(1)}
            </span>
        </div>
    `;
    
    if (driver.status === 'out' && driver.destination) {
        cardContent += `
            <div class="trip-details">
                <p class="destination">
                    <i class="fas fa-map-marker-alt"></i>
                    ${escapeHtml(driver.destination)}
                </p>
                <p class="time-out">
                    <i class="fas fa-clock"></i>
                    Out since: ${driver.time_out_formatted || ''}
                    <span class="time-ago">(${driver.time_ago || ''})</span>
                </p>
                ${driver.notes ? `
                    <p class="notes">
                        <i class="fas fa-sticky-note"></i>
                        ${escapeHtml(driver.notes)}
                    </p>
                ` : ''}
            </div>
            ${(driver.created_by == window.currentUserId || window.isAdmin) ? `
            <button class="btn btn-success return-btn" onclick="returnDriver(${driver.trip_id}, ${driver.id})">
                <i class="fas fa-home"></i> Return Now
            </button>
            ` : ''}
        `;
    } else {
        cardContent += `
            <div class="available-status">
                <i class="fas fa-check-circle"></i>
                <p>Ready for assignment</p>
            </div>
        `;
    }
    
    card.innerHTML = cardContent;
    return card;
}

// Refresh available drivers in form
async function refreshAvailableDrivers() {
    try {
        const response = await fetch('api.php?action=get_available_drivers');
        const result = await response.json();
        
        if (result.success) {
            const driverSelect = document.getElementById('driverId');
            if (driverSelect) {
                // Keep the default option
                driverSelect.innerHTML = '<option value="">Select Driver</option>';
                
                result.drivers.forEach(driver => {
                    const option = document.createElement('option');
                    option.value = driver.id;
                    option.textContent = driver.name;
                    driverSelect.appendChild(option);
                });
            }
        }
    } catch (error) {
        console.error('Error refreshing available drivers:', error);
    }
}

// Update last updated time
function updateLastUpdated() {
    const lastUpdatedElement = document.getElementById('lastUpdated');
    if (lastUpdatedElement) {
        const now = new Date();
        lastUpdatedElement.innerHTML = `<i class="fas fa-sync-alt"></i> Last updated: ${now.toLocaleTimeString()}`;
    }
}

// Update recent activity feed
function updateRecentActivity(recentTrips) {
    const activityFeed = document.querySelector('.activity-feed');
    if (!activityFeed) return;
    
    activityFeed.innerHTML = '';
    
    recentTrips.forEach(trip => {
        const activityItem = createActivityItem(trip);
        activityFeed.appendChild(activityItem);
    });
}

// Create activity item element
function createActivityItem(trip) {
    const item = document.createElement('div');
    item.className = 'activity-item';
    
    item.innerHTML = `
        <div class="activity-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="activity-content">
            <p class="activity-title">
                <strong>${escapeHtml(trip.name)}</strong> returned from
                <strong>${escapeHtml(trip.destination)}</strong>
            </p>
            <p class="activity-time">
                ${trip.time_out_formatted} - ${trip.time_in_formatted}
                <span class="activity-date">${trip.date_formatted}</span>
            </p>
        </div>
    `;
    
    return item;
}

// Notification system
function showNotification(message, type = 'info') {
    // Remove existing notifications
    const existingNotifications = document.querySelectorAll('.notification');
    existingNotifications.forEach(notification => notification.remove());
    
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <span>${escapeHtml(message)}</span>
            <button class="notification-close" onclick="this.parentElement.parentElement.remove()">×</button>
        </div>
    `;
    
    // Add notification styles if not already added
    if (!document.querySelector('#notification-styles')) {
        const style = document.createElement('style');
        style.id = 'notification-styles';
        style.textContent = `
            .notification {
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 1001;
                max-width: 400px;
                padding: 1rem;
                border-radius: 0.5rem;
                box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
                animation: slideInRight 0.3s ease-out;
            }
            
            .notification-success {
                background: #10b981;
                color: white;
            }
            
            .notification-error {
                background: #ef4444;
                color: white;
            }
            
            .notification-info {
                background: #2563eb;
                color: white;
            }
            
            .notification-content {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 1rem;
            }
            
            .notification-close {
                background: none;
                border: none;
                color: inherit;
                font-size: 1.2rem;
                cursor: pointer;
                padding: 0;
                width: 24px;
                height: 24px;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 50%;
                transition: background 0.2s;
            }
            
            .notification-close:hover {
                background: rgba(255, 255, 255, 0.2);
            }
            
            @keyframes slideInRight {
                from {
                    opacity: 0;
                    transform: translateX(100%);
                }
                to {
                    opacity: 1;
                    transform: translateX(0);
                }
            }
        `;
        document.head.appendChild(style);
    }
    
    document.body.appendChild(notification);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 5000);
}

// Report generation functions
function generateReport(period, format) {
    if (format === 'pdf') {
        // Use the new PDF generator
        const url = `pdf_generator.php?action=generate_pdf&period=${period}`;
        window.open(url, '_blank');
    } else {
        // Use Excel generator
        const url = `reports.php?period=${period}&format=${format}`;
        window.open(url, '_blank');
    }
}

function generateCustomReport(format) {
    const startDate = document.getElementById('startDate').value;
    const endDate = document.getElementById('endDate').value;
    
    if (!startDate || !endDate) {
        showNotification('Please select both start and end dates', 'error');
        return;
    }
    
    if (new Date(startDate) > new Date(endDate)) {
        showNotification('Start date must be before end date', 'error');
        return;
    }
    
    if (format === 'pdf') {
        // Use the new PDF generator
        const url = `pdf_generator.php?action=generate_pdf&period=custom&start_date=${startDate}&end_date=${endDate}`;
        window.open(url, '_blank');
    } else {
        // Use Excel generator
        const url = `reports.php?period=custom&format=${format}&start_date=${startDate}&end_date=${endDate}`;
        window.open(url, '_blank');
    }
}

// Utility function to escape HTML
function escapeHtml(text) {
    if (!text) return '';
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, function(m) { return map[m]; });
}

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl+N or Cmd+N to add new trip
    if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
        e.preventDefault();
        showAddTripModal();
    }
    
    // Escape to close modals
    if (e.key === 'Escape') {
        const openModals = document.querySelectorAll('.modal[style*="block"]');
        openModals.forEach(modal => {
            modal.style.display = 'none';
        });
    }
});

// Show change password modal
function showChangePasswordModal() {
    document.getElementById('changePasswordModal').style.display = 'block';
    document.getElementById('changePasswordForm').reset();
}

// Handle change password form submission
document.addEventListener('DOMContentLoaded', function() {
    const changePasswordForm = document.getElementById('changePasswordForm');
    if (changePasswordForm) {
        changePasswordForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const currentPassword = document.getElementById('currentPassword').value;
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            
            // Validate passwords match
            if (newPassword !== confirmPassword) {
                showNotification('New passwords do not match', 'error');
                return;
            }
            
            // Validate password length
            if (newPassword.length < 6) {
                showNotification('New password must be at least 6 characters long', 'error');
                return;
            }
            
            try {
                const formData = new FormData();
                formData.append('action', 'change_password');
                formData.append('current_password', currentPassword);
                formData.append('new_password', newPassword);
                
                const response = await fetch('api.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showNotification('Password changed successfully!', 'success');
                    closeModal('changePasswordModal');
                } else {
                    showNotification(result.message || 'Error changing password', 'error');
                }
            } catch (error) {
                showNotification('Network error. Please try again.', 'error');
                console.error('Error:', error);
            }
        });
    }
});

// Logout function
async function logout() {
    if (confirm('Are you sure you want to logout?')) {
        try {
            const response = await fetch('logout.php', {
                method: 'POST'
            });
            
            if (response.ok) {
                window.location.href = 'login.php';
            } else {
                showNotification('Error logging out. Please try again.', 'error');
            }
        } catch (error) {
            console.error('Logout error:', error);
            showNotification('Network error during logout.', 'error');
        }
    }
}

// Service worker for offline functionality (optional)
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('sw.js').catch(function(error) {
        console.log('ServiceWorker registration failed: ', error);
    });
}
