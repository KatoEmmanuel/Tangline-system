<?php
include 'includes/config.php';
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "dduungu";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$editAppointment = null;
$successMessage = '';
$errorMessage = '';

// Handle Edit Request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_id'])) {
    $editId = intval($_POST['edit_id']);
    $stmt = $conn->prepare("SELECT * FROM appointments WHERE id = ?");
    $stmt->bind_param("i", $editId);
    $stmt->execute();
    $result = $stmt->get_result();
    $editAppointment = $result->fetch_assoc();
    $stmt->close();
}

// Handle Delete Request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_id'])) {
    $deleteId = intval($_POST['delete_id']);
    $stmt = $conn->prepare("DELETE FROM appointments WHERE id = ?");
    $stmt->bind_param("i", $deleteId);
    if ($stmt->execute()) {
        $successMessage = "Appointment deleted successfully.";
    } else {
        $errorMessage = "Error: " . $stmt->error;
    }
    $stmt->close();
}

// Handle Add Appointment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_appointment'])) {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $service = trim($_POST['service'] ?? '');
    $appointmentDate = trim($_POST['appointment_date'] ?? '');
    $status = trim($_POST['status'] ?? 'pending');

    $stmt = $conn->prepare("INSERT INTO appointments (name, phone, email, service, appointment_date, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $name, $phone, $email, $service, $appointmentDate, $status);
    if ($stmt->execute()) {
        $successMessage = "Appointment scheduled successfully.";
    } else {
        $errorMessage = "Error: " . $stmt->error;
    }
    $stmt->close();
}

// Handle Update Appointment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_appointment'])) {
    $id = intval($_POST['id']);
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $service = trim($_POST['service'] ?? '');
    $appointmentDate = trim($_POST['appointment_date'] ?? '');
    $status = trim($_POST['status'] ?? 'pending');

    $stmt = $conn->prepare("UPDATE appointments SET name = ?, phone = ?, email = ?, service = ?, appointment_date = ?, status = ? WHERE id = ?");
    $stmt->bind_param("ssssssi", $name, $phone, $email, $service, $appointmentDate, $status, $id);
    if ($stmt->execute()) {
        $successMessage = "Appointment updated successfully.";
    } else {
        $errorMessage = "Error: " . $stmt->error;
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Appointments | Dental Care Tangline</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="styles.css" rel="stylesheet">
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .content { margin-left: 220px; padding: 30px 20px; }
        .card { box-shadow: 0 2px 8px rgba(0,0,0,0.07); }
        .custom-modal .modal-content { background: #f8f9fa; border-radius: 10px; }
        .custom-modal .modal-header { background: #007bff; color: white; }
        .custom-modal .modal-footer { background: #f1f1f1; }
        .modal-body-scrollable { max-height: 400px; overflow-y: auto; }
        .table th, .table td { vertical-align: middle !important; }
        .welcome { margin-bottom: 20px; }
        .btn-sm { padding: .25rem .5rem; font-size: .875rem; }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<div class="content">
    <div class="welcome">
        <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
        <a href="#done-appointments" class="ml-3">View Done Appointments</a>
        <a href="#appointments" class="ml-3">Add Appointment</a>
    </div>

    <h2 class="mb-4">Appointments</h2>

    <?php if ($successMessage): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($successMessage); ?>
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    <?php endif; ?>
    <?php if ($errorMessage): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($errorMessage); ?>
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    <?php endif; ?>

    <!-- Pending Appointments -->
    <div class="card mb-4">
        <div class="card-header bg-warning text-white">Pending Appointments</div>
        <div class="card-body p-0">
            <table class="table table-bordered table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Patient Name</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Service</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $sql = "SELECT * FROM appointments WHERE status = 'Pending' ORDER BY appointment_date ASC";
                $result = $conn->query($sql);
                if ($result && $result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['name'] ?? '') . "</td>";
                        echo "<td>" . htmlspecialchars($row['phone'] ?? '') . "</td>";
                        echo "<td>" . htmlspecialchars($row['email'] ?? '') . "</td>";
                        echo "<td>" . htmlspecialchars($row['service'] ?? '') . "</td>";
                        echo "<td>" . htmlspecialchars($row['appointment_date'] ?? '') . "</td>";
                        echo '<td>
                            <form action="appointment.php" method="POST" style="display:inline-block;">
                                <input type="hidden" name="edit_id" value="' . ($row['id'] ?? '') . '">
                                <button type="submit" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i> Edit</button>
                            </form>
                            <form action="appointment.php" method="POST" style="display:inline-block; margin-left: 5px;">
                                <input type="hidden" name="delete_id" value="' . ($row['id'] ?? '') . '">
                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm(\'Are you sure you want to delete this appointment?\')">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </form>
                        </td>';
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='6' class='text-center'>No pending appointments</td></tr>";
                }
                ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add Appointment Form -->
    <div class="card mb-4" id="appointments">
        <div class="card-header bg-primary text-white">Schedule Appointment</div>
        <div class="card-body">
            <form action="appointment.php" method="POST" autocomplete="off">
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="name">Patient Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="phone">Phone Number</label>
                        <input type="text" class="form-control" id="phone" name="phone" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="email">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="service">Service</label>
                        <input type="text" class="form-control" id="service" name="service" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="appointment_date">Appointment Date</label>
                        <input type="date" class="form-control" id="appointment_date" name="appointment_date" required>
                    </div>
                </div>
                <div class="form-group col-md-3">
                    <label for="status">Status</label>
                    <select class="form-control" id="status" name="status">
                        <option value="pending" selected>Pending</option>
                        <option value="done">Done</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-success" name="add_appointment"><i class="fas fa-plus"></i> Schedule Appointment</button>
            </form>
        </div>
    </div>

    <!-- Done Appointments -->
    <div class="card mb-4" id="done-appointments">
        <div class="card-header bg-success text-white">Done Appointments</div>
        <div class="card-body p-0">
            <table class="table table-bordered table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Patient Name</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Service</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $sql = "SELECT * FROM appointments WHERE status = 'Done' ORDER BY appointment_date DESC, appointment_time DESC";
                $result = $conn->query($sql);
                if ($result && $result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['name'] ?? '') . "</td>";
                        echo "<td>" . htmlspecialchars($row['phone'] ?? '') . "</td>";
                        echo "<td>" . htmlspecialchars($row['email'] ?? '') . "</td>";
                        echo "<td>" . htmlspecialchars($row['service'] ?? '') . "</td>";
                        echo "<td>" . htmlspecialchars($row['appointment_date'] ?? '') . "</td>";
                        echo "<td>" . htmlspecialchars($row['appointment_time'] ?? '') . "</td>";
                        echo '<td>
                            <form action="appointment.php" method="POST" style="display:inline-block;">
                                <input type="hidden" name="edit_id" value="' . ($row['id'] ?? '') . '">
                                <button type="submit" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i> Edit</button>
                            </form>
                            <form action="appointment.php" method="POST" style="display:inline-block; margin-left: 5px;">
                                <input type="hidden" name="delete_id" value="' . ($row['id'] ?? '') . '">
                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm(\'Are you sure you want to delete this appointment?\')">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </form>
                        </td>';
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='7' class='text-center'>No done appointments</td></tr>";
                }
                ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- All Appointments -->
    <div class="card mb-4" id="all-appointments">
        <div class="card-header bg-info text-white">All Appointments</div>
        <div class="card-body p-0">
            <table class="table table-bordered table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Patient Name</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Service</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $sql = "SELECT * FROM appointments ORDER BY appointment_date DESC, appointment_time DESC";
                $result = $conn->query($sql);
                if ($result && $result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['name'] ?? '') . "</td>";
                        echo "<td>" . htmlspecialchars($row['phone'] ?? '') . "</td>";
                        echo "<td>" . htmlspecialchars($row['email'] ?? '') . "</td>";
                        echo "<td>" . htmlspecialchars($row['service'] ?? '') . "</td>";
                        echo "<td>" . htmlspecialchars($row['appointment_date'] ?? '') . "</td>";
                        echo "<td>" . htmlspecialchars($row['appointment_time'] ?? '') . "</td>";
                        echo "<td>" . htmlspecialchars($row['status'] ?? '') . "</td>";
                        echo '<td>
                            <form action="appointment.php" method="POST" style="display:inline-block;">
                                <input type="hidden" name="edit_id" value="' . ($row['id'] ?? '') . '">
                                <button type="submit" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i> Edit</button>
                            </form>
                            <form action="appointment.php" method="POST" style="display:inline-block; margin-left: 5px;">
                                <input type="hidden" name="delete_id" value="' . ($row['id'] ?? '') . '">
                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm(\'Are you sure you want to delete this appointment?\')">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </form>
                        </td>';
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='8' class='text-center'>No appointments found</td></tr>";
                }
                ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Edit Appointment Modal -->
    <div class="modal fade custom-modal <?php echo isset($editAppointment) ? 'show' : ''; ?>" id="editAppointmentModal" tabindex="-1" role="dialog" aria-labelledby="editAppointmentModalLabel" aria-hidden="true" style="<?php echo isset($editAppointment) ? 'display: block;' : 'display: none;'; ?>">
        <div class="modal-dialog modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <form action="appointment.php" method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editAppointmentModalLabel">Edit Appointment</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close" onclick="window.location.href='appointment.php';">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body modal-body-scrollable">
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($editAppointment['id'] ?? ''); ?>">
                        <div class="form-group">
                            <label for="edit_name">Patient Name</label>
                            <input type="text" class="form-control" id="edit_name" name="name" value="<?php echo htmlspecialchars($editAppointment['name'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_phone">Phone Number</label>
                            <input type="text" class="form-control" id="edit_phone" name="phone" value="<?php echo htmlspecialchars($editAppointment['phone'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_email">Email</label>
                            <input type="email" class="form-control" id="edit_email" name="email" value="<?php echo htmlspecialchars($editAppointment['email'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_service">Service</label>
                            <input type="text" class="form-control" id="edit_service" name="service" value="<?php echo htmlspecialchars($editAppointment['service'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_appointment_date">Appointment Date</label>
                            <input type="date" class="form-control" id="edit_appointment_date" name="appointment_date" value="<?php echo htmlspecialchars($editAppointment['appointment_date'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_status">Status</label>
                            <select class="form-control" id="edit_status" name="status">
                                <option value="pending" <?php echo (isset($editAppointment['status']) && strtolower($editAppointment['status']) == 'pending') ? 'selected' : ''; ?>>Pending</option>
                                <option value="done" <?php echo (isset($editAppointment['status']) && strtolower($editAppointment['status']) == 'done') ? 'selected' : ''; ?>>Done</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer" style="background:#f1f1f1;">
                        <button type="button" class="btn btn-secondary" onclick="window.location.href='appointment.php';">Close</button>
                        <button type="submit" class="btn btn-primary" name="update_appointment">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS and dependencies -->
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<?php if ($editAppointment): ?>
<script>
    $(document).ready(function(){
        $('#editAppointmentModal').modal('show');
    });
</script>
<?php endif; ?>
</body>
</html>