<?php
require_once "_auth.php";
require_once "_categories.php";

$userId = intval($_SESSION["user_id"]);

$stmt_p = $conn->prepare("
    SELECT p.*,
           COUNT(DISTINCT q.id) AS quest_count,
           COUNT(DISTINCT CASE WHEN uq.id IS NOT NULL THEN q.id END) AS done_count
    FROM places p
    LEFT JOIN quests q  ON q.place_id = p.id
    LEFT JOIN user_quests uq ON uq.quest_id = q.id AND uq.user_id = ?
        AND (p.owner_user_id IS NULL OR uq.completed_date = CURDATE())
    WHERE p.is_active = 1
    GROUP BY p.id
    ORDER BY p.id
");
$stmt_p->bind_param("i", $userId);
$stmt_p->execute();
$placeRows = $stmt_p->get_result()->fetch_all(MYSQLI_ASSOC);

// Filter options: provinces and the districts in each (only ones that have places).
$districtsByProvince = [];
foreach ($placeRows as $r) {
    $pv = trim($r["province"] ?? "");
    $dt = trim($r["district"] ?? "");
    if ($pv === "") continue;
    $districtsByProvince[$pv] = $districtsByProvince[$pv] ?? [];
    if ($dt !== "" && !in_array($dt, $districtsByProvince[$pv], true)) $districtsByProvince[$pv][] = $dt;
}
ksort($districtsByProvince);
foreach ($districtsByProvince as &$list) sort($list);
unset($list);

// Category chips: "ร้านค้าทั้งหมด", then shop sub-categories, then other place
// categories, custom ones and "อื่นๆ" last. Only categories that have places.
$isShopPlace = fn($r) => $r["owner_user_id"] !== null || isShopCategory($r["category"] ?? "");
$catCounts = [];
$shopCount = 0;
foreach ($placeRows as $r) {
    $c = trim($r["category"] ?? "");
    if ($c !== "") $catCounts[$c] = ($catCounts[$c] ?? 0) + 1;
    if ($isShopPlace($r)) $shopCount++;
}
$catOrder = array_merge(array_keys(SHOP_CATEGORY_META), array_keys(PLACE_CATEGORY_META));
$catChips = array_values(array_filter($catOrder, fn($c) => isset($catCounts[$c]) && $c !== "อื่นๆ"));
foreach (array_keys($catCounts) as $c) {
    if (!in_array($c, $catOrder, true)) $catChips[] = $c;
}
if (isset($catCounts["อื่นๆ"])) $catChips[] = "อื่นๆ";
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <link rel="icon" type="image/png" href="assets/images/favicon.png">
  <link rel="apple-touch-icon" href="assets/images/favicon.png">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
  <title>สถานที่ | ล่าพิกัด.com</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/modern.css">
  <style>
    body { font-family: 'Kanit', sans-serif; background: #f1f5f9 !important; background-image: none !important; }

    .places-header { margin-bottom: 18px; }
    .places-header h1 { font-size: 26px; font-weight: 700; color: #0f172a; margin: 0 0 4px; }
    .places-header p  { font-size: 14px; color: #64748b; margin: 0; }

    /* ── Search / filter ── */
    .pl-filter { display: grid; gap: 8px; margin-bottom: 14px; }
    .pl-search {
      display: flex; align-items: center; gap: 8px; background: #fff; border: 1px solid #e2e8f0;
      border-radius: 14px; padding: 0 12px; box-shadow: 0 1px 4px rgba(15,23,42,.04);
    }
    .pl-search:focus-within { border-color: #93c5fd; box-shadow: 0 0 0 3px rgba(37,99,235,.1); }
    .pl-search svg { width: 18px; height: 18px; flex-shrink: 0; fill: none; stroke: #94a3b8; stroke-width: 2; stroke-linecap: round; }
    /* !important: beat the global input/select theme in modern.css, which otherwise
       draws a second box (border + background + shadow) inside the search field. */
    .pl-search input {
      flex: 1; min-width: 0; width: auto !important; font-family: inherit; font-size: 15px; padding: 13px 0 !important; color: #0f172a;
      border: none !important; outline: none; background: transparent !important; box-shadow: none !important; border-radius: 0 !important;
    }
    .pl-search input::-webkit-search-cancel-button { -webkit-appearance: none; display: none; }
    .pl-search button { border: none; background: #f1f5f9; color: #64748b; width: 26px; height: 26px; border-radius: 50%; cursor: pointer; font-size: 16px; line-height: 1; display: none; flex-shrink: 0; }

    /* Category chips (horizontal scroll on phones) */
    .pl-cats { display: flex; gap: 8px; overflow-x: auto; padding: 2px 2px 6px; margin: 0 -2px; scrollbar-width: none; -webkit-overflow-scrolling: touch; }
    .pl-cats::-webkit-scrollbar { display: none; }
    .pl-cat {
      flex-shrink: 0; display: inline-flex; align-items: center; gap: 5px; padding: 7px 14px; border-radius: 999px;
      border: 1px solid #e2e8f0; background: #fff; color: #334155; font-family: inherit; font-size: 13.5px; font-weight: 500;
      cursor: pointer; white-space: nowrap; transition: background .15s, border-color .15s, color .15s;
    }
    .pl-cat .n { font-size: 11.5px; color: #94a3b8; font-weight: 400; }
    .pl-cat.active { background: #0f172a; border-color: #0f172a; color: #fff; }
    .pl-cat.active .n { color: rgba(255,255,255,.6); }
    .pl-cat-sep { flex-shrink: 0; width: 1px; background: #e2e8f0; margin: 6px 2px; }
    .pl-selects { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .pl-selects select {
      appearance: none; -webkit-appearance: none; width: 100%; min-width: 0; font-family: inherit; font-size: 13.5px; color: #0f172a;
      padding: 10px 30px 10px 12px; border-radius: 12px; border: 1px solid #e2e8f0;
      background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E") no-repeat right 10px center / 14px;
    }
    .pl-selects select {
      background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E") no-repeat right 10px center / 14px !important;
      border: 1px solid #e2e8f0 !important; box-shadow: none !important;
    }
    .pl-selects select:disabled { color: #94a3b8; background-color: #f8fafc !important; }
    .pl-count { font-size: 12.5px; color: #64748b; margin: -4px 2px 10px; }
    #no-match-msg { display: none; text-align: center; padding: 26px 10px; color: #64748b; font-size: 14px; }

    .gps-status {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 10px 14px;
      border-radius: 12px;
      font-size: 13px;
      font-weight: 500;
      margin-bottom: 16px;
    }

    .gps-status.loading { background: #eff6ff; color: #2563eb; }
    .gps-status.ok      { background: #f0fdf4; color: #16a34a; }
    .gps-status.error   { background: #fff7ed; color: #ea580c; }
    .gps-status.nocoord { background: #f8fafc; color: #64748b; }

    .gps-dot {
      width: 8px; height: 8px;
      border-radius: 50%;
      background: currentColor;
      flex-shrink: 0;
    }

    .place-list { display: grid; gap: 12px; }

    .place-card {
      background: #fff;
      border-radius: 20px;
      padding: 18px;
      box-shadow: 0 2px 10px rgba(15,23,42,.06);
      display: flex;
      gap: 14px;
      align-items: flex-start;
      text-decoration: none;
      color: inherit;
      transition: box-shadow .2s;
      position: relative;
    }

    .place-card:hover { box-shadow: 0 6px 20px rgba(15,23,42,.12); }

    .place-card.locked {
      opacity: .55;
      pointer-events: none;
    }

    .place-icon {
      width: 70px;
      height: 70px;
      border-radius: 16px;
      background: linear-gradient(135deg, #dbeafe, #eff6ff);
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
      overflow: hidden;
    }

    .place-icon img { width:100%;height:100%;object-fit:cover; }
    .place-icon svg { width: 28px; height: 28px; fill: #2563eb; }

    .cat-badge {
      display: inline-block;
      font-size: 11px;
      font-weight: 600;
      padding: 3px 9px;
      border-radius: 99px;
      margin-bottom: 4px;
      background: #f1f5f9;
      color: #475569;
    }

    /* badge colours come from placeCategoryMeta() (_categories.php) */

    .place-body { flex: 1; min-width: 0; }

    .place-body h3 {
      font-size: 16px;
      font-weight: 700;
      color: #0f172a;
      margin: 0 0 4px;
    }

    .place-location {
      font-size: 12px;
      color: #64748b;
      margin: 0 0 8px;
      display: flex;
      align-items: center;
      gap: 4px;
    }

    .place-location svg { width: 12px; height: 12px; fill: #94a3b8; flex-shrink: 0; }

    .place-progress {
      height: 6px;
      background: #e2e8f0;
      border-radius: 99px;
      overflow: hidden;
      margin-bottom: 6px;
    }

    .place-progress-bar {
      height: 100%;
      background: linear-gradient(90deg, #2563eb, #22c55e);
      border-radius: 99px;
      transition: width .4s;
    }

    .place-meta {
      display: flex;
      align-items: center;
      justify-content: space-between;
      font-size: 12px;
      color: #64748b;
    }

    .dist-badge {
      position: absolute;
      top: 14px;
      right: 14px;
      background: #f0fdf4;
      color: #16a34a;
      font-size: 11px;
      font-weight: 600;
      padding: 3px 8px;
      border-radius: 99px;
    }

    .dist-badge.far  { background: #fff1f2; color: #e11d48; }
    .dist-badge.none { background: #f8fafc; color: #94a3b8; }

    .out-of-range-msg {
      text-align: center;
      padding: 20px;
      background: #fff7ed;
      border-radius: 16px;
      font-size: 14px;
      color: #92400e;
    }

    #no-places-msg {
      display: none;
      text-align: center;
      padding: 32px 16px;
      color: #94a3b8;
      font-size: 14px;
      background: #fff;
      border-radius: 20px;
    }
  </style>
</head>
<body>
  <main class="app" style="max-width:100%;background:#f1f5f9">
    <?php include "includes/topbar.php"; ?>

    <div class="places-header">
      <h1>สถานที่ภารกิจ</h1>
      <p>เลือกสถานที่ที่คุณอยู่ในรัศมี 20 กม.</p>
    </div>

    <div class="pl-filter">
      <label class="pl-search">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
        <input type="search" id="pl-q" placeholder="ค้นหาชื่อร้าน เมนู หรือสถานที่" autocomplete="off">
        <button type="button" id="pl-clear" aria-label="ล้าง">×</button>
      </label>
      <?php if ($catChips): ?>
      <div class="pl-cats" id="pl-cats" role="tablist" aria-label="หมวดหมู่">
        <button type="button" class="pl-cat active" data-cat="">ทั้งหมด <span class="n"><?= count($placeRows) ?></span></button>
        <?php if ($shopCount): ?>
          <button type="button" class="pl-cat" data-cat="__shop">ร้านค้าทั้งหมด <span class="n"><?= $shopCount ?></span></button>
        <?php endif; ?>
        <?php $sepDone = false; foreach ($catChips as $c):
          if (!$sepDone && !isShopCategory($c)) { $sepDone = true; echo '<span class="pl-cat-sep"></span>'; }
          $cm = placeCategoryMeta($c); ?>
          <button type="button" class="pl-cat" data-cat="<?= e($c) ?>"><?= e($c) ?> <span class="n"><?= $catCounts[$c] ?></span></button>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <div class="pl-selects">
        <select id="pl-province" aria-label="จังหวัด">
          <option value="">ทุกจังหวัด</option>
          <?php foreach (array_keys($districtsByProvince) as $pv): ?>
            <option value="<?= e($pv) ?>"><?= e($pv) ?></option>
          <?php endforeach; ?>
        </select>
        <select id="pl-district" aria-label="อำเภอ" disabled>
          <option value="">ทุกอำเภอ</option>
        </select>
      </div>
    </div>
    <div class="pl-count" id="pl-count" style="display:none"></div>

    <div class="gps-status loading" id="gps-status">
      <span class="gps-dot"></span>
      <span>กำลังระบุตำแหน่ง GPS...</span>
    </div>

    <div class="place-list" id="place-list">
      <?php foreach ($placeRows as $p):
        $pct = $p["quest_count"] > 0 ? round(($p["done_count"] / $p["quest_count"]) * 100) : 0;
        $locParts = array_filter([$p["district"] ? "อ." . $p["district"] : null, $p["province"] ? "จ." . $p["province"] : null, $p["location_text"]]);
        $locText = implode(" ", $locParts) ?: "ไม่ระบุพื้นที่";
        $hasGps = $p["lat"] && $p["lng"];
      ?>
        <a href="place.php?id=<?= $p["id"] ?>" class="place-card"
           data-id="<?= $p["id"] ?>"
           data-lat="<?= $p["lat"] ?: '' ?>"
           data-lng="<?= $p["lng"] ?: '' ?>"
           data-hasgps="<?= $hasGps ? '1' : '0' ?>"
           data-name="<?= e(mb_strtolower($p["name"] . " " . ($p["category"] ?? "") . " " . ($p["location_text"] ?? "") . " " . ($p["description"] ?? ""), "UTF-8")) ?>"
           data-cat="<?= e(trim($p["category"] ?? "")) ?>"
           data-shop="<?= $isShopPlace($p) ? '1' : '0' ?>"
           data-province="<?= e(trim($p["province"] ?? "")) ?>"
           data-district="<?= e(trim($p["district"] ?? "")) ?>">

          <div class="place-icon">
            <?php if ($p["image_url"]): ?>
              <img src="<?= e($p["image_url"]) ?>" alt="<?= e($p["name"]) ?>">
            <?php else: ?>
              <svg viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
            <?php endif; ?>
          </div>

          <div class="place-body">
            <?php if ($p["category"]): $cm = placeCategoryMeta($p["category"]); ?>
              <span class="cat-badge" style="background:<?= e($cm["bg"]) ?>;color:<?= e($cm["fg"]) ?>"><?= e($p["category"]) ?></span>
            <?php endif; ?>
            <h3><?= e($p["name"]) ?></h3>
            <p class="place-location">
              <svg viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"/></svg>
              <?= e($locText) ?>
            </p>
            <div class="place-progress">
              <div class="place-progress-bar" style="width:<?= $pct ?>%"></div>
            </div>
            <div class="place-meta">
              <span>ภารกิจ <?= $p["done_count"] ?>/<?= $p["quest_count"] ?> รายการ</span>
              <span><?= $pct ?>%</span>
            </div>
          </div>

          <span class="dist-badge none" data-dist>
            <?= $hasGps ? '...' : 'ไม่ทราบตำแหน่ง' ?>
          </span>
        </a>
      <?php endforeach; ?>
    </div>

    <div id="no-match-msg">
      ไม่พบสถานที่ที่ตรงกับการค้นหา<br>
      <small style="color:#94a3b8">ลองเปลี่ยนคำค้นหา หมวดหมู่ จังหวัด หรืออำเภอ</small>
    </div>

    <div id="no-places-msg">
      ไม่พบสถานที่ในรัศมี 20 กม.<br>
      <small style="color:#94a3b8">ลองเปลี่ยนสถานที่หรือตรวจสอบ GPS</small>
    </div>

  </main>

  <script>
  // ── Search / filter by name, province, district ──
  const DISTRICTS = <?= json_encode($districtsByProvince, JSON_UNESCAPED_UNICODE) ?>;
  const qEl = document.getElementById('pl-q');
  const provEl = document.getElementById('pl-province');
  const distEl = document.getElementById('pl-district');
  const clearEl = document.getElementById('pl-clear');

  function fillDistricts() {
    const list = DISTRICTS[provEl.value] || [];
    distEl.innerHTML = '<option value="">ทุกอำเภอ</option>' +
      list.map(d => '<option value="' + d.replace(/"/g, '&quot;') + '">อ.' + d.replace(/</g, '&lt;') + '</option>').join('');
    distEl.disabled = !provEl.value || !list.length;
  }

  let catSel = '';
  const catsEl = document.getElementById('pl-cats');
  if (catsEl) catsEl.addEventListener('click', e => {
    const chip = e.target.closest('.pl-cat');
    if (!chip) return;
    catSel = chip.dataset.cat;
    catsEl.querySelectorAll('.pl-cat').forEach(c => c.classList.toggle('active', c === chip));
    chip.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
    applyFilter();
  });

  function applyFilter() {
    const q = qEl.value.trim().toLowerCase();
    const pv = provEl.value, dt = distEl.value;
    const active = q || pv || dt || catSel;
    let shown = 0;
    document.querySelectorAll('.place-card').forEach(card => {
      const ok = (!q || card.dataset.name.includes(q))
              && (!catSel || (catSel === '__shop' ? card.dataset.shop === '1' : card.dataset.cat === catSel))
              && (!pv || card.dataset.province === pv)
              && (!dt || card.dataset.district === dt);
      card.style.display = ok ? '' : 'none';
      if (ok) shown++;
    });
    clearEl.style.display = q ? 'block' : 'none';
    const count = document.getElementById('pl-count');
    count.style.display = active ? 'block' : 'none';
    count.textContent = 'พบ ' + shown + ' แห่ง';
    document.getElementById('no-match-msg').style.display = active && !shown ? 'block' : 'none';
    // The "nothing within 20 km" note only makes sense without a filter.
    if (active) document.getElementById('no-places-msg').style.display = 'none';
  }

  qEl.addEventListener('input', applyFilter);
  provEl.addEventListener('change', () => { fillDistricts(); applyFilter(); });
  distEl.addEventListener('change', applyFilter);
  clearEl.addEventListener('click', e => { e.preventDefault(); qEl.value = ''; applyFilter(); qEl.focus(); });


  const MAX_KM = 20;

  function haversine(lat1, lng1, lat2, lng2) {
    const R = 6371;
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLng = (lng2 - lng1) * Math.PI / 180;
    const a = Math.sin(dLat/2)**2 +
              Math.cos(lat1*Math.PI/180) * Math.cos(lat2*Math.PI/180) * Math.sin(dLng/2)**2;
    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
  }

  function setStatus(type, msg) {
    const el = document.getElementById('gps-status');
    el.className = 'gps-status ' + type;
    el.innerHTML = '<span class="gps-dot"></span><span>' + msg + '</span>';
  }

  function applyGps(userLat, userLng) {
    const cards = Array.from(document.querySelectorAll('.place-card'));
    let visible = 0;

    cards.forEach(card => {
      const hasGps = card.dataset.hasgps === '1';
      const badge = card.querySelector('[data-dist]');
      if (!badge) return;

      if (!hasGps) {
        badge.className = 'dist-badge none';
        badge.textContent = 'ไม่ทราบตำแหน่ง';
        card.classList.remove('locked');
        card.dataset.sortDist = '-1';
        visible++;
        return;
      }

      const dist = haversine(userLat, userLng, parseFloat(card.dataset.lat), parseFloat(card.dataset.lng));
      const km = dist.toFixed(1);
      card.dataset.sortDist = dist;

      if (dist <= MAX_KM) {
        badge.className = 'dist-badge';
        badge.textContent = km + ' กม.';
        card.classList.remove('locked');
        visible++;
      } else {
        badge.className = 'dist-badge far';
        badge.textContent = km + ' กม.';
        card.classList.add('locked');
      }
    });

    cards.sort((a, b) => parseFloat(a.dataset.sortDist) - parseFloat(b.dataset.sortDist));
    const list = document.getElementById('place-list');
    cards.forEach(c => list.appendChild(c));

    document.getElementById('no-places-msg').style.display = visible === 0 ? 'block' : 'none';
    setStatus('ok', 'ระบุตำแหน่งสำเร็จ · แสดงสถานที่ในรัศมี ' + MAX_KM + ' กม.');
    applyFilter();
  }

  if (navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(
      pos => applyGps(pos.coords.latitude, pos.coords.longitude),
      err => {
        setStatus('error', 'ไม่สามารถระบุตำแหน่งได้ — แสดงสถานที่ทั้งหมด');
        document.querySelectorAll('.place-card').forEach(c => c.classList.remove('locked'));
        document.querySelectorAll('[data-dist]').forEach(b => {
          if (b.textContent === '...') { b.className = 'dist-badge none'; b.textContent = 'ไม่ทราบตำแหน่ง'; }
        });
      },
      { timeout: 8000, maximumAge: 60000 }
    );
  } else {
    setStatus('nocoord', 'เบราว์เซอร์ไม่รองรับ GPS — แสดงสถานที่ทั้งหมด');
    document.querySelectorAll('.place-card').forEach(c => c.classList.remove('locked'));
  }
  </script>
</body>
</html>
