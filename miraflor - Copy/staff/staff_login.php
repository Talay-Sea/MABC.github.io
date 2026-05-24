<?php
session_start();

require_once 'includes/db.php';

// Redirect if already logged in
if (isset($_SESSION['staff_id'])) {
    header('Location: staff_dashboard.php');
    exit;
}

$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action'])) {
    $username = trim($_POST['username'] ?? '');
    $password  = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = $conn->prepare("SELECT id, username, password_hash, full_name, status FROM staff WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $staff  = $result->fetch_assoc();
        $stmt->close();

        if (!$staff) {
            $error = 'Invalid username or password.';
        } elseif ($staff['status'] === 'inactive') {
            $error = 'Your account has been deactivated. Please contact the administrator.';
        } elseif (!password_verify($password, $staff['password_hash'])) {
            $error = 'Invalid username or password.';
        } else {
            $_SESSION['staff_id']        = $staff['id'];
            $_SESSION['staff_username']  = $staff['username'];
            $_SESSION['staff_full_name'] = $staff['full_name'];
            header('Location: staff_dashboard.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Login — Milaflor Animal Bite Clinic</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --cream:   #faf7f2;
            --rust:    #2e7d52;
            --rust-dk: #1d5c3a;
            --olive:   #1d5c3a;
            --text:    #2a2520;
            --muted:   #7a7167;
            --border:  #ddd5c8;
            --white:   #ffffff;
        }

        html, body {
            height: 100%;
            font-family: 'DM Sans', sans-serif;
            background: var(--cream);
            color: var(--text);
        }

        .login-wrapper {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 1fr;
        }

        /* LEFT PANEL */
        .panel-left {
            position: relative;
            background: var(--olive);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 3rem;
            overflow: hidden;
        }

        .panel-left::before {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(ellipse 80% 60% at 30% 70%, rgba(46,125,82,.35) 0%, transparent 65%),
                radial-gradient(ellipse 60% 80% at 70% 20%, rgba(255,255,255,.04) 0%, transparent 60%);
            pointer-events: none;
        }

        .paw-deco {
            position: absolute;
            opacity: .07;
            user-select: none;
            pointer-events: none;
        }
        .paw-deco:nth-child(1) { top: 8%;  left: 10%; font-size: 5rem; transform: rotate(-20deg); }
        .paw-deco:nth-child(2) { top: 55%; left: 75%; font-size: 4rem; transform: rotate(15deg);  }
        .paw-deco:nth-child(3) { top: 80%; left: 5%;  font-size: 7rem; transform: rotate(10deg);  }
        .paw-deco:nth-child(4) { top: 20%; left: 70%; font-size: 3rem; transform: rotate(-10deg); }

        .left-content {
            position: relative;
            z-index: 1;
            text-align: center;
            color: var(--white);
        }

        .clinic-logo {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            background: rgba(255,255,255,.12);
            border: 2px solid rgba(255,255,255,.3);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.8rem;
            overflow: hidden;
        }

        .clinic-logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .clinic-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2rem;
            font-weight: 700;
            line-height: 1.2;
            margin-bottom: .6rem;
        }

        .clinic-tagline {
            font-size: .85rem;
            font-weight: 300;
            color: rgba(255,255,255,.7);
            font-style: italic;
            margin-bottom: 2.5rem;
        }

        .divider-line {
            width: 50px;
            height: 2px;
            background: rgba(255,255,255,.25);
            margin: 0 auto 2.5rem;
        }

        .portal-badge {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            background: rgba(46,125,82,.4);
            border: 1px solid rgba(46,125,82,.6);
            color: #a8f0c6;
            font-size: .75rem;
            font-weight: 500;
            letter-spacing: .1em;
            text-transform: uppercase;
            padding: .45rem 1.1rem;
            border-radius: 100px;
        }

        /* RIGHT PANEL */
        .panel-right {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 3rem 2rem;
            background: var(--cream);
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            animation: fadeUp .6s ease both;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .login-card h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.1rem;
            font-weight: 600;
            color: var(--text);
            margin-bottom: .4rem;
        }

        .login-card .subtitle {
            font-size: .875rem;
            color: var(--muted);
            margin-bottom: 2.4rem;
        }

        .error-msg {
            background: #edf7f1;
            border: 1px solid #a8d5b8;
            border-left: 3px solid var(--rust);
            color: var(--rust-dk);
            font-size: .85rem;
            padding: .75rem 1rem;
            border-radius: 6px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: .5rem;
            animation: shake .35s ease;
        }

        @keyframes shake {
            0%,100% { transform: translateX(0); }
            25%      { transform: translateX(-6px); }
            75%      { transform: translateX(6px); }
        }

        .field { margin-bottom: 1.25rem; }

        label {
            display: block;
            font-size: .78rem;
            font-weight: 500;
            letter-spacing: .07em;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: .5rem;
        }

        .input-wrap { position: relative; }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: .8rem 1rem;
            border: 1.5px solid var(--border);
            border-radius: 8px;
            background: var(--white);
            font-family: 'DM Sans', sans-serif;
            font-size: .95rem;
            color: var(--text);
            transition: border-color .2s, box-shadow .2s;
            outline: none;
        }

        input[type="text"]:focus,
        input[type="password"]:focus {
            border-color: var(--rust);
            box-shadow: 0 0 0 3px rgba(46,125,82,.1);
        }

        .toggle-pw {
            position: absolute;
            right: .9rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: var(--muted);
            font-size: .95rem;
            padding: .2rem;
            transition: color .2s;
        }
        .toggle-pw:hover { color: var(--rust); }

        .btn-login {
            width: 100%;
            padding: .9rem;
            background: var(--rust);
            color: var(--white);
            border: none;
            border-radius: 8px;
            font-family: 'DM Sans', sans-serif;
            font-size: .95rem;
            font-weight: 500;
            cursor: pointer;
            margin-top: .5rem;
            transition: background .2s, transform .1s, box-shadow .2s;
            box-shadow: 0 4px 14px rgba(46,125,82,.3);
        }

        .btn-login:hover {
            background: var(--rust-dk);
            box-shadow: 0 6px 20px rgba(46,125,82,.4);
        }

        .btn-login:active { transform: scale(.98); }

        .btn-inner {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: .5rem;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 1.5rem;
            font-size: .83rem;
            color: var(--muted);
            text-decoration: none;
            transition: color .2s;
        }
        .back-link:hover { color: var(--rust); }

        .secure-note {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: .4rem;
            margin-top: 2rem;
            font-size: .75rem;
            color: var(--border);
        }

        @media (max-width: 700px) {
            .login-wrapper { grid-template-columns: 1fr; }
            .panel-left    { padding: 2.5rem 1.5rem; min-height: 220px; }
            .clinic-name   { font-size: 1.6rem; }
            .panel-right   { padding: 2rem 1.2rem; }
        }
    </style>
</head>
<body>

<div class="login-wrapper">

    <div class="panel-left">
        <span class="paw-deco">🐾</span>
        <span class="paw-deco">🐾</span>
        <span class="paw-deco">🐾</span>
        <span class="paw-deco">🐾</span>

        <div class="left-content">
            <div class="clinic-logo">
                <img src="/miraflor/images/logo.png" alt="Milaflor Logo" onerror="this.style.display='none'">
            </div>

            <h1 class="clinic-name">Milaflor<br>Animal Bite Clinic</h1>
            <p class="clinic-tagline">"Keeping families safe with gentle, reliable care."</p>

            <div class="divider-line"></div>

            <span class="portal-badge">💉 Staff Portal</span>
        </div>
    </div>

    <div class="panel-right">
        <div class="login-card">

            <h2>Welcome, Vaccinator</h2>
            <p class="subtitle">Sign in to access your staff dashboard.</p>

            <?php if ($error): ?>
                <div class="error-msg">⚠ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="">

                <div class="field">
                    <label for="username">Username</label>
                    <div class="input-wrap">
                        <input
                            type="text"
                            id="username"
                            name="username"
                            placeholder="Enter username"
                            value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                            required
                            autocomplete="username"
                        >
                    </div>
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            required
                            autocomplete="current-password"
                        >
                        <button type="button" class="toggle-pw" onclick="togglePassword()" id="toggleBtn">👁</button>
                    </div>
                </div>

                <button type="submit" class="btn-login">
                    <span class="btn-inner">
                        <span>Sign In</span>
                        <span>→</span>
                    </span>
                </button>

            </form>

            <a href="/miraflor/index.php" class="back-link">← Back to main site</a>

            <div class="secure-note">🔒 Authorized staff access only</div>

        </div>
    </div>

</div>

<script>
    function togglePassword() {
        const pw  = document.getElementById('password');
        const btn = document.getElementById('toggleBtn');
        pw.type     = pw.type === 'password' ? 'text' : 'password';
        btn.textContent = pw.type === 'password' ? '👁' : '👁';
    }
</script>

</body>
</html>