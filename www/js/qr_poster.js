// Draws a decorated "shopfront" poster with the QR code in the middle onto a
// <canvas>, so shop owners can download a nice PNG to print / post.
// Needs qrcode-generator (window.qrcode) and the Kanit web font on the page.
//
//   QrPoster.render(canvas, {
//     qrText, shopName, title, points, theme, logoSrc, iconSrc
//   }).then(() => canvas.toBlob(...))
(function () {
  "use strict";

  var W = 1080, H = 1440;
  var FONT = "Kanit, 'LINE Seed Sans TH', sans-serif";

  var THEMES = {
    coral: { name: "แดงส้ม",  skyTop: "#FFE4D2", skyBot: "#FFF7F0", stripeA: "#EF4444", stripeB: "#FFFFFF", wall: "#FFF4EA", brick: "#F6DCC7", trim: "#B91C1C", sign: "#7F1D1D", signText: "#FFF7ED", accent: "#F59E0B", qr: "#1F2937" },
    blue:  { name: "ฟ้า",     skyTop: "#D6E6FF", skyBot: "#F2F7FF", stripeA: "#2563EB", stripeB: "#FFFFFF", wall: "#F8FAFC", brick: "#DCE6F5", trim: "#1E40AF", sign: "#1E3A8A", signText: "#F8FAFC", accent: "#FACC15", qr: "#0F172A" },
    mint:  { name: "เขียว",   skyTop: "#D5F5E3", skyBot: "#F2FDF6", stripeA: "#16A34A", stripeB: "#FFFFFF", wall: "#FFFDF3", brick: "#ECE7CF", trim: "#166534", sign: "#14532D", signText: "#F0FDF4", accent: "#F97316", qr: "#052E16" },
    cafe:  { name: "คาเฟ่",   skyTop: "#FDEFC8", skyBot: "#FFFBEF", stripeA: "#92400E", stripeB: "#FDE68A", wall: "#FFF8EE", brick: "#F1DFC6", trim: "#78350F", sign: "#451A03", signText: "#FEF3C7", accent: "#DC2626", qr: "#292524" },
    pink:  { name: "ชมพู",    skyTop: "#FBE0EF", skyBot: "#FFF4FA", stripeA: "#DB2777", stripeB: "#FFFFFF", wall: "#FFF8FC", brick: "#F7DCEA", trim: "#9D174D", sign: "#831843", signText: "#FDF2F8", accent: "#8B5CF6", qr: "#1F1023" }
  };

  // ── helpers ─────────────────────────────────────────────
  function rr(ctx, x, y, w, h, r) {
    r = Math.min(r, w / 2, h / 2);
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + w, y, x + w, y + h, r);
    ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r);
    ctx.arcTo(x, y, x + w, y, r);
    ctx.closePath();
  }

  function loadImg(src) {
    return new Promise(function (resolve) {
      if (!src) return resolve(null);
      var img = new Image();
      img.onload = function () { resolve(img); };
      img.onerror = function () { resolve(null); };
      img.src = src;
    });
  }

  function fontsReady() {
    if (!document.fonts || !document.fonts.load) return Promise.resolve();
    var loads = ["400 30px Kanit", "600 30px Kanit", "700 30px Kanit"].map(function (f) {
      return document.fonts.load(f, "ก").catch(function () {});
    });
    var timeout = new Promise(function (r) { setTimeout(r, 2500); });
    return Promise.race([Promise.all(loads), timeout]);
  }

  // Largest font size (<= max) that fits maxW; ellipsis if even min doesn't fit.
  function fitText(ctx, text, weight, max, min, maxW) {
    for (var s = max; s >= min; s -= 2) {
      ctx.font = weight + " " + s + "px " + FONT;
      if (ctx.measureText(text).width <= maxW) return text;
    }
    var t = text;
    while (t.length > 1 && ctx.measureText(t + "…").width > maxW) t = t.slice(0, -1);
    return t + "…";
  }

  // Wrap into at most maxLines lines. Thai has no spaces between words, so split
  // with Intl.Segmenter (word level) when the browser has it, else per character
  // (keeping vowels/tone marks with their base consonant).
  function tokenize(text) {
    if (window.Intl && Intl.Segmenter) {
      var seg = new Intl.Segmenter("th", { granularity: "word" });
      return Array.from(seg.segment(text), function (s) { return s.segment; });
    }
    var out = [], combining = /[ัิ-ฺ็-๎]/;
    Array.from(text).forEach(function (ch) {
      if (out.length && combining.test(ch)) out[out.length - 1] += ch; else out.push(ch);
    });
    return out;
  }

  function wrapText(ctx, text, maxW, maxLines) {
    var tokens = tokenize(text);
    var lines = [], cur = "", truncated = false;
    for (var i = 0; i < tokens.length; i++) {
      var test = cur + tokens[i];
      if (ctx.measureText(test).width <= maxW || !cur) { cur = test; continue; }
      lines.push(cur.trim());
      cur = tokens[i].replace(/^\s+/, "");
      if (lines.length === maxLines) { truncated = true; break; }
    }
    if (!truncated && cur) lines.push(cur.trim());
    if (lines.length > maxLines) { lines.length = maxLines; truncated = true; }
    // a single token wider than the line, or text left over → ellipsis
    for (var j = 0; j < lines.length; j++) {
      var isLast = j === lines.length - 1;
      var ln = lines[j];
      if (ctx.measureText(ln).width <= maxW && !(isLast && truncated)) continue;
      while (ln.length > 1 && ctx.measureText(ln + "…").width > maxW) ln = ln.slice(0, -1);
      lines[j] = ln + "…";
    }
    return lines;
  }

  // ── QR ──────────────────────────────────────────────────
  function makeQr(text) {
    if (typeof window.qrcode !== "function") return null;
    var qr = window.qrcode(0, "H");
    qr.addData(text, "Byte");
    qr.make();
    return qr;
  }

  function drawQr(ctx, qr, x, y, size, color) {
    var n = qr.getModuleCount();
    var cell = size / n;
    var P = function (i) { return Math.round(i * cell); };
    var isFinder = function (r, c) {
      return (r < 7 && c < 7) || (r < 7 && c >= n - 7) || (r >= n - 7 && c < 7);
    };
    ctx.fillStyle = color;
    for (var r = 0; r < n; r++) {
      for (var c = 0; c < n; c++) {
        if (!qr.isDark(r, c) || isFinder(r, c)) continue;
        var px = x + P(c), py = y + P(r);
        var w = P(c + 1) - P(c), h = P(r + 1) - P(r);
        rr(ctx, px, py, w, h, cell * 0.28);
        ctx.fill();
      }
    }
    // Rounded finder "eyes"
    [[0, 0], [0, n - 7], [n - 7, 0]].forEach(function (rc) {
      var fx = x + P(rc[1]), fy = y + P(rc[0]);
      var s7 = P(rc[1] + 7) - P(rc[1]);
      ctx.fillStyle = color;
      rr(ctx, fx, fy, s7, s7, cell * 1.8); ctx.fill();
      ctx.fillStyle = "#FFFFFF";
      rr(ctx, fx + cell, fy + cell, s7 - cell * 2, s7 - cell * 2, cell * 1.2); ctx.fill();
      ctx.fillStyle = color;
      rr(ctx, fx + cell * 2, fy + cell * 2, s7 - cell * 4, s7 - cell * 4, cell * 0.9); ctx.fill();
    });
  }

  // ── scene pieces ────────────────────────────────────────
  function drawSky(ctx, t) {
    var g = ctx.createLinearGradient(0, 0, 0, H);
    g.addColorStop(0, t.skyTop);
    g.addColorStop(1, t.skyBot);
    ctx.fillStyle = g;
    ctx.fillRect(0, 0, W, H);

    // sun
    ctx.save();
    ctx.globalAlpha = 0.35;
    ctx.fillStyle = t.accent;
    ctx.beginPath(); ctx.arc(930, 150, 110, 0, Math.PI * 2); ctx.fill();
    ctx.globalAlpha = 0.18;
    ctx.beginPath(); ctx.arc(930, 150, 160, 0, Math.PI * 2); ctx.fill();
    ctx.restore();

    // clouds
    cloud(ctx, 140, 150, 1);
    cloud(ctx, 860, 250, 0.7);

    // confetti dots
    var dots = [[70, 380, 9], [1020, 420, 7], [60, 760, 6], [1030, 860, 9], [985, 560, 5], [95, 600, 5]];
    dots.forEach(function (d, i) {
      ctx.fillStyle = i % 2 ? t.stripeA : t.accent;
      ctx.globalAlpha = 0.55;
      ctx.beginPath(); ctx.arc(d[0], d[1], d[2], 0, Math.PI * 2); ctx.fill();
    });
    ctx.globalAlpha = 1;
  }

  function cloud(ctx, x, y, s) {
    ctx.save();
    ctx.fillStyle = "rgba(255,255,255,.85)";
    ctx.beginPath();
    ctx.arc(x, y, 38 * s, 0, Math.PI * 2);
    ctx.arc(x + 45 * s, y - 22 * s, 48 * s, 0, Math.PI * 2);
    ctx.arc(x + 100 * s, y, 40 * s, 0, Math.PI * 2);
    ctx.fill();
    rr(ctx, x - 10 * s, y - 4 * s, 130 * s, 42 * s, 21 * s); ctx.fill();
    ctx.restore();
  }

  function drawBrand(ctx, t, logo) {
    // The logo image already reads "ล่าพิกัด", so show it alone; text only as fallback.
    var label = "ล่าพิกัด.com";
    var lh = 46, lw = 0, h = 66, y = 34;
    ctx.font = "600 30px " + FONT;
    if (logo) lw = Math.round(lh * logo.width / logo.height);
    var w = (logo ? lw : ctx.measureText(label).width) + 60;
    var x = (W - w) / 2;
    ctx.save();
    ctx.shadowColor = "rgba(15,23,42,.10)"; ctx.shadowBlur = 18; ctx.shadowOffsetY = 4;
    ctx.fillStyle = "rgba(255,255,255,.94)";
    rr(ctx, x, y, w, h, h / 2); ctx.fill();
    ctx.restore();
    if (logo) {
      ctx.drawImage(logo, x + 30, y + (h - lh) / 2, lw, lh);
    } else {
      ctx.fillStyle = t.trim;
      ctx.textAlign = "center"; ctx.textBaseline = "middle";
      ctx.fillText(label, W / 2, y + h / 2 + 1);
    }
  }

  function drawSign(ctx, t, shopName) {
    var x = 200, y = 128, w = 680, h = 140;
    // posts holding the sign onto the roof
    ctx.fillStyle = t.trim;
    ctx.fillRect(x + 90, y + h - 4, 16, 44);
    ctx.fillRect(x + w - 106, y + h - 4, 16, 44);

    ctx.save();
    ctx.shadowColor = "rgba(0,0,0,.18)"; ctx.shadowBlur = 20; ctx.shadowOffsetY = 8;
    ctx.fillStyle = t.sign;
    rr(ctx, x, y, w, h, 28); ctx.fill();
    ctx.restore();
    ctx.strokeStyle = t.accent; ctx.lineWidth = 5;
    rr(ctx, x + 12, y + 12, w - 24, h - 24, 20); ctx.stroke();

    // little bulbs around the frame
    ctx.fillStyle = "#FFF7D6";
    for (var i = 0; i < 9; i++) {
      var bx = x + 50 + i * ((w - 100) / 8);
      ctx.beginPath(); ctx.arc(bx, y + 12, 5, 0, Math.PI * 2); ctx.fill();
      ctx.beginPath(); ctx.arc(bx, y + h - 12, 5, 0, Math.PI * 2); ctx.fill();
    }

    var txt = fitText(ctx, shopName, "700", 66, 34, w - 110);
    ctx.fillStyle = t.signText;
    ctx.textAlign = "center"; ctx.textBaseline = "middle";
    ctx.fillText(txt, x + w / 2, y + h / 2 + 3);
  }

  function drawBuilding(ctx, t) {
    var x0 = 110, x1 = 970, top = 300, bottom = 1300;
    // roof / cornice
    ctx.fillStyle = t.trim;
    rr(ctx, x0 - 24, top, (x1 - x0) + 48, 48, 14); ctx.fill();
    // wall
    ctx.fillStyle = t.wall;
    ctx.fillRect(x0, top + 40, x1 - x0, bottom - top - 40);
    // brick texture
    ctx.save();
    ctx.beginPath(); ctx.rect(x0, top + 40, x1 - x0, bottom - top - 40); ctx.clip();
    ctx.strokeStyle = t.brick; ctx.lineWidth = 3;
    var row = 0;
    for (var y = top + 60; y < bottom; y += 44, row++) {
      ctx.beginPath(); ctx.moveTo(x0, y); ctx.lineTo(x1, y); ctx.stroke();
      for (var x = x0 + (row % 2 ? 45 : 0); x < x1; x += 90) {
        ctx.beginPath(); ctx.moveTo(x, y); ctx.lineTo(x, y + 44); ctx.stroke();
      }
    }
    ctx.restore();
    // side pillars
    ctx.fillStyle = t.trim;
    ctx.globalAlpha = 0.9;
    ctx.fillRect(x0, top + 40, 22, bottom - top - 40);
    ctx.fillRect(x1 - 22, top + 40, 22, bottom - top - 40);
    ctx.globalAlpha = 1;
    // base
    ctx.fillStyle = t.trim;
    ctx.fillRect(x0 - 10, bottom - 26, (x1 - x0) + 20, 26);
  }

  function drawAwning(ctx, t) {
    var top = 348, bot = 470, xt0 = 120, xt1 = 960, xb0 = 84, xb1 = 996;
    var n = 10;
    // shadow under awning
    var sg = ctx.createLinearGradient(0, bot, 0, bot + 70);
    sg.addColorStop(0, "rgba(0,0,0,.14)"); sg.addColorStop(1, "rgba(0,0,0,0)");
    ctx.fillStyle = sg; ctx.fillRect(110, bot, 860, 70);

    for (var i = 0; i < n; i++) {
      var a = i / n, b = (i + 1) / n;
      var tx0 = xt0 + (xt1 - xt0) * a, tx1 = xt0 + (xt1 - xt0) * b;
      var bx0 = xb0 + (xb1 - xb0) * a, bx1 = xb0 + (xb1 - xb0) * b;
      ctx.fillStyle = i % 2 ? t.stripeB : t.stripeA;
      ctx.beginPath();
      ctx.moveTo(tx0, top); ctx.lineTo(tx1, top); ctx.lineTo(bx1, bot); ctx.lineTo(bx0, bot);
      ctx.closePath(); ctx.fill();
      // scallop
      var r = (bx1 - bx0) / 2;
      ctx.beginPath(); ctx.arc(bx0 + r, bot, r, 0, Math.PI); ctx.fill();
    }
    // outline the scallops lightly so white stripes read on light walls
    ctx.strokeStyle = "rgba(0,0,0,.08)"; ctx.lineWidth = 2;
    for (var j = 0; j < n; j++) {
      var bx0b = xb0 + (xb1 - xb0) * (j / n), r2 = (xb1 - xb0) / n / 2;
      ctx.beginPath(); ctx.arc(bx0b + r2, bot, r2, 0, Math.PI); ctx.stroke();
    }
    // valance bar
    ctx.fillStyle = t.trim;
    rr(ctx, xt0 - 6, top - 6, (xt1 - xt0) + 12, 18, 9); ctx.fill();
  }

  function drawWindow(ctx, t, x, y, w, h) {
    // frame
    ctx.fillStyle = t.trim;
    rr(ctx, x - 10, y - 10, w + 20, h + 20, 16); ctx.fill();
    // glass
    var g = ctx.createLinearGradient(x, y, x + w, y + h);
    g.addColorStop(0, "#E0F2FE"); g.addColorStop(1, "#A5D8F5");
    ctx.fillStyle = g;
    rr(ctx, x, y, w, h, 10); ctx.fill();
    // glare
    ctx.save();
    rr(ctx, x, y, w, h, 10); ctx.clip();
    ctx.fillStyle = "rgba(255,255,255,.55)";
    ctx.beginPath();
    ctx.moveTo(x + w * 0.15, y + h); ctx.lineTo(x + w * 0.45, y + h);
    ctx.lineTo(x + w * 1.05, y); ctx.lineTo(x + w * 0.75, y); ctx.closePath(); ctx.fill();
    ctx.restore();
    // cross bars
    ctx.fillStyle = t.trim;
    ctx.fillRect(x + w / 2 - 5, y, 10, h);
    ctx.fillRect(x, y + h * 0.45 - 5, w, 10);
    // flower box
    ctx.fillStyle = t.accent;
    rr(ctx, x - 16, y + h + 14, w + 32, 40, 10); ctx.fill();
    var cols = [t.stripeA, "#FFFFFF", t.accent, t.stripeA, "#FFFFFF"];
    for (var i = 0; i < 5; i++) {
      var fx = x - 4 + i * ((w + 8) / 4);
      ctx.fillStyle = "#22A35A";
      ctx.beginPath(); ctx.ellipse(fx, y + h + 12, 16, 10, 0, 0, Math.PI * 2); ctx.fill();
      ctx.fillStyle = cols[i];
      ctx.beginPath(); ctx.arc(fx, y + h + 2, 9, 0, Math.PI * 2); ctx.fill();
      ctx.fillStyle = "#FDE047";
      ctx.beginPath(); ctx.arc(fx, y + h + 2, 3.5, 0, Math.PI * 2); ctx.fill();
    }
  }

  function drawGround(ctx) {
    var top = 1300;
    ctx.fillStyle = "#D9D4CE";
    ctx.fillRect(0, top, W, H - top);
    ctx.fillStyle = "#C9C2BA";
    ctx.fillRect(0, top, W, 10);
    ctx.strokeStyle = "#C9C2BA"; ctx.lineWidth = 3;
    for (var x = -40; x < W + 80; x += 120) {
      ctx.beginPath(); ctx.moveTo(x, top + 10); ctx.lineTo(x - 40, H); ctx.stroke();
    }
    ctx.beginPath(); ctx.moveTo(0, top + 70); ctx.lineTo(W, top + 70); ctx.stroke();
  }

  function drawPlant(ctx, t, cx, baseY, flip) {
    // leaves
    var greens = ["#15803D", "#22A35A", "#4ADE80"];
    var blobs = [[-38, -120, 46], [30, -140, 50], [0, -190, 44], [-10, -100, 40], [42, -95, 36]];
    blobs.forEach(function (b, i) {
      ctx.fillStyle = greens[i % 3];
      ctx.beginPath(); ctx.arc(cx + b[0] * flip, baseY + b[1], b[2], 0, Math.PI * 2); ctx.fill();
    });
    // pot
    ctx.fillStyle = t.stripeA;
    ctx.beginPath();
    ctx.moveTo(cx - 62, baseY - 78); ctx.lineTo(cx + 62, baseY - 78);
    ctx.lineTo(cx + 48, baseY + 12); ctx.lineTo(cx - 48, baseY + 12);
    ctx.closePath(); ctx.fill();
    ctx.fillStyle = t.trim;
    rr(ctx, cx - 70, baseY - 90, 140, 24, 8); ctx.fill();
  }

  function drawQrCard(ctx, t, qr, icon, fallbackImg, tabLabel) {
    var cw = 450, cx = (W - cw) / 2, cy = 550;
    ctx.save();
    ctx.shadowColor = "rgba(15,23,42,.22)"; ctx.shadowBlur = 40; ctx.shadowOffsetY = 14;
    ctx.fillStyle = "#FFFFFF";
    rr(ctx, cx, cy, cw, cw, 36); ctx.fill();
    ctx.restore();
    ctx.strokeStyle = t.accent; ctx.lineWidth = 6;
    rr(ctx, cx + 10, cy + 10, cw - 20, cw - 20, 28); ctx.stroke();

    var pad = 44, qs = cw - pad * 2;
    if (qr) {
      drawQr(ctx, qr, cx + pad, cy + pad, qs, t.qr);
      if (icon) {
        var is = Math.round(qs * 0.2);
        var ix = cx + pad + (qs - is) / 2, iy = cy + pad + (qs - is) / 2;
        ctx.fillStyle = "#FFFFFF";
        rr(ctx, ix - 8, iy - 8, is + 16, is + 16, 18); ctx.fill();
        var ih = is, iw = Math.round(is * icon.width / icon.height);
        if (iw > is) { iw = is; ih = Math.round(is * icon.height / icon.width); }
        ctx.drawImage(icon, ix + (is - iw) / 2, iy + (is - ih) / 2, iw, ih);
      }
    } else if (fallbackImg) {
      ctx.drawImage(fallbackImg, cx + pad, cy + pad, qs, qs);
    }

    // "scan me" tab on top of the card
    var label = tabLabel || "สแกนรับแต้ม";
    ctx.font = "600 30px " + FONT;
    var lw = ctx.measureText(label).width + 50;
    ctx.fillStyle = t.sign;
    rr(ctx, (W - lw) / 2, cy - 26, lw, 52, 26); ctx.fill();
    ctx.fillStyle = t.signText;
    ctx.textAlign = "center"; ctx.textBaseline = "middle";
    ctx.fillText(label, W / 2, cy + 1);
    return cy + cw;
  }

  function drawInfo(ctx, t, startY, points, title, hint) {
    // points ribbon
    var y = startY + 26;
    var ptxt = "+" + points + " คะแนน";
    ctx.font = "700 44px " + FONT;
    var pw = ctx.measureText(ptxt).width + 80, ph = 70, px = (W - pw) / 2;
    // ribbon tails
    ctx.fillStyle = t.trim;
    ctx.beginPath();
    ctx.moveTo(px - 30, y + 14); ctx.lineTo(px + 20, y + 14); ctx.lineTo(px + 20, y + ph + 10);
    ctx.lineTo(px - 30, y + ph + 10); ctx.lineTo(px - 12, y + (ph + 24) / 2); ctx.closePath(); ctx.fill();
    ctx.beginPath();
    ctx.moveTo(px + pw + 30, y + 14); ctx.lineTo(px + pw - 20, y + 14); ctx.lineTo(px + pw - 20, y + ph + 10);
    ctx.lineTo(px + pw + 30, y + ph + 10); ctx.lineTo(px + pw + 12, y + (ph + 24) / 2); ctx.closePath(); ctx.fill();
    ctx.fillStyle = t.accent;
    rr(ctx, px, y, pw, ph, 16); ctx.fill();
    ctx.fillStyle = "#FFFFFF";
    ctx.textAlign = "center"; ctx.textBaseline = "middle";
    ctx.save();
    ctx.shadowColor = "rgba(0,0,0,.25)"; ctx.shadowBlur = 4; ctx.shadowOffsetY = 2;
    ctx.fillText(ptxt, W / 2, y + ph / 2 + 2);
    ctx.restore();

    // quest title (max 2 lines)
    y += ph + 42;
    if (title) {
      ctx.font = "600 34px " + FONT;
      ctx.fillStyle = t.sign;
      var lines = wrapText(ctx, title, 640, 2);
      lines.forEach(function (ln, i) { ctx.fillText(ln, W / 2, y + i * 44); });
      y += (lines.length - 1) * 44 + 46;
    }

    ctx.font = "400 26px " + FONT;
    ctx.fillStyle = "#64748B";
    ctx.fillText(hint || "เปิดกล้องมือถือหรือแอปล่าพิกัด แล้วสแกนได้เลย", W / 2, Math.min(y, 1250));
  }

  function drawFooter(ctx) {
    ctx.font = "500 28px " + FONT;
    ctx.fillStyle = "#57534E";
    ctx.textAlign = "center"; ctx.textBaseline = "middle";
    ctx.fillText("ล่าพิกัด.com · เที่ยว สะสมแต้ม แลกรางวัล", W / 2, 1400);
  }

  // ── public ──────────────────────────────────────────────
  function render(canvas, opt) {
    var t = THEMES[opt.theme] || THEMES.blue;
    canvas.width = W; canvas.height = H;
    var ctx = canvas.getContext("2d");
    var qr = null;
    try { qr = makeQr(opt.qrText); } catch (e) { qr = null; }

    return Promise.all([
      fontsReady(),
      loadImg(opt.logoSrc),
      loadImg(opt.iconSrc),
      qr ? Promise.resolve(null) : loadImgCors(opt.fallbackQrSrc)
    ]).then(function (res) {
      var logo = res[1], icon = res[2], fallbackImg = res[3];
      ctx.clearRect(0, 0, W, H);
      drawSky(ctx, t);
      drawGround(ctx);
      drawBuilding(ctx, t);
      drawAwning(ctx, t);
      drawWindow(ctx, t, 152, 600, 120, 330);
      drawWindow(ctx, t, 808, 600, 120, 330);
      drawSign(ctx, t, opt.shopName || "");
      drawBrand(ctx, t, logo);
      var after = drawQrCard(ctx, t, qr, icon, fallbackImg, opt.tabLabel);
      drawInfo(ctx, t, after, opt.points, opt.title || "", opt.hint);
      drawPlant(ctx, t, 92, 1330, 1);
      drawPlant(ctx, t, 988, 1330, -1);
      drawFooter(ctx);
    });
  }

  function loadImgCors(src) {
    return new Promise(function (resolve) {
      if (!src) return resolve(null);
      var img = new Image();
      img.crossOrigin = "anonymous";
      img.onload = function () { resolve(img); };
      img.onerror = function () { resolve(null); };
      img.src = src;
    });
  }

  // Plain QR (white background, quiet zone) for people who only want the code.
  function renderPlain(canvas, text, color) {
    var qr = makeQr(text);
    if (!qr) return false;
    var size = 1000, pad = 80;
    canvas.width = size; canvas.height = size;
    var ctx = canvas.getContext("2d");
    ctx.fillStyle = "#FFFFFF"; ctx.fillRect(0, 0, size, size);
    drawQr(ctx, qr, pad, pad, size - pad * 2, color || "#0F172A");
    return true;
  }

  // Pick a theme from the place category, else spread shops across themes by id.
  function pickTheme(category, id) {
    category = category || "";
    if (/คาเฟ่|กาแฟ|cafe|coffee|เบเกอรี่|ขนม/i.test(category)) return "cafe";
    if (/^ร้านอาหาร$/.test(category)) return "coral";
    if (/ของฝาก/.test(category)) return "pink";
    var keys = Object.keys(THEMES);
    return keys[Math.abs(parseInt(id, 10) || 0) % keys.length];
  }

  // Wires up a page that has the standard poster markup (see includes/qr_poster_ui.php):
  // #posterCanvas, #posterLoading, #themeRow, #btnDownload, #btnPrint, #btnPlain, #posterPrintImg
  // data: { qrText, shopName, title, points, category, placeId, fileBase, fallbackQrSrc, tabLabel, hint }
  function mount(data) {
    var $ = function (id) { return document.getElementById(id); };
    var canvas = $("posterCanvas"), loading = $("posterLoading"), row = $("themeRow");
    if (!canvas) return;
    var storeKey = "qrPosterTheme:" + data.placeId; // shared by all QR posters of the shop
    var theme;
    try { theme = localStorage.getItem(storeKey); } catch (e) {}
    if (!theme || !THEMES[theme]) theme = pickTheme(data.category, data.placeId);

    function draw() {
      if (loading) loading.style.display = "flex";
      return render(canvas, {
        qrText: data.qrText, shopName: data.shopName, title: data.title, points: data.points,
        tabLabel: data.tabLabel, hint: data.hint, theme: theme,
        logoSrc: "assets/images/logo.png", iconSrc: "assets/images/favicon.png",
        fallbackQrSrc: data.fallbackQrSrc
      }).then(function () { if (loading) loading.style.display = "none"; });
    }

    if (row) Object.keys(THEMES).forEach(function (key) {
      var t = THEMES[key];
      var b = document.createElement("button");
      b.type = "button";
      b.className = "theme-chip" + (key === theme ? " active" : "");
      b.title = t.name;
      b.setAttribute("aria-label", "ธีม" + t.name);
      b.style.background = "linear-gradient(135deg," + t.stripeA + " 50%," + t.accent + " 50%)";
      b.onclick = function () {
        theme = key;
        try { localStorage.setItem(storeKey, key); } catch (e) {}
        row.querySelectorAll(".theme-chip").forEach(function (c) { c.classList.remove("active"); });
        b.classList.add("active");
        draw();
      };
      row.appendChild(b);
    });

    function safeName(s) { return String(s).replace(/[\\/:*?"<>|\s]+/g, "-").slice(0, 60); }
    function failMsg() { alert("ดาวน์โหลดไม่สำเร็จ ลองกดค้างที่รูปแล้วบันทึกแทน"); }

    if ($("btnDownload")) $("btnDownload").onclick = function () {
      try {
        canvas.toBlob(function (blob) {
          if (!blob) return failMsg();
          var a = document.createElement("a");
          a.href = URL.createObjectURL(blob);
          a.download = safeName(data.shopName) + "-" + data.fileBase + ".png";
          document.body.appendChild(a); a.click(); a.remove();
          setTimeout(function () { URL.revokeObjectURL(a.href); }, 4000);
        }, "image/png");
      } catch (e) { failMsg(); }
    };

    if ($("btnPrint")) $("btnPrint").onclick = function () {
      try {
        $("posterPrintImg").src = canvas.toDataURL("image/png");
        setTimeout(function () { window.print(); }, 150);
      } catch (e) { window.print(); }
    };

    // Plain QR made locally (a cross-origin qrserver link can't be force-downloaded)
    var plain = document.createElement("canvas");
    if ($("btnPlain") && renderPlain(plain, data.qrText)) {
      $("btnPlain").onclick = function (ev) {
        ev.preventDefault();
        var a = document.createElement("a");
        a.href = plain.toDataURL("image/png");
        a.download = data.fileBase + ".png";
        document.body.appendChild(a); a.click(); a.remove();
      };
    }

    draw();
  }

  window.QrPoster = { render: render, renderPlain: renderPlain, pickTheme: pickTheme, mount: mount, THEMES: THEMES };
})();
