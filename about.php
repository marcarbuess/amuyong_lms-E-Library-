<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About - Amuyong Elementary School</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* General Reset */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, Helvetica, sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background-color: #f4f7f4;
        }

        /* Navbar */
        .navbar {
            background-color: #1b361b;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }

        .navbar-brand {
            color: #ffffff;
            font-size: 24px;
            font-weight: bold;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* NEW CSS FOR THE CUSTOM LOGO */
        .navbar-logo {
            height: 40px; /* Adjust this value if the logo is too big/small */
            width: auto;
            object-fit: contain;
        }

        .navbar-links {
            display: flex;
            gap: 30px;
        }

        .navbar-links a {
            color: #ffffff;
            text-decoration: none;
            font-size: 16px;
            font-weight: 600;
            text-transform: uppercase;
            transition: color 0.2s;
        }

        .navbar-links a:hover, 
        .navbar-links a.active {
            color: #cfe8cf;
        }

        /* Header */
        .about-header {
            background: linear-gradient(135deg, #1b361b 0%, #2e5c2e 100%);
            color: white;
            padding: 60px 20px;
            text-align: center;
        }

        .about-header h1 {
            font-size: 42px;
            margin-bottom: 20px;
        }

        .about-header p {
            font-size: 18px;
            max-width: 800px;
            margin: 0 auto;
            line-height: 1.6;
        }

        /* Main Container */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Vision & Mission Section */
        .vm-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin: 80px 0;
        }

        .vm-box {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            border-top: 5px solid #1b361b;
        }

        .vm-box h2 {
            font-size: 28px;
            color: #1b361b;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .vm-box p {
            font-size: 16px;
            color: #555;
            line-height: 1.8;
        }

        /* Core Values */
        .values-section {
            text-align: center;
            margin-bottom: 80px;
        }

        .values-section h2 {
            font-size: 32px;
            color: #1b361b;
            margin-bottom: 40px;
        }

        .values-grid {
            display: flex;
            justify-content: center;
            gap: 40px;
            flex-wrap: wrap;
        }

        .value-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            width: 200px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }

        .value-card:hover {
            transform: translateY(-5px);
        }

        .value-icon {
            font-size: 48px;
            color: #2e5c2e;
            margin-bottom: 15px;
        }

        .value-card h3 {
            font-size: 20px;
            color: #333;
        }

        /* Footer */
        .footer {
            background-color: #333;
            color: #fff;
            text-align: center;
            padding: 20px;
            margin-top: auto;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                gap: 15px;
            }
            .about-header h1 {
                font-size: 32px;
            }
            .vm-section {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <a href="index.php" class="navbar-brand">
            <!-- REPLACED ICON WITH LOGO IMAGE -->
            <img src="images/logoo-removebg-preview.png" alt="Logo" class="navbar-logo">
            Amuyong E-Library
        </a>
        <div class="navbar-links">
            <a href="index.php">Home</a>
            <a href="about.php" class="active">About</a>
        </div>
    </nav>

    <!-- Header -->
    <div class="about-header">
        <h1>Amuyong Elementary School</h1>
        <p>Amuyong-Kaytitinga Rd, Amuyong, Alfonso, Cavite, Philippines</p>
    </div>

    <!-- Main Content -->
    <div class="container">
        
        <!-- Vision and Mission -->
        <div class="vm-section">
            <div class="vm-box">
                <!-- FIXED EMPTY ICON -->
                <h2><i class=></i> Vision</h2>
                <p>We dream of Filipinos who passionately love their country and whose values and competencies enable them to realize their full potential and contribute meaningfully to building the nation.</p>
                <br>
                <p>As a learner-centered public institution, the Department of Education continuously improves itself to better serve its stakeholders.</p>
            </div>

            <div class="vm-box">
                <!-- FIXED EMPTY ICON -->
                <h2><i class=></i> Mission</h2>
                <p>To protect and promote the right of every Filipino to quality, equitable, culture-based, and complete basic education where:</p>
                <ul style="margin-top: 15px; padding-left: 20px; color: #555; line-height: 1.8;">
                    <li>Students learn in a child-friendly, gender-sensitive, safe, and motivating environment.</li>
                    <li>Teachers facilitate learning and constantly nurture every learner.</li>
                    <li>Administrators and staff, as stewards of the institution, ensure an enabling and supportive environment for effective learning to happen.</li>
                    <li>Family, community, and other stakeholders are actively engaged and share responsibility for developing life-long learners.</li>
                </ul>
            </div>
        </div>

        <!-- Core Values -->
        <div class="values-section">
            <h2>Core Values</h2>
            <div class="values-grid">
                <div class="value-card">
                    <div class="value-icon"><i class="fas fa-pray"></i></div>
                    <h3>Maka-Diyos</h3>
                </div>
                <div class="value-card">
                    <div class="value-icon"><i class="fas fa-users"></i></div>
                    <h3>Maka-tao</h3>
                </div>
                <div class="value-card">
                    <div class="value-icon"><i class="fas fa-leaf"></i></div>
                    <h3>Makakalikasan</h3>
                </div>
                <div class="value-card">
                    <div class="value-icon"><i class="fas fa-flag"></i></div>
                    <h3>Makabansa</h3>
                </div>
            </div>
        </div>

    </div>

    <!-- Footer -->
    <footer class="footer">
        <p>&copy; 2026 Amuyong Elementary School | E-Library System</p>
    </footer>
</body>
</html>