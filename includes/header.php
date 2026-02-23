<?php
session_start();

// Get current page name for active menu
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management System</title>
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-logo">
            <i class="fas fa-boxes"></i>
            <span>Mustard Seed</span>
        </div>
        
        <ul class="sidebar-nav">
            <li class="nav-item">
                <a href="index.php" class="nav-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
                    <i class="fas fa-chart-pie"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            
            <li class="sidebar-divider"><span>CATALOG</span></li>
            
            <li class="nav-item">
                <a href="groups.php" class="nav-link <?php echo $current_page == 'groups.php' ? 'active' : ''; ?>">
                    <i class="fas fa-layer-group"></i>
                    <span>Groups</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a href="brands.php" class="nav-link <?php echo $current_page == 'brands.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tag"></i>
                    <span>Brands</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a href="systems.php" class="nav-link <?php echo $current_page == 'systems.php' ? 'active' : ''; ?>">
                    <i class="fas fa-microchip"></i>
                    <span>Systems</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a href="products.php" class="nav-link <?php echo $current_page == 'products.php' ? 'active' : ''; ?>">
                    <i class="fas fa-cube"></i>
                    <span>Products</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a href="subproducts.php" class="nav-link <?php echo $current_page == 'subproducts.php' ? 'active' : ''; ?>">
                    <i class="fas fa-cubes"></i>
                    <span>Sub Products</span>
                </a>
            </li>
            
            <li class="sidebar-divider"><span>SUPPLIERS</span></li>
            
            <li class="nav-item">
                <a href="suppliers.php" class="nav-link <?php echo $current_page == 'suppliers.php' ? 'active' : ''; ?>">
                    <i class="fas fa-truck"></i>
                    <span>Suppliers</span>
                </a>
            </li>
            
            <li class="sidebar-divider"><span>PRICING</span></li>
            
            <li class="nav-item">
                <a href="pricelist.php" class="nav-link <?php echo $current_page == 'pricelist.php' ? 'active' : ''; ?>">
                    <i class="fas fa-dollar-sign"></i>
                    <span>Price List</span>
                </a>
            </li>
            
            <li class="sidebar-divider"><span>TRANSACTIONS</span></li>
            
            <li class="nav-item">
                <a href="orders.php" class="nav-link <?php echo $current_page == 'orders.php' ? 'active' : ''; ?>">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Orders</span>
                </a>
            </li>
        </ul>

        <!-- Add these new menu items in the sidebar-nav list, after the existing items -->

<li class="sidebar-divider"><span>OPERATIONS</span></li>

<li class="nav-item">
    <a href="materials.php" class="nav-link <?php echo $current_page == 'materials.php' ? 'active' : ''; ?>">
        <i class="fas fa-boxes"></i>
        <span>Materials</span>
    </a>
</li>

<li class="nav-item">
    <a href="work-process.php" class="nav-link <?php echo $current_page == 'work-process.php' ? 'active' : ''; ?>">
        <i class="fas fa-industry"></i>
        <span>Work Process</span>
    </a>
</li>

<li class="nav-item">
    <a href="devices.php" class="nav-link <?php echo $current_page == 'devices.php' ? 'active' : ''; ?>">
        <i class="fas fa-microchip"></i>
        <span>Devices</span>
    </a>
</li>

<li class="nav-item">
    <a href="parts.php" class="nav-link <?php echo $current_page == 'parts.php' ? 'active' : ''; ?>">
        <i class="fas fa-puzzle-piece"></i>
        <span>Parts</span>
    </a>
</li>

<li class="sidebar-divider"><span>HUMAN RESOURCES</span></li>

<li class="nav-item">
    <a href="manpower.php" class="nav-link <?php echo $current_page == 'manpower.php' ? 'active' : ''; ?>">
        <i class="fas fa-users"></i>
        <span>Manpower</span>
    </a>
</li>

<li class="nav-item">
    <a href="direct-labor.php" class="nav-link <?php echo $current_page == 'direct-labor.php' ? 'active' : ''; ?>">
        <i class="fas fa-user-clock"></i>
        <span>Direct Labor</span>
    </a>
</li>

<li class="sidebar-divider"><span>PROJECTS</span></li>

<li class="nav-item">
    <a href="scope.php" class="nav-link <?php echo $current_page == 'scope.php' ? 'active' : ''; ?>">
        <i class="fas fa-clipboard-list"></i>
        <span>Scope</span>
    </a>
</li>

<li class="sidebar-divider"><span>ANALYTICS</span></li>

<li class="nav-item">
    <a href="reports.php" class="nav-link <?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
        <i class="fas fa-chart-bar"></i>
        <span>Reports</span>
    </a>
</li>
        
        <div class="sidebar-footer">
            <div class="user-info">
                <div class="user-avatar">
                    <span>A</span>
                </div>
                <div class="user-details">
                    <div class="user-name">Admin User</div>
                    <div class="user-role">Administrator</div>
                </div>
            </div>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="main-content" id="mainContent">
        <!-- Top Header -->
        <header class="top-header">
            <div class="header-left">
                <button class="sidebar-toggle" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="page-title">
                    <?php
                    // Dynamic page title
                    $titles = [
                        'index.php' => 'Dashboard',
                        'groups.php' => 'Manage Groups',
                        'brands.php' => 'Manage Brands',
                        'systems.php' => 'Manage Systems',
                        'products.php' => 'Manage Products',
                        'subproducts.php' => 'Manage Sub Products',
                        'suppliers.php' => 'Manage Suppliers',
                        'pricelist.php' => 'Price List Management',
                        'orders.php' => 'Order Management',
                        'edit_pricelist.php' => 'Edit Price List Item',
                        'edit_order.php' => 'Edit Order'
                    ];
                    echo $titles[$current_page] ?? 'Inventory Management System';
                    ?>
                </h1>
            </div>
            
            <div class="header-right">
                <div class="header-search">
                    <i class="fas fa-search"></i>
                    <input type="text" placeholder="Quick search..." id="globalSearch">
                </div>
                
                <div class="header-notifications">
                    <i class="fas fa-bell"></i>
                    <span class="notification-badge">3</span>
                </div>
            </div>
        </header>
        
        <!-- Main Container -->
        <main class="container">