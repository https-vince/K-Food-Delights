<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';

// Ensure user is logged in and has permission
requireAdminLogin();
if (!hasPermission('manage_inventory')) {
    header('Location: ../../dashboard.php');
    exit();
}

$admin = getCurrentAdmin();
$pageTitle = "Inventory Management";
$currentModule = "inventory";

// Include the common header
include '../../includes/header_common.php';
?>
    <div class="admin-container">
        <?php include '../../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <?php include '../../includes/header.php'; ?>
            
            <div class="content-wrapper">
                <div class="content-header">
                    <h1>Inventory Management</h1>
                    <div class="page-actions">
                        <button class="btn btn-primary" onclick="showAddModal('raw')">
                            <i class="fas fa-plus"></i> Add Raw Material
                        </button>
                        <button class="btn btn-primary" onclick="showAddModal('finished')">
                            <i class="fas fa-plus"></i> Add Finished Product
                        </button>
                    </div>
                </div>

                <!-- Inventory Summary Cards -->
                <div class="summary-cards">
                    <div class="card">
                        <h3>Raw Materials</h3>
                        <div class="card-stats">
                            <div class="stat" id="rawMaterialsCount">Loading...</div>
                            <div class="stat" id="lowStockRawMaterials">Loading...</div>
                        </div>
                    </div>
                    <div class="card">
                        <h3>Finished Products</h3>
                        <div class="card-stats">
                            <div class="stat" id="finishedProductsCount">Loading...</div>
                            <div class="stat" id="lowStockProducts">Loading...</div>
                        </div>
                    </div>
                </div>

                <!-- Tabs -->
                <div class="inventory-tabs">
                    <button class="tab-btn active" data-tab="raw-materials">Raw Materials</button>
                    <button class="tab-btn" data-tab="finished-products">Finished Products</button>
                    <button class="tab-btn" data-tab="transactions">Transactions</button>
                    <button class="tab-btn" data-tab="alerts">Alerts</button>
                </div>

                <!-- Tab Content -->
                <div class="tab-content">
                    <!-- Raw Materials Tab -->
                    <div class="tab-pane active" id="raw-materials">
                        <div class="table-filters">
                            <input type="text" id="rawMaterialSearch" placeholder="Search raw materials...">
                            <select id="rawCategoryFilter">
                                <option value="">All Categories</option>
                            </select>
                        </div>
                        <div class="table-responsive">
                            <table class="data-table" id="rawMaterialsTable">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Category</th>
                                        <th>Current Stock</th>
                                        <th>Unit</th>
                                        <th>Supplier</th>
                                        <th>Expiration</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Filled by JavaScript -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Finished Products Tab -->
                    <div class="tab-pane" id="finished-products">
                        <div class="table-filters">
                            <input type="text" id="productSearch" placeholder="Search products...">
                            <select id="productCategoryFilter">
                                <option value="">All Categories</option>
                            </select>
                        </div>
                        <div class="table-responsive">
                            <table class="data-table" id="productsTable">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Category</th>
                                        <th>Current Stock</th>
                                        <th>Unit</th>
                                        <th>Price</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Filled by JavaScript -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Transactions Tab -->
                    <div class="tab-pane" id="transactions">
                        <div class="table-filters">
                            <input type="text" id="transactionSearch" placeholder="Search transactions...">
                            <select id="transactionTypeFilter">
                                <option value="">All Types</option>
                                <option value="stock_in">Stock In</option>
                                <option value="stock_out">Stock Out</option>
                                <option value="adjustment">Adjustment</option>
                            </select>
                            <input type="date" id="transactionDateFilter">
                        </div>
                        <div class="table-responsive">
                            <table class="data-table" id="transactionsTable">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Type</th>
                                        <th>Item</th>
                                        <th>Quantity</th>
                                        <th>Reference</th>
                                        <th>Created By</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Filled by JavaScript -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Alerts Tab -->
                    <div class="tab-pane" id="alerts">
                        <div class="alerts-container">
                            <!-- Filled by JavaScript -->
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modals -->
    <!-- Add/Edit Raw Material Modal -->
    <div class="modal" id="rawMaterialModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="rawMaterialModalTitle">Add Raw Material</h2>
                <button class="close-btn">&times;</button>
            </div>
            <div class="modal-body">
                <form id="rawMaterialForm">
                    <input type="hidden" id="rawMaterialId">
                    <div class="form-group">
                        <label for="materialName">Name</label>
                        <input type="text" id="materialName" required>
                    </div>
                    <div class="form-group">
                        <label for="materialCategory">Category</label>
                        <select id="materialCategory" required>
                            <!-- Filled by JavaScript -->
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="materialStock">Current Stock</label>
                            <input type="number" id="materialStock" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label for="materialUnit">Unit</label>
                            <input type="text" id="materialUnit" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="materialMinStock">Minimum Stock</label>
                            <input type="number" id="materialMinStock" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label for="materialCost">Cost per Unit</label>
                            <input type="number" id="materialCost" step="0.01" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="materialSupplier">Supplier</label>
                        <select id="materialSupplier" required>
                            <!-- Filled by JavaScript -->
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="materialExpiration">Expiration Date</label>
                        <input type="date" id="materialExpiration" required>
                    </div>
                    <div class="form-group">
                        <label for="materialLocation">Storage Location</label>
                        <input type="text" id="materialLocation">
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Save</button>
                        <button type="button" class="btn btn-secondary" onclick="closeModal('rawMaterialModal')">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add/Edit Finished Product Modal -->
    <div class="modal" id="productModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="productModalTitle">Add Finished Product</h2>
                <button class="close-btn">&times;</button>
            </div>
            <div class="modal-body">
                <form id="productForm">
                    <input type="hidden" id="productId">
                    <div class="form-group">
                        <label for="productName">Name</label>
                        <input type="text" id="productName" required>
                    </div>
                    <div class="form-group">
                        <label for="productCategory">Category</label>
                        <select id="productCategory" required>
                            <!-- Filled by JavaScript -->
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="productStock">Current Stock</label>
                            <input type="number" id="productStock" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label for="productUnit">Unit</label>
                            <input type="text" id="productUnit" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="productMinStock">Minimum Stock</label>
                            <input type="number" id="productMinStock" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label for="productPrice">Selling Price</label>
                            <input type="number" id="productPrice" step="0.01" required>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Save</button>
                        <button type="button" class="btn btn-secondary" onclick="closeModal('productModal')">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Stock Transaction Modal -->
    <div class="modal" id="transactionModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="transactionModalTitle">New Stock Transaction</h2>
                <button class="close-btn">&times;</button>
            </div>
            <div class="modal-body">
                <form id="transactionForm">
                    <div class="form-group">
                        <label for="transactionType">Transaction Type</label>
                        <select id="transactionType" required>
                            <option value="stock_in">Stock In</option>
                            <option value="stock_out">Stock Out</option>
                            <option value="adjustment">Adjustment</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="itemType">Item Type</label>
                        <select id="itemType" required>
                            <option value="raw_material">Raw Material</option>
                            <option value="finished_product">Finished Product</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="itemId">Item</label>
                        <select id="itemId" required>
                            <!-- Filled by JavaScript based on item type -->
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="quantity">Quantity</label>
                            <input type="number" id="quantity" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label for="unitPrice">Unit Price</label>
                            <input type="number" id="unitPrice" step="0.01" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="reference">Reference No.</label>
                        <input type="text" id="reference">
                    </div>
                    <div class="form-group">
                        <label for="notes">Notes</label>
                        <textarea id="notes"></textarea>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Save</button>
                        <button type="button" class="btn btn-secondary" onclick="closeModal('transactionModal')">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/js/all.min.js"></script>
    <script src="../../js/inventory.js"></script>
</body>
</html>
