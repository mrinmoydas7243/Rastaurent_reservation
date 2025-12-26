<?php
session_start();
include '../db/db.php';

// Check if customer is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['name'];

// Cancel reservation
if (isset($_GET['cancel'])) {
    $id = $_GET['cancel'];
    $conn->query("UPDATE reservations SET status='cancelled' WHERE id='$id' AND user_id='$user_id'");
    header("Location: reservations.php");
    exit();
}

// Fetch reservations
$reservations = $conn->query("
    SELECT r.*, t.table_number 
    FROM reservations r 
    JOIN tables t ON r.table_id=t.id 
    WHERE r.user_id='$user_id' 
    ORDER BY reservation_date DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reservations - Restaurant Reservation</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #FF6B6B;
            --primary-dark: #EE5A5A;
            --secondary: #4ECDC4;
            --dark: #292F36;
            --light: #F7F9FC;
            --gray: #EDEFF2;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: var(--light);
            color: var(--dark);
            padding: 0;
            margin: 0;
        }
        
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar Styles */
        .sidebar {
            width: 260px;
            background: var(--dark);
            color: white;
            padding: 20px 0;
            transition: all 0.3s ease;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
        }
        
        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 20px;
        }
        
        .sidebar-header h2 {
            font-size: 22px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .sidebar-header h2 i {
            color: var(--primary);
        }
        
        .welcome-user {
            padding: 0 20px;
            margin-bottom: 30px;
            font-size: 16px;
        }
        
        .welcome-user span {
            color: var(--primary);
            font-weight: 600;
        }
        
        .nav-links {
            list-style: none;
            padding: 0 10px;
        }
        
        .nav-links li {
            margin-bottom: 5px;
        }
        
        .nav-links a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .nav-links a:hover, .nav-links a.active {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }
        
        .nav-links a i {
            width: 20px;
            text-align: center;
        }
        
        .nav-links a.logout {
            color: var(--danger);
        }
        
        .nav-links a.logout:hover {
            background: rgba(220, 53, 69, 0.1);
        }
        
        /* Main Content Styles */
        .main-content {
            flex: 1;
            padding: 30px;
            background: var(--light);
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .page-header h1 {
            font-size: 28px;
            color: var(--dark);
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .action-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
            box-shadow: 0 4px 10px rgba(255, 107, 107, 0.25);
        }
        
        .action-btn:hover {
            background: var(--primary-dark);
            box-shadow: 0 6px 15px rgba(255, 107, 107, 0.35);
            transform: translateY(-2px);
        }
        
        .reservations-container {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        .table-header {
            padding: 20px;
            border-bottom: 1px solid var(--gray);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .table-header h3 {
            font-size: 18px;
            color: var(--dark);
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 15px 20px;
            text-align: left;
            border-bottom: 1px solid var(--gray);
        }
        
        th {
            background: var(--light);
            font-weight: 600;
            color: var(--dark);
        }
        
        tr:last-child td {
            border-bottom: none;
        }
        
        tr:hover {
            background: rgba(78, 205, 196, 0.03);
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-pending {
            background: rgba(255, 193, 7, 0.1);
            color: var(--warning);
        }
        
        .status-confirmed {
            background: rgba(40, 167, 69, 0.1);
            color: var(--success);
        }
        
        .status-cancelled {
            background: rgba(220, 53, 69, 0.1);
            color: var(--danger);
        }
        
        .btn-cancel {
            padding: 8px 16px;
            background: var(--danger);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-cancel:hover {
            background: #c82333;
            transform: translateY(-2px);
        }
        
        .no-reservations {
            text-align: center;
            padding: 40px;
            color: #6C757D;
        }
        
        .no-reservations i {
            font-size: 40px;
            margin-bottom: 15px;
            color: var(--gray);
        }
        
        .no-reservations p {
            margin-bottom: 20px;
        }
        
        .reservation-date {
            font-weight: 600;
            color: var(--dark);
        }
        
        .reservation-time {
            color: #6C757D;
            font-size: 14px;
        }
        
        @media (max-width: 992px) {
            .dashboard-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                padding: 15px;
            }
        }
        
        @media (max-width: 768px) {
            .main-content {
                padding: 20px 15px;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            th, td {
                padding: 10px 15px;
            }
            
            table {
                display: block;
                overflow-x: auto;
            }
            
            .status-badge, .btn-cancel {
                font-size: 11px;
                padding: 5px 10px;
            }
        }
        
        @media (max-width: 576px) {
            .table-header {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-utensils"></i> SmartDine</h2>
            </div>
            
            <div class="welcome-user">
                Welcome, <span><?php echo htmlspecialchars($user_name); ?></span> 👋
            </div>
            
            <ul class="nav-links">
                <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="../book-table.php"><i class="fas fa-calendar-plus"></i> Book a Table</a></li>
                <li><a href="reservations.php" class="active"><i class="fas fa-list"></i> My Reservations</a></li>
                <li><a href="profile.php"><i class="fas fa-user"></i> My Profile</a></li>
                <li><a href="../logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="page-header">
                <h1><i class="fas fa-calendar-alt"></i> My Reservations</h1>
                <a href="../book-table.php" class="action-btn">
                    <i class="fas fa-plus"></i> New Reservation
                </a>
            </div>
            
            <div class="reservations-container">
                <div class="table-header">
                    <h3>All Your Reservations</h3>
                </div>
                
                <div class="table-container">
                    <?php if ($reservations->num_rows > 0) { ?>
                    <table>
                        <thead>
                            <tr>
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
                                <td>Table #<?php echo $row['table_number']; ?></td>
                                <td>
                                    <div class="reservation-date"><?php echo date('M j, Y', strtotime($row['reservation_date'])); ?></div>
                                    <div class="reservation-time"><?php echo date('g:i A', strtotime($row['reservation_time'])); ?></div>
                                </td>
                                <td><?php echo $row['guests']; ?> Guest<?php echo $row['guests'] > 1 ? 's' : ''; ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $row['status']; ?>">
                                        <?php echo ucfirst($row['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($row['status'] == 'pending') { ?>
                                        <button class="btn-cancel" onclick="confirmCancel(<?php echo $row['id']; ?>)">
                                            <i class="fas fa-times"></i> Cancel
                                        </button>
                                    <?php } elseif ($row['status'] == 'confirmed') { ?>
                                        <span style="color: var(--success); font-weight: 600;">Confirmed</span>
                                    <?php } else { ?>
                                        <span style="color: var(--danger);">Cancelled</span>
                                    <?php } ?>
                                </td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                    <?php } else { ?>
                    <div class="no-reservations">
                        <i class="fas fa-calendar-times"></i>
                        <p>You don't have any reservations yet.</p>
                        <a href="../book-table.php" class="action-btn">
                            <i class="fas fa-plus"></i> Book Your First Table
                        </a>
                    </div>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        function confirmCancel(reservationId) {
            if (confirm('Are you sure you want to cancel this reservation?')) {
                window.location.href = 'reservations.php?cancel=' + reservationId;
            }
        }
        
        // Add animation to table rows
        document.addEventListener('DOMContentLoaded', function() {
            const tableRows = document.querySelectorAll('tbody tr');
            tableRows.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.05}s`;
                row.classList.add('fade-in');
            });
        });
    </script>
</body>
</html>