<?php /* bookings.php - Booking form + confirmation, JS-only routing & storage */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>RentACar — Book Your Car</title>
<style>
  :root{--bg:#0f1220;--panel:#171b2e;--muted:#aeb6d9;--text:#eef1ff;--brand:#6c7dff;--brand-2:#21d4fd;--ok:#25c08a;--shadow:0 10px 30px rgba(0,0,0,.35);--radius:18px}
  body{margin:0;font-family:Inter,system-ui,Arial,sans-serif;background:linear-gradient(180deg,#0b0e1a,#0f1220)}
  .container{max-width:1000px;margin:0 auto;padding:28px}
  header{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;color:var(--text)}
  .btn{padding:12px 16px;border-radius:12px;border:1px solid #2a315b;background:#12152a;color:var(--text);cursor:pointer}
  .btn.brand{background:linear-gradient(135deg,var(--brand),var(--brand-2));border:none;color:#0b0d18}
  .btn.ok{background:linear-gradient(135deg,#2dd7a4,#21d4fd);border:none;color:#08131a}
  .card{background:#171b2e;border:1px solid #232949;border-radius:var(--radius);box-shadow:var(--shadow)}
  .grid{display:grid;grid-template-columns:1fr 1fr;gap:18px}
  .img{width:100%;height:260px;object-fit:cover;border-top-left-radius:var(--radius);border-top-right-radius:var(--radius)}
  .section{padding:18px}
  .label{color:var(--muted);font-size:12px;margin-bottom:6px}
  .input, select, textarea{width:100%;padding:12px 14px;border-radius:12px;border:1px solid #2a315b;background:#12152a;color:var(--text);outline:none}
  .row-2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
  .meta{display:flex;gap:10px;flex-wrap:wrap;color:var(--muted);font-size:12px;margin-top:6px}
  .price{color:#b9c3ff;font-weight:700}
  .notice{padding:10px 14px;background:#12152a;border:1px dashed #2a315b;border-radius:12px;color:var(--muted);margin-top:10px}
  .confirm{padding:14px;background:#0f3329;border:1px solid #1a7f63;border-radius:12px;color:#c7fff0;margin-top:12px;display:none}
  @media (max-width:900px){.grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="container">
  <header>
    <h2 style="margin:0">Confirm Your Booking</h2>
    <div>
      <button class="btn" onclick="location.href='index.php'">← Back</button>
      <button class="btn" onclick="location.href='dashboard.php'">Dashboard</button>
    </div>
  </header>

  <div class="grid">
    <!-- Car Summary -->
    <article class="card">
      <img id="carImg" class="img" alt="Car">
      <div class="section">
        <h3 id="carTitle" style="color:var(--text);margin:0 0 6px 0">Car</h3>
        <div class="meta">
          <span id="carTypeFuel"></span>
          <span id="carLoc"></span>
          <span id="carRating"></span>
        </div>
        <p id="carDesc" style="color:var(--muted);margin:10px 0 8px"></p>
        <div><span class="price" id="carPrice"></span> <span style="color:var(--muted)">per day</span></div>
      </div>
    </article>

    <!-- Booking Form -->
    <article class="card section">
      <div class="row-2">
        <div>
          <div class="label">Pickup Location</div>
          <input id="pickup" class="input" placeholder="e.g., Riyadh Airport">
        </div>
        <div>
          <div class="label">Phone</div>
          <input id="phone" class="input" placeholder="+966…">
        </div>
      </div>
      <div class="row-2" style="margin-top:10px">
        <div>
          <div class="label">Start Date</div>
          <input id="startDate" type="date" class="input">
        </div>
        <div>
          <div class="label">Return Date</div>
          <input id="endDate" type="date" class="input">
        </div>
      </div>
      <div class="row-2" style="margin-top:10px">
        <div>
          <div class="label">Full Name</div>
          <input id="fullName" class="input" placeholder="Your name">
        </div>
        <div>
          <div class="label">Email</div>
          <input id="email" class="input" placeholder="you@example.com">
        </div>
      </div>
      <div style="margin-top:10px">
        <div class="label">Notes (optional)</div>
        <textarea id="notes" class="input" rows="3" placeholder="Delivery instructions, extras, etc."></textarea>
      </div>

      <div class="notice" id="summaryBox">Select dates to see total.</div>
      <div class="actions" style="display:flex;gap:10px;margin-top:12px">
        <button class="btn" onclick="location.href='index.php'">Cancel</button>
        <button class="btn ok" onclick="submitBooking()">Confirm Booking</button>
      </div>
      <div class="confirm" id="confirmMsg">✅ Booking confirmed! View it in your <a href="dashboard.php" style="color:#9fffe7;text-decoration:underline">Dashboard</a>.</div>
    </article>
  </div>
</div>

<script>
/* --- DB Helpers (same keys as index) --- */
function getCars(){ return JSON.parse(localStorage.getItem('cars')||'[]'); }
function getBookings(){ return JSON.parse(localStorage.getItem('bookings')||'[]'); }
function saveBookings(arr){ localStorage.setItem('bookings', JSON.stringify(arr)); }
function qs(k){ return new URLSearchParams(location.search).get(k)||''; }
function daysBetween(a,b){ if(!a||!b) return 0; const d1=new Date(a), d2=new Date(b); const ms=(d2-d1); return Math.max(0, Math.ceil(ms/(1000*60*60*24))); }

let car=null;
(function init(){
  const id = qs('carId');
  const found = getCars().find(c=>c.id===id) || getCars()[0];
  car = found;
  // Fill car card
  document.getElementById('carImg').src = (car && car.img) || 'https://images.unsplash.com/photo-1549923746-c502d488b3ea?q=80&w=1200&auto=format&fit=crop';
  document.getElementById('carTitle').textContent = car? `${car.brand} ${car.model}` : 'Car';
  document.getElementById('carTypeFuel').textContent = `Type: ${car.type} · Fuel: ${car.fuel}`;
  document.getElementById('carLoc').textContent = `Location: ${car.location}`;
  document.getElementById('carRating').textContent = `★ ${(car.rating||4.5).toFixed(1)}`;
  document.getElementById('carDesc').textContent = car.desc||'Comfortable and reliable.';
  document.getElementById('carPrice').textContent = `SAR ${car.price}`;
  // Prefill fields from query
  document.getElementById('pickup').value = decodeURIComponent(qs('pickup'));
  document.getElementById('startDate').value = qs('start');
  document.getElementById('endDate').value = qs('end');
  updateSummary();
  ['startDate','endDate'].forEach(id=>document.getElementById(id).addEventListener('change',updateSummary));
})();
function updateSummary(){
  const s = document.getElementById('startDate').value;
  const e = document.getElementById('endDate').value;
  const d = daysBetween(s,e);
  let html = 'Select dates to see total.';
  if(d>0 && car){
    const total = d * (car.price||0);
    html = `Duration: <strong>${d}</strong> day(s) · Daily: <strong>SAR ${car.price}</strong> · <br>Total: <strong>SAR ${total}</strong>`;
  }
  document.getElementById('summaryBox').innerHTML = html;
}
function uid(){ return 'b'+Math.random().toString(36).slice(2,10); }
function submitBooking(){
  const data = {
    id: uid(),
    carId: car.id, carTitle: `${car.brand} ${car.model}`,
    pricePerDay: car.price,
    start: document.getElementById('startDate').value,
    end: document.getElementById('endDate').value,
    pickup: document.getElementById('pickup').value.trim() || car.location,
    name: document.getElementById('fullName').value.trim(),
    email: document.getElementById('email').value.trim(),
    phone: document.getElementById('phone').value.trim(),
    notes: document.getElementById('notes').value.trim(),
    createdAt: new Date().toISOString(),
    status: 'Confirmed'
  };
  const d = daysBetween(data.start,data.end);
  if(!d){ alert('Please choose valid start and end dates.'); return; }
  if(!data.name || !data.phone){ alert('Please enter your name and phone.'); return; }
  data.total = d * data.pricePerDay;
  const arr = getBookings(); arr.push(data); saveBookings(arr);
  document.getElementById('confirmMsg').style.display='block';
  window.scrollTo({top:0,behavior:'smooth'});
}
</script>
</body>
</html>
