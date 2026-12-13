(() => {
  'use strict';

  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

  // Theme: respect saved preference, then system preference on first visit.
  const root = document.documentElement;
  const savedTheme = localStorage.getItem('tiketkereta-theme');
  const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
  root.dataset.theme = savedTheme || (prefersDark ? 'dark' : 'light');

  function toggleTheme() {
    root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    localStorage.setItem('tiketkereta-theme', root.dataset.theme);
  }
  $$('[data-theme-toggle]').forEach((button) => button.addEventListener('click', toggleTheme));

  // Mobile navigation (kept available for older menu buttons too).
  const navToggle = $('[data-nav-toggle]');
  if (navToggle) navToggle.addEventListener('click', () => $('.nav')?.classList.toggle('open'));

  // Role switch on the login screen.
  $$('[data-role-choice]').forEach((button) => {
    button.addEventListener('click', () => {
      const holder = button.closest('[data-role-switch]');
      if (!holder) return;
      $$('[data-role-choice]', holder).forEach((item) => {
        const active = item === button;
        item.classList.toggle('on', active);
        item.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      const roleInput = $('[name="role"]', holder.parentElement);
      if (roleInput) roleInput.value = button.dataset.roleChoice;
    });
  });

  // Show/hide password without relying on external icon libraries.
  $$('[data-toggle-password]').forEach((button) => {
    button.addEventListener('click', () => {
      const input = $(button.dataset.togglePassword);
      if (!input) return;
      input.type = input.type === 'password' ? 'text' : 'password';
      button.setAttribute('aria-label', input.type === 'password' ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
    });
  });

  // Submit state for primary form actions.
  $$('form[data-loading-form]').forEach((form) => {
    form.addEventListener('submit', () => {
      const button = $('button[type="submit"]', form);
      if (!button || button.disabled) return;
      button.classList.add('loading');
      button.disabled = true;
    });
  });

  // Search route swap.
  const swap = $('[data-swap-route]');
  if (swap) swap.addEventListener('click', () => {
    const from = $('[name="from"]');
    const to = $('[name="to"]');
    if (!from || !to) return;
    [from.value, to.value] = [to.value, from.value];
    swap.classList.toggle('rot');
  });

  // Quick wallet amounts.
  $$('[data-quick-amount]').forEach((button) => {
    button.addEventListener('click', () => {
      const input = $('#amount-input');
      if (!input) return;
      input.value = button.dataset.quickAmount;
      $$('[data-quick-amount]').forEach((item) => item.classList.toggle('on', item === button));
      input.focus();
    });
  });

  // Booking seat map and passenger forms.
  const bookingForm = $('[data-booking-form]');
  if (bookingForm) {
    const seatButtons = $$('[data-seat]', bookingForm);
    const selectedInputs = $('#selected-seat-inputs');
    const paxWrap = $('#paxwrap');
    const promoInput = $('#promo-code');
    const promoApply = $('#promo-apply');
    const promoMessage = $('#promo-message');
    const price = Number(bookingForm.dataset.price || 0);
    const promoEndpoint = bookingForm.dataset.promoEndpoint || 'promo_validate.php';
    let promoDiscount = 0;
    let promoValid = false;

    const formatRupiah = (amount) => 'Rp ' + Math.round(amount).toLocaleString('id-ID');
    const selected = () => seatButtons
      .filter((button) => button.classList.contains('sel'))
      .map((button) => button.dataset.seat)
      .sort((a, b) => a.localeCompare(b, 'id', { numeric: true }));

    function refreshBooking() {
      const seats = selected();
      const subtotal = seats.length * price;
      const discount = promoValid ? Math.min(promoDiscount, subtotal) : 0;
      const total = Math.max(0, subtotal - discount);

      if (selectedInputs) {
        selectedInputs.innerHTML = seats.map((seat) => `<input type="hidden" name="seats[]" value="${seat}">`).join('');
      }
      const chips = $('#booking-selected-chips');
      if (chips) chips.innerHTML = seats.map((seat) => `<span class="selected-seat-chip">${seat}</span>`).join('');
      if (paxWrap) {
        paxWrap.innerHTML = seats.length
          ? '<div class="sec-h"><h2>Data penumpang</h2></div>' + seats.map((seat, index) => `
              <div class="pax">
                <h3>Penumpang ${index + 1}<span class="seatchip">${seat}</span></h3>
                <div class="g2">
                  <div class="field"><label>Nama sesuai identitas</label><input name="passenger_name[]" maxlength="120" autocomplete="name" placeholder="Nama lengkap" required></div>
                  <div class="field"><label>Nomor identitas</label><input name="identity_number[]" maxlength="40" inputmode="numeric" placeholder="Nomor KTP / identitas"></div>
                </div>
              </div>`).join('')
          : '<div class="card" style="margin-top:14px;text-align:center;color:var(--muted)"><p>Pilih kursi untuk menambahkan data setiap penumpang.</p></div>';
      }
      const selectedText = $('#booking-selected');
      const subtotalText = $('#booking-subtotal');
      const discountText = $('#booking-discount');
      const totalText = $('#booking-total');
      const submit = $('#booking-submit');
      if (selectedText) selectedText.textContent = seats.length ? `${seats.length} kursi · ${seats.join(', ')}` : 'Belum ada kursi dipilih';
      if (subtotalText) subtotalText.textContent = formatRupiah(subtotal);
      if (discountText) discountText.textContent = '− ' + formatRupiah(discount);
      if (totalText) totalText.textContent = formatRupiah(total);
      if (submit) submit.disabled = seats.length < 1 || seats.length > 5;
    }

    seatButtons.forEach((button) => {
      button.addEventListener('click', () => {
        if (button.disabled || button.classList.contains('taken')) return;
        const seats = selected();
        const exists = seats.includes(button.dataset.seat);
        if (!exists && seats.length >= 5) {
          window.alert('Maksimal 5 kursi per pesanan.');
          return;
        }
        button.classList.toggle('sel', !exists);
        button.setAttribute('aria-pressed', exists ? 'false' : 'true');
        if (promoValid) { promoValid = false; promoDiscount = 0; if (promoMessage) promoMessage.textContent = 'Jumlah kursi berubah. Terapkan ulang kode promo untuk memperbarui diskon.'; }
        refreshBooking();
      });
    });

    if (promoApply && promoInput) {
      promoApply.addEventListener('click', async () => {
        const code = promoInput.value.trim().toUpperCase();
        const count = selected().length;
        const message = promoMessage;
        if (!code) {
          promoValid = false; promoDiscount = 0;
          if (message) message.textContent = 'Masukkan kode promo terlebih dahulu.';
          refreshBooking(); return;
        }
        if (!count) {
          if (message) message.textContent = 'Pilih kursi terlebih dahulu agar promo dapat dihitung.';
          return;
        }
        promoApply.disabled = true;
        if (message) message.textContent = 'Memeriksa kode promo…';
        try {
          const data = new FormData();
          data.append('code', code);
          data.append('quantity', String(count));
          data.append('train_id', $('[name="train_id"]', bookingForm)?.value || '');
          data.append('_csrf', $('[name="_csrf"]', bookingForm)?.value || '');
          const response = await fetch(promoEndpoint, { method: 'POST', body: data, credentials: 'same-origin' });
          const result = await response.json();
          promoValid = Boolean(result.valid);
          promoDiscount = Number(result.discount || 0);
          if (message) message.textContent = result.message || (promoValid ? 'Kode promo berhasil digunakan.' : 'Kode promo tidak dapat digunakan.');
          if (promoValid) promoInput.value = code;
          refreshBooking();
        } catch (error) {
          promoValid = false; promoDiscount = 0;
          if (message) message.textContent = 'Promo belum dapat diperiksa. Periksa koneksi lalu coba lagi.';
          refreshBooking();
        } finally {
          promoApply.disabled = false;
        }
      });
    }
    refreshBooking();
  }

  // Payment method selector.
  $$('[data-payment-method]').forEach((option) => {
    option.addEventListener('click', () => {
      const group = option.closest('[data-payment-group]');
      if (!group) return;
      $$('[data-payment-method]', group).forEach((item) => {
        const active = item === option;
        item.classList.toggle('on', active);
        item.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      const methodInput = $('[name="method"]', group.closest('form'));
      if (methodInput) methodInput.value = option.dataset.paymentMethod;
      const payLabel = $('[data-pay-label]');
      if (payLabel) payLabel.textContent = option.dataset.paymentMethod === 'TRANSFER_MANUAL' ? 'Kirim bukti pembayaran' : 'Bayar sekarang';
      const proofInput = $('#proof');
      if (proofInput) proofInput.required = option.dataset.paymentMethod === 'TRANSFER_MANUAL';
      const transferFields = $('#transfer-fields');
      if (transferFields) transferFields.hidden = option.dataset.paymentMethod !== 'TRANSFER_MANUAL';
      const walletNote = $('#wallet-note');
      if (walletNote) walletNote.hidden = option.dataset.paymentMethod !== 'WALLET';
    });
  });

  // Booking countdown uses the server-provided expires_at timestamp.
  const countdown = $('[data-countdown]');
  if (countdown) {
    const expiresAt = Number(countdown.dataset.countdown) * 1000;
    const output = $('[data-countdown-value]', countdown);
    const paymentSubmit = $('#payment-submit');
    let timer = 0;
    const update = () => {
      const seconds = Math.max(0, Math.floor((expiresAt - Date.now()) / 1000));
      if (output) output.textContent = `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;
      if (seconds <= 0) {
        if (paymentSubmit) paymentSubmit.disabled = true;
        countdown.classList.add('expired');
        const label = $('[data-countdown-label]', countdown);
        if (label) label.textContent = 'Waktu pembayaran telah habis.';
        clearInterval(timer);
      }
    };
    update();
    timer = window.setInterval(update, 1000);
  }

  // Split-flap board; the board only animates once when it enters the page.
  const flapLetters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789: ';
  $$('.flap[data-t]').forEach((element, rowIndex) => {
    const target = element.dataset.t || '';
    element.innerHTML = '';
    [...target].forEach((character, index) => {
      const tile = document.createElement('span');
      tile.textContent = character === ' ' ? '\u00a0' : character;
      element.appendChild(tile);
      if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
      let turns = 0;
      const total = 3 + (index % 3);
      window.setTimeout(() => {
        const interval = window.setInterval(() => {
          tile.classList.remove('flip');
          void tile.offsetWidth;
          tile.classList.add('flip');
          tile.textContent = turns < total ? flapLetters[Math.floor(Math.random() * flapLetters.length)] : (character === ' ' ? '\u00a0' : character);
          turns += 1;
          if (turns > total) window.clearInterval(interval);
        }, 110);
      }, rowIndex * 35 + index * 25);
    });
  });

  // Timed toast dismissal.
  $$('.toast[data-auto-hide]').forEach((toast) => {
    window.setTimeout(() => toast.classList.remove('show'), 2600);
  });
})();

function confirmAction(message) {
  return window.confirm(message || 'Lanjutkan tindakan ini?');
}
