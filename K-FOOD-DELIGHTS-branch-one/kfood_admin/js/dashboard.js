// Dashboard specific JavaScript functionality

// Load dashboard data and update UI
async function loadDashboardData() {
  try {
    const response = await fetchAPI("api/dashboard-data.php");
    updateDashboardUI(response);
  } catch (error) {
    console.error("Error loading dashboard data:", error);
    showErrorMessage("Failed to load dashboard data");
  }
}

// Update all dashboard UI elements
function updateDashboardUI(data) {
  updateStats(data.stats);
  updateCharts(data.charts);
  updateAlerts(data.alerts);
  updateRecentOrders(data.recentOrders);
}

// Update statistics cards
function updateStats(stats) {
  document.getElementById("todayOrders").textContent = stats.todayOrders;
  document.getElementById("todayRevenue").textContent = formatCurrency(
    stats.todayRevenue
  );
  document.getElementById("lowStockCount").textContent = stats.lowStockCount;
  document.getElementById("activeUsers").textContent = stats.activeUsers;
}

// Update dashboard charts
function updateCharts(chartData) {
  // Sales Chart
  if (window.salesChart) {
    window.salesChart.data.labels = chartData.sales.labels;
    window.salesChart.data.datasets[0].data = chartData.sales.data;
    window.salesChart.update();
  } else {
    initSalesChart(chartData.sales);
  }

  // Popular Items Chart
  if (window.itemsChart) {
    window.itemsChart.data.labels = chartData.popularItems.labels;
    window.itemsChart.data.datasets[0].data = chartData.popularItems.data;
    window.itemsChart.update();
  } else {
    initPopularItemsChart(chartData.popularItems);
  }
}

// Initialize Sales Chart
function initSalesChart(data) {
  const ctx = document.getElementById("salesChart").getContext("2d");
  window.salesChart = new Chart(ctx, {
    type: "line",
    data: {
      labels: data.labels,
      datasets: [
        {
          label: "Daily Sales",
          data: data.data,
          borderColor: "#1a237e",
          tension: 0.1,
          fill: false,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            callback: (value) => formatCurrency(value),
          },
        },
      },
      plugins: {
        tooltip: {
          callbacks: {
            label: (context) => formatCurrency(context.raw),
          },
        },
      },
    },
  });
}

// Initialize Popular Items Chart
function initPopularItemsChart(data) {
  const ctx = document.getElementById("popularItemsChart").getContext("2d");
  window.itemsChart = new Chart(ctx, {
    type: "bar",
    data: {
      labels: data.labels,
      datasets: [
        {
          label: "Orders",
          data: data.data,
          backgroundColor: "#1a237e",
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            stepSize: 1,
          },
        },
      },
    },
  });
}

// Update alerts section
function updateAlerts(alerts) {
  const alertsList = document.getElementById("alertsList");
  alertsList.innerHTML = alerts
    .map(
      (alert) => `
        <div class="alert alert-${alert.type}">
            <div class="alert-content">
                <strong>${alert.title}</strong>
                <p>${alert.message}</p>
            </div>
            <div class="alert-time">${formatTimeAgo(alert.timestamp)}</div>
        </div>
    `
    )
    .join("");
}

// Update recent orders table
function updateRecentOrders(orders) {
  const tbody = document.querySelector(".recent-orders tbody");
  if (tbody) {
    tbody.innerHTML = orders
      .map(
        (order) => `
            <tr>
                <td>${order.order_id}</td>
                <td>${order.customer_name}</td>
                <td>${formatCurrency(order.total_amount)}</td>
                <td>
                    <span class="status-badge ${order.status.toLowerCase()}">
                        ${order.status}
                    </span>
                </td>
                <td>${formatTimeAgo(order.order_time)}</td>
            </tr>
        `
      )
      .join("");
  }
}

// Format time ago
function formatTimeAgo(timestamp) {
  const now = new Date();
  const past = new Date(timestamp);
  const diffMs = now - past;
  const diffSec = Math.round(diffMs / 1000);
  const diffMin = Math.round(diffSec / 60);
  const diffHour = Math.round(diffMin / 60);
  const diffDay = Math.round(diffHour / 24);

  if (diffSec < 60) return `${diffSec}s ago`;
  if (diffMin < 60) return `${diffMin}m ago`;
  if (diffHour < 24) return `${diffHour}h ago`;
  if (diffDay === 1) return "Yesterday";
  if (diffDay < 7) return `${diffDay}d ago`;

  return past.toLocaleDateString();
}

// Auto-refresh dashboard data
let refreshInterval;

function startAutoRefresh() {
  // Refresh every 5 minutes
  refreshInterval = setInterval(loadDashboardData, 5 * 60 * 1000);
}

function stopAutoRefresh() {
  if (refreshInterval) {
    clearInterval(refreshInterval);
  }
}

// Initialize dashboard
function initDashboard() {
  loadDashboardData();
  startAutoRefresh();

  // Stop refresh when page is hidden
  document.addEventListener("visibilitychange", () => {
    if (document.hidden) {
      stopAutoRefresh();
    } else {
      loadDashboardData();
      startAutoRefresh();
    }
  });
}

// Clean up on page unload
window.addEventListener("unload", () => {
  stopAutoRefresh();
});
