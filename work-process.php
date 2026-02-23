<?php
require_once 'config/database.php';
require_once 'includes/search_functions.php';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Handle search
$search_term = $_GET['search'] ?? '';
$department_filter = $_GET['department'] ?? '';
$status_filter = $_GET['status'] ?? '';

$filters = [
    'department' => $department_filter,
    'status' => $status_filter
];

$search_performed = !empty($search_term) || !empty($department_filter) || !empty($status_filter);

if ($search_performed) {
    $processes = searchWorkProcess($db, $search_term, $filters);
} else {
    // Fetch all processes
    $query = "SELECT * FROM work_process_tbl ORDER BY process_id DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $processes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $errors = [];
    $form_data = [];
    
    if (isset($_POST['add'])) {
        // Validate required fields
        $required = ['process_code', 'process_name', 'department'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
            } else {
                $form_data[$field] = $_POST[$field];
            }
        }
        
        if (empty($errors)) {
            try {
                $query = "INSERT INTO work_process_tbl 
                         (process_code, process_name, department, description, standard_time, 
                          setup_time, materials_required, tools_required, quality_checks, status) 
                         VALUES 
                         (:process_code, :process_name, :department, :description, :standard_time,
                          :setup_time, :materials_required, :tools_required, :quality_checks, :status)";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':process_code', $_POST['process_code']);
                $stmt->bindParam(':process_name', $_POST['process_name']);
                $stmt->bindParam(':department', $_POST['department']);
                $stmt->bindParam(':description', $_POST['description']);
                $stmt->bindParam(':standard_time', $_POST['standard_time']);
                $stmt->bindParam(':setup_time', $_POST['setup_time']);
                $stmt->bindParam(':materials_required', $_POST['materials_required']);
                $stmt->bindParam(':tools_required', $_POST['tools_required']);
                $stmt->bindParam(':quality_checks', $_POST['quality_checks']);
                $stmt->bindParam(':status', $_POST['status']);
                
                if ($stmt->execute()) {
                    $_SESSION['message'] = "Work process added successfully";
                    $_SESSION['msg_type'] = "success";
                }
            } catch (PDOException $e) {
                if ($e->errorInfo[1] == 1062) {
                    $errors[] = "Process code already exists";
                } else {
                    $errors[] = "Database error: " . $e->getMessage();
                }
            }
        }
        
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['form_data'] = $form_data;
        }
        
        header("Location: work-process.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
        exit();
    }
    
    elseif (isset($_POST['edit'])) {
        $query = "UPDATE work_process_tbl SET 
                  process_code = :process_code,
                  process_name = :process_name,
                  department = :department,
                  description = :description,
                  standard_time = :standard_time,
                  setup_time = :setup_time,
                  materials_required = :materials_required,
                  tools_required = :tools_required,
                  quality_checks = :quality_checks,
                  status = :status
                  WHERE process_id = :process_id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':process_code', $_POST['process_code']);
        $stmt->bindParam(':process_name', $_POST['process_name']);
        $stmt->bindParam(':department', $_POST['department']);
        $stmt->bindParam(':description', $_POST['description']);
        $stmt->bindParam(':standard_time', $_POST['standard_time']);
        $stmt->bindParam(':setup_time', $_POST['setup_time']);
        $stmt->bindParam(':materials_required', $_POST['materials_required']);
        $stmt->bindParam(':tools_required', $_POST['tools_required']);
        $stmt->bindParam(':quality_checks', $_POST['quality_checks']);
        $stmt->bindParam(':status', $_POST['status']);
        $stmt->bindParam(':process_id', $_POST['process_id']);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Work process updated successfully";
            $_SESSION['msg_type'] = "success";
        } else {
            $_SESSION['message'] = "Error updating work process";
            $_SESSION['msg_type'] = "error";
        }
        
        header("Location: work-process.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
        exit();
    }
    
    elseif (isset($_POST['delete'])) {
        // Check if process is used in direct labor
        $check = $db->prepare("SELECT COUNT(*) as count FROM direct_labor_tbl WHERE process_id = :process_id");
        $check->bindParam(':process_id', $_POST['process_id']);
        $check->execute();
        $result = $check->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            $_SESSION['message'] = "Cannot delete process. It is used in direct labor records.";
            $_SESSION['msg_type'] = "error";
        } else {
            $query = "DELETE FROM work_process_tbl WHERE process_id = :process_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':process_id', $_POST['process_id']);
            
            if ($stmt->execute()) {
                $_SESSION['message'] = "Work process deleted successfully";
                $_SESSION['msg_type'] = "success";
            } else {
                $_SESSION['message'] = "Error deleting work process";
                $_SESSION['msg_type'] = "error";
            }
        }
        
        header("Location: work-process.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
        exit();
    }
}

// Display messages
$display_message = $_SESSION['message'] ?? '';
$display_msg_type = $_SESSION['msg_type'] ?? '';
unset($_SESSION['message'], $_SESSION['msg_type']);

$validation_errors = $_SESSION['errors'] ?? [];
$old_form_data = $_SESSION['form_data'] ?? [];
unset($_SESSION['errors'], $_SESSION['form_data']);
?>

<h2><i class="fas fa-industry"></i> Work Process Management</h2>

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

<!-- Search Section -->
<div class="search-section">
    <div class="search-header">
        <i class="fas fa-search"></i>
        <h3>Search Work Processes</h3>
    </div>
    
    <form method="GET" class="search-bar" id="searchForm">
        <div class="search-input" style="flex: 3;">
            <i class="fas fa-search"></i>
            <input type="text" 
                   name="search" 
                   placeholder="Search by code, name, department..." 
                   value="<?php echo htmlspecialchars($search_term); ?>">
        </div>
        
        <div class="filter-group">
            <select name="department" class="filter-select" onchange="this.form.submit()">
                <option value="">All Departments</option>
                <option value="FABRICATION" <?php echo $department_filter == 'FABRICATION' ? 'selected' : ''; ?>>Fabrication</option>
                <option value="ASSEMBLY" <?php echo $department_filter == 'ASSEMBLY' ? 'selected' : ''; ?>>Assembly</option>
                <option value="QA" <?php echo $department_filter == 'QA' ? 'selected' : ''; ?>>Quality Assurance</option>
                <option value="MAINTENANCE" <?php echo $department_filter == 'MAINTENANCE' ? 'selected' : ''; ?>>Maintenance</option>
                <option value="PACKAGING" <?php echo $department_filter == 'PACKAGING' ? 'selected' : ''; ?>>Packaging</option>
                <option value="WAREHOUSE" <?php echo $department_filter == 'WAREHOUSE' ? 'selected' : ''; ?>>Warehouse</option>
            </select>
        </div>
        
        <div class="filter-group">
            <select name="status" class="filter-select" onchange="this.form.submit()">
                <option value="">All Status</option>
                <option value="ACTIVE" <?php echo $status_filter == 'ACTIVE' ? 'selected' : ''; ?>>Active</option>
                <option value="INACTIVE" <?php echo $status_filter == 'INACTIVE' ? 'selected' : ''; ?>>Inactive</option>
            </select>
        </div>
        
        <button type="submit" class="search-btn">
            <i class="fas fa-search"></i> Search
        </button>
        
        <?php if ($search_performed): ?>
            <a href="work-process.php" class="reset-btn">
                <i class="fas fa-times"></i> Clear
            </a>
        <?php endif; ?>
    </form>
</div>

<?php if ($search_performed): ?>
    <?php displaySearchResultsCount(count($processes)); ?>
<?php endif; ?>

<!-- Add Button -->
<button class="btn btn-primary" onclick="document.getElementById('addModal').classList.add('active')">
    <i class="fas fa-plus"></i> Add New Process
</button>

<!-- Processes Table -->
<div class="table-container">
    <h3>
        <i class="fas fa-list"></i>
        Work Processes List
        <?php if ($search_performed): ?>
            <small style="font-size: 0.9rem; color: var(--text-light); margin-left: 10px;">
                (Filtered results)
            </small>
        <?php endif; ?>
    </h3>
    
    <?php if (empty($processes)): ?>
        <div class="empty-state">
            <i class="fas fa-industry"></i>
            <p>No work processes found</p>
            <?php if ($search_performed): ?>
                <p>Try different search criteria</p>
                <a href="work-process.php" class="btn btn-primary">Clear Filters</a>
            <?php else: ?>
                <p>Click "Add New Process" to create your first process</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Process Name</th>
                        <th>Department</th>
                        <th>Standard Time</th>
                        <th>Setup Time</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($processes as $process): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($process['process_code']); ?></strong></td>
                        <td><?php echo htmlspecialchars($process['process_name']); ?></td>
                        <td>
                            <span class="status-badge status-info">
                                <?php echo htmlspecialchars($process['department']); ?>
                            </span>
                        </td>
                        <td><?php echo $process['standard_time'] ? $process['standard_time'] . ' hrs' : 'N/A'; ?></td>
                        <td><?php echo $process['setup_time'] ? $process['setup_time'] . ' hrs' : 'N/A'; ?></td>
                        <td>
                            <span class="status-badge <?php echo $process['status'] == 'ACTIVE' ? 'status-active' : 'status-inactive'; ?>">
                                <?php echo $process['status']; ?>
                            </span>
                        </td>
                        <td><?php echo date('Y-m-d', strtotime($process['created_at'])); ?></td>
                        <td>
                            <div class="action-group">
                                <button class="btn btn-sm btn-primary" onclick="editProcess(<?php echo htmlspecialchars(json_encode($process)); ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-info" onclick="viewProcess(<?php echo htmlspecialchars(json_encode($process)); ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this process?')">
                                    <input type="hidden" name="process_id" value="<?php echo $process['process_id']; ?>">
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
            <h3><i class="fas fa-plus-circle"></i> Add New Work Process</h3>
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
                    <label><i class="fas fa-barcode"></i> Process Code *</label>
                    <input type="text" name="process_code" required value="<?php echo isset($old_form_data['process_code']) ? htmlspecialchars($old_form_data['process_code']) : ''; ?>" placeholder="e.g., PROC-001">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Process Name *</label>
                    <input type="text" name="process_name" required value="<?php echo isset($old_form_data['process_name']) ? htmlspecialchars($old_form_data['process_name']) : ''; ?>" placeholder="e.g., Cutting">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-building"></i> Department *</label>
                    <select name="department" required>
                        <option value="">Select Department</option>
                        <option value="FABRICATION" <?php echo (isset($old_form_data['department']) && $old_form_data['department'] == 'FABRICATION') ? 'selected' : ''; ?>>Fabrication</option>
                        <option value="ASSEMBLY" <?php echo (isset($old_form_data['department']) && $old_form_data['department'] == 'ASSEMBLY') ? 'selected' : ''; ?>>Assembly</option>
                        <option value="QA" <?php echo (isset($old_form_data['department']) && $old_form_data['department'] == 'QA') ? 'selected' : ''; ?>>Quality Assurance</option>
                        <option value="MAINTENANCE" <?php echo (isset($old_form_data['department']) && $old_form_data['department'] == 'MAINTENANCE') ? 'selected' : ''; ?>>Maintenance</option>
                        <option value="PACKAGING" <?php echo (isset($old_form_data['department']) && $old_form_data['department'] == 'PACKAGING') ? 'selected' : ''; ?>>Packaging</option>
                        <option value="WAREHOUSE" <?php echo (isset($old_form_data['department']) && $old_form_data['department'] == 'WAREHOUSE') ? 'selected' : ''; ?>>Warehouse</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-clock"></i> Standard Time (hours)</label>
                    <input type="number" step="0.1" name="standard_time" value="<?php echo isset($old_form_data['standard_time']) ? htmlspecialchars($old_form_data['standard_time']) : ''; ?>" placeholder="e.g., 2.5">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-clock"></i> Setup Time (hours)</label>
                    <input type="number" step="0.1" name="setup_time" value="<?php echo isset($old_form_data['setup_time']) ? htmlspecialchars($old_form_data['setup_time']) : ''; ?>" placeholder="e.g., 0.5">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-info-circle"></i> Status</label>
                    <select name="status">
                        <option value="ACTIVE" <?php echo (!isset($old_form_data['status']) || $old_form_data['status'] == 'ACTIVE') ? 'selected' : ''; ?>>Active</option>
                        <option value="INACTIVE" <?php echo (isset($old_form_data['status']) && $old_form_data['status'] == 'INACTIVE') ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-align-left"></i> Description</label>
                <textarea name="description" rows="2" placeholder="Process description..."><?php echo isset($old_form_data['description']) ? htmlspecialchars($old_form_data['description']) : ''; ?></textarea>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-box"></i> Materials Required</label>
                <textarea name="materials_required" rows="2" placeholder="List materials needed..."><?php echo isset($old_form_data['materials_required']) ? htmlspecialchars($old_form_data['materials_required']) : ''; ?></textarea>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-tools"></i> Tools Required</label>
                <textarea name="tools_required" rows="2" placeholder="List tools needed..."><?php echo isset($old_form_data['tools_required']) ? htmlspecialchars($old_form_data['tools_required']) : ''; ?></textarea>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-check-circle"></i> Quality Checks</label>
                <textarea name="quality_checks" rows="2" placeholder="List quality checks..."><?php echo isset($old_form_data['quality_checks']) ? htmlspecialchars($old_form_data['quality_checks']) : ''; ?></textarea>
            </div>
            
            <div class="form-row" style="gap: 10px;">
                <button type="submit" name="add" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i> Add Process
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
            <h3><i class="fas fa-edit"></i> Edit Work Process</h3>
            <button class="modal-close" onclick="document.getElementById('editModal').classList.remove('active')">&times;</button>
        </div>
        <form method="POST" id="editForm">
            <input type="hidden" name="process_id" id="edit_process_id">
            <?php if ($search_performed): ?>
                <?php foreach ($_GET as $key => $value): ?>
                    <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($value); ?>">
                <?php endforeach; ?>
            <?php endif; ?>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-barcode"></i> Process Code *</label>
                    <input type="text" name="process_code" id="edit_process_code" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Process Name *</label>
                    <input type="text" name="process_name" id="edit_process_name" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-building"></i> Department *</label>
                    <select name="department" id="edit_department" required>
                        <option value="FABRICATION">Fabrication</option>
                        <option value="ASSEMBLY">Assembly</option>
                        <option value="QA">Quality Assurance</option>
                        <option value="MAINTENANCE">Maintenance</option>
                        <option value="PACKAGING">Packaging</option>
                        <option value="WAREHOUSE">Warehouse</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-clock"></i> Standard Time (hours)</label>
                    <input type="number" step="0.1" name="standard_time" id="edit_standard_time">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-clock"></i> Setup Time (hours)</label>
                    <input type="number" step="0.1" name="setup_time" id="edit_setup_time">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-info-circle"></i> Status</label>
                    <select name="status" id="edit_status">
                        <option value="ACTIVE">Active</option>
                        <option value="INACTIVE">Inactive</option>
                    </select>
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
                <label><i class="fas fa-tools"></i> Tools Required</label>
                <textarea name="tools_required" id="edit_tools_required" rows="2"></textarea>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-check-circle"></i> Quality Checks</label>
                <textarea name="quality_checks" id="edit_quality_checks" rows="2"></textarea>
            </div>
            
            <div class="form-row" style="gap: 10px;">
                <button type="submit" name="edit" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i> Update Process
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
            <h3><i class="fas fa-eye"></i> Process Details</h3>
            <button class="modal-close" onclick="document.getElementById('viewModal').classList.remove('active')">&times;</button>
        </div>
        <div class="process-details" style="padding: 20px;">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600; width: 150px;">Process Code:</td>
                    <td style="padding: 10px;" id="view_process_code"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Process Name:</td>
                    <td style="padding: 10px;" id="view_process_name"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Department:</td>
                    <td style="padding: 10px;" id="view_department"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Standard Time:</td>
                    <td style="padding: 10px;" id="view_standard_time"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Setup Time:</td>
                    <td style="padding: 10px;" id="view_setup_time"></td>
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
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Tools Required:</td>
                    <td style="padding: 10px;" id="view_tools"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Quality Checks:</td>
                    <td style="padding: 10px;" id="view_quality"></td>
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
function editProcess(process) {
    document.getElementById('edit_process_id').value = process.process_id;
    document.getElementById('edit_process_code').value = process.process_code;
    document.getElementById('edit_process_name').value = process.process_name;
    document.getElementById('edit_department').value = process.department;
    document.getElementById('edit_standard_time').value = process.standard_time || '';
    document.getElementById('edit_setup_time').value = process.setup_time || '';
    document.getElementById('edit_status').value = process.status;
    document.getElementById('edit_description').value = process.description || '';
    document.getElementById('edit_materials_required').value = process.materials_required || '';
    document.getElementById('edit_tools_required').value = process.tools_required || '';
    document.getElementById('edit_quality_checks').value = process.quality_checks || '';
    
    document.getElementById('editModal').classList.add('active');
}

function viewProcess(process) {
    document.getElementById('view_process_code').textContent = process.process_code;
    document.getElementById('view_process_name').textContent = process.process_name;
    document.getElementById('view_department').textContent = process.department;
    document.getElementById('view_standard_time').textContent = process.standard_time ? process.standard_time + ' hours' : 'N/A';
    document.getElementById('view_setup_time').textContent = process.setup_time ? process.setup_time + ' hours' : 'N/A';
    document.getElementById('view_status').innerHTML = `<span class="status-badge ${process.status == 'ACTIVE' ? 'status-active' : 'status-inactive'}">${process.status}</span>`;
    document.getElementById('view_description').textContent = process.description || 'No description';
    document.getElementById('view_materials').textContent = process.materials_required || 'None specified';
    document.getElementById('view_tools').textContent = process.tools_required || 'None specified';
    document.getElementById('view_quality').textContent = process.quality_checks || 'None specified';
    document.getElementById('view_created').textContent = new Date(process.created_at).toLocaleString();
    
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