<?php
require_once 'config/database.php';
require_once 'includes/search_functions.php';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

// Handle search
$search_term = $_GET['search'] ?? '';
$department_filter = $_GET['department'] ?? '';
$employment_filter = $_GET['employment_type'] ?? '';
$status_filter = $_GET['status'] ?? '';

$filters = [
    'department' => $department_filter,
    'employment_type' => $employment_filter,
    'status' => $status_filter
];

$search_performed = !empty($search_term) || !empty($department_filter) || !empty($employment_filter) || !empty($status_filter);

if ($search_performed) {
    $manpower = searchManpower($db, $search_term, $filters);
} else {
    // Fetch all manpower
    $query = "SELECT * FROM manpower_tbl ORDER BY manpower_id DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $manpower = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $errors = [];
    $form_data = [];
    
    if (isset($_POST['add'])) {
        // Validate required fields
        $required = ['employee_id', 'first_name', 'last_name', 'position', 'department', 'employment_type', 'hourly_rate', 'hire_date'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
            } else {
                $form_data[$field] = $_POST[$field];
            }
        }
        
        if (empty($errors)) {
            try {
                $query = "INSERT INTO manpower_tbl 
                         (employee_id, first_name, last_name, position, department, employment_type, 
                          hourly_rate, monthly_salary, contact_number, email, address, hire_date, 
                          status, skills, certifications) 
                         VALUES 
                         (:employee_id, :first_name, :last_name, :position, :department, :employment_type,
                          :hourly_rate, :monthly_salary, :contact_number, :email, :address, :hire_date,
                          :status, :skills, :certifications)";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':employee_id', $_POST['employee_id']);
                $stmt->bindParam(':first_name', $_POST['first_name']);
                $stmt->bindParam(':last_name', $_POST['last_name']);
                $stmt->bindParam(':position', $_POST['position']);
                $stmt->bindParam(':department', $_POST['department']);
                $stmt->bindParam(':employment_type', $_POST['employment_type']);
                $stmt->bindParam(':hourly_rate', $_POST['hourly_rate']);
                $stmt->bindParam(':monthly_salary', $_POST['monthly_salary']);
                $stmt->bindParam(':contact_number', $_POST['contact_number']);
                $stmt->bindParam(':email', $_POST['email']);
                $stmt->bindParam(':address', $_POST['address']);
                $stmt->bindParam(':hire_date', $_POST['hire_date']);
                $stmt->bindParam(':status', $_POST['status']);
                $stmt->bindParam(':skills', $_POST['skills']);
                $stmt->bindParam(':certifications', $_POST['certifications']);
                
                if ($stmt->execute()) {
                    $_SESSION['message'] = "Employee added successfully";
                    $_SESSION['msg_type'] = "success";
                }
            } catch (PDOException $e) {
                if ($e->errorInfo[1] == 1062) {
                    $errors[] = "Employee ID already exists";
                } else {
                    $errors[] = "Database error: " . $e->getMessage();
                }
            }
        }
        
        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['form_data'] = $form_data;
        }
        
        header("Location: manpower.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
        exit();
    }
    
    elseif (isset($_POST['edit'])) {
        $query = "UPDATE manpower_tbl SET 
                  employee_id = :employee_id,
                  first_name = :first_name,
                  last_name = :last_name,
                  position = :position,
                  department = :department,
                  employment_type = :employment_type,
                  hourly_rate = :hourly_rate,
                  monthly_salary = :monthly_salary,
                  contact_number = :contact_number,
                  email = :email,
                  address = :address,
                  hire_date = :hire_date,
                  status = :status,
                  skills = :skills,
                  certifications = :certifications
                  WHERE manpower_id = :manpower_id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':employee_id', $_POST['employee_id']);
        $stmt->bindParam(':first_name', $_POST['first_name']);
        $stmt->bindParam(':last_name', $_POST['last_name']);
        $stmt->bindParam(':position', $_POST['position']);
        $stmt->bindParam(':department', $_POST['department']);
        $stmt->bindParam(':employment_type', $_POST['employment_type']);
        $stmt->bindParam(':hourly_rate', $_POST['hourly_rate']);
        $stmt->bindParam(':monthly_salary', $_POST['monthly_salary']);
        $stmt->bindParam(':contact_number', $_POST['contact_number']);
        $stmt->bindParam(':email', $_POST['email']);
        $stmt->bindParam(':address', $_POST['address']);
        $stmt->bindParam(':hire_date', $_POST['hire_date']);
        $stmt->bindParam(':status', $_POST['status']);
        $stmt->bindParam(':skills', $_POST['skills']);
        $stmt->bindParam(':certifications', $_POST['certifications']);
        $stmt->bindParam(':manpower_id', $_POST['manpower_id']);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = "Employee updated successfully";
            $_SESSION['msg_type'] = "success";
        } else {
            $_SESSION['message'] = "Error updating employee";
            $_SESSION['msg_type'] = "error";
        }
        
        header("Location: manpower.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
        exit();
    }
    
    elseif (isset($_POST['delete'])) {
        // Check if employee has labor records
        $check = $db->prepare("SELECT COUNT(*) as count FROM direct_labor_tbl WHERE manpower_id = :manpower_id");
        $check->bindParam(':manpower_id', $_POST['manpower_id']);
        $check->execute();
        $result = $check->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            $_SESSION['message'] = "Cannot delete employee. They have labor records.";
            $_SESSION['msg_type'] = "error";
        } else {
            $query = "DELETE FROM manpower_tbl WHERE manpower_id = :manpower_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':manpower_id', $_POST['manpower_id']);
            
            if ($stmt->execute()) {
                $_SESSION['message'] = "Employee deleted successfully";
                $_SESSION['msg_type'] = "success";
            } else {
                $_SESSION['message'] = "Error deleting employee";
                $_SESSION['msg_type'] = "error";
            }
        }
        
        header("Location: manpower.php" . ($search_performed ? "?" . http_build_query($_GET) : ""));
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

<h2><i class="fas fa-users"></i> Manpower Management</h2>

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
        <h3>Search Employees</h3>
    </div>
    
    <form method="GET" class="search-bar" id="searchForm">
        <div class="search-input" style="flex: 2;">
            <i class="fas fa-search"></i>
            <input type="text" 
                   name="search" 
                   placeholder="Search by ID, name, position, email..." 
                   value="<?php echo htmlspecialchars($search_term); ?>">
        </div>
        
        <div class="filter-group">
            <select name="department" class="filter-select" onchange="this.form.submit()">
                <option value="">All Departments</option>
                <option value="FABRICATION" <?php echo $department_filter == 'FABRICATION' ? 'selected' : ''; ?>>Fabrication</option>
                <option value="ASSEMBLY" <?php echo $department_filter == 'ASSEMBLY' ? 'selected' : ''; ?>>Assembly</option>
                <option value="QA" <?php echo $department_filter == 'QA' ? 'selected' : ''; ?>>Quality Assurance</option>
                <option value="MAINTENANCE" <?php echo $department_filter == 'MAINTENANCE' ? 'selected' : ''; ?>>Maintenance</option>
                <option value="WAREHOUSE" <?php echo $department_filter == 'WAREHOUSE' ? 'selected' : ''; ?>>Warehouse</option>
                <option value="ADMIN" <?php echo $department_filter == 'ADMIN' ? 'selected' : ''; ?>>Administration</option>
            </select>
        </div>
        
        <div class="filter-group">
            <select name="employment_type" class="filter-select" onchange="this.form.submit()">
                <option value="">All Types</option>
                <option value="PERMANENT" <?php echo $employment_filter == 'PERMANENT' ? 'selected' : ''; ?>>Permanent</option>
                <option value="CONTRACTUAL" <?php echo $employment_filter == 'CONTRACTUAL' ? 'selected' : ''; ?>>Contractual</option>
                <option value="PROJECT-BASED" <?php echo $employment_filter == 'PROJECT-BASED' ? 'selected' : ''; ?>>Project-Based</option>
                <option value="TEMPORARY" <?php echo $employment_filter == 'TEMPORARY' ? 'selected' : ''; ?>>Temporary</option>
            </select>
        </div>
        
        <div class="filter-group">
            <select name="status" class="filter-select" onchange="this.form.submit()">
                <option value="">All Status</option>
                <option value="ACTIVE" <?php echo $status_filter == 'ACTIVE' ? 'selected' : ''; ?>>Active</option>
                <option value="INACTIVE" <?php echo $status_filter == 'INACTIVE' ? 'selected' : ''; ?>>Inactive</option>
                <option value="ON LEAVE" <?php echo $status_filter == 'ON LEAVE' ? 'selected' : ''; ?>>On Leave</option>
                <option value="TERMINATED" <?php echo $status_filter == 'TERMINATED' ? 'selected' : ''; ?>>Terminated</option>
            </select>
        </div>
        
        <button type="submit" class="search-btn">
            <i class="fas fa-search"></i> Search
        </button>
        
        <?php if ($search_performed): ?>
            <a href="manpower.php" class="reset-btn">
                <i class="fas fa-times"></i> Clear
            </a>
        <?php endif; ?>
    </form>
</div>

<?php if ($search_performed): ?>
    <?php displaySearchResultsCount(count($manpower)); ?>
<?php endif; ?>

<!-- Add Button -->
<button class="btn btn-primary" onclick="document.getElementById('addModal').classList.add('active')">
    <i class="fas fa-plus"></i> Add New Employee
</button>

<!-- Manpower Table -->
<div class="table-container">
    <h3>
        <i class="fas fa-list"></i>
        Employees List
        <?php if ($search_performed): ?>
            <small style="font-size: 0.9rem; color: var(--text-light); margin-left: 10px;">
                (Filtered results)
            </small>
        <?php endif; ?>
    </h3>
    
    <?php if (empty($manpower)): ?>
        <div class="empty-state">
            <i class="fas fa-users"></i>
            <p>No employees found</p>
            <?php if ($search_performed): ?>
                <p>Try different search criteria</p>
                <a href="manpower.php" class="btn btn-primary">Clear Filters</a>
            <?php else: ?>
                <p>Click "Add New Employee" to add your first employee</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Employee ID</th>
                        <th>Name</th>
                        <th>Position</th>
                        <th>Department</th>
                        <th>Employment Type</th>
                        <th>Hourly Rate</th>
                        <th>Contact</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($manpower as $employee): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($employee['employee_id']); ?></strong></td>
                        <td><?php echo htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($employee['position']); ?></td>
                        <td>
                            <span class="status-badge status-info">
                                <?php echo htmlspecialchars($employee['department']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-badge <?php 
                                echo $employee['employment_type'] == 'PERMANENT' ? 'status-success' : 
                                    ($employee['employment_type'] == 'CONTRACTUAL' ? 'status-warning' : 
                                    ($employee['employment_type'] == 'PROJECT-BASED' ? 'status-primary' : 'status-info')); ?>">
                                <?php echo $employee['employment_type']; ?>
                            </span>
                        </td>
                        <td>₱<?php echo number_format($employee['hourly_rate'], 2); ?></td>
                        <td><?php echo htmlspecialchars($employee['contact_number'] ?? 'N/A'); ?></td>
                        <td>
                            <span class="status-badge <?php 
                                echo $employee['status'] == 'ACTIVE' ? 'status-success' : 
                                    ($employee['status'] == 'ON LEAVE' ? 'status-warning' : 
                                    ($employee['status'] == 'INACTIVE' ? 'status-info' : 'status-danger')); ?>">
                                <?php echo $employee['status']; ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-group">
                                <button class="btn btn-sm btn-primary" onclick="editEmployee(<?php echo htmlspecialchars(json_encode($employee)); ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-info" onclick="viewEmployee(<?php echo htmlspecialchars(json_encode($employee)); ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this employee?')">
                                    <input type="hidden" name="manpower_id" value="<?php echo $employee['manpower_id']; ?>">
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
    <div class="modal-content" style="max-width: 800px;">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle"></i> Add New Employee</h3>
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
                    <label><i class="fas fa-id-card"></i> Employee ID *</label>
                    <input type="text" name="employee_id" required value="<?php echo isset($old_form_data['employee_id']) ? htmlspecialchars($old_form_data['employee_id']) : ''; ?>" placeholder="e.g., EMP-001">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-user"></i> First Name *</label>
                    <input type="text" name="first_name" required value="<?php echo isset($old_form_data['first_name']) ? htmlspecialchars($old_form_data['first_name']) : ''; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Last Name *</label>
                    <input type="text" name="last_name" required value="<?php echo isset($old_form_data['last_name']) ? htmlspecialchars($old_form_data['last_name']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-briefcase"></i> Position *</label>
                    <input type="text" name="position" required value="<?php echo isset($old_form_data['position']) ? htmlspecialchars($old_form_data['position']) : ''; ?>" placeholder="e.g., Machine Operator">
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
                        <option value="WAREHOUSE" <?php echo (isset($old_form_data['department']) && $old_form_data['department'] == 'WAREHOUSE') ? 'selected' : ''; ?>>Warehouse</option>
                        <option value="ADMIN" <?php echo (isset($old_form_data['department']) && $old_form_data['department'] == 'ADMIN') ? 'selected' : ''; ?>>Administration</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-clock"></i> Employment Type *</label>
                    <select name="employment_type" required>
                        <option value="">Select Type</option>
                        <option value="PERMANENT" <?php echo (isset($old_form_data['employment_type']) && $old_form_data['employment_type'] == 'PERMANENT') ? 'selected' : ''; ?>>Permanent</option>
                        <option value="CONTRACTUAL" <?php echo (isset($old_form_data['employment_type']) && $old_form_data['employment_type'] == 'CONTRACTUAL') ? 'selected' : ''; ?>>Contractual</option>
                        <option value="PROJECT-BASED" <?php echo (isset($old_form_data['employment_type']) && $old_form_data['employment_type'] == 'PROJECT-BASED') ? 'selected' : ''; ?>>Project-Based</option>
                        <option value="TEMPORARY" <?php echo (isset($old_form_data['employment_type']) && $old_form_data['employment_type'] == 'TEMPORARY') ? 'selected' : ''; ?>>Temporary</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-dollar-sign"></i> Hourly Rate *</label>
                    <input type="number" step="0.01" name="hourly_rate" required value="<?php echo isset($old_form_data['hourly_rate']) ? htmlspecialchars($old_form_data['hourly_rate']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-dollar-sign"></i> Monthly Salary</label>
                    <input type="number" step="0.01" name="monthly_salary" value="<?php echo isset($old_form_data['monthly_salary']) ? htmlspecialchars($old_form_data['monthly_salary']) : ''; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-phone"></i> Contact Number</label>
                    <input type="text" name="contact_number" value="<?php echo isset($old_form_data['contact_number']) ? htmlspecialchars($old_form_data['contact_number']) : ''; ?>" placeholder="e.g., 09123456789">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email</label>
                    <input type="email" name="email" value="<?php echo isset($old_form_data['email']) ? htmlspecialchars($old_form_data['email']) : ''; ?>" placeholder="employee@company.com">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-calendar"></i> Hire Date *</label>
                    <input type="date" name="hire_date" required value="<?php echo isset($old_form_data['hire_date']) ? htmlspecialchars($old_form_data['hire_date']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-info-circle"></i> Status</label>
                    <select name="status">
                        <option value="ACTIVE" <?php echo (!isset($old_form_data['status']) || $old_form_data['status'] == 'ACTIVE') ? 'selected' : ''; ?>>Active</option>
                        <option value="INACTIVE" <?php echo (isset($old_form_data['status']) && $old_form_data['status'] == 'INACTIVE') ? 'selected' : ''; ?>>Inactive</option>
                        <option value="ON LEAVE" <?php echo (isset($old_form_data['status']) && $old_form_data['status'] == 'ON LEAVE') ? 'selected' : ''; ?>>On Leave</option>
                        <option value="TERMINATED" <?php echo (isset($old_form_data['status']) && $old_form_data['status'] == 'TERMINATED') ? 'selected' : ''; ?>>Terminated</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-map-marker-alt"></i> Address</label>
                <textarea name="address" rows="2"><?php echo isset($old_form_data['address']) ? htmlspecialchars($old_form_data['address']) : ''; ?></textarea>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-tools"></i> Skills</label>
                <textarea name="skills" rows="2" placeholder="List skills..."><?php echo isset($old_form_data['skills']) ? htmlspecialchars($old_form_data['skills']) : ''; ?></textarea>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-certificate"></i> Certifications</label>
                <textarea name="certifications" rows="2" placeholder="List certifications..."><?php echo isset($old_form_data['certifications']) ? htmlspecialchars($old_form_data['certifications']) : ''; ?></textarea>
            </div>
            
            <div class="form-row" style="gap: 10px;">
                <button type="submit" name="add" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i> Add Employee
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
    <div class="modal-content" style="max-width: 800px;">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Edit Employee</h3>
            <button class="modal-close" onclick="document.getElementById('editModal').classList.remove('active')">&times;</button>
        </div>
        <form method="POST" id="editForm">
            <input type="hidden" name="manpower_id" id="edit_manpower_id">
            <?php if ($search_performed): ?>
                <?php foreach ($_GET as $key => $value): ?>
                    <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($value); ?>">
                <?php endforeach; ?>
            <?php endif; ?>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-id-card"></i> Employee ID *</label>
                    <input type="text" name="employee_id" id="edit_employee_id" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-user"></i> First Name *</label>
                    <input type="text" name="first_name" id="edit_first_name" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Last Name *</label>
                    <input type="text" name="last_name" id="edit_last_name" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-briefcase"></i> Position *</label>
                    <input type="text" name="position" id="edit_position" required>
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
                        <option value="WAREHOUSE">Warehouse</option>
                        <option value="ADMIN">Administration</option>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-clock"></i> Employment Type *</label>
                    <select name="employment_type" id="edit_employment_type" required>
                        <option value="PERMANENT">Permanent</option>
                        <option value="CONTRACTUAL">Contractual</option>
                        <option value="PROJECT-BASED">Project-Based</option>
                        <option value="TEMPORARY">Temporary</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-dollar-sign"></i> Hourly Rate *</label>
                    <input type="number" step="0.01" name="hourly_rate" id="edit_hourly_rate" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-dollar-sign"></i> Monthly Salary</label>
                    <input type="number" step="0.01" name="monthly_salary" id="edit_monthly_salary">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-phone"></i> Contact Number</label>
                    <input type="text" name="contact_number" id="edit_contact_number">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email</label>
                    <input type="email" name="email" id="edit_email">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-calendar"></i> Hire Date *</label>
                    <input type="date" name="hire_date" id="edit_hire_date" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-info-circle"></i> Status</label>
                    <select name="status" id="edit_status">
                        <option value="ACTIVE">Active</option>
                        <option value="INACTIVE">Inactive</option>
                        <option value="ON LEAVE">On Leave</option>
                        <option value="TERMINATED">Terminated</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-map-marker-alt"></i> Address</label>
                <textarea name="address" id="edit_address" rows="2"></textarea>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-tools"></i> Skills</label>
                <textarea name="skills" id="edit_skills" rows="2"></textarea>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-certificate"></i> Certifications</label>
                <textarea name="certifications" id="edit_certifications" rows="2"></textarea>
            </div>
            
            <div class="form-row" style="gap: 10px;">
                <button type="submit" name="edit" class="btn btn-primary" style="flex: 1;">
                    <i class="fas fa-save"></i> Update Employee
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
    <div class="modal-content" style="max-width: 800px;">
        <div class="modal-header">
            <h3><i class="fas fa-eye"></i> Employee Details</h3>
            <button class="modal-close" onclick="document.getElementById('viewModal').classList.remove('active')">&times;</button>
        </div>
        <div class="employee-details" style="padding: 20px;">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600; width: 150px;">Employee ID:</td>
                    <td style="padding: 10px;" id="view_employee_id"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Full Name:</td>
                    <td style="padding: 10px;" id="view_full_name"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Position:</td>
                    <td style="padding: 10px;" id="view_position"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Department:</td>
                    <td style="padding: 10px;" id="view_department"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Employment Type:</td>
                    <td style="padding: 10px;" id="view_employment_type"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Hourly Rate:</td>
                    <td style="padding: 10px;" id="view_hourly_rate"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Monthly Salary:</td>
                    <td style="padding: 10px;" id="view_monthly_salary"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Contact Number:</td>
                    <td style="padding: 10px;" id="view_contact"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Email:</td>
                    <td style="padding: 10px;" id="view_email"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Address:</td>
                    <td style="padding: 10px;" id="view_address"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Hire Date:</td>
                    <td style="padding: 10px;" id="view_hire_date"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Status:</td>
                    <td style="padding: 10px;" id="view_status"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Skills:</td>
                    <td style="padding: 10px;" id="view_skills"></td>
                </tr>
                <tr>
                    <td style="padding: 10px; background: #f8fafc; font-weight: 600;">Certifications:</td>
                    <td style="padding: 10px;" id="view_certifications"></td>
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
function editEmployee(emp) {
    document.getElementById('edit_manpower_id').value = emp.manpower_id;
    document.getElementById('edit_employee_id').value = emp.employee_id;
    document.getElementById('edit_first_name').value = emp.first_name;
    document.getElementById('edit_last_name').value = emp.last_name;
    document.getElementById('edit_position').value = emp.position;
    document.getElementById('edit_department').value = emp.department;
    document.getElementById('edit_employment_type').value = emp.employment_type;
    document.getElementById('edit_hourly_rate').value = emp.hourly_rate;
    document.getElementById('edit_monthly_salary').value = emp.monthly_salary || '';
    document.getElementById('edit_contact_number').value = emp.contact_number || '';
    document.getElementById('edit_email').value = emp.email || '';
    document.getElementById('edit_address').value = emp.address || '';
    document.getElementById('edit_hire_date').value = emp.hire_date;
    document.getElementById('edit_status').value = emp.status;
    document.getElementById('edit_skills').value = emp.skills || '';
    document.getElementById('edit_certifications').value = emp.certifications || '';
    
    document.getElementById('editModal').classList.add('active');
}

function viewEmployee(emp) {
    document.getElementById('view_employee_id').textContent = emp.employee_id;
    document.getElementById('view_full_name').textContent = emp.first_name + ' ' + emp.last_name;
    document.getElementById('view_position').textContent = emp.position;
    document.getElementById('view_department').textContent = emp.department;
    document.getElementById('view_employment_type').textContent = emp.employment_type;
    document.getElementById('view_hourly_rate').textContent = '₱' + parseFloat(emp.hourly_rate).toFixed(2);
    document.getElementById('view_monthly_salary').textContent = emp.monthly_salary ? '₱' + parseFloat(emp.monthly_salary).toFixed(2) : 'N/A';
    document.getElementById('view_contact').textContent = emp.contact_number || 'N/A';
    document.getElementById('view_email').textContent = emp.email || 'N/A';
    document.getElementById('view_address').textContent = emp.address || 'N/A';
    document.getElementById('view_hire_date').textContent = emp.hire_date;
    
    let statusClass = emp.status == 'ACTIVE' ? 'status-success' : 
                     (emp.status == 'ON LEAVE' ? 'status-warning' : 
                     (emp.status == 'INACTIVE' ? 'status-info' : 'status-danger'));
    document.getElementById('view_status').innerHTML = `<span class="status-badge ${statusClass}">${emp.status}</span>`;
    
    document.getElementById('view_skills').textContent = emp.skills || 'No skills listed';
    document.getElementById('view_certifications').textContent = emp.certifications || 'No certifications';
    document.getElementById('view_created').textContent = new Date(emp.created_at).toLocaleString();
    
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