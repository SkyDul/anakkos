/**
 * AnakKos - Main JavaScript
 */

// Toast notification
function showToast(message, type = 'info') {
    const toast = document.getElementById('toast');
    if (!toast) return;

    toast.textContent = message;
    toast.className = 'toast show ' + type;

    setTimeout(() => {
        toast.classList.remove('show');
    }, 3000);
}

// Format number to Rupiah
function formatRupiah(number) {
    return 'Rp ' + number.toLocaleString('id-ID');
}

// Parse Rupiah string to number
function parseRupiah(str) {
    return parseInt(str.replace(/[^0-9]/g, '')) || 0;
}

// Format input as currency
function formatCurrencyInput(input) {
    let value = input.value.replace(/[^0-9]/g, '');
    if (value) {
        input.value = parseInt(value).toLocaleString('id-ID');
    }
}

// API helper
async function api(endpoint, data = null) {
    const options = {
        method: data ? 'POST' : 'GET',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    };

    if (data) {
        options.body = JSON.stringify(data);
    }

    const response = await fetch(endpoint, options);
    return response.json();
}

// Quick Add Expense Handler
class QuickAddExpense {
    constructor(container) {
        this.container = container;
        this.selectedCategory = null;
        this.selectedAmount = null;
        this.init();
    }

    init() {
        // Category buttons
        this.container.querySelectorAll('.category-btn').forEach(btn => {
            btn.addEventListener('click', () => this.selectCategory(btn));
        });

        // Amount buttons
        this.container.querySelectorAll('.amount-btn').forEach(btn => {
            btn.addEventListener('click', () => this.selectAmount(btn));
        });

        // Custom amount input
        const customInput = this.container.querySelector('.amount-input');
        if (customInput) {
            customInput.addEventListener('input', () => {
                formatCurrencyInput(customInput);
                this.selectedAmount = parseRupiah(customInput.value);
                this.container.querySelectorAll('.amount-btn').forEach(b => b.classList.remove('selected'));
            });
        }

        // Submit button
        const submitBtn = this.container.querySelector('.submit-btn');
        if (submitBtn) {
            submitBtn.addEventListener('click', () => this.submit());
        }
    }

    selectCategory(btn) {
        if (btn.classList.contains('blocked')) return;

        this.container.querySelectorAll('.category-btn').forEach(b => b.classList.remove('selected'));
        btn.classList.add('selected');
        this.selectedCategory = btn.dataset.categoryId;
    }

    selectAmount(btn) {
        this.container.querySelectorAll('.amount-btn').forEach(b => b.classList.remove('selected'));
        btn.classList.add('selected');
        this.selectedAmount = parseInt(btn.dataset.amount);

        const customInput = this.container.querySelector('.amount-input');
        if (customInput) customInput.value = '';
    }

    async submit() {
        if (!this.selectedCategory) {
            showToast('Pilih kategori dulu!', 'error');
            return;
        }

        if (!this.selectedAmount || this.selectedAmount <= 0) {
            showToast('Masukkan jumlah pengeluaran!', 'error');
            return;
        }

        const submitBtn = this.container.querySelector('.submit-btn');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '⏳ Menyimpan...';

        try {
            const baseUrl = document.querySelector('meta[name="app-url"]')?.content || '';
            const result = await api(baseUrl + '/api/add-expense', {
                category_id: this.selectedCategory,
                amount: this.selectedAmount
            });

            if (result.success) {
                showToast(result.message || 'Pengeluaran tersimpan!', 'success');

                // Reset form
                this.selectedCategory = null;
                this.selectedAmount = null;
                this.container.querySelectorAll('.category-btn, .amount-btn').forEach(b => b.classList.remove('selected'));
                const customInput = this.container.querySelector('.amount-input');
                if (customInput) customInput.value = '';

                // Reload page to update budget
                setTimeout(() => location.reload(), 500);
            } else {
                showToast(result.error || 'Gagal menyimpan!', 'error');
            }
        } catch (error) {
            showToast('Terjadi kesalahan!', 'error');
            console.error(error);
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '💾 Simpan Pengeluaran';
        }
    }
}

// Split Bill Calculator
class SplitBillCalculator {
    constructor(container) {
        this.container = container;
        this.total = 0;
        this.people = 2;
        this.init();
    }

    init() {
        const totalInput = this.container.querySelector('#split-total');
        const minusBtn = this.container.querySelector('#people-minus');
        const plusBtn = this.container.querySelector('#people-plus');
        const peopleDisplay = this.container.querySelector('#people-count');

        if (totalInput) {
            totalInput.addEventListener('input', () => {
                formatCurrencyInput(totalInput);
                this.total = parseRupiah(totalInput.value);
                this.calculate();
            });
        }

        if (minusBtn) {
            minusBtn.addEventListener('click', () => {
                if (this.people > 2) {
                    this.people--;
                    peopleDisplay.textContent = this.people;
                    this.calculate();
                }
            });
        }

        if (plusBtn) {
            plusBtn.addEventListener('click', () => {
                if (this.people < 20) {
                    this.people++;
                    peopleDisplay.textContent = this.people;
                    this.calculate();
                }
            });
        }
    }

    calculate() {
        if (this.total <= 0 || this.people <= 0) return;

        const perPerson = Math.ceil(this.total / this.people / 100) * 100;
        const resultDisplay = this.container.querySelector('#split-result');

        if (resultDisplay) {
            resultDisplay.textContent = formatRupiah(perPerson);
        }

        // Update WhatsApp link
        const waBtn = this.container.querySelector('#wa-btn');
        if (waBtn) {
            const message = encodeURIComponent(
                `Hai! Patungannya ${formatRupiah(perPerson)} ya 🙏\n\n_Sent from AnakKos App_`
            );
            waBtn.href = `https://wa.me/?text=${message}`;
        }
    }
}

// Modal Handler
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('show');
        document.body.style.overflow = '';
    }
}

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', () => {
    // Quick Add Expense
    const quickAddContainer = document.querySelector('.quick-add');
    if (quickAddContainer) {
        new QuickAddExpense(quickAddContainer);
    }

    // Split Bill Calculator  
    const splitContainer = document.querySelector('.split-calculator');
    if (splitContainer) {
        new SplitBillCalculator(splitContainer);
    }

    // Modal close on overlay click
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) {
                overlay.classList.remove('show');
                document.body.style.overflow = '';
            }
        });
    });

    // Format currency inputs on page load
    document.querySelectorAll('input[data-currency]').forEach(input => {
        input.addEventListener('input', () => formatCurrencyInput(input));
    });
});

// Confirm delete
function confirmDelete(message = 'Yakin mau hapus?') {
    return confirm(message);
}
