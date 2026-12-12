
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UK Drive School Portal | Learn to Drive with Confidence</title>
    <meta name="description" content="Professional driving lessons, experienced instructors and flexible lesson bookings. Start your driving journey with confidence.">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            font-family: Arial, sans-serif;
            color: #172033;
            margin: 0;
        }

        .navbar {
            background: #ffffff;
            padding: 18px 0;
        }

        .brand {
            font-size: 23px;
            font-weight: 800;
            color: #102b50;
        }

        .brand span {
            color: #f4a62a;
        }

        .nav-link {
            font-weight: 600;
            color: #26364d;
            margin: 0 8px;
        }

        .hero {
            min-height: 620px;
            display: flex;
            align-items: center;
            background:
                linear-gradient(90deg, rgba(9, 29, 56, .94), rgba(9, 29, 56, .55)),
                url('https://images.unsplash.com/photo-1449965408869-eaa3f722e40d?auto=format&fit=crop&w=1800&q=85');
            background-size: cover;
            background-position: center;
            color: white;
        }

        .hero-content {
            max-width: 680px;
            padding: 90px 0;
        }

        .hero h1 {
            font-size: clamp(38px, 6vw, 65px);
            font-weight: 800;
            line-height: 1.12;
        }

        .hero p {
            font-size: 19px;
            line-height: 1.7;
            margin: 24px 0 32px;
            color: #e4eaf2;
        }

        .btn-primary-custom {
            background: #f4a62a;
            color: #14243b;
            border: none;
            padding: 15px 28px;
            font-weight: 700;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
        }

        .btn-outline-custom {
            border: 1px solid white;
            color: white;
            padding: 14px 28px;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
            margin-left: 10px;
        }

        .features {
            padding: 75px 0;
        }

        .section-heading {
            font-weight: 800;
            color: #102b50;
        }

        .feature-card {
            padding: 30px;
            border: 1px solid #e9edf2;
            border-radius: 12px;
            height: 100%;
            background: white;
            box-shadow: 0 8px 25px rgba(0,0,0,.04);
        }

        .feature-icon {
            font-size: 35px;
            margin-bottom: 18px;
        }

        .feature-card h4 {
            font-weight: 700;
            color: #102b50;
        }

        .cta {
            background: #102b50;
            color: white;
            padding: 65px 0;
            text-align: center;
        }

        footer {
            background: #091d38;
            color: #d7deea;
            padding: 28px 0;
            text-align: center;
        }

        @media (max-width: 767px) {
            .btn-outline-custom {
                margin: 12px 0 0;
            }

            .hero {
                min-height: 560px;
            }
        }
    </style>
</head>

<body>

<nav class="navbar navbar-expand-lg sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand brand" href="/">
            UK DRIVE <span>SCHOOL</span>
        </a>

        <button class="navbar-toggler" type="button"
            data-bs-toggle="collapse" data-bs-target="#mainNavigation"
            aria-controls="mainNavigation" aria-expanded="false"
            aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavigation">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="/">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="#about">About</a></li>
                <li class="nav-item"><a class="nav-link" href="#services">Lessons</a></li>
                <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
                <li class="nav-item ms-lg-3">
                    <a class="btn btn-primary-custom" href="{{ route('login') }}">Book a Lesson</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<section class="hero">
    <div class="container">
        <div class="hero-content">
            <span class="badge bg-warning text-dark mb-3 p-2">
                YOUR JOURNEY STARTS HERE
            </span>

            <h1>Learn to Drive. Drive with Confidence.</h1>

            <p>
                Build your driving skills with professional instruction,
                flexible lessons and a learning experience designed around you.
            </p>

                <a href="{{ route('login') }}" class="btn-primary-custom">
                    Start Learning Today →
                </a>

            <a href="#services" class="btn-outline-custom">
                Explore Lessons
            </a>
        </div>
    </div>
</section>

<section class="features" id="about">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-heading">Why Learn With Us?</h2>
            <p class="text-muted">
                Helping learners become safe, confident and responsible drivers.
            </p>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">🚗</div>
                    <h4>Professional Instruction</h4>
                    <p class="text-muted">
                        Learn with qualified instructors focused on safe
                        driving skills and confidence.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">📅</div>
                    <h4>Flexible Scheduling</h4>
                    <p class="text-muted">
                        Plan your lessons around your personal schedule
                        and learning pace.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">🎯</div>
                    <h4>Personalised Learning</h4>
                    <p class="text-muted">
                        Develop essential driving skills through lessons
                        suited to your experience.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="features bg-light" id="services">
    <div class="container text-center">
        <h2 class="section-heading mb-3">Driving Lessons for Every Learner</h2>
        <p class="text-muted mb-4">
            Whether you're a beginner or preparing for your driving test,
            we're here to help.
        </p>

        <div class="row g-4 text-start">
            <div class="col-md-4">
                <div class="feature-card">
                    <h4>Beginner Lessons</h4>
                    <p class="text-muted">
                        Start from the basics and develop safe driving habits.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="feature-card">
                    <h4>Refresher Lessons</h4>
                    <p class="text-muted">
                        Improve your confidence and refresh your driving skills.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="feature-card">
                    <h4>Test Preparation</h4>
                    <p class="text-muted">
                        Prepare for your practical driving test with focused
                        lessons and guidance.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="cta" id="contact">
    <div class="container">
        <h2 class="fw-bold mb-3">Ready to Start Your Driving Journey?</h2>
        <p class="mb-4">
            Take the first step towards becoming a confident driver.
        </p>
        <a href="mailto:info@example.com" class="btn-primary-custom">
            Contact Us Today
        </a>
    </div>
</section>

<footer>
    <div class="container">
        <p class="mb-1">
            &copy; {{ date('Y') }} UK Drive School Portal.
            All rights reserved.
        </p>
        <small>Professional Driving Lessons | Learn with Confidence</small>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
