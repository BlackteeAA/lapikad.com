<?php
// Privacy & cookie policy popup.
//  - First visit: a small cookie notice at the bottom of the screen ("รับทราบ" hides it).
//  - Full policy modal: open from any element with [data-open-privacy] or openPrivacy().
// Include once near the end of <body>. Self-contained (styles + markup + script).
if (defined("PRIVACY_POPUP_INCLUDED")) return;
define("PRIVACY_POPUP_INCLUDED", true);
?>
<style>
  .pp-notice {
    position: fixed; left: 50%; bottom: 16px; z-index: 1100;
    transform: translate(-50%, 140%); opacity: 0;
    width: min(560px, calc(100% - 32px));
    background: #fff; color: #111827;
    border: 1px solid #e2e8f0; border-radius: 18px;
    box-shadow: 0 12px 40px rgba(15, 23, 42, .18);
    padding: 16px 18px;
    font-family: 'Kanit', sans-serif; font-size: 14px; line-height: 1.55;
    display: flex; gap: 14px; align-items: flex-start;
    transition: transform .35s ease, opacity .35s ease;
  }
  .pp-notice.pp-show { transform: translate(-50%, 0); opacity: 1; }
  .pp-notice.pp-above-nav { bottom: 100px; }
  .pp-notice-icon {
    flex-shrink: 0; width: 40px; height: 40px; border-radius: 12px;
    background: #eff6ff; display: grid; place-items: center; font-size: 22px;
  }
  .pp-notice-body { flex: 1; min-width: 0; }
  .pp-notice-body b { display: block; font-size: 15px; font-weight: 600; margin-bottom: 2px; }
  .pp-notice-body p { margin: 0; color: #475569; }
  .pp-notice-actions { display: flex; gap: 8px; margin-top: 12px; flex-wrap: wrap; }

  .pp-btn {
    font-family: inherit; font-size: 14px; font-weight: 500;
    border-radius: 12px; padding: 8px 16px; cursor: pointer;
    border: 1px solid transparent; transition: opacity .2s, background .2s;
  }
  .pp-btn-primary { background: linear-gradient(135deg, #2563eb, #3b82f6); color: #fff; }
  .pp-btn-primary:hover { opacity: .9; }
  .pp-btn-ghost { background: #fff; color: #2563eb; border-color: #bfdbfe; }
  .pp-btn-ghost:hover { background: #eff6ff; }

  .pp-overlay {
    position: fixed; inset: 0; z-index: 1200;
    background: rgba(15, 23, 42, .55);
    display: flex; align-items: center; justify-content: center;
    padding: 16px;
    opacity: 0; visibility: hidden; transition: opacity .25s, visibility .25s;
  }
  .pp-overlay.pp-open { opacity: 1; visibility: visible; }
  .pp-modal {
    width: min(640px, 100%); max-height: min(86vh, 760px);
    background: #fff; color: #111827; border-radius: 22px;
    box-shadow: 0 24px 60px rgba(15, 23, 42, .3);
    display: flex; flex-direction: column; overflow: hidden;
    font-family: 'Kanit', sans-serif; font-size: 14px; line-height: 1.65;
    transform: translateY(16px) scale(.98); transition: transform .25s;
  }
  .pp-overlay.pp-open .pp-modal { transform: none; }
  .pp-head {
    padding: 18px 20px 0; display: flex; align-items: center; gap: 12px;
  }
  .pp-head h2 { margin: 0; font-size: 19px; font-weight: 600; flex: 1; }
  .pp-close {
    width: 36px; height: 36px; border-radius: 50%; border: none;
    background: #f1f5f9; color: #475569; font-size: 20px; line-height: 1;
    cursor: pointer; flex-shrink: 0;
  }
  .pp-close:hover { background: #e2e8f0; }
  .pp-tabs { display: flex; gap: 6px; padding: 14px 20px 0; border-bottom: 1px solid #e2e8f0; }
  .pp-tab {
    font-family: inherit; font-size: 14px; font-weight: 500;
    background: none; border: none; cursor: pointer;
    padding: 8px 12px 10px; color: #64748b;
    border-bottom: 3px solid transparent; margin-bottom: -1px;
  }
  .pp-tab.pp-active { color: #2563eb; border-bottom-color: #2563eb; }
  .pp-body { padding: 16px 20px 8px; overflow-y: auto; -webkit-overflow-scrolling: touch; }
  .pp-panel { display: none; }
  .pp-panel.pp-active { display: block; }
  .pp-body h3 { font-size: 15px; font-weight: 600; margin: 16px 0 6px; color: #0f172a; }
  .pp-body h3:first-child { margin-top: 0; }
  .pp-body p, .pp-body ul { margin: 0 0 8px; color: #334155; }
  .pp-body ul { padding-left: 20px; }
  .pp-body li { margin-bottom: 4px; }
  .pp-meta { font-size: 12.5px; color: #64748b; margin-bottom: 12px !important; }
  .pp-table { width: 100%; border-collapse: collapse; margin: 6px 0 12px; font-size: 13px; }
  .pp-table th, .pp-table td { border: 1px solid #e2e8f0; padding: 8px; text-align: left; vertical-align: top; }
  .pp-table th { background: #f8fafc; font-weight: 600; }
  .pp-table code { font-size: 12px; background: #f1f5f9; padding: 1px 5px; border-radius: 6px; word-break: break-all; }
  .pp-badge { display: inline-block; font-size: 11.5px; padding: 1px 8px; border-radius: 999px; background: #dcfce7; color: #166534; white-space: nowrap; }
  .pp-highlight { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 14px; padding: 10px 14px; margin-bottom: 12px; color: #166534; }
  .pp-foot { padding: 12px 20px 18px; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; }
  .pp-link { color: #2563eb; text-decoration: underline; cursor: pointer; background: none; border: none; font: inherit; padding: 0; }

  @media (max-width: 520px) {
    .pp-notice { flex-direction: column; gap: 8px; }
    .pp-notice-icon { display: none; }
    .pp-overlay { padding: 0; align-items: flex-end; }
    .pp-modal { max-height: 92vh; border-radius: 22px 22px 0 0; }
    .pp-table { font-size: 12px; }
  }
</style>

<!-- Cookie notice (first visit only) -->
<div class="pp-notice" id="pp-notice" role="region" aria-label="แจ้งการใช้คุกกี้" hidden>
  <div class="pp-notice-icon" aria-hidden="true">🍪</div>
  <div class="pp-notice-body">
    <b>เว็บไซต์นี้ใช้คุกกี้เท่าที่จำเป็น</b>
    <p>เราใช้คุกกี้เฉพาะสำหรับการเข้าสู่ระบบและความปลอดภัย ไม่มีคุกกี้โฆษณาหรือติดตามพฤติกรรม</p>
    <div class="pp-notice-actions">
      <button type="button" class="pp-btn pp-btn-primary" id="pp-accept">รับทราบ</button>
      <button type="button" class="pp-btn pp-btn-ghost" data-open-privacy="cookie">อ่านนโยบาย</button>
    </div>
  </div>
</div>

<!-- Full policy modal -->
<div class="pp-overlay" id="pp-overlay" aria-hidden="true">
  <div class="pp-modal" role="dialog" aria-modal="true" aria-labelledby="pp-title">
    <div class="pp-head">
      <h2 id="pp-title">นโยบายความเป็นส่วนตัว</h2>
      <button type="button" class="pp-close" id="pp-close" aria-label="ปิด">&times;</button>
    </div>
    <div class="pp-tabs" role="tablist">
      <button type="button" class="pp-tab pp-active" role="tab" data-pp-tab="privacy">ความเป็นส่วนตัว</button>
      <button type="button" class="pp-tab" role="tab" data-pp-tab="cookie">คุกกี้</button>
    </div>

    <div class="pp-body">
      <!-- Privacy policy -->
      <section class="pp-panel pp-active" data-pp-panel="privacy" role="tabpanel">
        <p class="pp-meta">มีผลตั้งแต่ 29 พฤศจิกายน 2569 · ล่าพิกัด.com</p>
        <div class="pp-highlight">เราเก็บข้อมูลเท่าที่จำเป็นต่อการใช้งาน ไม่ขายและไม่เปิดเผยข้อมูลส่วนบุคคลให้บุคคลภายนอกเพื่อการตลาด</div>

        <h3>1. ข้อมูลที่เราเก็บ</h3>
        <ul>
          <li><b>ข้อมูลบัญชี:</b> ชื่อผู้ใช้ อีเมล และรหัสผ่าน (เก็บเป็นค่าเข้ารหัสแบบ bcrypt ไม่มีใครเห็นรหัสผ่านจริง รวมถึงผู้ดูแลระบบ)</li>
          <li><b>ข้อมูลนักเรียน:</b> ชื่อ-นามสกุล ห้อง และเลขที่ ใช้สำหรับเช็กชื่อเข้าร่วมกิจกรรมของโรงเรียนเท่านั้น</li>
          <li><b>ข้อมูลร้านค้า:</b> ชื่อร้าน ช่องทางติดต่อ (โทรศัพท์ LINE Facebook อีเมล) เวลาเปิด-ปิด และพิกัดร้าน ซึ่งร้านค้าให้ไว้เพื่อแสดงต่อสาธารณะ</li>
          <li><b>ข้อมูลการใช้งาน:</b> ภารกิจที่ทำ คะแนน การเช็คอินร้านค้าและกิจกรรม รวมถึงโพสต์และความคิดเห็นในชุมชน</li>
        </ul>

        <h3>2. ตำแหน่งที่ตั้ง (GPS)</h3>
        <p>เบราว์เซอร์จะขออนุญาตก่อนทุกครั้ง ตำแหน่งของคุณใช้เพื่อคำนวณระยะทางไปยังสถานที่และแนะนำภารกิจใกล้ตัว ณ ขณะนั้นเท่านั้น <b>เราไม่บันทึกตำแหน่งของผู้ใช้ลงฐานข้อมูล</b> และคุณปฏิเสธได้โดยยังใช้งานส่วนอื่นได้ตามปกติ</p>

        <h3>3. วัตถุประสงค์การใช้ข้อมูล</h3>
        <ul>
          <li>ยืนยันตัวตนและดูแลความปลอดภัยของบัญชี</li>
          <li>ให้บริการภารกิจ คะแนน รางวัล และการเช็คอิน</li>
          <li>ให้โรงเรียนบันทึกการเข้าร่วมกิจกรรมของนักเรียน</li>
          <li>ส่งอีเมลรีเซ็ตรหัสผ่านเมื่อคุณร้องขอ (ลิงก์มีอายุ 1 ชั่วโมง)</li>
        </ul>

        <h3>4. ใครเข้าถึงข้อมูลได้บ้าง</h3>
        <p>ระบบแบ่งสิทธิ์ตามบทบาท ผู้ใช้เห็นข้อมูลของตนเอง ครูและสภานักเรียนเห็นข้อมูลสมาชิกในโรงเรียนของตน ร้านค้าเห็นเฉพาะข้อมูลคะแนนลูกค้าที่เช็คอินร้านตน และผู้ดูแลระบบเข้าถึงได้เพื่อดูแลระบบเท่านั้น</p>

        <h3>5. บริการภายนอก</h3>
        <p>เว็บไซต์ใช้บริการภายนอกบางส่วน ได้แก่ Google Fonts (ฟอนต์) OpenStreetMap (แผนที่และเส้นทาง) บริการสร้าง QR Code และ AI สำหรับแนะนำภารกิจ บริการเหล่านี้อาจเห็นหมายเลข IP ของอุปกรณ์ตามการทำงานปกติของอินเทอร์เน็ต แต่<b>เราไม่ส่งชื่อ อีเมล หรือรหัสผ่านของคุณให้บริการเหล่านี้</b></p>

        <h3>6. การรักษาความปลอดภัย</h3>
        <ul>
          <li>เข้ารหัสรหัสผ่านและโทเคนการเข้าสู่ระบบด้วยการแฮช</li>
          <li>ป้องกัน SQL Injection ด้วย Prepared Statement และป้องกัน CSRF ด้วยโทเคนในทุกฟอร์ม</li>
          <li>ระงับบัญชีที่ละเมิดข้อกำหนดได้ทันที</li>
        </ul>

        <h3>7. สิทธิของคุณ (ตาม พ.ร.บ.คุ้มครองข้อมูลส่วนบุคคล พ.ศ. 2562)</h3>
        <p>คุณมีสิทธิขอเข้าถึง แก้ไข หรือลบข้อมูลส่วนบุคคลของตน รวมถึงถอนความยินยอมได้ คุณแก้ไขชื่อและรูปโปรไฟล์ได้เองที่หน้าโปรไฟล์ หากต้องการแก้ไขข้อมูลอื่นหรือลบบัญชี โปรดติดต่อผู้ดูแลระบบหรือครูที่ดูแลโรงเรียนของคุณ</p>
      </section>

      <!-- Cookie policy -->
      <section class="pp-panel" data-pp-panel="cookie" role="tabpanel">
        <div class="pp-highlight">เราใช้เฉพาะคุกกี้ที่จำเป็นต่อการทำงานของเว็บไซต์ ไม่มีคุกกี้โฆษณา ไม่มีคุกกี้วิเคราะห์ และไม่มีการติดตามข้ามเว็บไซต์</div>

        <h3>คุกกี้ที่ใช้</h3>
        <table class="pp-table">
          <thead><tr><th>ชื่อ</th><th>หน้าที่</th><th>อายุ</th></tr></thead>
          <tbody>
            <tr>
              <td><code>PHPSESSID</code><br><span class="pp-badge">จำเป็น</span></td>
              <td>จดจำสถานะการเข้าสู่ระบบ และเก็บโทเคนป้องกันการปลอมแปลงคำขอ (CSRF)</td>
              <td>จนปิดเบราว์เซอร์</td>
            </tr>
            <tr>
              <td><code>remember_token</code><br><span class="pp-badge">จำเป็น</span></td>
              <td>ใช้เมื่อคุณเลือก "จดจำการเข้าสู่ระบบ" เพื่อไม่ต้องเข้าสู่ระบบใหม่ ตั้งค่า HttpOnly และ SameSite ไว้ ฐานข้อมูลเก็บเฉพาะค่าแฮช และเปลี่ยนค่าใหม่ทุกครั้งที่ใช้</td>
              <td>30 วัน</td>
            </tr>
          </tbody>
        </table>

        <h3>ข้อมูลที่เก็บในเครื่องของคุณ (Local Storage)</h3>
        <p>ใช้จดจำการตั้งค่าหน้าจอ เช่น แท็บที่เลือกไว้ ธีมโปสเตอร์ QR การแจ้งเตือนที่อ่านแล้ว และแบบร่างฟอร์มสมัครร้านค้า ข้อมูลเหล่านี้อยู่ในเบราว์เซอร์ของคุณเท่านั้น ไม่ถูกส่งไปยังเซิร์ฟเวอร์</p>

        <h3>ทำไมไม่ต้องกดยินยอม</h3>
        <p>คุกกี้ข้างต้นจำเป็นต่อการให้บริการ (Strictly Necessary) ซึ่งกฎหมายคุ้มครองข้อมูลส่วนบุคคลไม่กำหนดให้ต้องขอความยินยอม เราจึงแจ้งให้ทราบเพื่อความโปร่งใส</p>

        <h3>การลบคุกกี้</h3>
        <p>คุณลบคุกกี้ได้ทุกเมื่อผ่านการตั้งค่าเบราว์เซอร์ หรือกด "ออกจากระบบ" ซึ่งจะลบคุกกี้ "จดจำการเข้าสู่ระบบ" ให้ทันที แต่หากลบคุกกี้ระหว่างใช้งาน คุณจะต้องเข้าสู่ระบบใหม่</p>
      </section>
    </div>

    <div class="pp-foot">
      <button type="button" class="pp-btn pp-btn-primary" id="pp-done">เข้าใจแล้ว</button>
    </div>
  </div>
</div>

<script>
(function () {
  const ACK_KEY = 'privacy_notice_ack_v1';
  const notice  = document.getElementById('pp-notice');
  const overlay = document.getElementById('pp-overlay');
  let lastFocus = null;

  function acked() { try { return localStorage.getItem(ACK_KEY) === '1'; } catch (e) { return false; } }
  function ack() {
    try { localStorage.setItem(ACK_KEY, '1'); } catch (e) {}
    notice.classList.remove('pp-show');
    setTimeout(() => { notice.hidden = true; }, 350);
  }

  function setTab(name) {
    overlay.querySelectorAll('[data-pp-tab]').forEach(t => t.classList.toggle('pp-active', t.dataset.ppTab === name));
    overlay.querySelectorAll('[data-pp-panel]').forEach(p => p.classList.toggle('pp-active', p.dataset.ppPanel === name));
    document.getElementById('pp-title').textContent = name === 'cookie' ? 'นโยบายคุกกี้' : 'นโยบายความเป็นส่วนตัว';
    overlay.querySelector('.pp-body').scrollTop = 0;
  }

  window.openPrivacy = function (tab) {
    lastFocus = document.activeElement;
    setTab(tab === 'cookie' ? 'cookie' : 'privacy');
    overlay.classList.add('pp-open');
    overlay.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    document.getElementById('pp-close').focus();
  };
  function closePrivacy() {
    overlay.classList.remove('pp-open');
    overlay.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
    if (!notice.hidden) ack(); // reading the policy counts as acknowledging the notice
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }

  document.addEventListener('click', e => {
    const opener = e.target.closest('[data-open-privacy]');
    if (opener) { e.preventDefault(); window.openPrivacy(opener.dataset.openPrivacy); }
  });
  overlay.querySelectorAll('[data-pp-tab]').forEach(t => t.addEventListener('click', () => setTab(t.dataset.ppTab)));
  document.getElementById('pp-close').addEventListener('click', closePrivacy);
  document.getElementById('pp-done').addEventListener('click', closePrivacy);
  overlay.addEventListener('click', e => { if (e.target === overlay) closePrivacy(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && overlay.classList.contains('pp-open')) closePrivacy(); });
  document.getElementById('pp-accept').addEventListener('click', ack);

  if (!acked()) {
    const nav = document.querySelector('.bottom-nav');
    if (nav && nav.offsetParent !== null && getComputedStyle(nav).display !== 'none') notice.classList.add('pp-above-nav');
    notice.hidden = false;
    setTimeout(() => notice.classList.add('pp-show'), 600);
  }
})();
</script>
