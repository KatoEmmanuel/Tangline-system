<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dental Care Tangline</title>
    <link href="https://fonts.googleapis.com/css?family=Montserrat:400,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styleweb.css">
    <style>
        .map-responsive {
            position: relative;
            width: 100%;
            padding-bottom: 40%; /* Aspect ratio: 2.5:1 (adjust as needed) */
            height: 0;
            overflow: hidden;
            margin: 30px 0;
            display: flex;
            justify-content: center;
            align-items: center;

        }
        .map-responsive iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: 0;
        }

        /* On small screens, adjust aspect ratio for better fit */
        @media (max-width: 600px) {
            .map-responsive {
                padding-bottom: 65%; /* Taller map for mobile */
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container header-flex">
            <div class="logo">
                <img src="images/logo.jpg.jpg" alt="Dental Acre Tangline Logo">
                <span class="brand">Dental Care Tangline</span>
            </div>
            <input type="checkbox" id="nav-toggle" class="nav-toggle" aria-label="Open navigation menu">
            <label for="nav-toggle" class="nav-toggle-label">
                <span></span>
                <span></span>
                <span></span>
            </label>
            <nav>
                <a href="#services">Services</a>
                <a href="#booking">Book Appointment</a>
                <a href="#contact">Contact</a>
                <a href="login.php" class="btn-login">Login</a>
            </nav>
        </div>
    </header>

    <section class="hero">
        <div class="container hero-grid">
            <div class="hero-content">
                <h1>Your Smile, Our Passion</h1>
                <p>
                    Experience world-class dental care with our expert team.<br>
                    Comprehensive services in a relaxing, modern environment.<br>
                    <span class="highlight">Book your appointment today and smile with confidence!</span>
                </p>
                <a href="#booking" class="btn btn-primary">Book Now</a>
            </div>
            <div class="hero-image-wrap">
                <img src="images/formula.jpg" alt="Dental Clinic" class="hero-image">
                <div class="hero-badge">Trusted by 5,000+ Patients</div>
            </div>
        </div>
    </section>

    <section class="services" id="services">
        <div class="container">
            <h2>Our Dental Services</h2>
            <div class="service-list">
                <div class="service-item">
                    <img src="images/brushs.jpg" alt="Teeth Whitening" class="service-img">
                    <h3>Teeth Whitening</h3>
                    <p>Brighten your smile with our safe and effective whitening treatments.</p>
                </div>
                <div class="service-item">
                    <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQvbmPTY5MJdSaYSh-c1eGejnbgSbzondSRCCHMjTOypsqYjwPWIT50b1HMq6Rkr1bImfA&usqp=CAU" alt="Dental Implants" class="service-img">
                    <h3>Dental Implants</h3>
                    <p>Restore missing teeth with natural-looking, durable dental implants.</p>
                </div>
                <div class="service-item">
                    <img src="https://hdorthodontics.com/wp-content/uploads/2019/07/Board-Certified-Orthodontist.gif" alt="Orthodontics" class="service-img">
                    <h3>Orthodontics</h3>
                    <p>Straighten your teeth with braces or clear aligners for all ages.</p>
                </div>
                <div class="service-item">
                    <img src="https://images.pexels.com/photos/5355694/pexels-photo-5355694.jpeg?auto=compress&w=400&q=80" alt="General Dentistry" class="service-img">
                    <h3>General Dentistry</h3>
                    <p>Comprehensive check-ups, cleanings, and preventive care for your family.</p>
                </div>
                <div class="service-item">
                    <img src="https://www.dentistelreno.com/blog/wp-content/uploads/2013/12/shutterstock_144914185.jpg" alt="Cosmetic Dentistry" class="service-img">
                    <h3>Cosmetic Dentistry</h3>
                    <p>Enhance your smile with veneers, bonding, bleaching  and aesthetic treatments.</p>
                </div>
                <div class="service-item">
                    <img src="images/teeth.jpg" alt="Emergency Care" class="service-img">
                    <h3>Emergency Care</h3>
                    <p>Prompt attention for dental emergencies and urgent care needs.</p>
                </div>
                <div class="service-item">
                    <img src="images/teeth.jpg" alt="Emergency Care" class="service-img">
                    <h3> Prosthetics / Teeth Replacement Dentistry</h3>
                    <p>We restore missing or damaged teeth using natural-looking solutions like dentures, crowns, bridges, and implants.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="booking" id="booking">
        <h2>Book Your Appointment</h2>
        <form class="booking-form" method="POST" action="">
            <input type="text" name="patient_name" placeholder="Full Name" required>
            <input type="email" name="email" placeholder="Email Address" required>
            <input type="tel" name="phone" placeholder="Phone Number" required>
            <select name="service" required>
                <option value="">Select Service</option>
                <option>Teeth Whitening</option>
                <option>Dental Implants</option>
                <option>Orthodontics</option>
                <option>General Dentistry</option>
                <option>Cosmetic Dentistry</option>
                <option>Emergency Care</option>
            </select>
            <input type="date" name="date" required>
            <textarea name="message" rows="3" placeholder="Additional Notes"></textarea>
            <input type="hidden" name="status" value="pending">
            <button type="submit" class="btn">Submit Booking</button>
        </form>
    </section>

    <section class="gallery">
        <h2>Our Clinic Gallery</h2>
        <div class="gallery-list">
            <img src="images/pic1.jpg" alt="Clinic Interior">
            <img src="images/brushs.jpg" alt="Dental Equipment">
            <img src="https://images.pexels.com/photos/5355721/pexels-photo-5355721.jpeg?auto=compress&w=600&q=80" alt="Dentist at Work">
            <img src="images/chess.jpg" alt="Patient Care">
        </div>
    </section>
    <div class="map-responsive">
        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d31917.93723870582!2d32.575069710839855!3d0.35403070000000775!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x177dba30d2043395%3A0x9a598f3f78ad04ec!2sLife%20Link%20Medical%20Centre%20Ntinda!5e0!3m2!1sen!2sug!4v1751437745587!5m2!1sen!2sug"
            width="800" height="250" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
    </div>


    <footer id="contact">
        <p>&copy; 2025 Dental Care Tangline. All rights reserved. | Contact: ddrleonard@gmail.com | Phone number +256702857190 OR +25677657190 </p>
    </footer>

    <?php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $conn = new mysqli("localhost", "root", "", "dduungu");
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Sanitize input
    $name = $conn->real_escape_string($_POST["patient_name"]);
    $email = $conn->real_escape_string($_POST["email"]);
    $phone = $conn->real_escape_string($_POST["phone"]);
    $service = $conn->real_escape_string($_POST["service"]);
    $date = $conn->real_escape_string($_POST["date"]);
    $message = $conn->real_escape_string($_POST["message"]);
    $status = $conn->real_escape_string($_POST["status"]);

    $sql = "INSERT INTO appointments (name, email, phone, service, date, message, status)
            VALUES ('$name', '$email', '$phone', '$service', '$date', '$message', '$status')";

    if ($conn->query($sql) === TRUE) {
        echo "<script>alert('Appointment booked successfully!');</script>";
    } else {
        echo "<script>alert('Error: " . $conn->error . "');</script>";
    }
    $conn->close();
}
?>
</body>
</html>