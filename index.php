<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Évolution des prix - Dofus</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<?php require 'navbar.php'; 
?>

<div class="container">
  <div class="card" id="graphique">
  <h2>Filtres - Objets</h2>
  <div class="filters" id="filter-buttons"></div>
</div>

<div class="card">
  <h2>Évolution du prix (<span id="item-label">Sceptre brisé de Kabahal</span>)</h2>
  <canvas id="chart" width="800" height="400"></canvas>
</div>

<div class="card" id="ressources">
  <h2>Section Ressources</h2>
  <p>Ici, vous pourrez ajouter plus tard des liens utiles ou des explications supplémentaires.</p>
  Rune astrale légendaire :   x10 | 6.000.000 kamas<br>
  Rune astrale merveilleuse : x50 | 4.450.000 kamas<br>
  Rune astrale épatante :     x50 | 7.500.000 kamas<br>
  Rune astrale moyenne :      x50 | 1.200.000 kamas<br>
  Totale :                    18.550.000 kamas<br>
  27/11/2025 Totale :         27.000.000 kamas<br>
</div>

<script>
  const colors = ['#4f46e5', '#10b981', '#f59e0b', '#ef4444', '#6366f1', '#22c55e', '#eab308', '#f87171', '#3b82f6'];

let rawData = {};
let itemLabels = {};
let currentItem = '';
let chart;

function getData(key) {
  if (key === 'all') {
    return {
      labels: rawData.dates,
      datasets: Object.keys(rawData)
        .filter(k => k !== 'dates')
        .map((k, i) => ({
          label: itemLabels[k] || k,
          data: rawData[k],
          borderColor: colors[i % colors.length],
          backgroundColor: 'rgba(255,255,255,0.1)',
          fill: false,
          tension: 0.3
        }))
    };
  } else {
    return {
      labels: rawData.dates,
      datasets: [{
        label: itemLabels[key] || key,
        data: rawData[key],
        borderColor: '#4f46e5',
        backgroundColor: 'rgba(79, 70, 229, 0.1)',
        fill: true,
        tension: 0.3
      }]
    };
  }
}

function setItem(itemKey) {
  currentItem = itemKey;
  chart.data = getData(itemKey);
  chart.update();
  document.getElementById('item-label').textContent = itemLabels[itemKey] || itemKey;
  document.querySelectorAll('.filters button').forEach(btn => btn.classList.remove('active'));
  const btn = document.querySelector(`.filters button[data-key="${itemKey}"]`);
  if (btn) btn.classList.add('active');
}

function searchItem(query) {
  query = query.toLowerCase();
  for (let key in itemLabels) {
    if (itemLabels[key].toLowerCase().includes(query)) {
      setItem(key);
      break;
    }
  }
}

async function loadData() {
  const response = await fetch('data.php');
  const json = await response.json();
  rawData = json.rawData;
  itemLabels = json.itemLabels;
  currentItem = Object.keys(itemLabels)[0];

  const ctx = document.getElementById('chart').getContext('2d');
  chart = new Chart(ctx, {
    type: 'line',
    data: getData(currentItem),
    options: {
      responsive: true,
      scales: {
        x: { title: { display: true, text: 'Date', color: '#e5e5e5', font: { size: 16 } }, ticks: { color: '#e5e5e5' } },
        y: { beginAtZero: true, title: { display: true, text: 'Prix (Kamas)', color: '#e5e5e5', font: { size: 16 } }, ticks: { color: '#e5e5e5' } }
      },
      plugins: { legend: { labels: { color: '#e5e5e5' } } }
    }
  });

  const filterDiv = document.getElementById('filter-buttons');
  for (let key in itemLabels) {
    const btn = document.createElement('button');
    btn.textContent = itemLabels[key];
    btn.dataset.key = key;
    if (key === currentItem) btn.classList.add('active');
    btn.onclick = () => setItem(key);
    filterDiv.appendChild(btn);
  }

  const allBtn = document.createElement('button');
  allBtn.textContent = 'Tous les objets';
  allBtn.dataset.key = 'all';
  allBtn.onclick = () => setItem('all');
  filterDiv.appendChild(allBtn);
}

window.onload = loadData;
</script>



</body>
</html>