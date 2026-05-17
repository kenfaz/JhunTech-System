/**
 * parts-selector.js
 * Handles the dynamic add/remove parts rows on parts.php
 * Validates quantity does not exceed available stock before submit
 */

document.addEventListener('DOMContentLoaded', () => {
  const container = document.getElementById('parts-container');
  const addBtn    = document.getElementById('add-row');
  const form      = document.getElementById('parts-form');

  if (!container || !addBtn || !form) return;

  // ── Clone a new row ──────────────────────────────────────
  function buildRow() {
    const first = container.querySelector('.parts-row');
    const clone = first.cloneNode(true);

    // Clear values in cloned row
    clone.querySelectorAll('select, input').forEach(el => {
      el.value = '';
    });

    // Enable remove button on cloned rows
    clone.querySelector('.remove-row').disabled = false;

    attachRowListeners(clone);
    return clone;
  }

  // ── Attach listeners to a row ────────────────────────────
  function attachRowListeners(row) {
    const select   = row.querySelector('.item-select');
    const qtyInput = row.querySelector('.qty-input');
    const removeBtn = row.querySelector('.remove-row');

    // When item changes — update max on qty input
    select.addEventListener('change', () => {
      const opt    = select.options[select.selectedIndex];
      const maxQty = parseInt(opt.dataset.qty || '0', 10);
      qtyInput.max = maxQty;
      qtyInput.placeholder = maxQty > 0 ? '1–' + maxQty : '1';
    });

    // Remove row
    removeBtn.addEventListener('click', () => {
      row.remove();
      updateRemoveButtons();
    });
  }

  // ── Keep first row's remove button disabled ──────────────
  function updateRemoveButtons() {
    const rows = container.querySelectorAll('.parts-row');
    rows.forEach((row, i) => {
      row.querySelector('.remove-row').disabled = i === 0;
    });
  }

  // ── Add row button ───────────────────────────────────────
  addBtn.addEventListener('click', () => {
    const row = buildRow();
    container.appendChild(row);
    updateRemoveButtons();
    row.querySelector('select').focus();
  });

  // ── Attach listeners to first row ───────────────────────
  attachRowListeners(container.querySelector('.parts-row'));

  // ── Form submit validation ───────────────────────────────
  form.addEventListener('submit', (e) => {
    let valid = true;

    container.querySelectorAll('.parts-row').forEach(row => {
      const select   = row.querySelector('.item-select');
      const qtyInput = row.querySelector('.qty-input');
      const opt      = select.options[select.selectedIndex];
      const maxQty   = parseInt(opt?.dataset?.qty || '0', 10);
      const qty      = parseInt(qtyInput.value, 10);

      // Reset state
      select.classList.remove('is-invalid');
      qtyInput.classList.remove('is-invalid');

      if (!select.value) {
        select.classList.add('is-invalid');
        valid = false;
      }

      if (!qty || qty < 1) {
        qtyInput.classList.add('is-invalid');
        valid = false;
      } else if (maxQty > 0 && qty > maxQty) {
        qtyInput.classList.add('is-invalid');
        qtyInput.setCustomValidity('Exceeds available stock (' + maxQty + ')');
        valid = false;
      } else {
        qtyInput.setCustomValidity('');
      }
    });

    if (!valid) {
      e.preventDefault();
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }
  });
});