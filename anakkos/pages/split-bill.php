<?php
/**
 * Split Bill Page
 */

$pageTitle = 'Patungan';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../classes/SplitBill.php';

if (!isLoggedIn()) {
    redirect(APP_URL . '/auth/login');
}
?>

<div class="container">
    <h1 class="card-title mb-3">💸 Patungan</h1>
    
    <div class="card split-calculator">
        <div class="form-group">
            <label class="form-label">Total Tagihan</label>
            <div class="amount-input-wrapper">
                <span class="amount-prefix">Rp</span>
                <input type="text" id="split-total" class="amount-input" placeholder="150.000" data-currency>
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label">Jumlah Orang</label>
            <div class="people-selector">
                <button type="button" id="people-minus" class="people-btn">−</button>
                <span id="people-count" class="people-count">2</span>
                <button type="button" id="people-plus" class="people-btn">+</button>
            </div>
        </div>
        
        <div class="split-result">
            <div class="split-result-label">Per Orang</div>
            <div id="split-result" class="split-result-amount">Rp 0</div>
            <div class="split-result-note">Dibulatkan ke atas</div>
        </div>
        
        <a href="#" id="wa-btn" class="btn btn-whatsapp btn-block btn-lg" target="_blank">
            📱 Kirim Tagihan via WhatsApp
        </a>
        
        <button type="button" class="btn btn-secondary btn-block mt-2" onclick="copyToClipboard()">
            📋 Salin Pesan
        </button>
    </div>
    
    <!-- Tips -->
    <div class="card">
        <h3 class="card-title mb-2">💡 Tips Patungan</h3>
        <ul style="padding-left: 1.5rem; color: var(--gray-600);">
            <li class="mb-1">Minta transfer di awal, jangan nunggak!</li>
            <li class="mb-1">Screenshot bukti transfer buat jaga-jaga</li>
            <li class="mb-1">Bulatkan ke atas biar gak ribet kembalian</li>
            <li>Ingatkan dengan sopan, jangan malu-malu 😊</li>
        </ul>
    </div>
</div>

<script>
// State
let peopleCount = 2;

// DOM Elements
const totalInput = document.getElementById('split-total');
const peopleCountEl = document.getElementById('people-count');
const resultEl = document.getElementById('split-result');
const minusBtn = document.getElementById('people-minus');
const plusBtn = document.getElementById('people-plus');
const waBtn = document.getElementById('wa-btn');

// Calculate split
function calculateSplit() {
    const rawValue = totalInput.value.replace(/[^0-9]/g, '');
    const total = parseInt(rawValue) || 0;
    const perPerson = Math.ceil(total / peopleCount);
    
    resultEl.textContent = 'Rp ' + perPerson.toLocaleString('id-ID');
    
    // Update WhatsApp link
    const message = `Hai! Patungannya Rp ${perPerson.toLocaleString('id-ID')} ya 💰\n\nTotal: Rp ${total.toLocaleString('id-ID')}\nDibagi: ${peopleCount} orang\n\nTolong transfer ya, makasih! 🙏`;
    waBtn.href = `https://api.whatsapp.com/send/?text=${encodeURIComponent(message)}`;
}

// People counter
minusBtn.addEventListener('click', function() {
    if (peopleCount > 2) {
        peopleCount--;
        peopleCountEl.textContent = peopleCount;
        calculateSplit();
    }
});

plusBtn.addEventListener('click', function() {
    if (peopleCount < 20) {
        peopleCount++;
        peopleCountEl.textContent = peopleCount;
        calculateSplit();
    }
});

// Currency input formatting
totalInput.addEventListener('input', function() {
    let value = this.value.replace(/[^0-9]/g, '');
    if (value) {
        this.value = parseInt(value).toLocaleString('id-ID');
    }
    calculateSplit();
});

// Copy to clipboard
function copyToClipboard() {
    const rawValue = totalInput.value.replace(/[^0-9]/g, '');
    const total = parseInt(rawValue) || 0;
    const perPerson = Math.ceil(total / peopleCount);
    
    const message = `🧾 PATUNGAN

Total: Rp ${total.toLocaleString('id-ID')}
Dibagi: ${peopleCount} orang
━━━━━━━━━━━━━━━
💰 Per orang: Rp ${perPerson.toLocaleString('id-ID')}
━━━━━━━━━━━━━━━

Transfer ke:
[Nama Bank - No Rekening]

Tolong transfer ya, makasih! 🙏`;
    
    navigator.clipboard.writeText(message).then(() => {
        alert('Pesan berhasil disalin!');
    });
}

// Initialize
calculateSplit();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
