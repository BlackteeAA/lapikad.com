<?php
require_once "_db.php";

$msg = "";

if (!isset($_SESSION["user_id"])) {
    tryRememberLogin($conn);
}
if (isset($_SESSION["user_id"])) {
    redirect("dashboard.php");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrf_verify()) redirect("login.php");

    // One field accepts either an email (contains "@") or a username (users.name).
    $loginId  = trim($_POST["login"] ?? "");
    $password = $_POST["password"] ?? "";

    if (str_contains($loginId, "@")) {
        $loginId = strtolower($loginId);
        $stmt = $conn->prepare("SELECT id, name, password_hash, role, is_banned FROM users WHERE email=?");
    } else {
        // Older accounts may share a name, so check the password against every match.
        $stmt = $conn->prepare("SELECT id, name, password_hash, role, is_banned FROM users WHERE name=?");
    }
    $stmt->bind_param("s", $loginId);
    $stmt->execute();
    $candidates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $matched = array_values(array_filter($candidates, fn($c) => password_verify($password, $c["password_hash"])));
    $user = count($matched) === 1 ? $matched[0] : null;

    if (count($matched) > 1) {
        $msg = "มีหลายบัญชีใช้ชื่อนี้ กรุณาเข้าสู่ระบบด้วยอีเมลแทน";
    } elseif ($user) {
        if (!empty($user["is_banned"])) {
            $msg = "บัญชีนี้ถูกระงับการใช้งาน";
        } else {
            session_regenerate_id(true);
            $_SESSION["user_id"] = $user["id"];
            $_SESSION["name"]    = $user["name"];
            $_SESSION["role"]    = $user["role"];
            if (!empty($_POST["remember"])) {
                setRememberCookie($conn, $user["id"]);
            }
            // Came from a council check-in link (event_link.php) while logged out: go back to it.
            $afterLogin = $_SESSION["after_login"] ?? "";
            unset($_SESSION["after_login"]);
            if (preg_match('/^event_link\.php\?k=[0-9A-F]{20}$/', $afterLogin)) redirect($afterLogin);
            redirect("dashboard.php");
        }
    } else {
        $msg = "ชื่อผู้ใช้/อีเมล หรือรหัสผ่านไม่ถูกต้อง";
    }
} elseif (($_GET["banned"] ?? "") === "1") {
    $msg = "บัญชีนี้ถูกระงับการใช้งาน";
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
  <title>เข้าสู่ระบบ | ล่าพิกัด.com</title>
  <link rel="icon" type="image/png" href="assets/images/favicon.png">
  <link rel="apple-touch-icon" href="assets/images/favicon.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/modern.css">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      font-family: 'Kanit', sans-serif;
      font-weight: 400;
      min-height: 100vh;
      background:
        linear-gradient(rgba(240,249,255,.45), rgba(240,249,255,.45)),
        url("assets/images/lapikadbg.png");
      background-size: cover;
      background-position: center bottom;
    }

    .auth-bar {
      position: sticky;
      top: 0;
      z-index: 99;
      display: flex;
      align-items: center;
      padding: 0 18px;
      height: 58px;
      background: #fff;
      box-shadow: 0 1px 0 rgba(0,0,0,.07);
    }

    .auth-brand {
      display: flex;
      align-items: center;
      gap: 8px;
      text-decoration: none;
      color: #0f172a;
      font-weight: 600;
      font-size: 15px;
    }

    .auth-wrap {
      max-width: 390px;
      margin: 0 auto;
      padding: 32px 18px 60px;
    }

    .auth-card {
      background: rgba(255,255,255,.92);
      backdrop-filter: blur(8px);
      border-radius: 28px;
      padding: 36px 26px 32px;
      box-shadow: 0 12px 40px rgba(15,23,42,.12);
    }

    .auth-logo {
      display: flex;
      justify-content: center;
      margin-bottom: 18px;
    }

    .auth-logo img {
      height: 72px;
      width: auto;
    }

    .auth-card h1 {
      font-size: 24px;
      font-weight: 700;
      color: #0f172a;
      text-align: center;
      margin-bottom: 24px;
    }

    .auth-card label {
      display: block;
      font-size: 14px;
      font-weight: 500;
      color: #374151;
      margin-bottom: 6px;
    }

    .auth-card input:not([type=checkbox]) {
      width: 100%;
      padding: 13px 16px;
      border: 1.5px solid #bfdbfe;
      border-radius: 14px;
      background: #eff6ff;
      font-family: 'Kanit', sans-serif;
      font-size: 15px;
      color: #0f172a;
      margin-bottom: 16px;
      outline: none;
      transition: border-color .2s, box-shadow .2s;
    }

    .auth-card input[type=checkbox] {
      width: 16px;
      height: 16px;
      accent-color: #2563eb;
    }

    .auth-card input:focus {
      border-color: #2563eb;
      box-shadow: 0 0 0 3px rgba(37,99,235,.12);
      background: #fff;
    }

    .auth-card input::placeholder { color: #94a3b8; }

    .auth-btn {
      display: block;
      width: 100%;
      padding: 15px;
      background: #2563eb;
      color: #fff;
      border: none;
      border-radius: 999px;
      font-family: 'Kanit', sans-serif;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      margin-top: 4px;
      transition: opacity .2s;
    }

    .auth-btn:hover { opacity: .88; }

    .auth-alert {
      background: #fee2e2;
      color: #dc2626;
      padding: 10px 14px;
      border-radius: 12px;
      font-size: 14px;
      margin-bottom: 16px;
    }

    .auth-bottom {
      text-align: center;
      margin-top: 20px;
      font-size: 14px;
      color: #374151;
    }

    .auth-bottom a {
      color: #2563eb;
      font-weight: 600;
      text-decoration: none;
      margin-left: 4px;
    }
  </style>
</head>
<body>

  <header class="auth-bar">
    <a href="index.php" class="auth-brand">
      <img src="assets/images/logo.png" alt="ล่าพิกัด.com" style="height:36px;width:auto;">
    </a>
  </header>

  <div class="auth-wrap">
    <div class="auth-card">

      <div class="auth-logo">
        <img src="assets/images/logo.png" alt="ล่าพิกัด.com">
      </div>

      <h1>เข้าสู่ระบบ</h1>

      <?php if ($msg): ?>
        <div class="auth-alert"><?= e($msg) ?></div>
      <?php endif; ?>

      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

        <label>ชื่อผู้ใช้ หรือ อีเมล</label>
        <input name="login" type="text" placeholder="กรอกชื่อผู้ใช้หรืออีเมล" value="<?= e($_POST["login"] ?? "") ?>" autocomplete="username" autocapitalize="none" required>

        <label>รหัสผ่าน</label>
        <input name="password" type="password" placeholder="กรอกรหัสผ่าน" required>

        <label style="display:flex;align-items:center;gap:8px;font-weight:400;margin:-6px 0 16px">
          <input type="checkbox" name="remember" value="1" style="width:auto;margin:0">
          จดจำการเข้าสู่ระบบ
        </label>

        <button class="auth-btn" type="submit">เข้าสู่ระบบ</button>
      </form>

      <div class="auth-bottom">
        <a href="forgot_password.php">ลืมรหัสผ่าน?</a>
      </div>

      <div class="auth-bottom">
        ยังไม่มีบัญชี?<a href="register.php">สมัครบัญชี</a>
      </div>

      <div class="auth-bottom" style="font-size:12.5px">
        <a href="#" data-open-privacy="privacy" style="color:#64748b;font-weight:400;margin:0">นโยบายความเป็นส่วนตัวและคุกกี้</a>
      </div>

    </div>
  </div>

<?php include __DIR__ . "/includes/privacy_popup.php"; ?>
</body>
</html>
