<?php /* dashboard.php - View/manage bookings with filters, stats, export */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>RentACar — Dashboard</title>
<style>
  :root{--bg:#0f1220;--panel:#171b2e;--panel2:#1f2540;--muted:#aeb6d9;--text:#eef1ff;--brand:#6c7dff;--brand-2:#21d4fd;--ok:#25c08a;--warn:#ffd166;--shadow:0 10px 30px rgba(0,0,0,.35);--radius:18px}
  body{margin:0;font-family:Inter,system-ui,Arial,sans-serif;background:linear-gradient(180deg,#0b0e1a,#0f1220)}
  .container{max-width:1200px;margin:0 auto;padding:28px}
  header{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;color:var(--text)}
  .btn{padding:10px 14px;border-radius:12px;border:1px solid #2a315b;background:#12152a;color:var(--text);cursor:pointer}
  .btn.brand{background:linear-gradient(135deg,var(--brand),var(--brand-2));border:none;color:#0b0d18}
  .btn.ok{background:linear-gradient(135deg,#2dd7a4,#21d4fd);border:none;color:#08131a}
  .btn.warn{background:#2a1e00;border:1px solid #624d00;color:#ffd166}
  .card{background:var(--panel);border:1px solid #232949;border-radius:var(--radius);box-shadow:var(--shadow)}
  .stats{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}
  .stat{padding:16px;background:var(--panel2);border:1px solid #2a315b;border-radius:14px;color:var(--text)}
  .filters{display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr;gap:10px;margin-top:12px}
  .input, select{width:100%;padding:10px 12px;border-radius:12px;border:1px solid #2a315b;background:#12152a;color:var(--text)}
  table{width:100%;border-collapse:separate;border-spacing:0 10px;margin-top:12px}
  th,td{text-align:left;padding:12px 14px;color:var(--text)}
  thead th{color:#c7cff9;font-weight:600}
  tbody tr{background:#141937;border:1px solid #232949}
  tbody tr td:first-child{border-top-left-radius:12px;border-bottom-left-radius:12px}
  tbody tr td:last-child{border-top-right-radius:12px;border-bottom-right-radius:12px}
  .badge{padding:6px 10px;border-radius:999px;background:#0f3329;border:1px solid #1a7f63;color:#9fffe7;font-size:12px}
  .muted{color:var(--muted);font-size:12px}
  @media (max-width:1024px){.stats{grid-template-columns:1fr 1fr}.filters{grid-template-columns:1fr 1fr}}
  @media (max-width:640px){.filters{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="container">
  <header>
    <h2 style="margin:0">Bookings Dashboard</h2>
    <div>
      <button class="btn" onclick="location.href='index.php'">← Home</button>
      <button class="btn brand" onclick="exportCSV()">Export CSV</button>
      <button class="btn warn" onclick="clearAll()">Clear All</button>
    </div>
  </header>

  <!-- Stats -->
  <section class="stats">
    <div class="stat"><div class="muted">Total Bookings</div><div id="sTotal" style="font-size:22px;font-weight:700">0</div></div>
    <div class="stat"><div class="muted">Revenue (SAR)</div><div id="sRevenue" style="font-size:22px;font-weight:700">0</div></div>
    <div class="stat"><div class="muted">Avg Days</div><div id="sAvgDays" style="font-size:22px;font-weight:700">0</div></div>
    <div class="stat"><div class="muted">Top City</div><div id="sTopCity" style="font-size:22px;font-weight:700">—</div></div>
  </section>

  <!-- Filters -->
  <section class="card" style="padding:16px;margin-top:16px">
    <div class="filters">
      <input id="q" class="input" placeholder="Search by name, car, phone, email…">
      <input id="from" type="date" class="input">
      <input id="to" type="date" class="input">
      <select id="status">
        <option value="">Status: Any</option>
        <option>Confirmed</option>
        <option>Cancelled</option>
      </select>
      <select id="sort">
        <option value="new">Newest</option>
        <option value="old">Oldest</option>
        <option value="amount">Amount ↓</option>
      </select>
    </div>
    <div style="display:flex;gap:8px;margin-top:10px">
      <button class="btn ok" onclick="render()">Apply</button>
      <button class="btn" onclick="resetFilters()">Reset</button>
    </div>

    <table>
      <thead>
        <tr>
          <th>Customer</th>
          <th>Car</th>
          <th>Dates</th>
          <th>Pickup</th>
          <th>Total (SAR)</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody id="rows"></tbody>
    </table>
    <div id="empty" class="muted" style="padding:12px;display:none">No bookings found.</div>
  </section>
</div>

<script>
function getBookings(){ return JSON.parse(localStorage.getItem('bookings')||'[]'); }
function saveBookings(arr){ localStorage.setItem('bookings', JSON.stringify(arr)); }
function daysBetween(a,b){ if(!a||!b) return 0; return Math.max(0, Math.ceil((new Date(b)-new Date(a))/(1000*60*60*24))); }

function summarize(list){
  const total = list.length;
  const revenue = list.reduce((s,b)=>s+(b.total||0),0);
  const avgDays = list.length? (list.reduce((s,b)=>s+daysBetween(b.start,b.end),0)/list.length).toFixed(1) : 0;
  const cities = {}; list.forEach(b=>cities[b.pickup]= (cities[b.pickup]||0)+1);
  const topCity = Object.entries(cities).sort((a,b)=>b[1]-a[1])[0]?.[0]||'—';
  document.getElementById('sTotal').textContent = total;
  document.getElementById('sRevenue').textContent = revenue.toLocaleString();
  document.getElementById('sAvgDays').textContent = avgDays;
  document.getElementById('sTopCity').textContent = topCity;
}

function matches(b){
  const q = document.getElementById('q').value.trim().toLowerCase();
  const from = document.getElementById('from').value;
  const to = document.getElementById('to').value;
  const st = document.getElementById('status').value;
  let ok = true;
  if(q){
    const hay = [b.name,b.email,b.phone,b.carTitle].join(' ').toLowerCase();
    ok = ok && hay.includes(q);
  }
  if(from) ok = ok && (new Date(b.start) >= new Date(from));
  if(to) ok = ok && (new Date(b.end) <= new Date(to));
  if(st) ok = ok && (b.status===st);
  return ok;
}

function sortList(arr){
  const s = document.getElementById('sort').value;
  if(s==='new') return arr.sort((a,b)=>new Date(b.createdAt)-new Date(a.createdAt));
  if(s==='old') return arr.sort((a,b)=>new Date(a.createdAt)-new Date(b.createdAt));
  if(s==='amount') return arr.sort((a,b)=>(b.total||0)-(a.total||0));
  return arr;
}

function render(){
  const all = getBookings();
  summarize(all);
  const rowsEl = document.getElementById('rows');
  const list = sortList(all.filter(matches));
  rowsEl.innerHTML = list.map(b=>`
    <tr>
      <td>
        <div style="font-weight:600">${b.name||'—'}</div>
        <div class="muted">${b.email||''} ${b.phone? '· '+b.phone:''}</div>
      </td>
      <td><div>${b.carTitle}</div><div class="muted">SAR ${b.pricePerDay}/day</div></td>
      <td><div>${b.start} → ${b.end}</div><div class="muted">${b.createdAt.slice(0,10)}</div></td>
      <td>${b.pickup||'—'}</td>
      <td><strong>${(b.total||0).toLocaleString()}</strong></td>
      <td><span class="badge">${b.status}</span></td>
    </tr>
  `).join('');
  document.getElementById('empty').style.display = list.length? 'none':'block';
}

function resetFilters(){
  ['q','from','to','status','sort'].forEach(id=>document.getElementById(id).value='');
  document.getElementById('sort').value='new'; render();
}

function exportCSV(){
  const list = getBookings();
  const header = ['BookingID','Name','Email','Phone','Car','Pickup','Start','End','Days','PricePerDay','Total','Status','CreatedAt'];
  const rows = list.map(b=>{
    const days = Math.max(0, Math.ceil((new Date(b.end)-new Date(b.start))/(1000*60*60*24)));
    return [b.id,b.name,b.email,b.phone,b.carTitle,b.pickup,b.start,b.end,days,b.pricePerDay,b.total,b.status,b.createdAt];
  });
  const csv = [header,...rows].map(r=>r.map(v=>`"${String(v).replace(/"/g,'""')}"`).join(',')).join('\n');
  const blob = new Blob([csv],{type:'text/csv;charset=utf-8;'});
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a'); a.href=url; a.download='bookings.csv'; a.click();
  URL.revokeObjectURL(url);
}

function clearAll(){
  if(confirm('This will remove ALL bookings. Continue?')){
    localStorage.removeItem('bookings'); render();
  }
}

render();
</script>
</body>
</html>
