<?php
// Shop owner: the check-in QR to print and put on tables. Customers scan it once
// a day to get points (shop_checkin.php). "สร้าง QR ใหม่" invalidates old prints.
// Shown as a decorated poster (includes/qr_poster_ui.php + js/qr_poster.js).
require_once "_shop.php";
require_once "_shop_points.php";

$placeId = intval($shopPlace["id"]);
$msg = "";

try {
    if ($_SERVER["REQUEST_METHOD"] === "POST" && csrf_verify() && ($_POST["action"] ?? "") === "regenerate") {
        regenerateShopCheckinToken($conn, $placeId);
        $msg = "สร้าง QR ใหม่แล้ว QR เก่าที่พิมพ์ไว้ใช้ไม่ได้อีก อย่าลืมพิมพ์อันใหม่ไปติดแทน";
        $shopPlace = getShopPlace($conn, $placeId);
    }
    $token = ensureShopCheckinToken($conn, $shopPlace);
} catch (mysqli_sql_exception $e) {
    $token = null; // sql/add_shop_checkins.sql not run yet
}
$url = $token ? shopCheckinUrl($token) : null;

if ($url) {
    $posterData = [
        "qrText"        => $url,
        "shopName"      => $shopPlace["name"],
        "title"         => "เช็คอินรายวัน สะสมแต้มร้าน",
        "points"        => SHOP_CHECKIN_CUSTOMER_POINTS,
        "category"      => $shopPlace["category"] ?? "",
        "placeId"       => $placeId,
        "fileBase"      => "qr-checkin",
        "tabLabel"      => "เช็คอินรับแต้ม",
        "hint"          => "สแกนได้วันละ 1 ครั้ง · สะสมครบแลกรางวัลของร้านได้เลย",
        "fallbackQrSrc" => qrImageUrl($url, 600),
    ];
    $plainQrHref = qrImageUrl($url, 500);
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <link rel="icon" type="image/png" href="assets/images/favicon.png">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>QR เช็คอินร้าน · <?= e($shopPlace["name"]) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    * { box-sizing:border-box; }
    body { font-family:'Kanit',sans-serif; margin:0; padding:20px 16px 40px; background:#f1f5f9; color:#0f172a; }
    .toolbar { max-width:520px; margin:0 auto 16px; display:flex; gap:10px; flex-wrap:wrap; justify-content:space-between; }
    .toolbar a, .toolbar button { font-family:inherit; font-size:14px; font-weight:600; border:none; border-radius:12px; padding:11px 16px; text-decoration:none; cursor:pointer; }
    .back { background:#fff; color:#334155; }
    .regen { background:#fff1f2; color:#e11d48; }
    .msg { max-width:520px; margin:0 auto 14px; padding:12px 14px; border-radius:14px; background:#fef3c7; color:#92400e; font-size:14px; }
    .card { max-width:520px; margin:0 auto; background:#fff; border-radius:24px; padding:22px 18px 24px; box-shadow:0 10px 30px rgba(15,23,42,.08); }
    .card h1 { font-size:20px; margin:0; text-align:center; }
    .card .sub { font-size:13.5px; color:#64748b; text-align:center; margin:4px 0 0; line-height:1.6; }
  </style>
</head>
<body>
  <div class="toolbar">
    <a class="back" href="shop.php">กลับ</a>
    <?php if ($url): ?>
    <form method="post" onsubmit="return confirm('สร้าง QR ใหม่? QR เก่าที่พิมพ์ติดไว้จะใช้ไม่ได้ทันที')">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <input type="hidden" name="action" value="regenerate">
      <button class="regen" type="submit">สร้าง QR ใหม่</button>
    </form>
    <?php endif; ?>
  </div>

  <?php if ($msg): ?><div class="msg"><?= e($msg) ?></div><?php endif; ?>

  <div class="card">
    <?php if (!$url): ?>
      <p>ระบบเช็คอินร้านค้ายังไม่พร้อมใช้งาน (ผู้ดูแลระบบต้องรัน sql/add_shop_checkins.sql ก่อน)</p>
    <?php else: ?>
      <h1>QR เช็คอินรายวัน</h1>
      <p class="sub">พิมพ์ไปติดที่โต๊ะหรือหน้าร้าน ลูกค้าสแกนรับ <?= SHOP_CHECKIN_CUSTOMER_POINTS ?> คะแนน วันละ 1 ครั้ง</p>
      <?php include "includes/qr_poster_ui.php"; ?>
    <?php endif; ?>
  </div>
</body>
</html>
