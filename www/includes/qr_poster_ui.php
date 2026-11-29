<?php
// Decorated QR poster (preview + theme picker + download/print buttons).
// Drawn client-side by js/qr_poster.js. Set before including:
//   $posterData  = [qrText, shopName, title, points, category, placeId, fileBase,
//                   fallbackQrSrc, tabLabel?, hint?]
//   $plainQrHref = fallback link for "ดาวน์โหลดเฉพาะ QR Code" (used if JS can't draw)
?>
<style>
  .poster-wrap { position:relative; width:100%; max-width:420px; margin:14px auto 6px; aspect-ratio:3/4; border-radius:22px; overflow:hidden; background:#e2e8f0; box-shadow:0 12px 30px rgba(15,23,42,.14); }
  .poster-wrap canvas { display:block; width:100%; height:100%; }
  .poster-loading { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; color:#64748b; font-size:14px; }
  .theme-row { display:flex; justify-content:center; align-items:center; gap:10px; flex-wrap:wrap; margin:14px 0 4px; }
  .theme-row span { font-size:13px; color:#64748b; margin-right:2px; }
  .theme-chip { width:36px; height:36px; border-radius:50%; border:3px solid #fff; cursor:pointer; box-shadow:0 0 0 1px #cbd5e1; padding:0; }
  .theme-chip.active { box-shadow:0 0 0 3px #0f172a; }
  .poster-actions { display:flex; flex-direction:column; gap:10px; max-width:420px; margin:14px auto 0; }
  .poster-actions .pbtn { display:block; width:100%; box-sizing:border-box; text-align:center; border:none; cursor:pointer; font-family:inherit; font-size:15px; font-weight:600; border-radius:14px; padding:13px 16px; text-decoration:none; }
  .poster-actions .pbtn.main { background:#2563eb; color:#fff; }
  .poster-actions .pbtn.soft { background:#eff6ff; color:#2563eb; }
  #posterPrint { display:none; }
  @media print {
    body * { visibility:hidden; }
    #posterPrint, #posterPrint * { visibility:visible; }
    #posterPrint { position:fixed; inset:0; display:flex !important; align-items:center; justify-content:center; }
    #posterPrint img { max-width:100%; max-height:100%; }
    @page { size:A5; margin:8mm; }
  }
</style>

<div class="poster-wrap">
  <canvas id="posterCanvas" width="1080" height="1440" aria-label="โปสเตอร์ QR ของร้าน"></canvas>
  <div class="poster-loading" id="posterLoading">กำลังสร้างโปสเตอร์…</div>
</div>

<div class="theme-row" id="themeRow"><span>สีธีม</span></div>

<div class="poster-actions">
  <button type="button" class="pbtn main" id="btnDownload">ดาวน์โหลดโปสเตอร์ QR (PNG)</button>
  <button type="button" class="pbtn soft" id="btnPrint">พิมพ์โปสเตอร์</button>
  <a class="pbtn soft" id="btnPlain" href="<?= e($plainQrHref) ?>" download="<?= e($posterData["fileBase"]) ?>.png">ดาวน์โหลดเฉพาะ QR Code</a>
</div>

<div id="posterPrint"><img id="posterPrintImg" alt=""></div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js"></script>
<script src="js/qr_poster.js?v=3"></script>
<script>
  QrPoster.mount(<?= json_encode($posterData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
</script>
