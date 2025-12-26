<?php
session_start();
include '../db/db.php';

// Check admin session
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// CONFIRM RESERVATION
if (isset($_GET['confirm'])) {
    $id = $_GET['confirm'];
    $conn->query("UPDATE reservations SET status='confirmed' WHERE id='$id'");
    header("Location: reservations.php");
    exit();
}

// CANCEL RESERVATION
if (isset($_GET['cancel'])) {
    $id = $_GET['cancel'];
    $conn->query("UPDATE reservations SET status='cancelled' WHERE id='$id'");
    header("Location: reservations.php");
    exit();
}

// DELETE RESERVATION
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM reservations WHERE id='$id'");
    header("Location: reservations.php");
    exit();
}

// FETCH RESERVATIONS
$reservations = $conn->query("SELECT r.*, u.name, u.phone, t.table_number 
                              FROM reservations r 
                              JOIN users u ON r.user_id=u.id 
                              JOIN tables t ON r.table_id=t.id 
                              ORDER BY reservation_date DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Reservations | Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
            --success: #4cc9f0;
            --info: #4895ef;
            --warning: #f72585;
            --danger: #e63946;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
            --light-gray: #e9ecef;
            --sidebar-width: 250px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f5f7fb;
            color: #333;
            line-height: 1.6;
        }
        
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar Styles */
        .sidebar {
            width: var(--sidebar-width);
            background: var(--dark);
            color: white;
            height: 100vh;
            position: fixed;
            padding: 20px 0;
            box-shadow: 3px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        
        .brand {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }
        
        .brand h2 {
            color: white;
            font-size: 1.5rem;
            margin-left: 10px;
        }
        
        .brand span {
            color: var(--success);
        }
        
        .brand i {
            font-size: 1.8rem;
            color: var(--success);
        }
        
        .menu-item {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .menu-item:hover, .menu-item.active {
            background: rgba(255,255,255,0.1);
            color: white;
            border-left: 4px solid var(--success);
        }
        
        .menu-item i {
            margin-right: 10px;
            font-size: 1.1rem;
            width: 20px;
            text-align: center;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 30px;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }
        
        .welcome h1 {
            font-size: 1.8rem;
            color: var(--dark);
            margin-bottom: 5px;
        }
        
        .welcome p {
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        .user-info {
            display: flex;
            align-items: center;
        }
        
        .user-info img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 10px;
            object-fit: cover;
            border: 2px solid var(--light-gray);
        }
        
        /* Content Sections */
        .content-section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--light-gray);
        }
        
        .section-header h2 {
            font-size: 1.5rem;
            color: var(--dark);
            display: flex;
            align-items: center;
        }
        
        .section-header h2 i {
            margin-right: 10px;
            color: var(--primary);
        }
        
        /* Filter and Search */
        .filters {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .search-box {
            position: relative;
            flex: 1;
            min-width: 250px;
        }
        
        .search-box input {
            width: 100%;
            padding: 12px 15px 12px 40px;
            border: 1px solid var(--light-gray);
            border-radius: 8px;
            font-size: 0.9rem;
        }
        
        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
        }
        
        .filter-select {
            padding: 12px 15px;
            border: 1px solid var(--light-gray);
            border-radius: 8px;
            font-size: 0.9rem;
            min-width: 180px;
        }
        
        /* Table Styles */
        .table-responsive {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        thead {
            background: var(--light);
        }
        
        th {
            text-align: left;
            padding: 15px;
            font-weight: 600;
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        td {
            padding: 15px;
            border-bottom: 1px solid var(--light-gray);
        }
        
        tr:last-child td {
            border-bottom: none;
        }
        
        tr:hover {
            background-color: #fafafa;
        }
        
        .status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-block;
        }
        
        .status-pending {
            background: rgba(255, 193, 7, 0.15);
            color: #ffc107;
        }
        
        .status-confirmed {
            background: rgba(40, 167, 69, 0.15);
            color: #28a745;
        }
        
        .status-cancelled {
            background: rgba(108, 117, 125, 0.15);
            color: var(--gray);
        }
        
        .btn {
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            transition: all 0.3s;
            font-size: 0.85rem;
            text-decoration: none;
        }
        
        .btn-sm {
            padding: 6px 10px;
            font-size: 0.8rem;
        }
        
        .btn-confirm {
            background: var(--success);
            color: white;
        }
        
        .btn-confirm:hover {
            background: #3aa5d0;
            transform: translateY(-2px);
        }
        
        .btn-cancel {
            background: var(--danger);
            color: white;
        }
        
        .btn-cancel:hover {
            background: #c82333;
            transform: translateY(-2px);
        }
        
        .btn-delete {
            background: var(--warning);
            color: white;
        }
        
        .btn-delete:hover {
            background: #d91a6a;
            transform: translateY(-2px);
        }
        
        .btn-view {
            background: var(--info);
            color: white;
        }
        
        .btn-view:hover {
            background: #3a7bd9;
            transform: translateY(-2px);
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .customer-info {
            display: flex;
            flex-direction: column;
        }
        
        .customer-name {
            font-weight: 500;
            margin-bottom: 3px;
        }
        
        .customer-phone {
            font-size: 0.85rem;
            color: var(--gray);
        }
        
        /* Stats Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-size: 1.3rem;
        }
        
        .stat-info h3 {
            font-size: 1.5rem;
            margin-bottom: 5px;
            font-weight: 700;
        }
        
        .stat-info p {
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        .bg-primary { background: rgba(67, 97, 238, 0.15); color: var(--primary); }
        .bg-success { background: rgba(76, 201, 240, 0.15); color: var(--success); }
        .bg-warning { background: rgba(255, 193, 7, 0.15); color: #ffc107; }
        .bg-danger { background: rgba(220, 53, 69, 0.15); color: #dc3545; }
        
        /* Responsive Design */
        @media (max-width: 992px) {
            .sidebar {
                width: 70px;
                overflow: hidden;
            }
            
            .brand h2, .menu-item span {
                display: none;
            }
            
            .brand {
                justify-content: center;
            }
            
            .menu-item {
                justify-content: center;
            }
            
            .menu-item i {
                margin-right: 0;
                font-size: 1.3rem;
            }
            
            .main-content {
                margin-left: 70px;
            }
        }
        
        @media (max-width: 768px) {
            .main-content {
                padding: 15px;
            }
            
            .header {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
            
            .user-info {
                justify-content: center;
            }
            
            .filters {
                flex-direction: column;
            }
            
            .search-box, .filter-select {
                min-width: 100%;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="brand">
                <i class="fas fa-utensils"></i>
                <h2>Resto<span>Admin</span></h2>
            </div>
            <a href="dashboard.php" class="menu-item">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <a href="customers.php" class="menu-item">
                <i class="fas fa-users"></i>
                <span>Customers</span>
            </a>
            <a href="reservations.php" class="menu-item active">
                <i class="fas fa-calendar-check"></i>
                <span>Reservations</span>
            </a>
            <a href="manage-tables.php" class="menu-item">
                <i class="fas fa-chair"></i>
                <span>Tables</span>
            </a>
            <a href="../logout.php" class="menu-item">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <div class="welcome">
                    <h1>Reservation Management</h1>
                    <p>Manage all restaurant reservations and bookings</p>
                </div>
                <div class="user-info">
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['name']); ?>&background=random" alt="Admin User">
                    <div>
                        <div>Administrator</div>
                        <small><?php echo date('F j, Y'); ?></small>
                    </div>
                </div>
            </div>
            
            <!-- Stats Cards -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-icon bg-primary">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $reservations->num_rows; ?></h3>
                        <p>Total Reservations</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon bg-success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3>
                            <?php 
                                $confirmed = $conn->query("SELECT COUNT(*) as count FROM reservations WHERE status='confirmed'")->fetch_assoc();
                                echo $confirmed['count'];
                            ?>
                        </h3>
                        <p>Confirmed</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon bg-warning">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3>
                            <?php 
                                $pending = $conn->query("SELECT COUNT(*) as count FROM reservations WHERE status='pending'")->fetch_assoc();
                                echo $pending['count'];
                            ?>
                        </h3>
                        <p>Pending</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon bg-danger">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3>
                            <?php 
                                $cancelled = $conn->query("SELECT COUNT(*) as count FROM reservations WHERE status='cancelled'")->fetch_assoc();
                                echo $cancelled['count'];
                            ?>
                        </h3>
                        <p>Cancelled</p>
                    </div>
                </div>
            </div>
            
            <!-- Reservations Table -->
            <div class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-list"></i> All Reservations</h2>
                </div>
                
                <!-- Filters and Search -->
                <div class="filters">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Search reservations...">
                    </div>
                    
                    <select class="filter-select">
                        <option value="all">All Statuses</option>
                        <option value="pending">Pending</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                    
                    <select class="filter-select">
                        <option value="newest">Newest First</option>
                        <option value="oldest">Oldest First</option>
                    </select>
                </div>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Table</th>
                                <th>Date & Time</th>
                                <th>Guests</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $reservations->fetch_assoc()) { ?>
                            <tr>
                                <td>
                                    <div class="customer-info">
                                        <span class="customer-name"><?php echo $row['name']; ?></span>
                                        <span class="customer-phone"><?php echo $row['phone']; ?></span>
                                    </div>
                                </td>
                                <td>#<?php echo $row['table_number']; ?></td>
                                <td>
                                    <div>
                                        <div><?php echo date('M j, Y', strtotime($row['reservation_date'])); ?></div>
                                        <small style="color: var(--gray);"><?php echo date('g:i A', strtotime($row['reservation_time'])); ?></small>
                                    </div>
                                </td>
                                <td><?php echo $row['guests']; ?></td>
                                <td>
                                    <span class="status status-<?php echo $row['status']; ?>">
                                        <?php echo ucfirst($row['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if ($row['status'] == 'pending') { ?>
                                            <a class="btn btn-confirm btn-sm" href="reservations.php?confirm=<?php echo $row['id']; ?>">
                                                <i class="fas fa-check"></i> Confirm
                                            </a>
                                            <a class="btn btn-cancel btn-sm" href="reservations.php?cancel=<?php echo $row['id']; ?>">
                                                <i class="fas fa-times"></i> Cancel
                                            </a>
                                        <?php } elseif ($row['status'] == 'confirmed') { ?>
                                            <a class="btn btn-cancel btn-sm" href="reservations.php?cancel=<?php echo $row['id']; ?>">
                                                <i class="fas fa-times"></i> Cancel
                                            </a>
                                        <?php } ?>
                                        <a class="btn btn-delete btn-sm" href="reservations.php?delete=<?php echo $row['id']; ?>" 
                                           onclick="return confirm('Are you sure you want to delete this reservation?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                        <button class="btn btn-view btn-sm">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Simple search functionality
        document.querySelector('.search-box input').addEventListener('keyup', function() {
            const searchValue = this.value.toLowerCase();
            const rows = document.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const name = row.querySelector('.customer-name').textContent.toLowerCase();
                const phone = row.querySelector('.customer-phone').textContent.toLowerCase();
                const table = row.querySelector('td:nth-child(2)').textContent.toLowerCase();
                
                if (name.includes(searchValue) || phone.includes(searchValue) || table.includes(searchValue)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
        
        // Filter by status
        document.querySelectorAll('.filter-select')[0].addEventListener('change', function() {
            const statusValue = this.value;
            const rows = document.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const status = row.querySelector('.status').textContent.toLowerCase();
                
                if (statusValue === 'all' || status === statusValue) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
        
        // Add animation to table rows
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.querySelectorAll('tbody tr');
            rows.forEach((row, index) => {
                setTimeout(() => {
                    row.style.opacity = 1;
                    row.style.transform = 'translateY(0)';
                }, 50 * index);
            });
        });
    </script>
</body>
</html>