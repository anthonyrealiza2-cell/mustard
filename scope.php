<?php
require_once 'config/database.php';
require_once 'includes/search_functions.php';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Handle search
$search_term = $_GET['search'] ?? '';
$type_filter = $_GET['project_type'] ?? '';
$status_filter = $_GET['status'] ?? '';
$priority_filter = $_GET['priority'] ?? '';

$filters = [
    'project_type' => $type_filter,
    'status' => $status_filter,
    'priority' => $priority_filter
];

$search_performed = !empty($search_term) || !empty($type_filter) || !empty($status_filter) || !empty($priority_filter);

if ($search_performed) {
    $scopes = searchScope($db, $search_term, $filters);
} else {
    // Fetch all scopes
    $query = "SELECT * FROM scope_tbl ORDER BY scope_id DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $scopes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $errors = [];
    $form_data = [];
    
    if (isset($_POST['add'])) {
        // Validate required fields
        $required = ['scope_code', 'scope_name', 'project_type'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
            } else {
                $form_data[$field] = $_POST[$field];
            }
        }
        
        if (empty($errors)) {
            try {
                $query = "INSERT INTO scope_tbl 
                         (scope_code, scope_name, project_type, description, start_date, end_date,
                          materials_required, parts_required, manpower_required, devices_required,
                          processes_involved, estimated_cost, actual_cost, status, priority, created_by) 
                         VALUES 
                         (:scope_code, :scope_name, :project_type, :description, :start_date, :end_date,
                          :materials_required, :parts_required, :manpower_required, :devices_required,
                          :processes_involved, :estimated_cost, :actual_cost, :status, :priority, :created_by)";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':scope_code', $_POST['scope_code']);
                $stmt->bindParam(':scope_name', $_POST['scope_name']);
                $stmt->bindParam(':project_type', $_POST['project_type']);
                $stmt->bindParam(':description', $_POST['description']);
                $stmt->bindParam(':start_date', $_POST['start_date']);
                $stmt->bindParam(':end_date', $_POST['end_date']);
                $stmt->bindParam(':materials_required', $_POST['materials_required']);
                $stmt->bindParam(':parts_required', $_POST['parts_required']);
                $stmt->bindParam(':manpower_required', $_POST['manpower_required']);
                $stmt->bindParam(':devices_required', $_POST['devices_required']);
                $stmt->bindParam(':processes_involved', $_POST['processes_involved']);
                $stmt->bindParam(':estimated_cost', $_POST['estimated_cost']);
                $stmt->bindParam(':actual_cost', $_POST['actual_cost']);
                $stmt->bindParam(':status', $_POST['status']);
                $stmt->bindParam(':priority', $_POST['priority']);
                $stmt->bindParam(':created_by', $_POST['created_by']);
                
                if ($stmt->execute()) {
                    $_SESSION['message'] = "Scope added successfully";
                    $_SESSION['msg_type'] = "success";
                }
            } catch (PDOException $e) {
                if ($e->errorInfo[1] == 1062) {
                    $errors[] = "Scope code already exists";
                } else {
                    $errors[] = "Database error: " . $e->getMessage();
                }
            }
        }
        
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['form_data'] = $form_data;
        }
        
        header("Location: scope.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
        exit();
    }
    
    elseif (isset($_POST['edit'])) {
        $query = "UPDATE scope_tbl SET 
                  scope_code = :scope_code,
                  scope_name = :scope_name,
                  project_type = :project_type,
                  description = :description,
                  start_date = :start_date,
                  end_date = :end_date,
                  materials_required = :materials_required,
                  parts_required = :parts_required,
                  manpower_required = :manpower_required,
                  devices_required = :devices_required,
                  processes_involved = :processes_involved,
                  estimated_cost = :estimated_cost,
                  actual_cost = :actual_cost,
                  status = :status,
                  priority = :priority,
                  created_by = :created_by
                  WHERE scope_id = :scope_id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':scope_code', $_POST['scope_code']);
        $stmt->bindParam(':scope_name', $_POST['scope_name']);
        $stmt->bindParam(':project_type', $_POST['project_type']);
        $stmt->bindParam(':description', $_POST['description']);
        $stmt->bindParam(':start_date', $_POST['start_date']);
        $stmt->bindParam(':end_date', $_POST['end_date']);
        $stmt->bindParam(':materials_required', $_POST['materials_required']);
        $stmt->bindParam(':parts_required', $_POST['parts_required']);
        $stmt->bindParam(':manpower_required', $_POST['manpower_required']);
        $stmt->bindParam(':devices_required', $_POST['devices_required']);
        $stmt->bindParam(':processes_involved', $_POST['processes_involved']);
        $stmt->bindParam(':estimated_cost', $_POST['estimated_cost']);
        $stmt->bindParam(':actual_cost', $_POST['actual_cost']);
        $stmt->bindParam(':status', $_POST['status']);
        $stmt->bindParam(':priority', $_POST['priority']);
        $stmt->bindParam(':created_by', $_POST['created_by']);
        $stmt->bindParam(':scope_id', $_POST['scope_id']);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Scope updated successfully";
            $_SESSION['msg_type'] = "success";
        } else {
            $_SESSION['message'] = "Error updating scope";
            $_SESSION['msg_type'] = "error";
        }
        
        header("Location: scope.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
        exit();
    }
    
    elseif (isset($_POST['delete'])) {
        $query = "DELETE FROM scope_tbl WHERE scope_id = :scope_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':scope_id', $_POST['scope_id']);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Scope deleted successfully";
            $_SESSION['msg_type'] = "success";
        } else {
            $_SESSION['message'] = "Error deleting scope";
            $_SESSION['msg_type'] = "error";
        }
        
        header("Location: scope.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
        exit();
    }
}

// Calculate totals
$total_estimated = 0;
$total_actual = 0;
$variance = 0;

foreach ($scopes as $scope) {
    $total_estimated += $scope['estimated_cost'] ?? 0;
    $total_actual += $scope['actual_cost'] ?? 0;
}

// Display messages
$display_message = $_SESSION['message'] ?? '';
$display_msg_type = $_SESSION['msg_type'] ?? '';
unset($_SESSION['message'], $_SESSION['msg_type']);

$validation_errors = $_SESSION['errors'] ?? [];
$old_form_data = $_SESSION['form_data'] ?? [];
unset($_SESSION['errors'], $_SESSION['form_data']);
?>

<h2><i class="fas fa-project-diagram"></i> Scope Management</h2>

<?php if ($display_message): ?>
    <div class="alert alert-<?php echo $display_msg_type; ?>">
        <i class="fas fa-<?php echo $display_msg_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($display_message); ?>
    </div>
<?php endif; ?>

<?php if (!empty($validation_errors)): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-triangle"></i>
        <strong>Please fix the following errors:</strong>
        <ul style="margin-top: 10px; margin-left: 20px;">
            <?php foreach ($validation_errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- Summary Cards -->
<div class="stats-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 20px;">
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-calculator"></i>
        </div>
        <div class="stat-content">
            <h3>Total Estimated</h3>
            <div class="number">₱<?php echo number_format($total_estimated, 2); ?></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-chart-line"></i>
        </div>
        <div class="stat-content">
            <h3>Total Actual</h3>
            <div class="number">₱<?php echo number_format($total_actual, 2); ?></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-balance-scale"></i>
        </div>
        <div class="stat-content">
            <h3>Variance</h3>
            <div class="number <?php echo ($total_actual - $total_estimated) > 0 ? 'text-danger' : 'text-success'; ?>">
                ₱<?php echo number_format($total_actual - $total_estimated, 2); ?>
            </div>
        </div>
    </div>
</div>

<!-- Search Section -->
<div class="search-section">
    <div class="search-header">
        <i class="fas fa-search"></i>
        <h3>Search Scopes</h3>
    </div>
    
    <form method="GET" class="search-bar" id="searchForm">
        <div class="search-input" style="flex: 2;">
            <i class="fas fa-search"></i>
            <input type="text" 
                   name="search" 
                   placeholder="Search by code, name, description..." 
                   value="<?php echo htmlspecialchars($search_term); ?>">
        </div>
        
        <div class="filter-group">
            <select name="project_type" class="filter-select" onchange="this.form.submit()">
                <option value="">All Types</option>
                <option value="INTERNAL" <?php echo $type_filter == 'INTERNAL' ? 'selected' : ''; ?>>Internal</option>
                <option value="EXTERNAL" <?php echo $type_filter == 'EXTERNAL' ? 'selected' : ''; ?>>External</option>
                <option value="MAINTENANCE" <?php echo $type_filter == 'MAINTENANCE' ? 'selected' : ''; ?>>Maintenance</option>
                <option value="DEVELOPMENT" <?php echo $type_filter == 'DEVELOPMENT' ? 'selected' : ''; ?>>Development</option>
            </select>
        </div>
        
        <div class="filter-group">
            <select name="status" class="filter-select" onchange="this.form.submit()">
                <option value="">All Status</option>
                <option value="PLANNING" <?php echo $status_filter == 'PLANNING' ? 'selected' : ''; ?>>Planning</option>
                <option value="IN PROGRESS" <?php echo $status_filter == 'IN PROGRESS' ? 'selected' : ''; ?>>In Progress</option>
                <option value="COMPLETED" <?php echo $status_filter == 'COMPLETED' ? 'selected' : ''; ?>>Completed</option>
                <option value="ON HOLD" <?php echo $status_filter == 'ON HOLD' ? 'selected' : ''; ?>>On Hold</option>
                <option value="CANCELLED" <?php echo $status_filter == 'CANCELLED' ? 'selected' : ''; ?>>Cancelled</option>
            </select>
        </div>
        
        <button type="submit" class="search-btn">
            <i class="fas fa-search"></i> Search
        </button>
        
        <?php if ($search_performed): ?>
            <a href="scope.php" class="reset-btn">
                <i class="fas fa-times"></i> Clear
            </a>
        <?php endif; ?>
    </form>
    
    <!-- Priority Filters -->
    <div class="quick-filters" style="margin-top: 1rem;">
        <span class="filter-badge <?php echo $priority_filter == '' ? 'active' : ''; ?>" onclick="filterByPriority('')">
            All Priorities
        </span>
        <span class="filter-badge <?php echo $priority_filter == 'LOW' ? 'active' : ''; ?>" onclick="filterByPriority('LOW')">
            <i class="fas fa-arrow-down"></i> Low
        </span>
        <span class="filter-badge <?php echo $priority_filter == 'MEDIUM' ? 'active' : ''; ?>" onclick="filterByPriority('MEDIUM')">
            <i class="fas fa-minus"></i> Medium
        </span>
        <span class="filter-badge <?php echo $priority_filter == 'HIGH' ? 'active' : ''; ?>" onclick="filterByPriority('HIGH')">
            <i class="fas fa-arrow-up"></i> High
        </span>
        <span class="filter-badge <?php echo $priority_filter == 'CRITICAL' ? 'active' : ''; ?>" onclick="filterByPriority('CRITICAL')">
            <i class="fas fa-exclamation"></i> Critical
        </span>
    </div>
</div>

<?php if ($search_performed): ?>
    <?php displaySearchResultsCount(count($scopes)); ?>
<?php endif; ?>

<!-- Add Button -->
<button class="btn btn-primary" onclick="document.getElementById('addModal').classList.add('active')">
    <i class="fas fa-plus"></i> Add New Scope
</button>

<!-- Scopes Table -->
<div class="table-container">
    <h3>
        <i class="fas fa-list"></i>
        Scopes List
        <?php if ($search_performed): ?>
            <small style="font-size: 0.9rem; color: var(--text-light); margin-left: 10px;">
                (Filtered results)
            </small>
        <?php endif; ?>
    </h3>
    
    <?php if (empty($scopes)): ?>
        <div class="empty-state">
            <i class="fas fa-project-diagram"></i>
            <p>No scopes found</p>
            <?php if ($search_performed): ?>
                <p>Try different search criteria</p>
                <a href="scope.php" class="btn btn-primary">Clear Filters</a>
            <?php else: ?>
                <p>Click "Add New Scope" to create your first scope</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Priority</th>
                        <th>Timeline</th>
                        <th>Estimated</th>
                        <th>Actual</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($scopes as $scope): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($scope['scope_code']); ?></strong></td>
                        <td><?php echo htmlspecialchars($scope['scope_name']); ?></td>
                        <td>
                            <span class="status-badge <?php 
                                echo $scope['project_type'] == 'INTERNAL' ? 'status-info' : 
                                    ($scope['project_type'] == 'EXTERNAL' ? 'status-primary' : 
                                    ($scope['project_type'] == 'MAINTENANCE' ? 'status-warning' : 'status-success')); ?>">
                                <?php echo $scope['project_type']; ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-badge <?php 
                                echo $scope['priority'] == 'LOW' ? 'status-info' : 
                                    ($scope['priority'] == 'MEDIUM' ? 'status-warning' : 
                                    ($scope['priority'] == 'HIGH' ? 'status-primary' : 'status-danger')); ?>">
                                <i class="fas fa-<?php 
                                    echo $scope['priority'] == 'LOW' ? 'arrow-down' : 
                                        ($scope['priority'] == 'MEDIUM' ? 'minus' : 
                                        ($scope['priority'] == 'HIGH' ? 'arrow-up' : 'exclamation')); ?>"></i>
                                <?php echo $scope['priority']; ?>
                            </span>
                        </td>
                        <td>
                            <?php 
                            if ($scope['start_date'] && $scope['end_date']) {
                                echo date('m/d', strtotime($scope['start_date'])) . ' - ' . date('m/d', strtotime($scope['end_date']));
                            } else {
                                echo 'TBD';
                            }
                            ?>
                        </td>
                        <td>₱<?php echo number_format($scope['estimated_cost'] ?? 0, 2); ?></td>
                        <td>₱<?php echo number_format($scope['actual_cost'] ?? 0, 2); ?></td>
                        <td>
                            <span class="status-badge <?php 
                                echo $scope['status'] == 'COMPLETED' ? 'status-success' : 
                                    ($scope['status'] == 'IN PROGRESS' ? 'status-primary' : 
                                    ($scope['status'] == 'PLANNING' ? 'status-info' : 
                                    ($scope['status'] == 'ON HOLD' ? 'status-warning' : 'status-danger'))); ?>">
                                <?php echo $scope['status']; ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-group">
                                <button class="btn btn-sm btn-primary" onclick="editScope(<?php echo htmlspecialchars(json_encode($scope)); ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-info" onclick="viewScope(<?php echo htmlspecialchars(json_encode($scope)); ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this scope?')">
                                    <input type="hidden" name="scope_id" value="<?php echo $scope['scope_id']; ?>">
                                    <?php if ($search_performed): ?>
                                        <?php foreach ($_GET as $key => $value): ?>
                                            <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($value); ?>">
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    <button type="submit" name="delete" class="btn btn-sm btn-danger">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Add Modal -->
<div id="addModal" class="modal">
    <div class="modal-content" style="max-width: 700px;">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle"></i> Add New Scope</h3>
            <button class="modal-close" onclick="document.getElementById('addModal').classList.remove('active')">&times;</button>
        </div>
        <form method="POST">
            <?php if ($search_performed): ?>
                <?php foreach ($_GET as $key => $value): ?>
                    <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($value); ?>">
                <?php endforeach; ?>
            <?php endif; ?>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-barcode"></i> Scope Code *</label>
                    <input type="text" name="scope_code" required value="<?php echo isset($old_form_data['scope_code']) ? htmlspecialchars($old_form_data['scope_code']) : ''; ?>" placeholder="e.g., SCP-001">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Scope Name *</label>
                    <input type="text" name="scope_name" required value="<?php echo isset($old_form_data['scope_name']) ? htmlspecialchars($old_form_data['scope_name']) : ''; ?>" placeholder="e.g., New Production Line">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-layer-group"></i> Project Type *</label>
                    <select name="project_type" required>
                        <option value="">Select Type</option>
                        <option value="INTERNAL" <?php echo (isset($old_form_data['project_type']) && $old_form_data['project_type'] == 'INTERNAL') ? 'selected' : ''; ?>>Internal</option>
                        <option value="EXTERNAL" <?php echo (isset($old_form_data['project_type']) && $old_form_data['project_type'] == 'EXTERNAL') ? 'selected' : ''; ?>>External</option>
                        <option value="MAINTENANCE" <?php echo (isset($old_form_data['project_type']) && $old_form_data['project_type'] == 'MAINTENANCE') ? 'selected' : ''; ?>>Maintenance</option>
                        <option value="DEVELOPMENT" <?php echo (isset($old_form_data['project_type']) && $old_form_data['project_type'] == 'DEVELOPMENT') ? 'selected' : ''; ?>>Development</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-exclamation-triangle"></i> Priority</label>
                    <select name="priority">
                        <option value="LOW" <?php echo (isset($old_form_data['priority']) && $old_form_data['priority'] == 'LOW') ? 'selected' : ''; ?>>Low</option>
                        <option value="MEDIUM" <?php echo (!isset($old_form_data['priority']) || $old_form_data['priority'] == 'MEDIUM') ? 'selected' : ''; ?>>Medium</option>
                        <option value="HIGH" <?php echo (isset($old_form_data['priority']) && $old_form_data['priority'] == 'HIGH') ? 'selected' : ''; ?>>High</option>
                        <option value="CRITICAL" <?php echo (isset($old_form_data['priority']) && $old_form_data['priority'] == 'CRITICAL') ? 'selected' : ''; ?>>Critical</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-calendar"></i> Start Date</label>
                    <input type="date" name="start_date" value="<?php echo isset($old_form_data['start_date']) ? htmlspecialchars($old_form_data['start_date']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-calendar"></i> End Date</label>
                    <input type="date" name="end_date" value="<?php echo isset($old_form_data['end_date']) ? htmlspecialchars($old_form_data['end_date']) : ''; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-dollar-sign"></i> Estimated Cost</label>
                    <input type="number" step="0.01" name="estimated_cost" value="<?php echo isset($old_form_data['estimated_cost']) ? htmlspecialchars($old_form_data['estimated_cost']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-dollar-sign"></i> Actual Cost</label>
                    <input type="number" step="0.01" name="actual_cost" value="<?php echo isset($old_form_data['actual_cost']) ? htmlspecialchars($old_form_data['actual_cost']) : ''; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-info-circle"></i> Status</label>
                    <select name="status">
                        <option value="PLANNING" <?php echo (!isset($old_form_data['status']) || $old_form_data['status'] == 'PLANNING') ? 'selected' : ''; ?>>Planning</option>
                        <option value="IN PROGRESS" <?php echo (isset($old_form_data['status']) && $old_form_data['status'] == 'IN PROGRESS') ? 'selected' : ''; ?>>In Progress</option>
                        <option value="COMPLETED" <?php echo (isset($old_form_data['status']) && $old_form_data['status'] == 'COMPLETED') ? 'selected' : ''; ?>>Completed</option>
                        <option value="ON HOLD" <?php echo (isset($old_form_data['status']) && $old_form_data['status'] == 'ON HOLD') ? 'selected' : ''; ?>>On Hold</option>
                        <option value="CANCELLED" <?php echo (isset($old_form_data['status']) && $old_form_data['status'] == 'CANCELLED') ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Created By</label>
                    <input type="text" name="created_by" value="<?php echo isset($old_form_data['created_by']) ? htmlspecialchars($old_form_data['created_by']) : ''; ?>" placeholder="e.g., Admin">
                </div>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-align-left"></i> Description</label>
                <textarea name="description" rows="2"><?php echo isset($old_form_data['description']) ? htmlspecialchars($old_form_data['description']) : ''; ?></textarea>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-box"></i> Materials Required</label>
                <textarea name="materials_required" rows="2" placeholder="List materials needed..."><?php echo isset($old_form_data['materials_required']) ? htmlspecialchars($old_form_data['materials_required']) : ''; ?></textarea>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-cogs"></i> Parts Required</label>
                <textarea name="parts_required" rows="2" placeholder="List parts needed..."><?php echo isset($old_form_data['parts_required']) ? htmlspecialchars($old_form_data['parts_required']) : ''; ?></textarea>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-users"></i> Manpower Required</label>
                <textarea name="manpower_required" rows="2" placeholder="List manpower requirements..."><?php echo isset($old_form_data['manpower_required']) ? htmlspecialchars($old_form_data['manpower_required']) : ''; ?></textarea>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-laptop"></i> Devices Required</label>
                <textarea name="devices_required" rows="2" placeholder="List devices needed..."><?php echo isset($old_form_data['devices_required']) ? htmlspecialchars($old_form_data['devices_required']) : ''; ?></textarea>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-industry"></i> Processes Involved</label>
                <textarea name="processes_involved" rows="2" placeholder="List processes involved..."><?php echo isset($old_form_data['processes_involved']) ? htmlspecialchars($old_form_data['processes_involved']) : ''; ?></textarea>
            </div>
            
            <div class="form-row" style="gap: 10px;">
                <button type="submit" name="add" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i> Add Scope
                </button>
                <button type="button" class="btn btn-outline" onclick="document.getElementById('addModal').classList.remove('active')" style="flex: 1;">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal">
    <div class="modal-content" style="max-width: 700px;">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Edit Scope</h3>
            <button class="modal-close" onclick="document.getElementById('editModal').classList.remove('active')">&times;</button>
        </div>
        <form method="POST" id="editForm">
            <input type="hidden" name="scope_id" id="edit_scope_id">
            <?php if ($search_performed): ?>
                <?php foreach ($_GET as $key => $value): ?>
                    <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($value); ?>">
                <?php endforeach; ?>
            <?php endif; ?>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-barcode"></i> Scope Code *</label>
                    <input type="text" name="scope_code" id="edit_scope_code" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Scope Name *</label>
                    <input type="text" name="scope_name" id="edit_scope_name" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-layer-group"></i> Project Type *</label>
                    <select name="project_type" id="edit_project_type" required>
                        <option value="INTERNAL">Internal</option>
                        <option value="EXTERNAL">External</option>
                        <option value="MAINTENANCE">Maintenance</option>
                        <option value="DEVELOPMENT">Development</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-exclamation-triangle"></i> Priority</label>
                    <select name="priority" id="edit_priority">
                        <option value="LOW">Low</option>
                        <option value="MEDIUM">Medium</option>
                        <option value="HIGH">High</option>
                        <option value="CRITICAL">Critical</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-calendar"></i> Start Date</label>
                    <input type="date" name="start_date" id="edit_start_date">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-calendar"></i> End Date</label>
                    <input type="date" name="end_date" id="edit_end_date">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-dollar-sign"></i> Estimated Cost</label>
                    <input type="number" step="0.01" name="estimated_cost" id="edit_estimated_cost">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-dollar-sign"></i> Actual Cost</label>
                    <input type="number" step="0.01" name="actual_cost" id="edit_actual_cost">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-info-circle"></i> Status</label>
                    <select name="status" id="edit_status">
                        <option value="PLANNING">Planning</option>
                        <option value="IN PROGRESS">In Progress</option>
                        <option value="COMPLETED">Completed</option>
                        <option value="ON HOLD">On Hold</option>
                        <option value="CANCELLED">Cancelled</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Created By</label>
                    <input type="text" name="created_by" id="edit_created_by">
                </div>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-align-left"></i> Description</label>
                <textarea name="description" id="edit_description" rows="2"></textarea>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-box"></i> Materials Required</label>
                <textarea name="materials_required" id="edit_materials_required" rows="2"></textarea>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-cogs"></i> Parts Required</label>
                <textarea name="parts_required" id="edit_parts_required" rows="2"></textarea>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-users"></i> Manpower Required</label>
                <textarea name="manpower_required" id="edit_manpower_required" rows="2"></textarea>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-laptop"></i> Devices Required</label>
                <textarea name="devices_required" id="edit_devices_required" rows="2"></textarea>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-industry"></i> Processes Involved</label>
                <textarea name="processes_involved" id="edit_processes_involved" rows="2"></textarea>
            </div>
            
            <div class="form-row" style="gap: 10px;">
                <button type="submit" name="edit" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i> Update Scope
                </button>
                <button type="button" class="btn btn-outline" onclick="document.getElementById('editModal').classList.remove('active')" style="flex: 1;">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- View Modal -->
<div id="viewModal" class="modal">
    <div class="modal-content" style="max-width: 700px;">
        <div class="modal-header">
            <h3><i class="fas fa-eye"></i> Scope Details</h3>
            <button class="modal-close" onclick="document.getElementById('viewModal').classList.remove('active')">&times;</button>
        </div>
        <div class="scope-details" style="padding: 20px; max-height: 60vh; overflow-y: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600; width: 150px;">Scope Code:</td>
                    <td style="padding: 10px;" id="view_scope_code"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Scope Name:</td>
                    <td style="padding: 10px;" id="view_scope_name"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Project Type:</td>
                    <td style="padding: 10px;" id="view_project_type"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Priority:</td>
                    <td style="padding: 10px;" id="view_priority"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Timeline:</td>
                    <td style="padding: 10px;" id="view_timeline"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Estimated Cost:</td>
                    <td style="padding: 10px;" id="view_estimated"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Actual Cost:</td>
                    <td style="padding: 10px;" id="view_actual"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Variance:</td>
                    <td style="padding: 10px;" id="view_variance"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Status:</td>
                    <td style="padding: 10px;" id="view_status"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Description:</td>
                    <td style="padding: 10px;" id="view_description"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Materials Required:</td>
                    <td style="padding: 10px;" id="view_materials"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Parts Required:</td>
                    <td style="padding: 10px;" id="view_parts"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Manpower Required:</td>
                    <td style="padding: 10px;" id="view_manpower"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Devices Required:</td>
                    <td style="padding: 10px;" id="view_devices"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Processes Involved:</td>
                    <td style="padding: 10px;" id="view_processes"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Created By:</td>
                    <td style="padding: 10px;" id="view_created_by"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Created:</td>
                    <td style="padding: 10px;" id="view_created"></td>
                </tr>
            </table>
        </div>
        <div class="form-row" style="gap: 10px; padding: 20px;">
            <button type="button" class="btn btn-primary" onclick="document.getElementById('viewModal').classList.remove('active')" style="flex: 1;">
                <i class="fas fa-check"></i> Close
            </button>
        </div>
    </div>
</div>

<script>
function filterByPriority(priority) {
    const url = new URL(window.location.href);
    if (priority) {
        url.searchParams.set('priority', priority);
    } else {
        url.searchParams.delete('priority');
    }
    window.location.href = url.toString();
}

function editScope(scope) {
    document.getElementById('edit_scope_id').value = scope.scope_id;
    document.getElementById('edit_scope_code').value = scope.scope_code;
    document.getElementById('edit_scope_name').value = scope.scope_name;
    document.getElementById('edit_project_type').value = scope.project_type;
    document.getElementById('edit_priority').value = scope.priority;
    document.getElementById('edit_start_date').value = scope.start_date || '';
    document.getElementById('edit_end_date').value = scope.end_date || '';
    document.getElementById('edit_estimated_cost').value = scope.estimated_cost || '';
    document.getElementById('edit_actual_cost').value = scope.actual_cost || '';
    document.getElementById('edit_status').value = scope.status;
    document.getElementById('edit_created_by').value = scope.created_by || '';
    document.getElementById('edit_description').value = scope.description || '';
    document.getElementById('edit_materials_required').value = scope.materials_required || '';
    document.getElementById('edit_parts_required').value = scope.parts_required || '';
    document.getElementById('edit_manpower_required').value = scope.manpower_required || '';
    document.getElementById('edit_devices_required').value = scope.devices_required || '';
    document.getElementById('edit_processes_involved').value = scope.processes_involved || '';
    
    document.getElementById('editModal').classList.add('active');
}

function viewScope(scope) {
    document.getElementById('view_scope_code').textContent = scope.scope_code;
    document.getElementById('view_scope_name').textContent = scope.scope_name;
    document.getElementById('view_project_type').innerHTML = `<span class="status-badge ${scope.project_type == 'INTERNAL' ? 'status-info' : (scope.project_type == 'EXTERNAL' ? 'status-primary' : (scope.project_type == 'MAINTENANCE' ? 'status-warning' : 'status-success'))}">${scope.project_type}</span>`;
    
    let priorityIcon = scope.priority == 'LOW' ? 'arrow-down' : (scope.priority == 'MEDIUM' ? 'minus' : (scope.priority == 'HIGH' ? 'arrow-up' : 'exclamation'));
    let priorityClass = scope.priority == 'LOW' ? 'status-info' : (scope.priority == 'MEDIUM' ? 'status-warning' : (scope.priority == 'HIGH' ? 'status-primary' : 'status-danger'));
    document.getElementById('view_priority').innerHTML = `<span class="status-badge ${priorityClass}"><i class="fas fa-${priorityIcon}"></i> ${scope.priority}</span>`;
    
    document.getElementById('view_timeline').textContent = scope.start_date && scope.end_date ? 
        `${scope.start_date} to ${scope.end_date}` : 'Not set';
    document.getElementById('view_estimated').textContent = scope.estimated_cost ? '₱' + parseFloat(scope.estimated_cost).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) : '₱0.00';
    document.getElementById('view_actual').textContent = scope.actual_cost ? '₱' + parseFloat(scope.actual_cost).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) : '₱0.00';
    
    let variance = (scope.actual_cost || 0) - (scope.estimated_cost || 0);
    let varianceClass = variance > 0 ? 'text-danger' : 'text-success';
    document.getElementById('view_variance').innerHTML = `<span class="${varianceClass}">₱${variance.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>`;
    
    let statusClass = scope.status == 'COMPLETED' ? 'status-success' : (scope.status == 'IN PROGRESS' ? 'status-primary' : (scope.status == 'PLANNING' ? 'status-info' : (scope.status == 'ON HOLD' ? 'status-warning' : 'status-danger')));
    document.getElementById('view_status').innerHTML = `<span class="status-badge ${statusClass}">${scope.status}</span>`;
    
    document.getElementById('view_description').textContent = scope.description || 'No description';
    document.getElementById('view_materials').textContent = scope.materials_required || 'None';
    document.getElementById('view_parts').textContent = scope.parts_required || 'None';
    document.getElementById('view_manpower').textContent = scope.manpower_required || 'None';
    document.getElementById('view_devices').textContent = scope.devices_required || 'None';
    document.getElementById('view_processes').textContent = scope.processes_involved || 'None';
    document.getElementById('view_created_by').textContent = scope.created_by || 'N/A';
    document.getElementById('view_created').textContent = new Date(scope.created_at).toLocaleString();
    
    document.getElementById('viewModal').classList.add('active');
}

// Show add modal if there are errors
<?php if (!empty($validation_errors)): ?>
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('addModal').classList.add('active');
});
<?php endif; ?>
</script>

<?php include 'includes/footer.php'; ?>