<?php /* index.php - Car search & listing with add-car and JS routing */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>RentACar — Find Your Ride</title>
<style>
  :root{
    --bg:#0f1220; --panel:#171b2e; --panel-2:#1f2540; --muted:#aeb6d9;
    --text:#eef1ff; --brand:#6c7dff; --brand-2:#21d4fd; --ok:#25c08a; --warn:#ffd166;
    --danger:#ff6b6b; --chip:#242a4d; --shadow: 0 10px 30px rgba(0,0,0,.35);
    --radius:18px;
  }
  *{box-sizing:border-box}
  body{margin:0; font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif; background:linear-gradient(180deg,#0b0e1a,#0f1220);}
  .container{max-width:1200px;margin:0 auto;padding:28px}
  header{display:flex;gap:16px;align-items:center;justify-content:space-between;margin-bottom:22px}
  .brand{display:flex;align-items:center;gap:12px;color:var(--text)}
  .logo{width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,var(--brand),var(--brand-2));box-shadow:var(--shadow)}
  .brand h1{font-size:20px;margin:0;letter-spacing:.4px}
  .card{background:var(--panel);border:1px solid #232949;border-radius:var(--radius);box-shadow:var(--shadow)}
  .search-bar{padding:18px}
  .row{display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:12px}
  .row-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px}
  .row-2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
  .input, select{width:100%;padding:12px 14px;border-radius:12px;border:1px solid #2a315b;background:#12152a;color:var(--text);outline:none}
  .actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:10px}
  .btn{padding:12px 16px;border-radius:12px;border:1px solid #2a315b;background:linear-gradient(135deg,#20264a,#1a1f3c);color:var(--text);cursor:pointer}
  .btn:hover{filter:brightness(1.1)}
  .btn.brand{background:linear-gradient(135deg,var(--brand),var(--brand-2));border:none;color:#0b0d18}
  .btn.ghost{background:#12152a}
  .chips{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
  .chip{padding:8px 12px;border-radius:999px;background:var(--chip);color:var(--muted);border:1px solid #2a315b;font-size:12px}
  .grid{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;padding:18px}
  .car{overflow:hidden}
  .car img{width:100%;height:170px;object-fit:cover;border-top-left-radius:var(--radius);border-top-right-radius:var(--radius)}
  .car-body{padding:14px 16px}
  .car-title{display:flex;align-items:center;justify-content:space-between;color:var(--text);margin-bottom:8px}
  .price{font-weight:700;color:#b9c3ff}
  .meta{font-size:12px;color:var(--muted);display:flex;gap:10px;flex-wrap:wrap}
  .footer{display:flex;justify-content:space-between;align-items:center;margin-top:12px}
  .sort-box{padding:12px 18px;display:flex;gap:12px;align-items:center;border-top:1px solid #232949;background:var(--panel-2);border-bottom-left-radius:var(--radius);border-bottom-right-radius:var(--radius)}
  .pill{padding:6px 10px;border-radius:999px;background:#12152a;border:1px solid #2a315b;color:var(--muted);font-size:12px}
  .empty{padding:30px;color:var(--muted);text-align:center}
  /* Modal */
  .modal-backdrop{position:fixed;inset:0;background:rgba(0,0,0,.6);display:none;align-items:center;justify-content:center;z-index:10}
  .modal{width:min(680px,92vw);background:var(--panel);border:1px solid #2a315b;border-radius:20px;box-shadow:var(--shadow);padding:18px}
  .modal header{margin:0 0 12px 0}
  .close{background:transparent;border:none;color:var(--muted);cursor:pointer;font-size:20px}
  @media (max-width:1024px){.grid{grid-template-columns:1fr 1fr}.row{grid-template-columns:1fr 1fr 1fr}}
  @media (max-width:720px){.grid{grid-template-columns:1fr}.row,.row-3,.row-2{grid-template-columns:1fr}}
</style>
</head>
<body>
  <div class="container">
    <header>
      <div class="brand">
        <div class="logo"></div>
        <h1>RentACar — Book Smart, Ride Happy</h1>
      </div>
      <div class="actions">
        <button class="btn ghost" onclick="location.href='dashboard.php'">Dashboard</button>
        <button class="btn brand" onclick="openAddCar()">+ Add Car</button>
      </div>
    </header>

    <!-- Search / Filters -->
    <section class="card search-bar">
      <div class="row">
        <input id="pickup" class="input" placeholder="Pickup location (city, airport)…">
        <input id="startDate" type="date" class="input">
        <input id="endDate" type="date" class="input">
        <button class="btn brand" onclick="applySearch()">Search Cars</button>
      </div>
      <div class="row-3" style="margin-top:12px">
        <select id="filterType">
          <option value="">All Types</option>
          <option>Sedan</option><option>SUV</option><option>Hatchback</option><option>Luxury</option><option>Van</option>
        </select>
        <select id="filterFuel">
          <option value="">Fuel: Any</option>
          <option>Petrol</option><option>Diesel</option><option>Hybrid</option><option>Electric</option>
        </select>
        <select id="filterBrand">
          <option value="">Brand: Any</option>
        </select>
      </div>
      <div class="row-2" style="margin-top:12px">
        <input id="priceMin" type="number" class="input" placeholder="Min price / day">
        <input id="priceMax" type="number" class="input" placeholder="Max price / day">
      </div>
      <div class="chips">
        <span class="chip">Real-time filters</span>
        <span class="chip">JS-only navigation</span>
        <span class="chip">LocalStorage DB</span>
      </div>
    </section>

    <!-- Results -->
    <section class="card" style="margin-top:18px">
      <div class="grid" id="carsGrid"></div>
      <div class="sort-box">
        <span class="pill">Sort:</span>
        <button class="pill" onclick="setSort('priceAsc')">Price ↑</button>
        <button class="pill" onclick="setSort('priceDesc')">Price ↓</button>
        <button class="pill" onclick="setSort('ratingDesc')">Best Rated</button>
        <span style="margin-left:auto;color:var(--muted)" id="resultCount"></span>
      </div>
    </section>
  </div>

  <!-- Add Car Modal -->
  <div class="modal-backdrop" id="addModal">
    <div class="modal">
      <header style="display:flex;align-items:center;justify-content:space-between">
        <h3 style="color:var(--text);margin:0">Add a New Car</h3>
        <button class="close" onclick="closeAddCar()">✕</button>
      </header>
      <div class="row-2">
        <input id="carBrand" class="input" placeholder="Brand (e.g., Toyota)">
        <input id="carModel" class="input" placeholder="Model (e.g., Corolla)">
      </div>
      <div class="row-3" style="margin-top:10px">
        <select id="carType"><option>Sedan</option><option>SUV</option><option>Hatchback</option><option>Luxury</option><option>Van</option></select>
        <select id="carFuel"><option>Petrol</option><option>Diesel</option><option>Hybrid</option><option>Electric</option></select>
        <input id="carPrice" type="number" class="input" placeholder="Price per day (e.g., 180)">
      </div>
      <div class="row-2" style="margin-top:10px">
        <input id="carLocation" class="input" placeholder="Location (e.g., Riyadh Airport)">
        <input id="carImage" class="input" placeholder="Image URL (optional)">
      </div>
      <textarea id="carDesc" class="input" style="margin-top:10px;height:84px" placeholder="Short description/specs..."></textarea>
      <div class="actions" style="margin-top:12px">
        <button class="btn" onclick="closeAddCar()">Cancel</button>
        <button class="btn brand" onclick="saveCar()">Save Car</button>
      </div>
    </div>
  </div>

<script>
/* ------- LocalStorage "DB" helpers ------- */
const DB = {
  seed() {
    if(localStorage.getItem('cars')) return;
    const seed = [
      {id:'c1', brand:'Toyota', model:'Corolla', type:'Sedan', fuel:'Petrol', price:160, rating:4.6, location:'Riyadh', img:'https://images.unsplash.com/photo-1619767886558-efdc259cde1a?q=80&w=1200&auto=format&fit=crop', desc:'Reliable sedan with great mileage, Apple CarPlay.', specs:'AT | 5 seats | 2 bags'},
      {id:'c2', brand:'Hyundai', model:'Tucson', type:'SUV', fuel:'Hybrid', price:240, rating:4.8, location:'Jeddah', img:'https://images.unsplash.com/photo-1605557621110-8395627d6431?q=80&w=1200&auto=format&fit=crop', desc:'Spacious hybrid SUV, advanced safety.', specs:'AT | 5 seats | 4 bags'},
      {id:'c3', brand:'Kia', model:'Picanto', type:'Hatchback', fuel:'Petrol', price:130, rating:4.4, location:'Dammam', img:'https://images.unsplash.com/photo-1549923746-c502d488b3ea?q=80&w=1200&auto=format&fit=crop', desc:'City-friendly hatchback. Easy parking.', specs:'AT | 4 seats | 2 bags'},
      {id:'c4', brand:'Mercedes', model:'E-Class', type:'Luxury', fuel:'Hybrid', price:520, rating:4.9, location:'Riyadh', img:'https://images.unsplash.com/photo-1511919884226-fd3cad34687c?q=80&w=1200&auto=format&fit=crop', desc:'Executive luxury with premium comfort.', specs:'AT | 5 seats | 3 bags'},
      {id:'c5', brand:'Tesla', model:'Model 3', type:'Sedan', fuel:'Electric', price:480, rating:4.7, location:'Jeddah', img:'https://images.unsplash.com/photo-1560958089-b8a1929cea89?q=80&w=1200&auto=format&fit=crop', desc:'Instant torque, Autopilot equipped.', specs:'AT | 5 seats | 3 bags'},
      {id:'c6', brand:'Toyota', model:'HiAce', type:'Van', fuel:'Diesel', price:300, rating:4.3, location:'Madinah', img:'https://images.unsplash.com/photo-1594136975721-503ca9aee14d?q=80&w=1200&auto=format&fit=crop', desc:'Perfect for groups and luggage.', specs:'AT | 12 seats'}
    ];
    localStorage.setItem('cars', JSON.stringify(seed));
  },
  getCars(){ return JSON.parse(localStorage.getItem('cars')||'[]'); },
  saveCars(arr){ localStorage.setItem('cars', JSON.stringify(arr)); },
  addCar(car){ const arr=this.getCars(); arr.push(car); this.saveCars(arr); },
};
DB.seed();

/* ------- UI State ------- */
let sortKey = 'priceAsc';
function $(id){return document.getElementById(id)}

/* ------- Populate brand filter ------- */
function populateBrands(){
  const brands = [...new Set(DB.getCars().map(c=>c.brand))].sort();
  const sel = $('filterBrand'); sel.innerHTML = '<option value="">Brand: Any</option>'+brands.map(b=>`<option>${b}</option>`).join('');
}

/* ------- Search & filter logic ------- */
function daysBetween(a,b){ if(!a||!b) return 1; const d1=new Date(a), d2=new Date(b); const ms=(d2-d1); return Math.max(1, Math.ceil(ms/(1000*60*60*24))); }
function matchesFilters(c){
  const qLoc = $('pickup').value.trim().toLowerCase();
  const t = $('filterType').value; const f = $('filterFuel').value; const b = $('filterBrand').value;
  const pMin = parseFloat($('priceMin').value||0); const pMax = parseFloat($('priceMax').value||1e9);
  let ok = true;
  if(qLoc) ok = ok && (c.location.toLowerCase().includes(qLoc));
  if(t) ok = ok && (c.type===t);
  if(f) ok = ok && (c.fuel===f);
  if(b) ok = ok && (c.brand===b);
  ok = ok && (c.price>=pMin && c.price<=pMax);
  return ok;
}
function sortCars(arr){
  if(sortKey==='priceAsc') return arr.sort((a,b)=>a.price-b.price);
  if(sortKey==='priceDesc') return arr.sort((a,b)=>b.price-a.price);
  if(sortKey==='ratingDesc') return arr.sort((a,b)=>b.rating-a.rating);
  return arr;
}
function renderCars(){
  const grid = $('carsGrid');
  const cars = sortCars(DB.getCars().filter(matchesFilters));
  $('resultCount').textContent = cars.length? `${cars.length} cars found` : 'No cars match your filters';
  if(!cars.length){ grid.innerHTML = `<div class="empty">No results. Try adjusting filters.</div>`; return; }
  grid.innerHTML = cars.map(c=>`
    <article class="card car">
      <img src="${c.img||'https://images.unsplash.com/photo-1549923746-c502d488b3ea?q=80&w=1200&auto=format&fit=crop'}" alt="${c.brand} ${c.model}">
      <div class="car-body">
        <div class="car-title">
          <strong>${c.brand} ${c.model}</strong>
          <span class="price">SAR ${c.price}/day</span>
        </div>
        <div class="meta">
          <span>Type: ${c.type}</span>
          <span>Fuel: ${c.fuel}</span>
          <span>Loc: ${c.location}</span>
          <span>★ ${c.rating.toFixed(1)}</span>
        </div>
        <p style="color:var(--muted);margin:8px 0 0">${c.desc||''}</p>
        <div class="footer">
          <span class="pill">${c.specs||''}</span>
          <button class="btn brand" onclick="goBook('${c.id}')">View & Book</button>
        </div>
      </div>
    </article>
  `).join('');
}
function setSort(k){ sortKey=k; renderCars(); }
function applySearch(){ renderCars(); }
function goBook(id){
  const sd = $('startDate').value, ed = $('endDate').value, pl = encodeURIComponent($('pickup').value.trim());
  const qs = new URLSearchParams({carId:id,start:sd,end:ed,pickup:pl}).toString();
  location.href = 'bookings.php?'+qs; // JS redirection
}

/* ------- Add Car modal ------- */
function openAddCar(){ $('addModal').style.display='flex'; }
function closeAddCar(){ $('addModal').style.display='none'; }
function uid(){ return 'c'+Math.random().toString(36).slice(2,8); }
function saveCar(){
  const car = {
    id: uid(),
    brand:$('carBrand').value.trim()||'Brand',
    model:$('carModel').value.trim()||'Model',
    type:$('carType').value,
    fuel:$('carFuel').value,
    price: parseFloat($('carPrice').value||0)||0,
    rating: 4.5,
    location:$('carLocation').value.trim()||'Riyadh',
    img:$('carImage').value.trim(),
    desc:$('carDesc').value.trim(),
    specs:'AT | 5 seats | 2 bags'
  };
  if(!car.price){ alert('Please enter a valid price'); return; }
  DB.addCar(car); populateBrands(); closeAddCar(); renderCars();
  alert('Car added!');
}

/* ------- Init ------- */
populateBrands(); renderCars();
</script>
</body>
</html>
