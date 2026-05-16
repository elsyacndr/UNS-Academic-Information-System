<?php
/**
 * auth/login.php
 * Halaman login untuk admin dan mahasiswa
 */

require_once __DIR__ . '/../config/config.php';

// Jika sudah login, redirect sesuai role
if (isLoggedIn()) {
    if (isAdmin()) {
        redirect(APP_URL . '/admin/dashboard.php');
    } else {
        redirect(APP_URL . '/mahasiswa/dashboard.php');
    }
}

$error = '';

// Proses form login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validasi input tidak boleh kosong
    if (empty($email) || empty($password)) {
        $error = 'Email dan password wajib diisi.';
    } else {
        // Cari user berdasarkan email menggunakan prepared statement
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Verifikasi password dengan password_verify (bcrypt)
        if ($user && password_verify($password, $user['password'])) {
            // Set session data
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['photo']   = $user['photo'];
            $_SESSION['nim']     = $user['nim'];

            // Redirect sesuai role
            if ($user['role'] === 'admin') {
                setFlash('success', 'Selamat datang, ' . $user['name'] . '!');
                redirect(APP_URL . '/admin/dashboard.php');
            } else {
                setFlash('success', 'Selamat datang, ' . $user['name'] . '!');
                redirect(APP_URL . '/mahasiswa/dashboard.php');
            }
        } else {
            $error = 'Email atau password salah. Silakan coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= APP_NAME ?></title>

    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        /* ===== GLOBAL ===== */
        * { font-family: 'Inter', sans-serif; }

        body {
            background: linear-gradient(135deg, #003d82 0%, #0066cc 50%, #0099ff 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        /* ===== LOGIN CARD ===== */
        .login-card {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            width: 100%;
            max-width: 440px;
        }

        /* ===== HEADER CARD ===== */
        .login-header {
            background: linear-gradient(135deg, #003d82, #0066cc);
            padding: 40px 30px 30px;
            text-align: center;
            color: white;
        }

        .login-header .logo-circle {
            width: 80px;
            height: 80px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 36px;
            border: 3px solid rgba(255,255,255,0.4);
        }

        .login-header h4 {
            font-weight: 700;
            font-size: 1.1rem;
            margin-bottom: 4px;
        }

        .login-header p {
            font-size: 0.82rem;
            opacity: 0.85;
            margin: 0;
        }

        /* ===== BODY CARD ===== */
        .login-body {
            padding: 35px 35px 30px;
        }

        /* ===== INPUT STYLING ===== */
        .form-control {
            border-radius: 10px;
            border: 1.5px solid #dee2e6;
            padding: 12px 15px;
            font-size: 0.9rem;
            transition: all 0.3s;
        }

        .form-control:focus {
            border-color: #0066cc;
            box-shadow: 0 0 0 3px rgba(0, 102, 204, 0.15);
        }

        .input-group-text {
            border-radius: 10px 0 0 10px;
            background: #f8f9fa;
            border: 1.5px solid #dee2e6;
            border-right: none;
            color: #0066cc;
        }

        .input-group .form-control {
            border-radius: 0 10px 10px 0;
            border-left: none;
        }

        .input-group:focus-within .input-group-text {
            border-color: #0066cc;
        }

        /* ===== BUTTON ===== */
        .btn-login {
            background: linear-gradient(135deg, #003d82, #0066cc);
            border: none;
            border-radius: 10px;
            padding: 13px;
            font-weight: 600;
            font-size: 0.95rem;
            letter-spacing: 0.5px;
            transition: all 0.3s;
        }

        .btn-login:hover {
            background: linear-gradient(135deg, #002d62, #0055aa);
            transform: translateY(-1px);
            box-shadow: 0 5px 15px rgba(0, 102, 204, 0.4);
        }

        /* ===== DEMO ACCOUNTS ===== */
        .demo-box {
            background: #f0f7ff;
            border: 1px solid #cce0ff;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 0.8rem;
        }

        .demo-box .demo-title {
            font-weight: 600;
            color: #0066cc;
            margin-bottom: 6px;
        }

        .demo-item {
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 6px;
            transition: background 0.2s;
        }

        .demo-item:hover {
            background: #cce0ff;
        }

        /* ===== FOOTER ===== */
        .login-footer {
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            font-size: 0.78rem;
            color: #6c757d;
            border-top: 1px solid #e9ecef;
        }
    </style>
</head>
<body>

<div class="login-card">
    <!-- Header -->
    <div class="login-header">
        <div class="logo-circle">
            <i class="bi bi-mortarboard-fill"></i>
        </div>
        <h4><?= APP_NAME ?></h4>
        <p>Program Studi S1 PTIK — FKIP Universitas Sebelas Maret</p>
    </div>

    <!-- Body -->
    <div class="login-body">
        <h5 class="fw-700 mb-1" style="color:#003d82;">Masuk ke Sistem</h5>
        <p class="text-muted mb-4" style="font-size:0.85rem;">Gunakan akun yang telah terdaftar</p>

        <!-- Alert Error -->
        <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <span><?= clean($error) ?></span>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Form Login -->
        <form method="POST" action="" novalidate>
            <!-- Email -->
            <div class="mb-3">
                <label class="form-label fw-500 text-dark" style="font-size:0.88rem;">
                    <i class="bi bi-envelope me-1"></i> Email
                </label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input type="email" name="email" class="form-control"
                           placeholder="Masukkan email Anda"
                           value="<?= clean($_POST['email'] ?? '') ?>"
                           required autofocus>
                </div>
            </div>

            <!-- Password -->
            <div class="mb-4">
                <label class="form-label fw-500 text-dark" style="font-size:0.88rem;">
                    <i class="bi bi-lock me-1"></i> Password
                </label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" id="passwordInput" class="form-control"
                           placeholder="Masukkan password Anda" required>
                    <button type="button" class="btn btn-outline-secondary" id="togglePassword"
                            style="border-radius:0 10px 10px 0; border-left:none;">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <!-- Tombol Login -->
            <button type="submit" class="btn btn-primary btn-login w-100 text-white">
                <i class="bi bi-box-arrow-in-right me-2"></i> Masuk
            </button>
        </form>

        <!-- Demo Accounts -->
        <div class="demo-box mt-4">
            <div class="demo-title"><i class="bi bi-info-circle me-1"></i> Akun Demo</div>
            <div class="demo-item" onclick="fillLogin('admin@ptik.uns.ac.id','password')">
                <i class="bi bi-shield-check text-primary me-1"></i>
                <strong>Admin:</strong> admin@ptik.uns.ac.id / password
            </div>
            <div class="demo-item mt-1" onclick="fillLogin('andi.prasetyo@student.uns.ac.id','password')">
                <i class="bi bi-person text-success me-1"></i>
                <strong>Mahasiswa:</strong> andi.prasetyo@student.uns.ac.id / password
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="login-footer">
        &copy; <?= date('Y') ?> PTIK FKIP UNS — Sistem Akademik v<?= APP_VERSION ?>
    </div>
</div>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Toggle show/hide password
    document.getElementById('togglePassword').addEventListener('click', function() {
        const input = document.getElementById('passwordInput');
        const icon  = document.getElementById('eyeIcon');
        if (input.type === 'password') {
            input.type = 'text';
            icon.className = 'bi bi-eye-slash';
        } else {
            input.type = 'password';
            icon.className = 'bi bi-eye';
        }
    });

    // Isi form login otomatis dari demo accounts
    function fillLogin(email, password) {
        document.querySelector('input[name="email"]').value    = email;
        document.querySelector('input[name="password"]').value = password;
    }
</script>
</body>
</html>
