<?php
require_once 'config/database.php';
require_once 'includes/search_functions.php';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Handle search
$search_term = $_GET['search'] ?? '';
$manpower_filter = $_GET['manpower_id'] ?? '';
$process_filter = $_GET['process_id'] ?? '';
$status_filter = $_GET['status'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

$filters = [
    'manpower_id' => $manpower_filter,
    'process_id' => $process_filter,
    'status' => $status_filter,
    'date_from' => $date_from,
    'date_to' => $date_to
];

$search_performed = !empty($search_term) || !empty($manpower_filter) || !empty($process_filter) || 
                    !empty($status_filter) || !empty($date_from) || !empty($date_to);

if ($search_performed) {
    $labor_records = searchDirectLabor($db, $search_term, $filters);
} else {
    // Fetch all labor records
    $query = "SELECT l.*, 
              CONCAT(m.first_name, ' ', m.last_name) as employee_name,
              m.employee_id,
              p.process_name
              FROM direct_labor_tbl l
              LEFT JOIN manpower_tbl m ON l.manpower_id = m.manpower_id
              LEFT JOIN work_process_tbl p ON l.process_id = p.process_id
              ORDER BY l.date DESC, l.start_time DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $labor_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch manpower for dropdown
$manpower = $db->query("SELECT manpower_id, employee_id, first_name, last_name, 
                        CONCAT(employee_id, ' - ', first_name, ' ', last_name) as employee_name 
                        FROM manpower_tbl WHERE status = 'ACTIVE' 
                        ORDER BY first_name")->fetchAll(PDO::FETCH_ASSOC);

// Fetch processes for dropdown
$processes = $db->query("SELECT process_id, process_code, process_name, 
                         CONCAT(process_code, ' - ', process_name) as process_display 
                         FROM work_process_tbl WHERE status = 'ACTIVE' 
                         ORDER BY process_name")->fetchAll(PDO::FETCH_ASSOC);

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $errors = [];
    $form_data = [];
    
    if (isset($_POST['add'])) {
        // Validate required fields
        $required = ['manpower_id', 'date', 'start_time', 'end_time', 'hours_worked', 'productive_hours'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
            } else {
                $form_data[$field] = $_POST[$field];
            }
        }
        
        // Validate time logic
        if (!empty($_POST['start_time']) && !empty($_POST['end_time'])) {
            if ($_POST['end_time'] <= $_POST['start_time']) {
                $errors[] = 'End time must be after start time';
            }
        }
        
        if (empty($errors)) {
            try {
                $query = "INSERT INTO direct_labor_tbl 
                         (manpower_id, process_id, date, start_time, end_time, hours_worked, 
                          overtime_hours, break_hours, productive_hours, task_description, 
                          output_quantity, quality_issues, approved_by, status) 
                         VALUES 
                         (:manpower_id, :process_id, :date, :start_time, :end_time, :hours_worked,
                          :overtime_hours, :break_hours, :productive_hours, :task_description,
                          :output_quantity, :quality_issues, :approved_by, :status)";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':manpower_id', $_POST['manpower_id']);
                $stmt->bindParam(':process_id', $_POST['process_id']);
                $stmt->bindParam(':date', $_POST['date']);
                $stmt->bindParam(':start_time', $_POST['start_time']);
                $stmt->bindParam(':end_time', $_POST['end_time']);
                $stmt->bindParam(':hours_worked', $_POST['hours_worked']);
                $stmt->bindParam(':overtime_hours', $_POST['overtime_hours']);
                $stmt->bindParam(':break_hours', $_POST['break_hours']);
                $stmt->bindParam(':productive_hours', $_POST['productive_hours']);
                $stmt->bindParam(':task_description', $_POST['task_description']);
                $stmt->bindParam(':output_quantity', $_POST['output_quantity']);
                $stmt->bindParam(':quality_issues', $_POST['quality_issues']);
                $stmt->bindParam(':approved_by', $_POST['approved_by']);
                $stmt->bindParam(':status', $_POST['status']);
                
                if ($stmt->execute()) {
                    $_SESSION['message'] = "Labor record added successfully";
                    $_SESSION['msg_type'] = "success";
                }
            } catch (PDOException $e) {
                $errors[] = "Database error: " . $e->getMessage();
            }
        }
        
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['form_data'] = $form_data;
        }
        
        header("Location: direct-labor.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
        exit();
    }
    
    elseif (isset($_POST['edit'])) {
        $query = "UPDATE direct_labor_tbl SET 
                  manpower_id = :manpower_id,
                  process_id = :process_id,
                  date = :date,
                  start_time = :start_time,
                  end_time = :end_time,
                  hours_worked = :hours_worked,
                  overtime_hours = :overtime_hours,
                  break_hours = :break_hours,
                  productive_hours = :productive_hours,
                  task_description = :task_description,
                  output_quantity = :output_quantity,
                  quality_issues = :quality_issues,
                  approved_by = :approved_by,
                  status = :status
                  WHERE labor_id = :labor_id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':manpower_id', $_POST['manpower_id']);
        $stmt->bindParam(':process_id', $_POST['process_id']);
        $stmt->bindParam(':date', $_POST['date']);
        $stmt->bindParam(':start_time', $_POST['start_time']);
        $stmt->bindParam(':end_time', $_POST['end_time']);
        $stmt->bindParam(':hours_worked', $_POST['hours_worked']);
        $stmt->bindParam(':overtime_hours', $_POST['overtime_hours']);
        $stmt->bindParam(':break_hours', $_POST['break_hours']);
        $stmt->bindParam(':productive_hours', $_POST['productive_hours']);
        $stmt->bindParam(':task_description', $_POST['task_description']);
        $stmt->bindParam(':output_quantity', $_POST['output_quantity']);
        $stmt->bindParam(':quality_issues', $_POST['quality_issues']);
        $stmt->bindParam(':approved_by', $_POST['approved_by']);
        $stmt->bindParam(':status', $_POST['status']);
        $stmt->bindParam(':labor_id', $_POST['labor_id']);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Labor record updated successfully";
            $_SESSION['msg_type'] = "success";
        } else {
            $_SESSION['message'] = "Error updating labor record";
            $_SESSION['msg_type'] = "error";
        }
        
        header("Location: direct-labor.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
        exit();
    }
    
    elseif (isset($_POST['delete'])) {
        $query = "DELETE FROM direct_labor_tbl WHERE labor_id = :labor_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':labor_id', $_POST['labor_id']);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Labor record deleted successfully";
            $_SESSION['msg_type'] = "success";
        } else {
            $_SESSION['message'] = "Error deleting labor record";
            $_SESSION['msg_type'] = "error";
        }
        
        header("Location: direct-labor.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
        exit();
    }
    
    elseif (isset($_POST['approve'])) {
        $query = "UPDATE direct_labor_tbl SET status = 'APPROVED' WHERE labor_id = :labor_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':labor_id', $_POST['labor_id']);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Labor record approved successfully";
            $_SESSION['msg_type'] = "success";
        }
        
        header("Location: direct-labor.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
        exit();
    }
    
    elseif (isset($_POST['reject'])) {
        $query = "UPDATE direct_labor_tbl SET status = 'REJECTED' WHERE labor_id = :labor_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':labor_id', $_POST['labor_id']);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Labor record rejected";
            $_SESSION['msg_type'] = "warning";
        }
        
        header("Location: direct-labor.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
        exit();
    }
}

// Calculate totals for summary
$total_hours = 0;
$total_productive = 0;
$total_overtime = 0;
$total_output = 0;

foreach ($labor_records as $record) {
    $total_hours += $record['hours_worked'];
    $total_productive += $record['productive_hours'];
    $total_overtime += $record['overtime_hours'];
    $total_output += $record['output_quantity'] ?? 0;
}

// Display messages
$display_message = $_SESSION['message'] ?? '';
$display_msg_type = $_SESSION['msg_type'] ?? '';
unset($_SESSION['message'], $_SESSION['msg_type']);

$validation_errors = $_SESSION['errors'] ?? [];
$old_form_data = $_SESSION['form_data'] ?? [];
unset($_SESSION['errors'], $_SESSION['form_data']);
?>

<h2><i class="fas fa-clock"></i> Direct Labor Tracking</h2>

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
<div class="stats-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 20px;">
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-content">
            <h3>Total Hours</h3>
            <div class="number"><?php echo number_format($total_hours, 1); ?></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-content">
            <h3>Productive Hours</h3>
            <div class="number"><?php echo number_format($total_productive, 1); ?></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-content">
            <h3>Overtime Hours</h3>
            <div class="number"><?php echo number_format($total_overtime, 1); ?></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-boxes"></i>
        </div>
        <div class="stat-content">
            <h3>Total Output</h3>
            <div class="number"><?php echo number_format($total_output); ?></div>
        </div>
    </div>
</div>

<!-- Search Section -->
<div class="search-section">
    <div class="search-header">
        <i class="fas fa-search"></i>
        <h3>Search Labor Records</h3>
    </div>
    
    <form method="GET" class="search-bar" id="searchForm">
        <div class="search-input" style="flex: 2;">
            <i class="fas fa-search"></i>
            <input type="text" 
                   name="search" 
                   placeholder="Search by employee, task, process..." 
                   value="<?php echo htmlspecialchars($search_term); ?>">
        </div>
        
        <div class="filter-group">
            <select name="status" class="filter-select" onchange="this.form.submit()">
                <option value="">All Status</option>
                <option value="PENDING" <?php echo $status_filter == 'PENDING' ? 'selected' : ''; ?>>Pending</option>
                <option value="APPROVED" <?php echo $status_filter == 'APPROVED' ? 'selected' : ''; ?>>Approved</option>
                <option value="REJECTED" <?php echo $status_filter == 'REJECTED' ? 'selected' : ''; ?>>Rejected</option>
            </select>
        </div>
        
        <button type="submit" class="search-btn">
            <i class="fas fa-search"></i> Search
        </button>
        
        <?php if ($search_performed): ?>
            <a href="direct-labor.php" class="reset-btn">
                <i class="fas fa-times"></i> Clear
            </a>
        <?php endif; ?>
    </form>
    
    <!-- Advanced Filters Toggle -->
    <div class="advanced-toggle" onclick="toggleAdvancedFilters()">
        <i class="fas fa-filter"></i> Date Range & Filters
        <i class="fas fa-chevron-down" id="filterArrow"></i>
    </div>
    
    <!-- Advanced Filters -->
    <div class="advanced-filters" id="advancedFilters">
        <div class="filter-row">
            <div class="filter-group">
                <select name="manpower_id" class="filter-select" form="searchForm" onchange="this.form.submit()">
                    <option value="">All Employees</option>
                    <?php foreach ($manpower as $emp): ?>
                        <option value="<?php echo $emp['manpower_id']; ?>" <?php echo $manpower_filter == $emp['manpower_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($emp['employee_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <select name="process_id" class="filter-select" form="searchForm" onchange="this.form.submit()">
                    <option value="">All Processes</option>
                    <?php foreach ($processes as $proc): ?>
                        <option value="<?php echo $proc['process_id']; ?>" <?php echo $process_filter == $proc['process_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($proc['process_display']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="filter-row">
            <div class="filter-group">
                <input type="date" name="date_from" class="filter-select" form="searchForm" value="<?php echo $date_from; ?>" placeholder="From Date" onchange="this.form.submit()">
            </div>
            <div class="filter-group">
                <input type="date" name="date_to" class="filter-select" form="searchForm" value="<?php echo $date_to; ?>" placeholder="To Date" onchange="this.form.submit()">
            </div>
        </div>
    </div>
</div>

<?php if ($search_performed): ?>
    <?php displaySearchResultsCount(count($labor_records)); ?>
<?php endif; ?>

<!-- Add Button -->
<button class="btn btn-primary" onclick="document.getElementById('addModal').classList.add('active')">
    <i class="fas fa-plus"></i> Add Labor Record
</button>

<!-- Labor Records Table -->
<div class="table-container">
    <h3>
        <i class="fas fa-list"></i>
        Labor Records
        <?php if ($search_performed): ?>
            <small style="font-size: 0.9rem; color: var(--text-light); margin-left: 10px;">
                (Filtered results)
            </small>
        <?php endif; ?>
    </h3>
    
    <?php if (empty($labor_records)): ?>
        <div class="empty-state">
            <i class="fas fa-clock"></i>
            <p>No labor records found</p>
            <?php if ($search_performed): ?>
                <p>Try different search criteria</p>
                <a href="direct-labor.php" class="btn btn-primary">Clear Filters</a>
            <?php else: ?>
                <p>Click "Add Labor Record" to create your first record</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Employee</th>
                        <th>Process</th>
                        <th>Hours</th>
                        <th>Productive</th>
                        <th>Output</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($labor_records as $record): ?>
                    <tr>
                        <td><?php echo date('Y-m-d', strtotime($record['date'])); ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($record['employee_name'] ?? 'N/A'); ?></strong><br>
                            <small><?php echo htmlspecialchars($record['employee_id'] ?? ''); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars($record['process_name'] ?? 'N/A'); ?></td>
                        <td><?php echo number_format($record['hours_worked'], 1); ?></td>
                        <td><?php echo number_format($record['productive_hours'], 1); ?></td>
                        <td><?php echo $record['output_quantity'] ?? '-'; ?></td>
                        <td>
                            <span class="status-badge <?php 
                                echo $record['status'] == 'APPROVED' ? 'status-success' : 
                                    ($record['status'] == 'PENDING' ? 'status-warning' : 'status-danger'); ?>">
                                <?php echo $record['status']; ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-group">
                                <button class="btn btn-sm btn-info" onclick="viewLabor(<?php echo htmlspecialchars(json_encode($record)); ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                
                                <?php if ($record['status'] == 'PENDING'): ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="labor_id" value="<?php echo $record['labor_id']; ?>">
                                        <?php if ($search_performed): ?>
                                            <?php foreach ($_GET as $key => $value): ?>
                                                <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($value); ?>">
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                        <button type="submit" name="approve" class="btn btn-sm btn-success">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <button type="submit" name="reject" class="btn btn-sm btn-warning">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                
                                <button class="btn btn-sm btn-primary" onclick="editLabor(<?php echo htmlspecialchars(json_encode($record)); ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this record?')">
                                    <input type="hidden" name="labor_id" value="<?php echo $record['labor_id']; ?>">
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
            <h3><i class="fas fa-plus-circle"></i> Add Labor Record</h3>
            <button class="modal-close" onclick="document.getElementById('addModal').classList.remove('active')">&times;</button>
        </div>
        <form method="POST" onsubmit="return calculateHours(this)">
            <?php if ($search_performed): ?>
                <?php foreach ($_GET as $key => $value): ?>
                    <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($value); ?>">
                <?php endforeach; ?>
            <?php endif; ?>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Employee *</label>
                    <select name="manpower_id" required>
                        <option value="">Select Employee</option>
                        <?php foreach ($manpower as $emp): ?>
                            <option value="<?php echo $emp['manpower_id']; ?>" <?php echo (isset($old_form_data['manpower_id']) && $old_form_data['manpower_id'] == $emp['manpower_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($emp['employee_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-industry"></i> Process</label>
                    <select name="process_id">
                        <option value="">Select Process</option>
                        <?php foreach ($processes as $proc): ?>
                            <option value="<?php echo $proc['process_id']; ?>" <?php echo (isset($old_form_data['process_id']) && $old_form_data['process_id'] == $proc['process_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($proc['process_display']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-calendar"></i> Date *</label>
                    <input type="date" name="date" required value="<?php echo isset($old_form_data['date']) ? htmlspecialchars($old_form_data['date']) : date('Y-m-d'); ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-clock"></i> Start Time *</label>
                    <input type="time" name="start_time" required value="<?php echo isset($old_form_data['start_time']) ? htmlspecialchars($old_form_data['start_time']) : '08:00'; ?>" onchange="updateHours(this.form)">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-clock"></i> End Time *</label>
                    <input type="time" name="end_time" required value="<?php echo isset($old_form_data['end_time']) ? htmlspecialchars($old_form_data['end_time']) : '17:00'; ?>" onchange="updateHours(this.form)">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-clock"></i> Hours Worked *</label>
                    <input type="number" step="0.1" name="hours_worked" id="hours_worked" required value="<?php echo isset($old_form_data['hours_worked']) ? htmlspecialchars($old_form_data['hours_worked']) : ''; ?>" readonly>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-clock"></i> Overtime Hours</label>
                    <input type="number" step="0.1" name="overtime_hours" id="overtime_hours" value="<?php echo isset($old_form_data['overtime_hours']) ? htmlspecialchars($old_form_data['overtime_hours']) : '0'; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-coffee"></i> Break Hours</label>
                    <input type="number" step="0.1" name="break_hours" id="break_hours" value="<?php echo isset($old_form_data['break_hours']) ? htmlspecialchars($old_form_data['break_hours']) : '1.0'; ?>" onchange="updateProductiveHours(this.form)">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-check-circle"></i> Productive Hours *</label>
                    <input type="number" step="0.1" name="productive_hours" id="productive_hours" required value="<?php echo isset($old_form_data['productive_hours']) ? htmlspecialchars($old_form_data['productive_hours']) : ''; ?>" readonly>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-boxes"></i> Output Quantity</label>
                    <input type="number" name="output_quantity" value="<?php echo isset($old_form_data['output_quantity']) ? htmlspecialchars($old_form_data['output_quantity']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-user-check"></i> Approved By</label>
                    <input type="text" name="approved_by" value="<?php echo isset($old_form_data['approved_by']) ? htmlspecialchars($old_form_data['approved_by']) : ''; ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-tasks"></i> Task Description</label>
                <textarea name="task_description" rows="2"><?php echo isset($old_form_data['task_description']) ? htmlspecialchars($old_form_data['task_description']) : ''; ?></textarea>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-exclamation-triangle"></i> Quality Issues</label>
                <textarea name="quality_issues" rows="2"><?php echo isset($old_form_data['quality_issues']) ? htmlspecialchars($old_form_data['quality_issues']) : ''; ?></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-info-circle"></i> Status</label>
                    <select name="status">
                        <option value="PENDING" <?php echo (!isset($old_form_data['status']) || $old_form_data['status'] == 'PENDING') ? 'selected' : ''; ?>>Pending</option>
                        <option value="APPROVED" <?php echo (isset($old_form_data['status']) && $old_form_data['status'] == 'APPROVED') ? 'selected' : ''; ?>>Approved</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row" style="gap: 10px;">
                <button type="submit" name="add" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i> Add Record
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
            <h3><i class="fas fa-edit"></i> Edit Labor Record</h3>
            <button class="modal-close" onclick="document.getElementById('editModal').classList.remove('active')">&times;</button>
        </div>
        <form method="POST" id="editForm" onsubmit="return calculateHours(this)">
            <input type="hidden" name="labor_id" id="edit_labor_id">
            <?php if ($search_performed): ?>
                <?php foreach ($_GET as $key => $value): ?>
                    <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($value); ?>">
                <?php endforeach; ?>
            <?php endif; ?>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Employee *</label>
                    <select name="manpower_id" id="edit_manpower_id" required>
                        <?php foreach ($manpower as $emp): ?>
                            <option value="<?php echo $emp['manpower_id']; ?>"><?php echo htmlspecialchars($emp['employee_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-industry"></i> Process</label>
                    <select name="process_id" id="edit_process_id">
                        <option value="">Select Process</option>
                        <?php foreach ($processes as $proc): ?>
                            <option value="<?php echo $proc['process_id']; ?>"><?php echo htmlspecialchars($proc['process_display']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-calendar"></i> Date *</label>
                    <input type="date" name="date" id="edit_date" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-clock"></i> Start Time *</label>
                    <input type="time" name="start_time" id="edit_start_time" required onchange="updateHours(this.form)">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-clock"></i> End Time *</label>
                    <input type="time" name="end_time" id="edit_end_time" required onchange="updateHours(this.form)">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-clock"></i> Hours Worked *</label>
                    <input type="number" step="0.1" name="hours_worked" id="edit_hours_worked" required readonly>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-clock"></i> Overtime Hours</label>
                    <input type="number" step="0.1" name="overtime_hours" id="edit_overtime_hours" value="0">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-coffee"></i> Break Hours</label>
                    <input type="number" step="0.1" name="break_hours" id="edit_break_hours" value="1.0" onchange="updateProductiveHours(this.form)">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-check-circle"></i> Productive Hours *</label>
                    <input type="number" step="0.1" name="productive_hours" id="edit_productive_hours" required readonly>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-boxes"></i> Output Quantity</label>
                    <input type="number" name="output_quantity" id="edit_output_quantity">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-user-check"></i> Approved By</label>
                    <input type="text" name="approved_by" id="edit_approved_by">
                </div>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-tasks"></i> Task Description</label>
                <textarea name="task_description" id="edit_task_description" rows="2"></textarea>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-exclamation-triangle"></i> Quality Issues</label>
                <textarea name="quality_issues" id="edit_quality_issues" rows="2"></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-info-circle"></i> Status</label>
                    <select name="status" id="edit_status">
                        <option value="PENDING">Pending</option>
                        <option value="APPROVED">Approved</option>
                        <option value="REJECTED">Rejected</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row" style="gap: 10px;">
                <button type="submit" name="edit" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i> Update Record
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
            <h3><i class="fas fa-eye"></i> Labor Record Details</h3>
            <button class="modal-close" onclick="document.getElementById('viewModal').classList.remove('active')">&times;</button>
        </div>
        <div class="labor-details" style="padding: 20px;">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600; width: 150px;">Employee:</td>
                    <td style="padding: 10px;" id="view_employee"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Process:</td>
                    <td style="padding: 10px;" id="view_process"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Date:</td>
                    <td style="padding: 10px;" id="view_date"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Time:</td>
                    <td style="padding: 10px;" id="view_time"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Hours Worked:</td>
                    <td style="padding: 10px;" id="view_hours"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Overtime:</td>
                    <td style="padding: 10px;" id="view_overtime"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Break Hours:</td>
                    <td style="padding: 10px;" id="view_break"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Productive Hours:</td>
                    <td style="padding: 10px;" id="view_productive"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Output Quantity:</td>
                    <td style="padding: 10px;" id="view_output"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Task Description:</td>
                    <td style="padding: 10px;" id="view_task"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Quality Issues:</td>
                    <td style="padding: 10px;" id="view_quality"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Approved By:</td>
                    <td style="padding: 10px;" id="view_approved"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Status:</td>
                    <td style="padding: 10px;" id="view_status"></td>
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
function calculateHours(form) {
    const start = form.start_time.value;
    const end = form.end_time.value;
    
    if (start && end) {
        const startParts = start.split(':');
        const endParts = end.split(':');
        
        let startMinutes = parseInt(startParts[0]) * 60 + parseInt(startParts[1]);
        let endMinutes = parseInt(endParts[0]) * 60 + parseInt(endParts[1]);
        
        if (endMinutes < startMinutes) {
            endMinutes += 24 * 60; // Add 24 hours if end time is next day
        }
        
        const hoursWorked = (endMinutes - startMinutes) / 60;
        form.hours_worked.value = hoursWorked.toFixed(1);
        
        updateProductiveHours(form);
    }
}

function updateProductiveHours(form) {
    const hoursWorked = parseFloat(form.hours_worked.value) || 0;
    const breakHours = parseFloat(form.break_hours.value) || 0;
    const productive = Math.max(0, hoursWorked - breakHours);
    form.productive_hours.value = productive.toFixed(1);
}

function updateHours(form) {
    calculateHours(form);
}

function editLabor(record) {
    document.getElementById('edit_labor_id').value = record.labor_id;
    document.getElementById('edit_manpower_id').value = record.manpower_id;
    document.getElementById('edit_process_id').value = record.process_id || '';
    document.getElementById('edit_date').value = record.date;
    document.getElementById('edit_start_time').value = record.start_time;
    document.getElementById('edit_end_time').value = record.end_time;
    document.getElementById('edit_hours_worked').value = record.hours_worked;
    document.getElementById('edit_overtime_hours').value = record.overtime_hours;
    document.getElementById('edit_break_hours').value = record.break_hours;
    document.getElementById('edit_productive_hours').value = record.productive_hours;
    document.getElementById('edit_output_quantity').value = record.output_quantity || '';
    document.getElementById('edit_approved_by').value = record.approved_by || '';
    document.getElementById('edit_task_description').value = record.task_description || '';
    document.getElementById('edit_quality_issues').value = record.quality_issues || '';
    document.getElementById('edit_status').value = record.status;
    
    document.getElementById('editModal').classList.add('active');
}

function viewLabor(record) {
    document.getElementById('view_employee').innerHTML = 
        `<strong>${record.employee_name || 'N/A'}</strong><br>${record.employee_id || ''}`;
    document.getElementById('view_process').textContent = record.process_name || 'N/A';
    document.getElementById('view_date').textContent = record.date;
    document.getElementById('view_time').textContent = `${record.start_time} - ${record.end_time}`;
    document.getElementById('view_hours').textContent = record.hours_worked + ' hours';
    document.getElementById('view_overtime').textContent = record.overtime_hours + ' hours';
    document.getElementById('view_break').textContent = record.break_hours + ' hours';
    document.getElementById('view_productive').textContent = record.productive_hours + ' hours';
    document.getElementById('view_output').textContent = record.output_quantity || 'None';
    document.getElementById('view_task').textContent = record.task_description || 'No description';
    document.getElementById('view_quality').textContent = record.quality_issues || 'None';
    document.getElementById('view_approved').textContent = record.approved_by || 'Pending';
    
    let statusClass = record.status == 'APPROVED' ? 'status-success' : 
                     (record.status == 'PENDING' ? 'status-warning' : 'status-danger');
    document.getElementById('view_status').innerHTML = `<span class="status-badge ${statusClass}">${record.status}</span>`;
    
    document.getElementById('view_created').textContent = new Date(record.created_at).toLocaleString();
    
    document.getElementById('viewModal').classList.add('active');
}

function toggleAdvancedFilters() {
    const filters = document.getElementById('advancedFilters');
    const arrow = document.getElementById('filterArrow');
    filters.classList.toggle('show');
    if (filters.classList.contains('show')) {
        arrow.classList.remove('fa-chevron-down');
        arrow.classList.add('fa-chevron-up');
    } else {
        arrow.classList.remove('fa-chevron-up');
        arrow.classList.add('fa-chevron-down');
    }
}

// Show advanced filters if any filter is active
<?php if (!empty($manpower_filter) || !empty($process_filter) || !empty($date_from) || !empty($date_to)): ?>
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('advancedFilters').classList.add('show');
    document.getElementById('filterArrow').classList.remove('fa-chevron-down');
    document.getElementById('filterArrow').classList.add('fa-chevron-up');
});
<?php endif; ?>

// Show add modal if there are errors
<?php if (!empty($validation_errors)): ?>
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('addModal').classList.add('active');
});
<?php endif; ?>
</script>

<?php include 'includes/footer.php'; ?>