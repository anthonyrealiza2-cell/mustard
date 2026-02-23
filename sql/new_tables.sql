-- =====================================================
-- NEW TABLES FOR EXPANDED INVENTORY SYSTEM
-- =====================================================

-- -----------------------------------------------------
-- Table structure for table `materials_tbl`
-- -----------------------------------------------------
CREATE TABLE `materials_tbl` (
  `material_id` int(11) NOT NULL,
  `material_code` varchar(50) NOT NULL,
  `material_name` varchar(100) NOT NULL,
  `category` enum('RAW','FINISHED','PACKAGING','MAINTENANCE') NOT NULL DEFAULT 'RAW',
  `description` text DEFAULT NULL,
  `unit` varchar(20) NOT NULL,
  `unit_cost` decimal(10,2) NOT NULL,
  `stock_quantity` int(11) NOT NULL DEFAULT 0,
  `reorder_level` int(11) NOT NULL DEFAULT 10,
  `supplier_id` int(11) DEFAULT NULL,
  `status` enum('ACTIVE','INACTIVE','DISCONTINUED') NOT NULL DEFAULT 'ACTIVE',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------
-- Table structure for table `work_process_tbl`
-- -----------------------------------------------------
CREATE TABLE `work_process_tbl` (
  `process_id` int(11) NOT NULL,
  `process_code` varchar(50) NOT NULL,
  `process_name` varchar(100) NOT NULL,
  `department` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `standard_time` decimal(10,2) DEFAULT NULL,
  `setup_time` decimal(10,2) DEFAULT NULL,
  `materials_required` text DEFAULT NULL,
  `tools_required` text DEFAULT NULL,
  `quality_checks` text DEFAULT NULL,
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------
-- Table structure for table `devices_tbl`
-- -----------------------------------------------------
CREATE TABLE `devices_tbl` (
  `device_id` int(11) NOT NULL,
  `device_code` varchar(50) NOT NULL,
  `device_name` varchar(100) NOT NULL,
  `device_type` enum('EQUIPMENT','MACHINE','TOOL','INSTRUMENT') NOT NULL,
  `brand_id` int(11) DEFAULT NULL,
  `model` varchar(100) DEFAULT NULL,
  `serial_number` varchar(100) DEFAULT NULL,
  `purchase_date` date DEFAULT NULL,
  `warranty_until` date DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `status` enum('OPERATIONAL','MAINTENANCE','REPAIR','RETIRED') NOT NULL DEFAULT 'OPERATIONAL',
  `last_maintenance` date DEFAULT NULL,
  `next_maintenance` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------
-- Table structure for table `parts_tbl`
-- -----------------------------------------------------
CREATE TABLE `parts_tbl` (
  `part_id` int(11) NOT NULL,
  `part_code` varchar(50) NOT NULL,
  `part_name` varchar(100) NOT NULL,
  `part_number` varchar(100) DEFAULT NULL,
  `category` enum('ELECTRICAL','MECHANICAL','ELECTRONIC','HYDRAULIC','PNEUMATIC') NOT NULL,
  `description` text DEFAULT NULL,
  `unit` varchar(20) NOT NULL,
  `unit_cost` decimal(10,2) NOT NULL,
  `stock_quantity` int(11) NOT NULL DEFAULT 0,
  `reorder_level` int(11) NOT NULL DEFAULT 5,
  `supplier_id` int(11) DEFAULT NULL,
  `compatible_devices` text DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `status` enum('IN STOCK','LOW STOCK','OUT OF STOCK','DISCONTINUED') NOT NULL DEFAULT 'IN STOCK',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------
-- Table structure for table `manpower_tbl`
-- -----------------------------------------------------
CREATE TABLE `manpower_tbl` (
  `manpower_id` int(11) NOT NULL,
  `employee_id` varchar(50) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `position` varchar(100) NOT NULL,
  `department` varchar(50) NOT NULL,
  `employment_type` enum('PERMANENT','CONTRACTUAL','PROJECT-BASED','TEMPORARY') NOT NULL,
  `hourly_rate` decimal(10,2) NOT NULL,
  `monthly_salary` decimal(10,2) DEFAULT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `hire_date` date NOT NULL,
  `status` enum('ACTIVE','INACTIVE','ON LEAVE','TERMINATED') NOT NULL DEFAULT 'ACTIVE',
  `skills` text DEFAULT NULL,
  `certifications` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------
-- Table structure for table `direct_labor_tbl`
-- -----------------------------------------------------
CREATE TABLE `direct_labor_tbl` (
  `labor_id` int(11) NOT NULL,
  `manpower_id` int(11) NOT NULL,
  `process_id` int(11) DEFAULT NULL,
  `date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `hours_worked` decimal(10,2) NOT NULL,
  `overtime_hours` decimal(10,2) NOT NULL DEFAULT 0,
  `break_hours` decimal(10,2) NOT NULL DEFAULT 0,
  `productive_hours` decimal(10,2) NOT NULL,
  `task_description` text DEFAULT NULL,
  `output_quantity` int(11) DEFAULT NULL,
  `quality_issues` text DEFAULT NULL,
  `approved_by` varchar(100) DEFAULT NULL,
  `status` enum('PENDING','APPROVED','REJECTED') NOT NULL DEFAULT 'PENDING',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------
-- Table structure for table `scope_tbl`
-- -----------------------------------------------------
CREATE TABLE `scope_tbl` (
  `scope_id` int(11) NOT NULL,
  `scope_code` varchar(50) NOT NULL,
  `scope_name` varchar(200) NOT NULL,
  `project_type` enum('INTERNAL','EXTERNAL','MAINTENANCE','DEVELOPMENT') NOT NULL,
  `description` text DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `materials_required` text DEFAULT NULL,
  `parts_required` text DEFAULT NULL,
  `manpower_required` text DEFAULT NULL,
  `devices_required` text DEFAULT NULL,
  `processes_involved` text DEFAULT NULL,
  `estimated_cost` decimal(15,2) DEFAULT NULL,
  `actual_cost` decimal(15,2) DEFAULT NULL,
  `status` enum('PLANNING','IN PROGRESS','COMPLETED','ON HOLD','CANCELLED') NOT NULL DEFAULT 'PLANNING',
  `priority` enum('LOW','MEDIUM','HIGH','CRITICAL') NOT NULL DEFAULT 'MEDIUM',
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------
-- Table structure for table `reports_tbl`
-- -----------------------------------------------------
CREATE TABLE `reports_tbl` (
  `report_id` int(11) NOT NULL,
  `report_name` varchar(200) NOT NULL,
  `report_type` enum('INVENTORY','LABOR','PRODUCTION','FINANCIAL','MAINTENANCE','CUSTOM') NOT NULL,
  `description` text DEFAULT NULL,
  `parameters` text DEFAULT NULL,
  `generated_by` varchar(100) DEFAULT NULL,
  `generated_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `file_path` varchar(500) DEFAULT NULL,
  `format` enum('PDF','EXCEL','CSV','HTML') NOT NULL DEFAULT 'PDF',
  `status` enum('PENDING','COMPLETED','FAILED') NOT NULL DEFAULT 'PENDING'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------
-- Indexes for new tables
-- -----------------------------------------------------
ALTER TABLE `materials_tbl`
  ADD PRIMARY KEY (`material_id`),
  ADD UNIQUE KEY `material_code` (`material_code`),
  ADD KEY `supplier_id` (`supplier_id`);

ALTER TABLE `work_process_tbl`
  ADD PRIMARY KEY (`process_id`),
  ADD UNIQUE KEY `process_code` (`process_code`);

ALTER TABLE `devices_tbl`
  ADD PRIMARY KEY (`device_id`),
  ADD UNIQUE KEY `device_code` (`device_code`),
  ADD KEY `brand_id` (`brand_id`);

ALTER TABLE `parts_tbl`
  ADD PRIMARY KEY (`part_id`),
  ADD UNIQUE KEY `part_code` (`part_code`),
  ADD KEY `supplier_id` (`supplier_id`);

ALTER TABLE `manpower_tbl`
  ADD PRIMARY KEY (`manpower_id`),
  ADD UNIQUE KEY `employee_id` (`employee_id`);

ALTER TABLE `direct_labor_tbl`
  ADD PRIMARY KEY (`labor_id`),
  ADD KEY `manpower_id` (`manpower_id`),
  ADD KEY `process_id` (`process_id`);

ALTER TABLE `scope_tbl`
  ADD PRIMARY KEY (`scope_id`),
  ADD UNIQUE KEY `scope_code` (`scope_code`);

ALTER TABLE `reports_tbl`
  ADD PRIMARY KEY (`report_id`);

-- -----------------------------------------------------
-- AUTO_INCREMENT for new tables
-- -----------------------------------------------------
ALTER TABLE `materials_tbl`
  MODIFY `material_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `work_process_tbl`
  MODIFY `process_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `devices_tbl`
  MODIFY `device_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `parts_tbl`
  MODIFY `part_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `manpower_tbl`
  MODIFY `manpower_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `direct_labor_tbl`
  MODIFY `labor_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `scope_tbl`
  MODIFY `scope_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `reports_tbl`
  MODIFY `report_id` int(11) NOT NULL AUTO_INCREMENT;

-- -----------------------------------------------------
-- Constraints for new tables
-- -----------------------------------------------------
ALTER TABLE `materials_tbl`
  ADD CONSTRAINT `materials_supplier_fk` FOREIGN KEY (`supplier_id`) REFERENCES `supplier_tbl` (`supplier_id`) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE `devices_tbl`
  ADD CONSTRAINT `devices_brand_fk` FOREIGN KEY (`brand_id`) REFERENCES `brand_tbl` (`brand_id`) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE `parts_tbl`
  ADD CONSTRAINT `parts_supplier_fk` FOREIGN KEY (`supplier_id`) REFERENCES `supplier_tbl` (`supplier_id`) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE `direct_labor_tbl`
  ADD CONSTRAINT `labor_manpower_fk` FOREIGN KEY (`manpower_id`) REFERENCES `manpower_tbl` (`manpower_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `labor_process_fk` FOREIGN KEY (`process_id`) REFERENCES `work_process_tbl` (`process_id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- -----------------------------------------------------
-- Insert sample data
-- -----------------------------------------------------
INSERT INTO `materials_tbl` (`material_code`, `material_name`, `category`, `description`, `unit`, `unit_cost`, `stock_quantity`, `reorder_level`) VALUES
('MAT-001', 'Steel Sheet 3mm', 'RAW', 'Cold rolled steel sheet', 'pcs', 150.00, 100, 20),
('MAT-002', 'Copper Wire 14 AWG', 'RAW', 'Insulated copper wire', 'meter', 25.00, 500, 100),
('MAT-003', 'Screws M4x10', 'RAW', 'Stainless steel screws', 'box', 80.00, 50, 10),
('MAT-004', 'Packaging Box', 'PACKAGING', 'Corrugated cardboard box', 'pcs', 15.00, 1000, 200);

INSERT INTO `work_process_tbl` (`process_code`, `process_name`, `department`, `description`, `standard_time`) VALUES
('PROC-001', 'Cutting', 'FABRICATION', 'Metal cutting process', 2.5),
('PROC-002', 'Welding', 'FABRICATION', 'Arc welding process', 3.0),
('PROC-003', 'Assembly', 'ASSEMBLY', 'Product assembly line', 1.5),
('PROC-004', 'Quality Check', 'QA', 'Final quality inspection', 0.5);

INSERT INTO `devices_tbl` (`device_code`, `device_name`, `device_type`, `brand_id`, `model`, `status`) VALUES
('DEV-001', 'CNC Machine', 'MACHINE', 1, 'CNC-2000', 'OPERATIONAL'),
('DEV-002', 'Welding Machine', 'EQUIPMENT', 2, 'WELD-500', 'OPERATIONAL'),
('DEV-003', 'Drill Press', 'MACHINE', 1, 'DP-150', 'MAINTENANCE');

INSERT INTO `manpower_tbl` (`employee_id`, `first_name`, `last_name`, `position`, `department`, `employment_type`, `hourly_rate`, `hire_date`) VALUES
('EMP-001', 'John', 'Doe', 'Machine Operator', 'FABRICATION', 'PERMANENT', 150.00, '2023-01-15'),
('EMP-002', 'Jane', 'Smith', 'Quality Inspector', 'QA', 'PERMANENT', 160.00, '2023-02-01'),
('EMP-003', 'Mike', 'Johnson', 'Assembler', 'ASSEMBLY', 'CONTRACTUAL', 120.00, '2024-01-10');