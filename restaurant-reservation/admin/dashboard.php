<?php
session_start();
include '../db/db.php';

// Check if the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Fetch total reservations
$reservations = $conn->query("SELECT COUNT(*) AS total_reservations FROM reservations")->fetch_assoc();

// Fetch total tables
$total_tables = $conn->query("SELECT COUNT(*) AS total_tables FROM tables")->fetch_assoc();

// Fetch available tables
$available_tables = $conn->query("SELECT COUNT(*) AS available FROM tables WHERE status='available'")->fetch_assoc();

// Fetch reserved tables
$reserved_tables = $conn->query("SELECT COUNT(*) AS reserved FROM tables WHERE status='reserved'")->fetch_assoc();

// Fetch total customers
$customers = $conn->query("SELECT COUNT(*) AS total_customers FROM users WHERE role='customer'")->fetch_assoc();

// Fetch recent reservations
$recent_reservations = $conn->query("SELECT r.*, u.name as customer_name FROM reservations r JOIN users u ON r.user_id = u.id ORDER BY r.reservation_date DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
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
            --header-height: 70px;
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
            transition: all 0.3s ease;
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
        
        /* Dashboard Cards */
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.1);
        }
        
        .card-icon {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-size: 1.5rem;
        }
        
        .card-info h3 {
            font-size: 1.8rem;
            margin-bottom: 5px;
            font-weight: 700;
        }
        
        .card-info p {
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        .bg-primary { background: rgba(67, 97, 238, 0.15); color: var(--primary); }
        .bg-success { background: rgba(76, 201, 240, 0.15); color: var(--success); }
        .bg-info { background: rgba(72, 149, 239, 0.15); color: var(--info); }
        .bg-warning { background: rgba(247, 37, 133, 0.15); color: var(--warning); }
        .bg-danger { background: rgba(230, 57, 70, 0.15); color: var(--danger); }
        
        /* Content Sections */
        .content-section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--light-gray);
        }
        
        .section-header h2 {
            font-size: 1.3rem;
            color: var(--dark);
        }
        
        .view-all {
            color: var(--primary);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            display: flex;
            align-items: center;
        }
        
        .view-all i {
            margin-left: 5px;
            transition: transform 0.3s;
        }
        
        .view-all:hover i {
            transform: translateX(3px);
        }
        
        /* Table Styles */
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        thead {
            background: var(--light);
        }
        
        th {
            text-align: left;
            padding: 12px 15px;
            font-weight: 600;
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        td {
            padding: 12px 15px;
            border-bottom: 1px solid var(--light-gray);
        }
        
        tr:last-child td {
            border-bottom: none;
        }
        
        .status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-block;
        }
        
        .status-confirmed {
            background: rgba(40, 167, 69, 0.15);
            color: #28a745;
        }
        
        .status-pending {
            background: rgba(255, 193, 7, 0.15);
            color: #ffc107;
        }
        
        .status-cancelled {
            background: rgba(108, 117, 125, 0.15);
            color: var(--gray);
        }
        
        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            text-decoration: none;
            color: var(--dark);
            transition: all 0.3s ease;
        }
        
        .action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.1);
            color: var(--primary);
        }
        
        .action-btn i {
            font-size: 2rem;
            margin-bottom: 10px;
            color: var(--primary);
        }
        
        .action-btn span {
            font-weight: 500;
        }
        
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
            .dashboard-cards {
                grid-template-columns: 1fr;
            }
            
            .header {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
            
            .user-info {
                justify-content: center;
            }
            
            table {
                display: block;
                overflow-x: auto;
            }
            
            .quick-actions {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 576px) {
            .main-content {
                padding: 15px;
            }
            
            .quick-actions {
                grid-template-columns: 1fr;
            }
            
            .card {
                flex-direction: column;
                text-align: center;
            }
            
            .card-icon {
                margin-right: 0;
                margin-bottom: 15px;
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
            <a href="dashboard.php" class="menu-item active">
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
                    <h1>Admin Dashboard</h1>
                    <p>Welcome back, <strong><?php echo $_SESSION['name']; ?></strong>! Here's what's happening today.</p>
                </div>
                <div class="user-info">
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['name']); ?>&background=random" alt="Admin User">
                    <div>
                        <div>Administrator</div>
                        <small><?php echo date('F j, Y'); ?></small>
                    </div>
                </div>
            </div>
            
            <!-- Dashboard Cards -->
            <div class="dashboard-cards">
                <div class="card">
                    <div class="card-icon bg-primary">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="card-info">
                        <h3><?php echo $reservations['total_reservations']; ?></h3>
                        <p>Total Reservations</p>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-icon bg-info">
                        <i class="fas fa-chair"></i>
                    </div>
                    <div class="card-info">
                        <h3><?php echo $total_tables['total_tables']; ?></h3>
                        <p>Total Tables</p>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-icon bg-success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="card-info">
                        <h3><?php echo $available_tables['available']; ?></h3>
                        <p>Available Tables</p>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-icon bg-warning">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="card-info">
                        <h3><?php echo $customers['total_customers']; ?></h3>
                        <p>Total Customers</p>
                    </div>
                </div>
            </div>
            
            <!-- Recent Reservations Section -->
            <div class="content-section">
                <div class="section-header">
                    <h2>Recent Reservations</h2>
                    <a href="reservations.php" class="view-all">View All <i class="fas fa-arrow-right"></i></a>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Guests</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($reservation = $recent_reservations->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $reservation['customer_name']; ?></td>
                            <td><?php echo date('M j, Y', strtotime($reservation['reservation_date'])); ?></td>
                            <td><?php echo date('g:i A', strtotime($reservation['reservation_time'])); ?></td>
                            <td><?php echo isset($row['number_of_guests']) ? $row['number_of_guests'] : 'N/A'; ?></td>
                            <td><span class="status status-confirmed">Confirmed</span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Quick Actions Section -->
            <div class="content-section">
                <div class="section-header">
                    <h2>Quick Actions</h2>
                </div>
                
                <div class="quick-actions">
                    <a href="manage-tables.php" class="action-btn">
                        <i class="fas fa-chair"></i>
                        <span>Manage Tables</span>
                    </a>
                    
                    <a href="reservations.php" class="action-btn">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Manage Reservations</span>
                    </a>
                    
                    <a href="customers.php" class="action-btn">
                        <i class="fas fa-user-friends"></i>
                        <span>View Customers</span>
                    </a>
                    
                    <a href="../logout.php" class="action-btn">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Simple animation for cards on page load
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.card');
            cards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.opacity = 1;
                    card.style.transform = 'translateY(0)';
                }, 100 * index);
            });
        });
    </script>
</body>
</html>