// State Management
const dashboardState = {
  currentPage: 'dashboard',
  orders: [],
  products: [],
  customers: [],
  currentUser: {
      name: 'Admin User',
      role: 'Administrator',
      avatar: 'assets/images/user-avatar.png'
  },
  pagination: {
      currentPage: 1,
      itemsPerPage: 10,
      totalPages: 1
  },
  filters: {
      search: '',
      status: 'all',
      dateRange: 'today'
  }
};

// Mock Data Generator
class MockDataGenerator {
  static generateOrders(count = 50) {
      const statuses = ['pending', 'processing', 'completed', 'cancelled'];
      const products = ['Crinkles', 'Shabu', 'Pastil', 'Sushi', 'Lasagna'];
      const customers = ['Jefferson Feliciano', 'Nathaniel Nagal', 'Vince Mayores', 'Jener Galang', 'Elvis Selisana'];

      return Array.from({ length: count }, (_, i) => ({
          id: `#${String(i + 1001).padStart(5, '0')}`,
          customer: customers[Math.floor(Math.random() * customers.length)],
          product: products[Math.floor(Math.random() * products.length)],
          amount: Math.floor(Math.random() * 1000) + 100,
          status: statuses[Math.floor(Math.random() * statuses.length)],
          date: new Date(Date.now() - Math.floor(Math.random() * 30) * 24 * 60 * 60 * 1000).toISOString().split('T')[0]
      }));
  }

  static generateStatistics(orders) {
      return {
          totalSales: orders.reduce((sum, order) => sum + order.amount, 0),
          orderCount: orders.length,
          customerCount: new Set(orders.map(order => order.customer)).size,
          productCount: new Set(orders.map(order => order.product)).size
      };
  }
}

// UI Components
class DashboardUI {
  static updateStatistics(stats) {
      const formatCurrency = new Intl.NumberFormat('en-PH', {
          style: 'currency',
          currency: 'PHP'
      });

      document.querySelector('.stat-card:nth-child(1) .stat-value').textContent = 
          formatCurrency.format(stats.totalSales);
      document.querySelector('.stat-card:nth-child(2) .stat-value').textContent = 
          stats.orderCount.toLocaleString();
      document.querySelector('.stat-card:nth-child(3) .stat-value').textContent = 
          stats.customerCount.toLocaleString();
      document.querySelector('.stat-card:nth-child(4) .stat-value').textContent = 
          stats.productCount.toLocaleString();
  }

  static updateOrdersTable(orders) {
      const tableBody = document.quer ySelector('.data-table tbody');
      tableBody.innerHTML = '';

      const startIndex = (dashboardState.pagination.currentPage - 1) * dashboardState.pagination.itemsPerPage;
      const endIndex = startIndex + dashboardState.pagination.itemsPerPage;
      const paginatedOrders = orders.slice(startIndex, endIndex);

      paginatedOrders.forEach(order => {
          const row = document.createElement('tr');
          row.innerHTML = `
              <td>${order.id}</td>
              <td>${order.customer}</td>
              <td>${order.product}</td>
              <td>₱${order.amount.toLocaleString()}</td>
              <td><span class="status-badge ${order.status.toLowerCase()}">${order.status}</span></td>
              <td>${order.date}</td>
              <td>
                  <div class="action-buttons">
                      <button class="action-button view-btn" data-id="${order.id}">
                          <i class="material-icons">visibility</i>
                      </button>
                      <button class="action-button edit-btn" data-id="${order.id}">
                          <i class="material-icons">edit</i>
                      </button>
                      <button class="action-button delete-btn" data-id="${order.id}">
                          <i class="material-icons">delete</i>
                      </button>
                  </div>
              </td>
          `;
          tableBody.appendChild(row);
      });

      this.updatePagination(orders.length);
  }

  static updatePagination(totalItems) {
      dashboardState.pagination.totalPages = Math.ceil(totalItems / dashboardState.pagination.itemsPerPage);
      
      const pagination = document.querySelector('.pagination');
      const currentPage = document.querySelector('.current-page');
      const totalPages = document.querySelector('.total-pages');
      const prevBtn = document.querySelector('.prev-page');
      const nextBtn = document.querySelector('.next-page');

      currentPage.textContent = dashboardState.pagination.currentPage;
      totalPages.textContent = dashboardState.pagination.totalPages;
      prevBtn.disabled = dashboardState.pagination.currentPage === 1;
      nextBtn.disabled = dashboardState.pagination.currentPage === dashboardState.pagination.totalPages;
  }

  static showNotification(message, type = 'info') {
      const notification = document.createElement('div');
      notification.className = `notification ${type}`;
      notification.textContent = message;
      document.body.appendChild(notification);

      setTimeout(() => {
          notification.classList.add('show');
          setTimeout(() => {
              notification.classList.remove('show');
              setTimeout(() => notification.remove(), 300);
          }, 3000);
      }, 100);
  }

  static showModal(title, content) {
      const modal = document.getElementById('orderModal');
      const modalTitle = modal.querySelector('.modal-header h2');
      const modalBody = modal.querySelector('.modal-body');

      modalTitle.textContent = title;
      modalBody.innerHTML = content;
      modal.style.display = 'flex';
  }
}

// Event Handlers
class EventHandlers {
  static init() {
      // Mobile menu toggle
      document.querySelector('.mobile-menu-toggle').addEventListener('click', () => {
          document.querySelector('.sidebar').classList.add('show');
      });

      document.querySelector('.mobile-close').addEventListener('click', () => {
          document.querySelector('.sidebar').classList.remove('show');
      });

      // Navigation
      document.querySelectorAll('.nav-item').forEach(item => {
          item.addEventListener('click', () => {
              this.handleNavigation(item.dataset.page);
          });
      });

      // Modal close buttons
      document.querySelectorAll('.close-modal, .modal-close').forEach(btn => {
          btn.addEventListener('click', () => {
              document.getElementById('orderModal').style.display = 'none';
          });
      });

      // Pagination
      document.querySelector('.prev-page').addEventListener('click', () => {
          if (dashboardState.pagination.currentPage > 1) {
              dashboardState.pagination.currentPage--;
              this.refreshDashboard();
          }
      });

      document.querySelector('.next-page').addEventListener('click', () => {
          if (dashboardState.pagination.currentPage < dashboardState.pagination.totalPages) {
              dashboardState.pagination.currentPage++;
              this.refreshDashboard();
          }
      });

      // Filters
      document.querySelector('.search-input').addEventListener('input', 
          this.debounce(e => {
              dashboardState.filters.search = e.target.value.toLowerCase();
              this.refreshDashboard();
          }, 300)
      );

      document.querySelector('.status-filter').addEventListener('change', e => {
          dashboardState.filters.status = e.target.value;
          this.refreshDashboard();
      });

      document.querySelector('.date-filter').addEventListener('change', e => {
          dashboardState.filters.dateRange = e.target.value;
          this.refreshDashboard();
      });

      // Generate Report
      document.querySelector('.generate-report-btn').addEventListener('click', 
          this.handleReportGeneration
      );

      // Table Actions
      document.querySelector('.data-table').addEventListener('click', e => {
          const btn = e.target.closest('.action-button');
          if (!btn) return;

          const orderId = btn.dataset.id;
          if (btn.classList.contains('view-btn')) {
              this.handleViewOrder(orderId);
          } else if (btn.classList.contains('edit-btn')) {
              this.handleEditOrder(orderId);
          } else if (btn.classList.contains('delete-btn')) {
              this.handleDeleteOrder(orderId);
          }
      });
  }

  static handleNavigation(page) {
      document.querySelectorAll('.nav-item').forEach(item => {
          item.classList.toggle('active', item.dataset.page === page);
      });
      dashboardState.currentPage = page;
      this.refreshDashboard();
  }

  static async refreshDashboard() {
      const filteredOrders = this.getFilteredOrders();
      DashboardUI.updateOrdersTable(filteredOrders);
      DashboardUI.updateStatistics(MockDataGenerator.generateStatistics(filteredOrders));
  }

  static getFilteredOrders() {
      let filtered = [...dashboardState.orders];

      // Apply search filter
      if (dashboardState.filters.search) {
          filtered = filtered.filter(order => 
              order.id.toLowerCase().includes(dashboardState.filters.search) ||
              order.customer.toLowerCase().includes(dashboardState.filters.search) ||
              order.product.toLowerCase().includes(dashboardState.filters.search)
          );
      }

      // Apply status filter
      if (dashboardState.filters.status !== 'all') {
          filtered = filtered.filter(order => 
              order.status === dashboardState.filters.status
          );
      }

      // Apply date filter
      const today = new Date();
      const startOfDay = new Date(today.setHours(0, 0, 0, 0));

      switch (dashboardState.filters.dateRange) {
          case 'today':
              filtered = filtered.filter(order => 
                  new Date(order.date) >= startOfDay
              );
              break;
          case 'week':
              const weekAgo = new Date(startOfDay - 7 * 24 * 60 * 60 * 1000);
              filtered = filtered.filter(order => 
                  new Date(order.date) >= weekAgo
              );
              break;
          case 'month':
              const monthAgo = new Date(today.getFullYear(), today.getMonth() - 1, today.getDate());
              filtered = filtered.filter(order => 
                  new Date(order.date) >= monthAgo
              );
              break;
      }

      return filtered;
  }

  static handleViewOrder(orderId) {
      const order = dashboardState.orders.find(o => o.id === orderId);
      if (!order) return;

      const content = `
          <div class="order-details">
              <p><strong>Order ID:</strong> ${order.id}</p>
              <p><strong>Customer:</strong> ${order.customer}</p>
              <p><strong>Product:</strong> ${order.product}</p>
              <p><strong>Amount:</strong> ₱${order.amount.toLocaleString()}</p>
              <p><strong>Status:</strong> 
                  <span class="status-badge ${order.status}">${order.status}</span>
              </p>
              <p><strong>Date:</strong> ${order.date}</p>
          </div>
      `;

      DashboardUI.showModal('Order Details', content);
  }

  static handleEditOrder(orderId) {
      const order = dashboardState.orders.find(o => o.id === orderId);
      if (!order) return;

      const content = `
          <form id="editOrderForm" class="edit-form">
              <div class="form-group">
                  <label>Customer Name</label>
                  <input type="text" value="${order.customer}" required>
              </div>
              <div class="form-group">
                  <label>Product</label>
                  <input type="text" value="${order.product}" required>
              </div>
              <div class="form-group">
                  <label>Amount</label>
                  <input type="number" value="${order.amount}" required>
              </div>
              <div class="form-group">
                  <label>Status</label>
                  <select>
                      <option value="pending" ${order.status === 'pending' ? 'selected' : ''}>Pending</option>
                      <option value="processing" ${order.status === 'processing' ? 'selected' : ''}>Processing</option>
                      <option value="completed" ${order.status === 'completed' ? 'selected' : ''}>Completed</option>
                      <option value="cancelled" ${order.status === 'cancelled' ? 'selected' : ''}>Cancelled</option>
                  </select>
              </div>
              <button type="submit" class="save-btn">Save Changes</button>
          </form>
      `;

      DashboardUI.showModal('Edit Order', content);

      document.getElementById('editOrderForm').addEventListener('submit', e => {
          e.preventDefault();
          // Handle form submission here
          DashboardUI.showNotification('Order updated successfully', 'success');
          document.getElementById('orderModal').style.display = 'none';
      });
  }

  static async handleDeleteOrder(orderId) {
      if (confirm('Are you sure you want to delete this order?')) {
          dashboardState.orders = dashboardState.orders.filter(o => o.id !== orderId);
          await this.refreshDashboard();
          DashboardUI.showNotification('Order deleted successfully', 'success');
      }
  }

  static handleReportGeneration() {
      const filteredOrders = this.getFilteredOrders();
      const csv = this.generateCSV(filteredOrders);
      this.downloadCSV(csv, `orders_report_${new Date().toISOString().split('T')[0]}.csv`);
      DashboardUI.showNotification('Report generated successfully', 'success');
  }

  static generateCSV(orders) {
      const headers = ['Order ID', 'Customer', 'Product', 'Amount', 'Status', 'Date'];
      const rows = orders.map(order => [
          order.id,
          order.customer,
          order.product,
          order.amount,
          order.status,
          order.date
      ]);

      return [headers, ...rows]
          .map(row => row.join(','))
          .join('\n');
  }

  static downloadCSV(csv, filename) {
      const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
      const link = document.createElement('a');
      link.href = URL.createObjectURL(blob);
      link.download = filename;
      link.click();
  }

  static debounce(func, wait) {
      let timeout;
      return function executedFunction(...args) {
          const later = () => {
              clearTimeout(timeout);
              func(...args);
          };
          clearTimeout(timeout);
          timeout = setTimeout(later, wait);
      };
  }
}

// Initialize Dashboard
document.addEventListener('DOMContentLoaded', async () => {
  // Load mock data
  dashboardState.orders = MockDataGenerator.generateOrders();
  
  // Initialize event handlers
  EventHandlers.init();
  
  // Initial dashboard refresh
  await EventHandlers.refreshDashboard();
});

