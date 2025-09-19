<?php
session_start();
// Redirect to login page if the user is not authenticated
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// --- Database connection ---
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'dduungu';

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// --- Get unique patient names for dropdown/datalist ---
$patients_result = $conn->query("SELECT DISTINCT patient_name FROM payments ORDER BY patient_name ASC");
$patient_names = [];
while ($row = $patients_result->fetch_assoc()) {
    $patient_names[] = $row['patient_name'];
}

// --- Handle form submission (Add new payment plan) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_entry'])) {
    // Use only new patient name
    $patient_name = trim($_POST['patient_name_new']);
    $stmt = $conn->prepare("INSERT INTO payments (patient_name, priority, tooth, code, description, fee) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param(
        "sisssd",
        $patient_name,
        $_POST['priority'],
        $_POST['tooth'],
        $_POST['code'],
        $_POST['description'],
        $_POST['fee']
    );
    $stmt->execute();
    $stmt->close();
    // Show notification after save
    echo "<script>window.onload = function() { showNotification('Payment schedule saved successfully!'); };</script>";
}

// --- Handle reset (delete all payment plans) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset'])) {
    $conn->query("TRUNCATE TABLE payments");
    header("Location: payment.php");
    exit();
}

// --- Handle delete (delete single payment plan) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = $_POST['delete_id'];
    if (!empty($delete_id) && is_numeric($delete_id)) {
        $stmt = $conn->prepare("DELETE FROM payments WHERE id=?");
        $stmt->bind_param("i", $delete_id);
        $stmt->execute();
        $stmt->close();
    }
    // If id is missing or invalid, do nothing (prevent mass delete)
    header("Location: payment.php");
    exit();
}

// --- Handle edit (update payment plan) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {
    $edit_id = $_POST['edit_id'];
    if (!empty($edit_id) && is_numeric($edit_id)) {
        $stmt = $conn->prepare("UPDATE payments SET patient_name=?, priority=?, tooth=?, code=?, description=?, fee=? WHERE id=?");
        $stmt->bind_param(
            "sisssdi",
            $_POST['edit_patient_name'],
            $_POST['edit_priority'],
            $_POST['edit_tooth'],
            $_POST['edit_code'],
            $_POST['edit_description'],
            $_POST['edit_fee'],
            $edit_id
        );
        $stmt->execute();
        $stmt->close();
    }
    // If id is missing or invalid, do nothing (prevent mass update)
    header("Location: payment.php");
    exit();
}

// --- Fetch all payments for report table ---
$result = $conn->query("SELECT * FROM payments ORDER BY date_created DESC, id DESC");
$payments = [];
$total = 0;
while ($row = $result->fetch_assoc()) {
    $payments[] = $row;
    $total += $row['fee'];
}

// --- If print_patient is set, filter to that patient only ---
$printPayments = null;
if (isset($_GET['print_patient'])) {
    $printPayments = [];
    foreach ($payments as $row) {
        if ($row['patient_name'] == $_GET['print_patient']) {
            $printPayments[] = $row;
        }
    }
}

// --- Filter by date range if set ---
if (isset($_GET['start_date']) && isset($_GET['end_date']) && $_GET['start_date'] && $_GET['end_date']) {
    $start = $_GET['start_date'];
    $end = $_GET['end_date'];
    $payments = array_filter($payments, function($row) use ($start, $end) {
        return ($row['date_created'] >= $start && $row['date_created'] <= $end);
    });
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dental Payment Plan</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* --- Main styles for layout and components --- */
        body { font-family: 'Montserrat', Arial, sans-serif; background: #f6fbfd; margin: 0; }
        .container { max-width: 950px; margin: 30px auto; background: #fff; border-radius: 14px; box-shadow: 0 4px 24px rgba(0,123,167,0.08); padding: 32px; }
        h1 { color: #0077b6; text-align: center; margin-bottom: 10px; }
        .section-title { color: #023e8a; margin-top: 30px; margin-bottom: 10px; font-size: 1.2rem; border-bottom: 1px solid #bde0fe; padding-bottom: 4px; }
        .entry-form { background: #f1faff; border-radius: 10px; padding: 24px; box-shadow: 0 2px 8px rgba(0,123,167,0.04); margin-bottom: 32px; }
        .form-row { display: flex; flex-wrap: wrap; gap: 18px; }
        .form-group { display: flex; flex-direction: column; flex: 1 1 160px; min-width: 140px; margin-bottom: 12px; }
        label { font-weight: 600; color: #0077b6; margin-bottom: 4px; }
        input, select { padding: 10px; border-radius: 6px; border: 1px solid #bde0fe; font-size: 1rem; }
        input[type="number"]::-webkit-inner-spin-button { opacity: 1; }
        .actions { display: flex; gap: 10px; margin-top: 12px; }
        button, .btn { background: #0077b6; color: #fff; border: none; border-radius: 6px; padding: 10px 18px; font-weight: 700; cursor: pointer; }
        .btn-reset { background: #e63946; }
        .btn-edit { background: #f9c74f; color: #333; }
        .btn-delete { background: #e63946; }
        .btn i { margin-right: 6px; }
        .search-box { margin-bottom: 16px; padding: 8px; width: 300px; border-radius: 6px; border: 1px solid #bde0fe; font-size: 1rem; }
        .treatment-table { width: 100%; border-collapse: collapse; margin-top: 18px; }
        .treatment-table th, .treatment-table td { border: 1px solid #bde0fe; padding: 8px 10px; text-align: center; }
        .treatment-table th { background: #e0f7fa; color: #0077b6; }
        .treatment-table tr:nth-child(even) { background: #f1faff; }
        .subtotal-row th, .subtotal-row td { font-weight: bold; background: #caf0f8; }
        .footer { margin-top: 40px; text-align: center; font-size: 0.95rem; color: #555; }
        /* --- Modal styles for edit and confirm --- */
        .modal { display: none; position: fixed; z-index: 999; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background: rgba(0,0,0,0.3); }
        .modal-content { background: #fff; margin: 60px auto; padding: 24px; border-radius: 10px; max-width: 500px; box-shadow: 0 2px 12px rgba(0,123,167,0.12); }
        .close { color: #e63946; float: right; font-size: 28px; font-weight: bold; cursor: pointer; }
        /* --- Notification popup styles --- */
        .notification {
            display: none;
            position: fixed;
            top: 30px;
            left: 50%;
            transform: translateX(-50%);
            background: #38b000;
            color: #fff;
            padding: 16px 32px;
            border-radius: 8px;
            font-size: 1.1rem;
            z-index: 1001;
            box-shadow: 0 2px 12px rgba(0,123,167,0.12);
        }
        .notification.error {
            background: #e63946;
        }
        /* --- Confirm modal styles --- */
        .confirm-modal {
            display: none;
            position: fixed;
            z-index: 1002;
            left: 0; top: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.3);
        }
        .confirm-modal-content {
            background: #fff;
            margin: 120px auto;
            padding: 24px;
            border-radius: 10px;
            max-width: 350px;
            text-align: center;
            box-shadow: 0 2px 12px rgba(0,123,167,0.12);
        }
        .confirm-modal .actions { justify-content: center; }
        /* --- Responsive styles for mobile --- */
        @media (max-width: 700px) {
            .container { padding: 10px; }
            .form-row { flex-direction: column; gap: 10px; }
            .form-group { min-width: 100%; }
            .actions { flex-direction: column; gap: 6px; }
        }
        /* --- Print styles: hide unnecessary elements and sidebar --- */
        @media print {
            .sidebar, #sidebar, [class*="sidebar"], .btn-print, .btn-print ~ a.btn {
                display: none !important;
            }
            #print-area, .print-area-centered {
                box-shadow: none !important;
                margin: 0 auto !important;
                padding: 0 !important;
                text-align: center !important;
                width: 100% !important;
            }
            .print-title, .clinic-header, .patient-info, .print-footer-centered {
                text-align: center !important;
                margin-left: auto !important;
                margin-right: auto !important;
            }
            .print-table-centered {
                margin-left: auto !important;
                margin-right: auto !important;
                width: auto !important;
                display: table !important;
            }
        }
    </style>
    <script>
        // --- Filter table by patient name (client-side search) ---
        function filterTable() {
            var input = document.getElementById("searchInput");
            var filter = input.value.toLowerCase();
            var table = document.getElementById("reportTable");
            var trs = table.getElementsByTagName("tr");
            for (var i = 1; i < trs.length; i++) {
                var td = trs[i].getElementsByTagName("td")[0];
                if (td) {
                    var txtValue = td.textContent || td.innerText;
                    trs[i].style.display = txtValue.toLowerCase().indexOf(filter) > -1 ? "" : "none";
                }
            }
        }

        // --- Open edit modal and fill with selected row data ---
        function openEditModal(id, patient, priority, tooth, code, description, fee) {
            if (!id || isNaN(id)) {
                alert('Invalid payment plan ID.');
                return;
            }
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_patient_name').value = patient;
            document.getElementById('edit_priority').value = priority;
            document.getElementById('edit_tooth').value = tooth;
            document.getElementById('edit_code').value = code;
            document.getElementById('edit_description').value = description;
            document.getElementById('edit_fee').value = fee;
            document.getElementById('editModal').style.display = 'block';
        }
        // --- Close edit modal ---
        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        // --- Show confirmation before deleting a payment plan ---
        function confirmDelete(id) {
            if (confirm('Are you sure you want to delete this payment plan?')) {
                var form = document.createElement('form');
                form.method = 'POST';
                form.style.display = 'none';
                var input = document.createElement('input');
                input.name = 'delete_id';
                input.value = id;
                form.appendChild(input);
                document.body.appendChild(form);
                form.submit();
            }
        }

        // --- Show notification popup ---
        function showNotification(msg, isError = false) {
            var n = document.getElementById('notification');
            n.textContent = msg;
            n.className = 'notification' + (isError ? ' error' : '');
            n.style.display = 'block';
            setTimeout(function(){ n.style.display = 'none'; }, 2500);
        }

        // --- Show notification after edit ---
        <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])): ?>
            window.onload = function() { showNotification('Payment plan updated successfully!'); }
        <?php endif; ?>
    </script>
</head>
<body>
<?php include 'sidebar.php';?>
<div class="container" style="margin-left:270px; max-width:950px;">
<!-- --- Print view for a specific patient --- -->
<?php if ($printPayments !== null): ?>
    <div id="print-area" class="print-area-centered">
        <div class="clinic-header">
            <h2>Dental Care Tangline</h2>
            <div class="info">
                Phone: +256702857190 OR +256776857190<br>
                Email: ddrleonard@gmail.com<br>
                Ntinda, Kampala<br>
            </div>
        </div>
        <div class="patient-info">
            <strong>Patient:</strong> <?=htmlspecialchars($_GET['print_patient'])?><br>
            <strong>Date:</strong> <?=date('d-m-Y')?> 
        </div>
        <h3 class="print-title">Active Treatment Plan</h3>
        <table class="treatment-table print-table-centered">
        <tr>
            <th>Done</th>
            <th>Priority</th>
            <th>Tooth</th>
            <th>Code</th>
            <th>Description</th>
            <th>Fee (UGX)</th>
        </tr>
        <?php 
        // --- Print each payment plan for this patient ---
        $subtotal = 0;
        $grand_total = 0;
        $last_priority = null;
        foreach ($printPayments as $index => $row): 
        ?>
        <?php
            // --- Show subtotal when priority changes ---
            if ($last_priority !== null && $last_priority != $row['priority']) {
                echo '<tr class="subtotal-row"><th colspan="5" style="text-align:right;">Subtotal</th><th>' . number_format($subtotal) . '</th></tr>';
                $subtotal = 0;
            }
            $last_priority = $row['priority'];
            $subtotal += $row['fee'];
            $grand_total += $row['fee'];
        ?>
        <tr>
            <td></td>
            <td><?=htmlspecialchars($row['priority'])?></td>
            <td><?=htmlspecialchars($row['tooth'])?></td>
            <td><?=htmlspecialchars($row['code'])?></td>
            <td><?=htmlspecialchars($row['description'])?></td>
            <td><?=number_format($row['fee'])?></td>
        </tr>
        <?php
        // If it's the last row, show subtotal
        if ($index === array_key_last($printPayments)) {
            echo '<tr class="subtotal-row"><th colspan="5" style="text-align:right;">Subtotal</th><th>' . number_format($subtotal) . '</th></tr>';
            // Show grand total
            echo '<tr class="subtotal-row"><th colspan="5" style="text-align:right;">Grand Total</th><th>' . number_format($grand_total) . '</th></tr>';
        }
        endforeach;
        ?>
        </table>
        <div class="footer print-footer-centered">
            © 2025 Dental Care Tangline. All rights reserved.<br>
            Contact: ddrleonard@gmail.com<br>
            Phone: +256702857190 OR +256776857190
        </div>
    </div>
    <script>
        // --- Professional print: open only the receipt in a new window for printing ---
        window.onload = function() {
            var printContents = document.getElementById('print-area').innerHTML;
            var win = window.open('', '', 'width=900,height=650');
            win.document.write('<html><head><title>Dental Payment Plan</title>');
            win.document.write('<style>body{font-family:Montserrat,Arial,sans-serif;background:#fff;margin:0;} .print-area-centered{margin:0 auto;padding:0;text-align:center;width:100%;} .clinic-header,.patient-info,.print-footer-centered{text-align:center;margin-left:auto;margin-right:auto;} .treatment-table{width:100%;border-collapse:collapse;margin-top:18px;} .treatment-table th,.treatment-table td{border:1px solid #bde0fe;padding:8px 10px;text-align:center;} .treatment-table th{background:#e0f7fa;color:#0077b6;} .treatment-table tr:nth-child(even){background:#f1faff;} .subtotal-row th,.subtotal-row td{font-weight:bold;background:#caf0f8;} @media print { html,body{margin:0;padding:0;background:#fff;} .print-area-centered{box-shadow:none;margin:0 auto;padding:0;text-align:center;width:100%;} .clinic-header,.patient-info,.print-footer-centered{text-align:center;margin-left:auto;margin-right:auto;} .treatment-table{margin-left:auto;margin-right:auto;width:auto;display:table;} } </style>');
            win.document.write('</head><body><div class="print-area-centered">' + printContents + '</div></body></html>');
            win.document.close();
            win.focus();
            setTimeout(function(){ win.print(); win.close(); }, 500);
        }
    </script>
<?php else: ?>
    <!-- --- Main entry form for adding payment plans --- -->
     <span>
                Welcome, 
                <?php 
                    // Display the username if set, otherwise default to "Admin"
                    echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Admin'; 
                ?>
            </span>
    <h1>Dental Payment Plan</h1>
    <div class="section-title">Enter Patient & Treatment Payment Details</div>
    <form method="post" autocomplete="off" class="entry-form">
        <div class="form-row">
            <!-- --- Only New patient name input --- -->
            <div class="form-group">
                <label for="patient_name_new">Patient Name</label>
                <input type="text" name="patient_name_new" id="patient_name_new" placeholder="e.g. John Doe" required>
            </div>
            <!-- --- Priority input --- -->
            <div class="form-group">
                <label for="priority">Priority</label>
                <input type="number" name="priority" id="priority" placeholder="e.g. 1" required min="1">
            </div>
            <!-- --- Tooth number input --- -->
            <div class="form-group">
                <label for="tooth">Tooth No.</label>
                <input type="text" name="tooth" id="tooth" placeholder="e.g. 12" required>
            </div>
            <!-- --- Code input (optional) --- -->
            <div class="form-group">
                <label for="code">Code</label>
                <input type="text" name="code" id="code" placeholder="e.g. D1110">
            </div>
            <!-- --- Description input --- -->
            <div class="form-group">
                <label for="description">Description</label>
                <input type="text" name="description" id="description" placeholder="e.g. Cleaning" required>
            </div>
            <!-- --- Fee input --- -->
            <div class="form-group">
                <label for="fee">Fee</label>
                <input type="number" name="fee" id="fee" placeholder="e.g. 50000" required min="0">
            </div>
        </div>
        <div class="actions">
            <!-- --- Add and Reset buttons --- -->
            <button type="submit" name="add_entry" class="btn"><i class="fa fa-plus"></i> Add Entry</button>
            <button type="submit" name="reset" value="1" class="btn btn-reset"><i class="fa fa-trash"></i> Reset All</button>
        </div>
    </form>
    <!-- --- Payment plans report table --- -->
    <div class="section-title">Treatment Payment Report</div>
    <input type="text" id="searchInput" class="search-box" onkeyup="filterTable()" placeholder="Search patient name...">
    <form method="get" class="form-row" style="margin-bottom:18px; gap:12px;">
        <div class="form-group">
            <label for="start_date">From</label>
            <input type="date" name="start_date" id="start_date" value="<?=htmlspecialchars($_GET['start_date'] ?? '')?>">
        </div>
        <div class="form-group">
            <label for="end_date">To</label>
            <input type="date" name="end_date" id="end_date" value="<?=htmlspecialchars($_GET['end_date'] ?? '')?>">
        </div>
        <div class="actions">
            <button type="submit" class="btn"><i class="fa fa-filter"></i> Filter</button>
            <a href="payment.php" class="btn btn-reset"><i class="fa fa-times"></i> Clear</a>
        </div>
    </form>
    <table class="treatment-table" id="reportTable">
        <tr>
            <th>Patient Name</th>
            <th>Priority</th>
            <th>Tooth</th>
            <th>Code</th>
            <th>Description</th>
            <th>Date Created</th>
            <th>Fee (UGX)</th>
            <th>Action</th>
        </tr>
        <?php
        // --- List all payment plans ---
        $patients_seen = [];
        foreach ($payments as $row):
        ?>
        <tr>
            <td><?=htmlspecialchars($row['patient_name'])?></td>
            <td><?=htmlspecialchars($row['priority'])?></td>
            <td><?=htmlspecialchars($row['tooth'])?></td>
            <td><?=htmlspecialchars($row['code'])?></td>
            <td><?=htmlspecialchars($row['description'])?></td>
            <td><?=htmlspecialchars($row['date_created'])?></td>
            <td><?=number_format($row['fee'])?></td>
            <td>
                <!-- --- Edit button opens modal --- -->
                <button class="btn btn-edit" onclick="openEditModal('<?=$row['id']?>','<?=htmlspecialchars($row['patient_name'], ENT_QUOTES)?>','<?=$row['priority']?>','<?=htmlspecialchars($row['tooth'], ENT_QUOTES)?>','<?=htmlspecialchars($row['code'], ENT_QUOTES)?>','<?=htmlspecialchars($row['description'], ENT_QUOTES)?>','<?=$row['fee']?>')">
                    <i class="fa fa-edit"></i>
                </button>
                <!-- --- Delete button with confirmation --- -->
                <button class="btn btn-delete" onclick="confirmDelete('<?=$row['id']?>')">
                    <i class="fa fa-trash"></i>
                </button>
                <!-- --- Print button links to patient report --- -->
                <?php if (!in_array($row['patient_name'], $patients_seen)): ?>
                    <a href="?print_patient=<?=urlencode($row['patient_name'])?>" class="btn btn-print" title="View & Print Report">
                        <i class="fa fa-print"></i>
                    </a>
                    <?php $patients_seen[] = $row['patient_name']; ?>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        <!-- --- Total row --- -->
        <tr class="subtotal-row">
            <th colspan="5" style="text-align:right;">Total</th>
            <th><?=number_format($total)?></th>
            <th></th>
        </tr>
    </table>
    <!-- --- Edit Modal for updating payment plan --- -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeEditModal()">&times;</span>
            <h3>Edit Payment Plan</h3>
            <form method="post" autocomplete="off">
                <input type="hidden" name="edit_id" id="edit_id">
                <div class="form-group">
                    <label for="edit_patient_name">Patient Name</label>
                    <input type="text" name="edit_patient_name" id="edit_patient_name" required>
                </div>
                <div class="form-group">
                    <label for="edit_priority">Priority</label>
                    <input type="number" name="edit_priority" id="edit_priority" required min="1">
                </div>
                <div class="form-group">
                    <label for="edit_tooth">Tooth No.</label>
                    <input type="text" name="edit_tooth" id="edit_tooth" required>
                </div>
                <div class="form-group">
                    <label for="edit_code">Code</label>
                    <input type="text" name="edit_code" id="edit_code">
                </div>
                <div class="form-group">
                    <label for="edit_description">Description</label>
                    <input type="text" name="edit_description" id="edit_description" required>
                </div>
                <div class="form-group">
                    <label for="edit_fee">Fee</label>
                    <input type="number" name="edit_fee" id="edit_fee" required min="0">
                </div>
                <div class="actions">
                    <button type="submit" class="btn btn-edit"><i class="fa fa-save"></i> Save Changes</button>
                    <button type="button" class="btn btn-reset" onclick="closeEditModal()"><i class="fa fa-times"></i> Cancel</button>
                </div>
            </form>
        </div>
    </div>
    <!-- --- Notification popup for success/error messages --- -->
    <div id="notification" class="notification"></div>
<?php endif; ?>
</div>
</body>
</html>
