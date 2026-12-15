(() => {
  const baseUrl = document.body.dataset.baseUrl || '';

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function showToast(message) {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    const el = document.createElement('div');
    el.className = 'toast-msg';
    el.textContent = message;
    container.appendChild(el);
    setTimeout(() => el.remove(), 3200);
  }

  // Coming soon hooks
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-coming-soon]');
    if (!btn) return;
    e.preventDefault();
    showToast(btn.getAttribute('data-coming-soon') || 'Tính năng đang được hoàn thiện.');
  });

  // Mobile Category Drawer
  const drawer = document.getElementById('mobileDrawer');
  const backdrop = document.getElementById('mobileDrawerBackdrop');
  const openBtn = document.getElementById('mobileMenuOpen');
  const closeBtn = document.getElementById('mobileMenuClose');

  function toggleDrawer(open) {
    if (!drawer || !backdrop) return;
    drawer.classList.toggle('is-open', open);
    drawer.setAttribute('aria-hidden', open ? 'false' : 'true');
    backdrop.hidden = !open;
  }

  if (openBtn) openBtn.addEventListener('click', () => toggleDrawer(true));
  if (closeBtn) closeBtn.addEventListener('click', () => toggleDrawer(false));
  if (backdrop) backdrop.addEventListener('click', () => toggleDrawer(false));

  // Mobile Filter Drawer trên category.php
  const filterSidebar = document.getElementById('filterSidebar');
  const filterBackdrop = document.getElementById('filterDrawerBackdrop');
  const filterOpenBtn = document.getElementById('filterDrawerOpen');
  const filterCloseBtn = document.getElementById('filterDrawerClose');

  function toggleFilterDrawer(open) {
    if (!filterSidebar || !filterBackdrop) return;
    filterSidebar.classList.toggle('is-open', open);
    filterBackdrop.hidden = !open;
  }

  if (filterOpenBtn) filterOpenBtn.addEventListener('click', () => toggleFilterDrawer(true));
  if (filterCloseBtn) filterCloseBtn.addEventListener('click', () => toggleFilterDrawer(false));
  if (filterBackdrop) filterBackdrop.addEventListener('click', () => toggleFilterDrawer(false));

  // AJAX Filter, Skeleton, Active Chips & Pagination trên category.php
  const filterForm = document.getElementById('catalogFilterForm');
  const gridEl = document.getElementById('catalogGrid');
  const paginationEl = document.getElementById('catalogPagination');
  const countEl = document.getElementById('catalogResultCount');
  const chipsEl = document.getElementById('activeFilterChips');
  const sortEl = document.getElementById('filterSort');
  const resetBtn = document.getElementById('resetFiltersBtn');

  if (filterForm && gridEl) {
    let debounceTimer = null;

    function buildQueryParams(page = 1) {
      const fd = new FormData(filterForm);
      if (sortEl) {
        fd.set('sort', sortEl.value);
      }
      fd.set('page', String(page));
      const params = new URLSearchParams();
      for (const [k, v] of fd.entries()) {
        if (String(v).trim() !== '' && !(k === 'category_id' && v === '0')) {
          params.append(k, String(v));
        }
      }
      return params;
    }

    function renderActiveChips() {
      if (!chipsEl) return;
      const chips = [];

      const kw = document.getElementById('filterKeyword');
      if (kw && kw.value.trim() !== '') {
        chips.push({ label: `Từ khoá: "${kw.value.trim()}"`, clear: () => { kw.value = ''; } });
      }

      const catSel = document.getElementById('filterCategory');
      if (catSel && catSel.value !== '0') {
        const text = catSel.options[catSel.selectedIndex]?.textContent?.replace(/^[▸•\s]+/, '') || '';
        chips.push({ label: `Danh mục: ${text}`, clear: () => { catSel.value = '0'; } });
      }

      const minP = document.getElementById('filterMinPrice');
      const maxP = document.getElementById('filterMaxPrice');
      if (minP && minP.value.trim() !== '') {
        chips.push({ label: `Từ ${Number(minP.value).toLocaleString('vi-VN')}₫`, clear: () => { minP.value = ''; } });
      }
      if (maxP && maxP.value.trim() !== '') {
        chips.push({ label: `Đến ${Number(maxP.value).toLocaleString('vi-VN')}₫`, clear: () => { maxP.value = ''; } });
      }

      filterForm.querySelectorAll('input[type="checkbox"]:checked').forEach((cb) => {
        const span = cb.closest('label')?.querySelector('span');
        const labelText = span ? span.textContent.replace(/\s*\(\d+\)$/, '').trim() : cb.value;
        chips.push({ label: labelText, clear: () => { cb.checked = false; } });
      });

      chipsEl.innerHTML = '';
      chips.forEach((chip) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'filter-chip';
        btn.innerHTML = `<span>${escapeHtml(chip.label)}</span><span aria-hidden="true">&times;</span>`;
        btn.addEventListener('click', () => {
          chip.clear();
          fetchCatalog(1);
        });
        chipsEl.appendChild(btn);
      });
    }

    function renderSkeleton(count = 6) {
      let html = '';
      for (let i = 0; i < count; i++) {
        html += `
          <div class="skeleton-card" aria-hidden="true">
            <div class="skeleton-box skeleton-thumb"></div>
            <div class="skeleton-box skeleton-line short"></div>
            <div class="skeleton-box skeleton-line"></div>
          </div>`;
      }
      gridEl.innerHTML = html;
    }

    function renderCards(items) {
      if (!items || items.length === 0) {
        gridEl.innerHTML = `
          <div class="empty-state" style="grid-column: 1 / -1;">
            <p><strong>Không tìm thấy sản phẩm phù hợp với bộ lọc hiện tại.</strong></p>
            <p style="color:var(--text-muted); margin-bottom:14px;">Thử nới rộng khoảng giá hoặc xoá bớt điều kiện lọc.</p>
            <button type="button" class="btn btn-outline btn-sm" id="inlineResetBtn">Xem toàn bộ sản phẩm</button>
          </div>`;
        const inlineReset = document.getElementById('inlineResetBtn');
        if (inlineReset && resetBtn) {
          inlineReset.addEventListener('click', () => resetBtn.click());
        }
        return;
      }

      gridEl.innerHTML = items.map((item) => {
        const ratingHtml = item.rating_avg > 0
          ? `<span class="rating-pill">★ ${Number(item.rating_avg).toFixed(1)}${item.review_count > 0 ? ` <em>(${item.review_count})</em>` : ''}</span>`
          : '';
        const discountHtml = item.discount_percent > 0
          ? `<span class="badge-discount">-${item.discount_percent}%</span>` : '';
        const soldOutHtml = Number(item.total_stock) <= 0
          ? `<span class="badge-soldout">Tạm hết hàng</span>` : '';
        const oldPriceHtml = item.discount_percent > 0
          ? `<del class="price-old">${escapeHtml(item.formatted_old_price)}</del>` : '';
        const soldHtml = Number(item.sold_count) > 0
          ? `<span class="sold-count">Đã bán ${item.sold_count}</span>` : '';
        const ctaText = Number(item.variant_count) > 1
          ? `Chọn phiên bản (${item.variant_count})` : 'Xem chi tiết';

        let swatchesHtml = '';
        if (Array.isArray(item.shades) && item.shades.length > 0) {
          const dots = item.shades.slice(0, 5).map((s) =>
            `<span class="card-swatch-dot" style="background:${escapeHtml(s.hex)}" title="${escapeHtml(s.name)}"></span>`
          ).join('');
          const more = item.shades.length > 5 ? `<span class="card-swatch-more">+${item.shades.length - 5}</span>` : '';
          swatchesHtml = `<div class="card-swatches">${dots}${more}</div>`;
        }

        return `
          <article class="product-card">
            <a href="${escapeHtml(item.detail_url)}" class="product-thumb-wrap">
              <img src="${escapeHtml(item.image_url)}" alt="${escapeHtml(item.name)}" class="product-thumb" loading="lazy">
              ${discountHtml}
              ${soldOutHtml}
              <span class="card-quick-cta">${ctaText}</span>
            </a>
            <div class="product-card-body">
              <div class="product-brand-line">
                <span class="product-brand">${escapeHtml(item.brand_name)}</span>
                ${ratingHtml}
              </div>
              <h3 class="product-title">
                <a href="${escapeHtml(item.detail_url)}">${escapeHtml(item.name)}</a>
              </h3>
              ${swatchesHtml}
              <div class="product-price-row">
                <strong class="price-current">${escapeHtml(item.formatted_price)}</strong>
                ${oldPriceHtml}
                ${soldHtml}
              </div>
            </div>
          </article>`;
      }).join('');
    }

    function renderPagination(currentPage, totalPages) {
      if (!paginationEl) return;
      if (totalPages <= 1) {
        paginationEl.innerHTML = '';
        return;
      }
      let html = '';
      for (let p = 1; p <= totalPages; p++) {
        html += `<button type="button" class="page-btn ${p === currentPage ? 'is-active' : ''}" data-page="${p}">${p}</button>`;
      }
      paginationEl.innerHTML = html;
    }

    async function fetchCatalog(page = 1, pushUrl = true) {
      renderActiveChips();
      const params = buildQueryParams(page);
      const queryStr = params.toString();
      if (pushUrl) {
        const nextUrl = `${baseUrl}/category.php${queryStr ? '?' + queryStr : ''}`;
        window.history.replaceState({}, '', nextUrl);
      }

      renderSkeleton(6);
      try {
        const resp = await fetch(`${baseUrl}/api/products_filter.php?${queryStr}`);
        const json = await resp.json();
        if (!json.ok) {
          showToast(json.message || 'Lỗi tải dữ liệu.');
          return;
        }
        const data = json.data;
        renderCards(data.items);
        renderPagination(data.page, data.total_pages);
        if (countEl) {
          countEl.innerHTML = `Hiển thị <strong>${data.items.length}</strong> / <strong>${data.total}</strong> sản phẩm`;
        }
      } catch (err) {
        showToast('Không thể kết nối máy chủ khi lọc sản phẩm.');
      }
    }

    renderActiveChips();

    filterForm.addEventListener('submit', (e) => {
      e.preventDefault();
      toggleFilterDrawer(false);
      fetchCatalog(1);
    });

    filterForm.addEventListener('change', (e) => {
      if (e.target.matches('input[type="checkbox"], select')) {
        fetchCatalog(1);
      }
    });

    const kwInput = document.getElementById('filterKeyword');
    if (kwInput) {
      kwInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => fetchCatalog(1), 320);
      });
    }

    if (sortEl) {
      sortEl.addEventListener('change', () => fetchCatalog(1));
    }

    if (paginationEl) {
      paginationEl.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-page]');
        if (!btn) return;
        const page = Number(btn.dataset.page || 1);
        fetchCatalog(page);
        window.scrollTo({ top: 140, behavior: 'smooth' });
      });
    }

    if (resetBtn) {
      resetBtn.addEventListener('click', () => {
        filterForm.reset();
        const catSel = document.getElementById('filterCategory');
        if (catSel) catSel.value = '0';
        if (kwInput) kwInput.value = '';
        if (sortEl) sortEl.value = 'featured';
        toggleFilterDrawer(false);
        fetchCatalog(1);
      });
    }
  }

  // Product Detail: Tabs
  document.querySelectorAll('[data-tabs]').forEach((tabRoot) => {
    const btns = tabRoot.querySelectorAll('[data-tab-target]');
    const panels = tabRoot.querySelectorAll('.tab-panel');
    btns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const targetId = btn.dataset.tabTarget;
        btns.forEach((b) => {
          const active = b === btn;
          b.classList.toggle('is-active', active);
          b.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panels.forEach((p) => {
          p.hidden = p.id !== targetId;
        });
      });
    });
  });

  // Product Detail: Chọn biến thể & Gallery ảnh
  const mainImg = document.getElementById('detailMainImage');
  const thumbBtns = document.querySelectorAll('[data-gallery-thumb]');
  const variantBtns = document.querySelectorAll('[data-variant-btn]');

  function setMainImage(src) {
    if (!mainImg || !src) return;
    mainImg.src = src;
    thumbBtns.forEach((b) => {
      b.classList.toggle('is-active', b.dataset.galleryThumb === src);
    });
  }

  thumbBtns.forEach((btn) => {
    btn.addEventListener('click', () => setMainImage(btn.dataset.galleryThumb));
  });

  if (variantBtns.length > 0) {
    const priceNowEl = document.getElementById('detailPriceNow');
    const priceOldEl = document.getElementById('detailPriceOld');
    const discountEl = document.getElementById('detailDiscountBadge');
    const stockEl = document.getElementById('detailStock');
    const addCartBtn = document.getElementById('detailAddCartBtn');

    variantBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        variantBtns.forEach((b) => b.classList.remove('is-active'));
        btn.classList.add('is-active');

        const d = btn.dataset;
        if (priceNowEl) priceNowEl.textContent = d.formattedEffective || '';
        if (priceOldEl) {
          if (Number(d.discountPercent) > 0) {
            priceOldEl.textContent = d.formattedPrice || '';
            priceOldEl.hidden = false;
          } else {
            priceOldEl.hidden = true;
          }
        }
        if (discountEl) {
          if (Number(d.discountPercent) > 0) {
            discountEl.textContent = `-${d.discountPercent}%`;
            discountEl.hidden = false;
          } else {
            discountEl.hidden = true;
          }
        }
        if (stockEl) {
          const st = Number(d.stock || 0);
          stockEl.textContent = st > 0 ? 'Còn hàng' : 'Tạm hết hàng';
          stockEl.classList.toggle('is-in-stock', st > 0);
          stockEl.classList.toggle('is-out-of-stock', st <= 0);
        }
        if (addCartBtn) {
          const st = Number(d.stock || 0);
          addCartBtn.dataset.variantId = d.variantId || '';
          addCartBtn.disabled = st <= 0;
          const qtyInput = document.getElementById('detailQtyInput');
          if (qtyInput) {
            qtyInput.max = String(Math.max(1, st));
            qtyInput.disabled = st <= 0;
            if (Number(qtyInput.value) > st && st > 0) {
              qtyInput.value = String(st);
            }
          }
        }
        if (d.imageUrl) {
          setMainImage(d.imageUrl);
        }
      });
    });
  }
})();
