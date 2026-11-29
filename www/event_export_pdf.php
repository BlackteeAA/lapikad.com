<?php
// Print-friendly student list for one event, split by grade (ชั้น) and room (ห้อง).
// Step 1 (no ?rooms[] yet, or ?pick=1): choose which grades / rooms to include and
//   whether to list everyone, only those who came, or only those absent.
// Step 2: one section per room — every student of that room with มา / ขาด — saved
//   as PDF via the browser's print dialog.
// For events of one school, the roster is that school's students (no check-in = ขาด).
// All-school events have no fixed roster, so only those who checked in are listed.
require_once "_events.php";

$userId  = intval($_SESSION["user_id"]);
$eventId = intval($_GET["id"] ?? 0);
$event   = getEvent($conn, $eventId);

if (!eventRole($conn, $event, $userId)) redirect("event_manage.php");

$roster    = getEventRoster($conn, $event);
$hasRoster = $roster["hasRoster"];
$groups    = $roster["groups"];
$checkedIn = array_sum(array_map(fn($g) => count(array_filter($g["list"], fn($p) => $p["att"] !== null)), $groups));
$byGrade = [];
foreach ($groups as $key => $gr) $byGrade[$gr["grade"]][] = (string)$key;
$countCame = fn($list) => count(array_filter($list, fn($p) => $p["att"] !== null));

$requested = array_values(array_filter((array)($_GET["rooms"] ?? []), "is_string"));
$selected  = array_values(array_filter(array_keys($groups), fn($k) => in_array((string)$k, $requested, true)));
$selected  = array_map("strval", $selected);
$show      = in_array($_GET["show"] ?? "", ["present", "absent"], true) ? $_GET["show"] : "all";
if (!$hasRoster && $show === "absent") $show = "all";
$pageBreak = isset($_GET["rooms"]) ? !empty($_GET["break"]) : true;
$picking   = !$selected || !empty($_GET["pick"]);

$methodLabel = ["staff_scan" => "สภาสแกน", "self_scan" => "สแกนเอง", "manual" => "เพิ่มเอง"];
$showLabel   = ["all" => "ทั้งหมด (มา + ขาด)", "present" => "เฉพาะคนที่มา", "absent" => "เฉพาะคนที่ขาด"];
$eventDay    = $event["starts_at"] ? date("Y-m-d", strtotime($event["starts_at"])) : null;
$timeText = function ($ts) use ($eventDay) {
    $t = strtotime($ts);
    return (date("Y-m-d", $t) === $eventDay ? date("H:i", $t) : date("d/m/Y H:i", $t)) . " น.";
};
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>รายชื่อนักเรียน · <?= e($event["title"]) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; }
    body { font-family: 'Kanit', sans-serif; color: #0f172a; margin: 0; padding: 24px; background: #fff; }
    .toolbar { display: flex; gap: 10px; justify-content: flex-end; flex-wrap: wrap; margin-bottom: 18px; }
    .toolbar button, .toolbar a, .btn {
      font-family: inherit; font-size: 14px; font-weight: 600; cursor: pointer;
      border: none; border-radius: 10px; padding: 10px 18px; text-decoration: none; display: inline-block;
    }
    .print, .btn.primary { background: #4f46e5; color: #fff; }
    .back, .btn.ghost { background: #f1f5f9; color: #334155; }
    .btn:disabled { opacity: .45; cursor: not-allowed; }
    h1 { font-size: 20px; margin: 0 0 4px; }
    .meta { font-size: 13px; color: #64748b; margin-bottom: 18px; }

    /* ── picker ── */
    .picker { max-width: 760px; margin: 0 auto; }
    .step { font-size: 15px; font-weight: 600; margin: 22px 0 10px; }
    .quick { display: flex; gap: 8px; margin-bottom: 12px; flex-wrap: wrap; }
    .quick button { font-family: inherit; font-size: 13px; border: 1px solid #cbd5e1; background: #fff; border-radius: 8px; padding: 6px 12px; cursor: pointer; }
    .grade { border: 1px solid #e2e8f0; border-radius: 14px; padding: 12px 14px; margin-bottom: 10px; }
    .grade-head { display: flex; align-items: center; gap: 10px; font-weight: 600; font-size: 15px; cursor: pointer; }
    .grade-head small { color: #64748b; font-weight: 400; font-size: 13px; }
    .rooms { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 8px; margin-top: 10px; }
    .room { display: flex; gap: 8px; align-items: flex-start; border: 1px solid #e2e8f0; border-radius: 10px; padding: 8px 10px; cursor: pointer; font-size: 14px; }
    .room:has(input:checked) { border-color: #4f46e5; background: #eef2ff; }
    .room span { display: block; }
    .room small { color: #64748b; font-size: 12px; }
    input[type=checkbox], input[type=radio] { width: 17px; height: 17px; accent-color: #4f46e5; margin: 2px 0 0; flex-shrink: 0; }
    .opts { display: flex; flex-direction: column; gap: 8px; font-size: 14px; }
    .opts label { display: flex; gap: 8px; align-items: center; cursor: pointer; }
    .note { font-size: 13px; color: #92400e; background: #fffbeb; border: 1px solid #fde68a; border-radius: 10px; padding: 8px 12px; margin-bottom: 12px; }
    .actions { display: flex; gap: 10px; justify-content: flex-end; margin-top: 22px; position: sticky; bottom: 0; background: #fff; padding: 12px 0; }
    .empty { text-align: center; color: #94a3b8; padding: 30px 0; }

    /* ── printed list ── */
    .summary { display: flex; gap: 10px; margin-bottom: 16px; }
    .summary div { flex: 1; border: 1px solid #cbd5e1; border-radius: 8px; padding: 8px 10px; font-size: 12px; color: #64748b; }
    .summary b { display: block; font-size: 18px; color: #0f172a; }
    .room-sec { margin-bottom: 24px; }
    .room-sec.break { break-before: page; }
    .room-title { display: flex; justify-content: space-between; align-items: baseline; gap: 10px; border-bottom: 2px solid #0f172a; padding-bottom: 4px; margin-bottom: 8px; }
    .room-title h2 { font-size: 17px; margin: 0; }
    .room-title span { font-size: 12.5px; color: #475569; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    thead { display: table-header-group; }
    th, td { border: 1px solid #cbd5e1; padding: 5px 8px; text-align: left; }
    th { background: #f1f5f9; }
    td.c, th.c { text-align: center; white-space: nowrap; }
    tr { break-inside: avoid; }
    .st-in { color: #15803d; font-weight: 600; }
    .st-out { color: #dc2626; font-weight: 600; }
    tr.absent td { background: #fef2f2; }
    .sign { display: flex; justify-content: flex-end; margin-top: 26px; font-size: 13px; break-inside: avoid; }
    .sign div { text-align: center; }

    @media print {
      body { padding: 0; }
      .toolbar { display: none; }
      tr.absent td { background: none; }
      @page { size: A4; margin: 12mm; }
    }
    @media (max-width: 560px) {
      body { padding: 16px; }
      .summary { flex-wrap: wrap; }
      .summary div { flex: 1 1 40%; }
    }
  </style>
</head>
<body>
<?php if ($picking): ?>
  <div class="picker">
    <div class="toolbar">
      <a class="back" href="event_admin.php?id=<?= $eventId ?>">กลับ</a>
    </div>

    <h1>พิมพ์รายชื่อ / PDF</h1>
    <div class="meta">
      <?= e($event["title"]) ?>
      <?= $event["starts_at"] ? " · " . e(eventDateText($event["starts_at"])) : "" ?>
      · เช็คชื่อแล้ว <?= $checkedIn ?> คน
    </div>

    <?php if (!$groups): ?>
      <div class="empty"><?= $hasRoster ? "โรงเรียนนี้ยังไม่มีนักเรียน" : "ยังไม่มีผู้เช็คชื่อ" ?></div>
    <?php else: ?>
    <form method="get" id="pick-form">
      <input type="hidden" name="id" value="<?= $eventId ?>">
      <?php if (!$hasRoster): ?>
        <div class="note">กิจกรรมนี้เปิดให้ทุกโรงเรียน ไม่มีรายชื่อนักเรียนตายตัว จึงแสดงเฉพาะคนที่เช็คชื่อแล้ว</div>
      <?php endif; ?>

      <div class="step">1. เลือกชั้น / ห้อง</div>
      <div class="quick">
        <button type="button" onclick="setAll(true)">เลือกทั้งหมด</button>
        <button type="button" onclick="setAll(false)">ไม่เลือกเลย</button>
      </div>

      <?php foreach ($byGrade as $grade => $keys):
        $gradeList = array_merge(...array_map(fn($k) => $groups[$k]["list"], $keys));
        $single = count($keys) === 1 && $keys[0] === (string)$grade;
      ?>
        <div class="grade" data-grade>
          <label class="grade-head">
            <input type="checkbox" data-grade-box>
            <?= $grade === "ไม่ระบุชั้น" ? "ไม่ระบุชั้น" : "ชั้น " . e($grade) ?>
            <small><?= count($keys) ?> ห้อง · <?= count($gradeList) ?> คน · มา <?= $countCame($gradeList) ?></small>
          </label>
          <div class="rooms" <?= $single ? 'style="display:none"' : "" ?>>
            <?php foreach ($keys as $k): $list = $groups[$k]["list"]; ?>
              <label class="room">
                <input type="checkbox" name="rooms[]" value="<?= e($k) ?>" <?= in_array($k, $selected, true) ? "checked" : "" ?>>
                <span>
                  <?= e($k) ?>
                  <small><?= count($list) ?> คน · มา <?= $countCame($list) ?><?= $hasRoster ? " · ขาด " . (count($list) - $countCame($list)) : "" ?></small>
                </span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>

      <div class="step">2. แสดงรายชื่อ</div>
      <div class="opts">
        <?php foreach ($showLabel as $v => $label): if (!$hasRoster && $v === "absent") continue; ?>
          <label><input type="radio" name="show" value="<?= $v ?>" <?= $show === $v ? "checked" : "" ?>> <?= $label ?></label>
        <?php endforeach; ?>
        <label style="margin-top:6px"><input type="checkbox" name="break" value="1" <?= $pageBreak ? "checked" : "" ?>> ขึ้นหน้าใหม่ทุกห้อง (แจกครูประจำชั้นได้ทันที)</label>
      </div>

      <div class="actions">
        <span id="pick-count" style="margin-right:auto;align-self:center;font-size:13px;color:#64748b"></span>
        <button class="btn primary" type="submit" id="pick-submit">ดูรายชื่อ / พิมพ์</button>
      </div>
    </form>
    <?php endif; ?>
  </div>
  <script>
  const roomBoxes = () => [...document.querySelectorAll('input[name="rooms[]"]')];
  function sync() {
    document.querySelectorAll('[data-grade]').forEach(g => {
      const boxes = [...g.querySelectorAll('input[name="rooms[]"]')];
      const on = boxes.filter(b => b.checked).length;
      const gb = g.querySelector('[data-grade-box]');
      gb.checked = on === boxes.length;
      gb.indeterminate = on > 0 && on < boxes.length;
    });
    const n = roomBoxes().filter(b => b.checked).length;
    const btn = document.getElementById('pick-submit');
    if (btn) btn.disabled = n === 0;
    const c = document.getElementById('pick-count');
    if (c) c.textContent = n ? 'เลือกแล้ว ' + n + ' ห้อง' : 'ยังไม่ได้เลือกห้อง';
  }
  function setAll(v) { roomBoxes().forEach(b => b.checked = v); sync(); }
  document.querySelectorAll('[data-grade]').forEach(g => {
    g.querySelector('[data-grade-box]').addEventListener('change', e => {
      g.querySelectorAll('input[name="rooms[]"]').forEach(b => b.checked = e.target.checked);
      sync();
    });
  });
  roomBoxes().forEach(b => b.addEventListener('change', sync));
  sync();
  </script>

<?php else:
  $all = array_merge(...array_map(fn($k) => $groups[$k]["list"], $selected));
  $allCame = $countCame($all);
  $qs = http_build_query(["id" => $eventId, "rooms" => $selected, "show" => $show, "break" => $pageBreak ? 1 : 0, "pick" => 1]);
?>
  <div class="toolbar">
    <a class="back" href="event_admin.php?id=<?= $eventId ?>">กลับ</a>
    <a class="back" href="event_export_pdf.php?<?= e($qs) ?>">เปลี่ยนชั้น / ห้อง</a>
    <button class="print" onclick="window.print()">พิมพ์ / บันทึกเป็น PDF</button>
  </div>

  <h1><?= e($event["title"]) ?></h1>
  <div class="meta">
    <?= $event["starts_at"] ? e(eventDateText($event["starts_at"])) . " · " : "" ?>
    <?= !empty($event["location_text"]) ? e($event["location_text"]) . " · " : "" ?>
    <?= count($selected) <= 6 ? "ห้อง " . e(implode(", ", $selected)) : count($selected) . " ห้อง" ?>
    · <?= e($showLabel[$show]) ?>
    · พิมพ์เมื่อ <?= e(thaiTimestampText(time())) ?>
  </div>

  <div class="summary">
    <div><b><?= count($all) ?></b>นักเรียน</div>
    <div><b><?= $allCame ?></b>มา</div>
    <?php if ($hasRoster): ?>
      <div><b><?= count($all) - $allCame ?></b>ขาด</div>
      <div><b><?= count($all) ? round($allCame * 100 / count($all)) . "%" : "–" ?></b>อัตราการมา</div>
    <?php endif; ?>
  </div>

  <?php foreach ($selected as $i => $k):
    $list = $groups[$k]["list"];
    $came = $countCame($list);
    $rows = array_values(array_filter($list, fn($p) => $show === "all" || ($show === "present") === ($p["att"] !== null)));
  ?>
    <section class="room-sec <?= $pageBreak && $i > 0 ? "break" : "" ?>">
      <div class="room-title">
        <h2><?= $k === "ไม่ระบุชั้น" ? "ไม่ระบุชั้น" : "ชั้น " . e($k) ?></h2>
        <span>
          <?= count($list) ?> คน · มา <?= $came ?>
          <?php if ($hasRoster): ?> · ขาด <?= count($list) - $came ?> · <?= count($list) ? round($came * 100 / count($list)) : 0 ?>%<?php endif; ?>
        </span>
      </div>
      <table>
        <thead>
          <tr>
            <th class="c">ลำดับ</th>
            <th class="c">เลขที่</th>
            <th>ชื่อ - สกุล</th>
            <th class="c">สถานะ</th>
            <th class="c">เวลาเช็คชื่อ</th>
            <th class="c">วิธี</th>
            <th>ผู้สแกน</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $n => $p): $a = $p["att"]; ?>
            <tr class="<?= $a ? "" : "absent" ?>">
              <td class="c"><?= $n + 1 ?></td>
              <td class="c"><?= e($p["student_no"] ?? "") ?></td>
              <td><?= e($p["display_name"]) ?><?= ($p["school_role"] ?? "") === "council" ? " (สภา)" : "" ?></td>
              <td class="c"><?= $a ? '<span class="st-in">มา</span>' : '<span class="st-out">ขาด</span>' . ($p["joined"] ? '<br><small style="color:#a16207">เข้างาน ไม่ได้เช็คชื่อ</small>' : "") ?></td>
              <td class="c"><?= $a ? e($timeText($a["checked_in_at"])) : "" ?></td>
              <td class="c"><?= $a ? e($methodLabel[$a["method"]] ?? $a["method"]) : "" ?></td>
              <td><?= $a ? e($a["scanner_name"] ?? "") : "" ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$rows): ?>
            <tr><td colspan="7" style="text-align:center;color:#94a3b8"><?= $show === "absent" ? "ไม่มีคนขาด มาครบทั้งห้อง" : "ไม่มีรายชื่อ" ?></td></tr>
          <?php endif; ?>
        </tbody>
      </table>
      <?php if ($pageBreak): ?>
        <div class="sign"><div>ลงชื่อ ......................................................<br>( ...................................................... )<br>ครูที่ปรึกษา / ผู้ตรวจสอบ</div></div>
      <?php endif; ?>
    </section>
  <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
