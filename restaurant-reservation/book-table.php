<?php
session_start();
include 'db/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $table_id = $_POST['table_id'];
    $date = $_POST['date'];
    $time = $_POST['time'];
    $guests = $_POST['guests'];

    // Insert reservation using prepared statements
    $stmt = $conn->prepare("INSERT INTO reservations (user_id, table_id, reservation_date, reservation_time, guests)
                            VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iissi", $user_id, $table_id, $date, $time, $guests);

    if ($stmt->execute()) {
        // Update table status to reserved
        $update = $conn->prepare("UPDATE tables SET status = 'reserved' WHERE id = ?");
        $update->bind_param("i", $table_id);
        $update->execute();
        $update->close();

        header("Location: customer/reservations.php?success=1");
        exit();
    } else {
        echo "Error: " . $stmt->error;
    }

    $stmt->close();
}

// Fetch only available tables
$tables = $conn->query("SELECT * FROM tables WHERE status='available'");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book a Table - Restaurant Reservation</title>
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
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background-image: 
            linear-gradient(135deg, rgba(255, 107, 107, 0.4) 0%, rgba(78, 205, 196, 0.4) 100%), 
            url('assets/images/book-table.jpg');  /* <-- Replace with your image path */

            background-size: cover;       /* Make image cover full page */
            background-position: center;  /* Center the image */
            background-repeat: no-repeat; /* Prevent repeating */

            position: relative;
            overflow: hidden;    
        }
        
        .booking-container {
            width: 100%;
            max-width: 800px;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .booking-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12);
        }
        
        .booking-header {
            background: var(--primary);
            background-image: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 30px 20px;
            text-align: center;
            position: relative;
        }
        
        .booking-header h2 {
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .booking-header p {
            opacity: 0.9;
            font-size: 16px;
        }
        
        .booking-header::after {
            content: '';
            position: absolute;
            bottom: -20px;
            left: 50%;
            transform: translateX(-50%);
            width: 40px;
            height: 40px;
            background: var(--primary);
            border-radius: 50%;
            z-index: 1;
        }
        
        .booking-header::before {
            content: '';
            position: absolute;
            bottom: -30px;
            left: 0;
            width: 100%;
            height: 30px;
            background: #fff;
            border-radius: 20px 20px 0 0;
        }
        
        .booking-content {
            display: flex;
            padding: 0;
        }
        
        .tables-section {
            flex: 1;
            padding: 30px;
            background: var(--light);
            border-right: 1px solid var(--gray);
        }
        
        .form-section {
            flex: 1;
            padding: 30px;
        }
        
        .section-title {
            font-size: 18px;
            margin-bottom: 20px;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .tables-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(80px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .table-item {
            background: white;
            border: 2px solid var(--gray);
            border-radius: 10px;
            padding: 15px 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }
        
        .table-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .table-item.selected {
            border-color: var(--secondary);
            background: rgba(78, 205, 196, 0.1);
        }
        
        .table-number {
            font-size: 18px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 5px;
        }
        
        .table-capacity {
            font-size: 12px;
            color: #6C757D;
        }
        
        .table-status {
            position: absolute;
            top: 5px;
            right: 5px;
            width: 10px;
            height: 10px;
            border-radius: 50%;
        }
        
        .status-available {
            background: var(--success);
        }
        
        .form-group {
            margin-bottom: 22px;
            position: relative;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
            font-size: 14px;
        }
        
        .input-with-icon {
            position: relative;
        }
        
        .input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #ADB5BD;
            z-index: 2;
        }
        
        input[type="date"],
        input[type="time"],
        input[type="number"],
        select {
            width: 100%;
            padding: 14px 15px 14px 45px;
            border: 2px solid var(--gray);
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
            outline: none;
            background: #fff;
        }
        
        input[type="date"]:focus,
        input[type="time"]:focus,
        input[type="number"]:focus,
        select:focus {
            border-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(78, 205, 196, 0.2);
        }
        
        select {
            appearance: none;
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23ADB5BD' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 15px center;
            background-size: 16px;
        }
        
        .btn {
            width: 100%;
            background: var(--primary);
            background-image: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            border: none;
            padding: 16px;
            font-size: 17px;
            font-weight: 600;
            cursor: pointer;
            border-radius: 10px;
            transition: all 0.3s;
            box-shadow: 0 4px 10px rgba(255, 107, 107, 0.25);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .btn:hover {
            background: var(--primary-dark);
            box-shadow: 0 6px 15px rgba(255, 107, 107, 0.35);
            transform: translateY(-2px);
        }
        
        .btn:active {
            transform: translateY(0);
        }
        
        .back-link {
            text-align: center;
            margin-top: 25px;
            font-size: 15px;
            color: #6C757D;
        }
        
        .back-link a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .back-link a:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }
        
        .hidden {
            display: none;
        }
        
        .guests-selector {
            display: flex;
            align-items: center;
            background: var(--gray);
            border-radius: 10px;
            overflow: hidden;
            width: fit-content;
        }
        
        .guests-btn {
            width: 40px;
            height: 40px;
            background: var(--gray);
            border: none;
            font-size: 18px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .guests-value {
            width: 50px;
            text-align: center;
            font-weight: 600;
        }
        
        @media (max-width: 768px) {
            .booking-content {
                flex-direction: column;
            }
            
            .tables-section {
                border-right: none;
                border-bottom: 1px solid var(--gray);
            }
        }
        
        @media (max-width: 576px) {
            .booking-container {
                border-radius: 12px;
            }
            
            .tables-section, .form-section {
                padding: 20px;
            }
            
            .tables-grid {
                grid-template-columns: repeat(auto-fill, minmax(70px, 1fr));
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="booking-container">
        <div class="booking-header">
            <h2><i class="fas fa-calendar-plus"></i> Book a Table</h2>
            <p>Reserve your table for a delightful dining experience</p>
        </div>
        
        <div class="booking-content">
            <div class="tables-section">
                <h3 class="section-title"><i class="fas fa-chair"></i> Available Tables</h3>
                <div class="tables-grid">
                    <?php while($row = $tables->fetch_assoc()) { ?>
                    <div class="table-item" data-id="<?= $row['id'] ?>" data-capacity="<?= $row['capacity'] ?>">
                        <span class="table-status status-available"></span>
                        <div class="table-number"><?= $row['table_number'] ?></div>
                        <div class="table-capacity"><?= $row['capacity'] ?> seats</div>
                    </div>
                    <?php } ?>
                </div>
            </div>
            
            <div class="form-section">
                <form method="POST" id="bookingForm">
                    <input type="hidden" name="table_id" id="tableId" required>
                    
                    <div class="form-group">
                        <label for="date"><i class="fas fa-calendar-day"></i> Date</label>
                        <div class="input-with-icon">
                            <i class="fas fa-calendar input-icon"></i>
                            <input type="date" id="date" name="date" required min="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="time"><i class="fas fa-clock"></i> Time</label>
                        <div class="input-with-icon">
                            <i class="fas fa-clock input-icon"></i>
                            <input type="time" id="time" name="time" required min="10:00" max="22:00">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="guests"><i class="fas fa-users"></i> Number of Guests</label>
                        <div class="guests-selector">
                            <button type="button" class="guests-btn" id="decreaseGuests">-</button>
                            <div class="guests-value" id="guestsValue">1</div>
                            <button type="button" class="guests-btn" id="increaseGuests">+</button>
                        </div>
                        <input type="hidden" name="guests" id="guests" value="1" required>
                        <small id="capacityWarning" style="color: var(--danger); display: none;">
                            <i class="fas fa-exclamation-triangle"></i> Exceeds table capacity
                        </small>
                    </div>
                    
                    <div class="form-group">
                        <label for="selectedTable"><i class="fas fa-table"></i> Selected Table</label>
                        <div class="input-with-icon">
                            <i class=""></i>
                            <input type="text" id="selectedTable" readonly placeholder="Select a table from the left">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn" id="reserveBtn">
                        <i class="fas fa-check-circle"></i> Confirm Reservation
                    </button>
                </form>
                
                <div class="back-link">
                    <a href="customer/dashboard.php"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Table selection functionality
        const tableItems = document.querySelectorAll('.table-item');
        const tableIdInput = document.getElementById('tableId');
        const selectedTableInput = document.getElementById('selectedTable');
        const guestsInput = document.getElementById('guests');
        const guestsValue = document.getElementById('guestsValue');
        const decreaseBtn = document.getElementById('decreaseGuests');
        const increaseBtn = document.getElementById('increaseGuests');
        const capacityWarning = document.getElementById('capacityWarning');
        const reserveBtn = document.getElementById('reserveBtn');
        
        let selectedTable = null;
        let selectedCapacity = 0;
        
        tableItems.forEach(item => {
            item.addEventListener('click', function() {
                // Remove selected class from all tables
                tableItems.forEach(t => t.classList.remove('selected'));
                
                // Add selected class to clicked table
                this.classList.add('selected');
                
                // Update form values
                selectedTable = this.getAttribute('data-id');
                selectedCapacity = parseInt(this.getAttribute('data-capacity'));
                tableIdInput.value = selectedTable;
                
                const tableNumber = this.querySelector('.table-number').textContent;
                const tableCapacity = this.querySelector('.table-capacity').textContent;
                selectedTableInput.value = `${tableNumber} (${tableCapacity})`;
                
                // Check capacity
                checkCapacity();
            });
        });
        
        // Guests selector functionality
        decreaseBtn.addEventListener('click', function() {
            let guests = parseInt(guestsInput.value);
            if (guests > 1) {
                guests--;
                guestsInput.value = guests;
                guestsValue.textContent = guests;
                checkCapacity();
            }
        });
        
        increaseBtn.addEventListener('click', function() {
            let guests = parseInt(guestsInput.value);
            guests++;
            guestsInput.value = guests;
            guestsValue.textContent = guests;
            checkCapacity();
        });
        
        function checkCapacity() {
            if (selectedCapacity > 0) {
                const guests = parseInt(guestsInput.value);
                if (guests > selectedCapacity) {
                    capacityWarning.style.display = 'block';
                    reserveBtn.disabled = true;
                    reserveBtn.style.opacity = '0.6';
                    reserveBtn.style.cursor = 'not-allowed';
                } else {
                    capacityWarning.style.display = 'none';
                    reserveBtn.disabled = false;
                    reserveBtn.style.opacity = '1';
                    reserveBtn.style.cursor = 'pointer';
                }
            }
        }
        
        // Set minimum date to today
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('date').setAttribute('min', today);
        
        // Form validation
        document.getElementById('bookingForm').addEventListener('submit', function(e) {
            if (!selectedTable) {
                e.preventDefault();
                alert('Please select a table');
            }
        });
    </script>
</body>
</html>