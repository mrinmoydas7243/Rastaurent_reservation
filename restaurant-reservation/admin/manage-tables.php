<?php
session_start();
include '../db/db.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// ADD NEW TABLE
if (isset($_POST['add_table'])) {
    $table_number = $_POST['table_number'];
    $capacity = $_POST['capacity'];

    $sql = "INSERT INTO tables (table_number, capacity) VALUES ('$table_number', '$capacity')";
    $conn->query($sql);
    header("Location: manage-tables.php");
    exit();
}

// UPDATE TABLE CAPACITY
if (isset($_POST['update_table'])) {
    $table_id = $_POST['table_id'];
    $capacity = $_POST['capacity'];

    $sql = "UPDATE tables SET capacity='$capacity' WHERE id='$table_id'";
    $conn->query($sql);
    header("Location: manage-tables.php");
    exit();
}

// UPDATE TABLE STATUS
if (isset($_POST['update_status'])) {
    $table_id = $_POST['table_id'];
    $status = $_POST['status'];

    $sql = "UPDATE tables SET status='$status' WHERE id='$table_id'";
    $conn->query($sql);
    header("Location: manage-tables.php");
    exit();
}

// DELETE TABLE
if (isset($_GET['delete'])) {
    $table_id = $_GET['delete'];
    $sql = "DELETE FROM tables WHERE id='$table_id'";
    $conn->query($sql);
    header("Location: manage-tables.php");
    exit();
}

// FETCH TABLES
$tables = $conn->query("SELECT * FROM tables ORDER BY table_number ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Tables | Admin Dashboard</title>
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
            padding: 20px;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 15px 20px;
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
        
        /* Form Styles */
        .form-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--light-gray);
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.15);
        }
        
        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--secondary);
            transform: translateY(-2px);
        }
        
        .btn-success {
            background: var(--success);
            color: white;
        }
        
        .btn-success:hover {
            background: #3aa5d0;
            transform: translateY(-2px);
        }
        
        .btn-danger {
            background: var(--danger);
            color: white;
        }
        
        .btn-danger:hover {
            background: #c82333;
            transform: translateY(-2px);
        }
        
        .btn-sm {
            padding: 8px 12px;
            font-size: 0.85rem;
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
        
        .status-available {
            background: rgba(40, 167, 69, 0.15);
            color: #28a745;
        }
        
        .status-reserved {
            background: rgba(255, 193, 7, 0.15);
            color: #ffc107;
        }
        
        .status-occupied {
            background: rgba(220, 53, 69, 0.15);
            color: #dc3545;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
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
            
            .form-container {
                grid-template-columns: 1fr;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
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
            <a href="reservations.php" class="menu-item">
                <i class="fas fa-calendar-check"></i>
                <span>Reservations</span>
            </a>
            <a href="manage-tables.php" class="menu-item active">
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
                    <h1>Table Management</h1>
                    <p>Manage all restaurant tables and their status</p>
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
                        <i class="fas fa-chair"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $tables->num_rows; ?></h3>
                        <p>Total Tables</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon bg-success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3>
                            <?php 
                                $available = $conn->query("SELECT COUNT(*) as count FROM tables WHERE status='available'")->fetch_assoc();
                                echo $available['count'];
                            ?>
                        </h3>
                        <p>Available Tables</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon bg-warning">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3>
                            <?php 
                                $reserved = $conn->query("SELECT COUNT(*) as count FROM tables WHERE status='reserved'")->fetch_assoc();
                                echo $reserved['count'];
                            ?>
                        </h3>
                        <p>Reserved Tables</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon bg-danger">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3>
                            <?php 
                                $occupied = $conn->query("SELECT COUNT(*) as count FROM tables WHERE status='occupied'")->fetch_assoc();
                                echo $occupied['count'];
                            ?>
                        </h3>
                        <p>Occupied Tables</p>
                    </div>
                </div>
            </div>
            
            <!-- Add Table Form -->
            <div class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-plus-circle"></i> Add New Table</h2>
                </div>
                
                <form method="POST" class="form-container">
                    <div class="form-group">
                        <label for="table_number">Table Number</label>
                        <input type="text" class="form-control" id="table_number" name="table_number" placeholder="Enter table number" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="capacity">Capacity</label>
                        <input type="number" class="form-control" id="capacity" name="capacity" placeholder="Number of guests" min="1" required>
                    </div>
                    
                    <div class="form-group" style="align-self: flex-end;">
                        <button type="submit" class="btn btn-primary" name="add_table">
                            <i class="fas fa-plus"></i> Add Table
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Tables List -->
            <div class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-list"></i> All Tables</h2>
                </div>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Table Number</th>
                                <th>Capacity</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $tables->fetch_assoc()) { ?>
                            <tr>
                                <td><?php echo $row['table_number']; ?></td>
                                <td>
                                    <form method="POST" style="display: flex; gap: 8px; align-items: center;">
                                        <input type="hidden" name="table_id" value="<?php echo $row['id']; ?>">
                                        <input type="number" class="form-control" name="capacity" value="<?php echo $row['capacity']; ?>" 
                                            style="width: 80px; padding: 8px;" min="1" required>
                                        <button type="submit" class="btn btn-success btn-sm" name="update_table">
                                            <i class="fas fa-save"></i>
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <form method="POST" style="display: flex; gap: 8px; align-items: center;">
                                        <input type="hidden" name="table_id" value="<?php echo $row['id']; ?>">
                                        <select name="status" class="form-control" style="width: 120px; padding: 8px;" onchange="this.form.submit()">
                                            <option value="available" <?php echo $row['status'] == 'available' ? 'selected' : ''; ?>>Available</option>
                                            <option value="reserved" <?php echo $row['status'] == 'reserved' ? 'selected' : ''; ?>>Reserved</option>
                                            <option value="occupied" <?php echo $row['status'] == 'occupied' ? 'selected' : ''; ?>>Occupied</option>
                                        </select>
                                        <input type="hidden" name="update_status" value="1">
                                    </form>
                                </td>
                                <td>
                                    <a class="btn btn-danger btn-sm" href="manage-tables.php?delete=<?php echo $row['id']; ?>" 
                                       onclick="return confirm('Are you sure you want to delete this table?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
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
        // Simple confirmation for delete actions
        function confirmDelete() {
            return confirm('Are you sure you want to delete this table?');
        }
        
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