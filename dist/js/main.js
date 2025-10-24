// Global JavaScript utilities for the Business Management System

// Import Bootstrap
const bootstrap = window.bootstrap

// Dark mode toggle functionality (shared across all pages)
function toggleTheme() {
  document.body.classList.toggle("dark-mode")
  const icon = document.getElementById("theme-icon")
  if (document.body.classList.contains("dark-mode")) {
    icon.classList.remove("fa-moon")
    icon.classList.add("fa-sun")
    localStorage.setItem("theme", "dark")
  } else {
    icon.classList.remove("fa-sun")
    icon.classList.add("fa-moon")
    localStorage.setItem("theme", "light")
  }
}

// Load saved theme preference on page load
document.addEventListener("DOMContentLoaded", () => {
  const savedTheme = localStorage.getItem("theme")
  const themeIcon = document.getElementById("theme-icon")

  if (savedTheme === "dark" && themeIcon) {
    document.body.classList.add("dark-mode")
    themeIcon.classList.remove("fa-moon")
    themeIcon.classList.add("fa-sun")
  }
})

// Mobile sidebar toggle
function toggleSidebar() {
  const sidebar = document.getElementById("sidebar")
  const overlay = document.querySelector(".sidebar-overlay")
  if (sidebar && overlay) {
    sidebar.classList.toggle("show")
    overlay.classList.toggle("show")
  }
}

// Format currency to ZMW
function formatCurrency(amount) {
  return (
    "ZMW " +
    Number.parseFloat(amount).toLocaleString("en-US", {
      minimumFractionDigits: 0,
      maximumFractionDigits: 2,
    })
  )
}

// Auto-dismiss alerts after 5 seconds
document.addEventListener("DOMContentLoaded", () => {
  const alerts = document.querySelectorAll(".alert")
  alerts.forEach((alert) => {
    setTimeout(() => {
      const bsAlert = new bootstrap.Alert(alert)
      bsAlert.close()
    }, 5000)
  })
})

// BusinessManager for handling CRUD operations and UI helpers
const BusinessManager = {
  // Show alert message
  showAlert: function(message, type = 'info') {
    const alertHtml = `
      <div class="alert alert-${type} alert-dismissible fade show" role="alert">
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    `;
    // Remove existing alerts
    $('.alert').remove();
    // Add new alert at the top of main content
    $('.main-content').prepend(alertHtml);
  },

  // Get status badge HTML
  getStatusBadge: function(status) {
    const statusMap = {
      'active': 'success',
      'inactive': 'secondary',
      'pending': 'warning',
      'completed': 'success',
      'in_progress': 'primary',
      'on_hold': 'warning',
      'cancelled': 'danger',
      'planning': 'info',
      'view': 'info',
      'transact': 'warning',
      'full': 'success',
      'low': 'info',
      'medium': 'warning',
      'high': 'danger'
    };
    const color = statusMap[status] || 'secondary';
    return `<span class="badge bg-${color}">${status.replace('_', ' ').toUpperCase()}</span>`;
  },

  // Format date
  formatDate: function(dateString) {
    if (!dateString) return 'Not set';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
      year: 'numeric',
      month: 'short',
      day: 'numeric'
    });
  },

  // Create record
  createRecord: function(table, data, callback) {
    $.ajax({
      url: `../ajax/${table}`,
      type: 'POST',
      data: { action: 'create', ...data },
      dataType: 'json',
      success: function(response) {
        if (response.success) {
          BusinessManager.showAlert(`${table.charAt(0).toUpperCase() + table.slice(1)} created successfully`, 'success');
          if (callback) callback(response);
        } else {
          BusinessManager.showAlert(response.message || 'Error creating record', 'danger');
        }
      },
      error: function() {
        BusinessManager.showAlert('Error creating record', 'danger');
      }
    });
  },

  // Update record
  updateRecord: function(table, id, data, callback) {
    $.ajax({
      url: `../ajax/${table}`,
      type: 'POST',
      data: { action: 'update', id: id, ...data },
      dataType: 'json',
      success: function(response) {
        if (response.success) {
          BusinessManager.showAlert(`${table.charAt(0).toUpperCase() + table.slice(1)} updated successfully`, 'success');
          if (callback) callback(response);
        } else {
          BusinessManager.showAlert(response.message || 'Error updating record', 'danger');
        }
      },
      error: function() {
        BusinessManager.showAlert('Error updating record', 'danger');
      }
    });
  },

  // Delete record
  deleteRecord: function(table, id, callback) {
    $.ajax({
      url: `../ajax/${table}`,
      type: 'POST',
      data: { action: 'delete', id: id },
      dataType: 'json',
      success: function(response) {
        if (response.success) {
          BusinessManager.showAlert(`${table.charAt(0).toUpperCase() + table.slice(1)} deleted successfully`, 'success');
          if (callback) callback(response);
        } else {
          BusinessManager.showAlert(response.message || 'Error deleting record', 'danger');
        }
      },
      error: function() {
        BusinessManager.showAlert('Error deleting record', 'danger');
      }
    });
  },

  // Update project progress
  updateProjectProgress: function(projectId, progress) {
    $.ajax({
      url: '../ajax/projects',
      type: 'POST',
      data: { action: 'update_progress', id: projectId, progress: progress },
      dataType: 'json',
      success: function(response) {
        if (response.success) {
          BusinessManager.showAlert('Project progress updated successfully', 'success');
        } else {
          BusinessManager.showAlert(response.message || 'Error updating progress', 'danger');
        }
      },
      error: function() {
        BusinessManager.showAlert('Error updating progress', 'danger');
      }
    });
  },

  // Process payment
  processPayment: function(paymentId) {
    $.ajax({
      url: '../ajax/payments',
      type: 'POST',
      data: { action: 'process', id: paymentId },
      dataType: 'json',
      success: function(response) {
        if (response.success) {
          BusinessManager.showAlert('Payment processed successfully', 'success');
        } else {
          BusinessManager.showAlert(response.message || 'Error processing payment', 'danger');
        }
      },
      error: function() {
        BusinessManager.showAlert('Error processing payment', 'danger');
      }
    });
  }
};

// Make BusinessManager global
window.BusinessManager = BusinessManager;
