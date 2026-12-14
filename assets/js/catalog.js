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

  // Coming soon hooks (giỏ hàng / đăng nhập ở giai đoạn tiếp theo)
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-coming-soon]');
    if (!btn) return;
    e.preventDefault();
    showToast(btn.getAttribute('data-coming-soon') || 'Tính năng đang được hoàn thiện.');
  });

  // Mobile Drawer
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

  // AJAX Filter & Pagination trên category.php
  const filterForm = document.getElementById('catalogFilterForm');
  const gridEl = document.getElementById('catalogGrid');
  const paginationEl = document.getElementById('catalogPagination');
  const countEl = document.getElementById('catalogResultCount');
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
        const ratingText = item.rating_avg > 0 ? Number(item.rating_avg).toFixed(1) : 'Mới';
        const reviewHtml = item.review_count > 0 ? ` <em>(${item.review_count})</em>` : '';
        const discountHtml = item.discount_percent > 0
          ? `<span class="badge-discount">-${item.discount_percent}%</span>` : '';
        const soldOutHtml = Number(item.total_stock) <= 0
          ? `<span class="badge-soldout">Tạm hết hàng</span>` : '';
        const oldPriceHtml = item.discount_percent > 0
          ? `<del class="price-old">${escapeHtml(item.formatted_old_price)}</del>` : '';

        return `
          <article class="product-card">
            <a href="${escapeHtml(item.detail_url)}" class="product-thumb-wrap">
              <img src="${escapeHtml(item.image_url)}" alt="${escapeHtml(item.name)}" class="product-thumb" loading="lazy">
              ${discountHtml}
              ${soldOutHtml}
            </a>
            <div class="product-card-body">
              <div class="product-brand-line">
                <span class="product-brand">${escapeHtml(item.brand_name)}</span>
                <span class="product-cat-tag">${escapeHtml(item.category_name)}</span>
              </div>
              <h3 class="product-title">
                <a href="${escapeHtml(item.detail_url)}">${escapeHtml(item.name)}</a>
              </h3>
              <div class="product-stats">
                <span class="rating-pill">★ ${ratingText}${reviewHtml}</span>
                <span class="sold-count">Đã bán ${item.sold_count}</span>
              </div>
              <div class="product-price-row">
                <strong class="price-current">${escapeHtml(item.formatted_price)}</strong>
                ${oldPriceHtml}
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
      const params = buildQueryParams(page);
      const queryStr = params.toString();
      if (pushUrl) {
        const nextUrl = `${baseUrl}/category.php${queryStr ? '?' + queryStr : ''}`;
        window.history.replaceState({}, '', nextUrl);
      }

      gridEl.style.opacity = '0.55';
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
      } finally {
        gridEl.style.opacity = '1';
      }
    }

    filterForm.addEventListener('submit', (e) => {
      e.preventDefault();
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
        fetchCatalog(1);
      });
    }
  }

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
    const skuEl = document.getElementById('detailSku');
    const stockEl = document.getElementById('detailStock');
    const batchEl = document.getElementById('detailBatch');
    const expEl = document.getElementById('detailExpiry');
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
        if (skuEl) skuEl.textContent = d.sku || '-';
        if (stockEl) {
          const st = Number(d.stock || 0);
          stockEl.textContent = st > 0 ? `Còn ${st} sản phẩm` : 'Tạm hết hàng';
        }
        if (batchEl) batchEl.textContent = d.batchNo || 'Đang cập nhật';
        if (expEl) expEl.textContent = d.expiryDate || 'Không áp dụng';
        if (addCartBtn) {
          addCartBtn.dataset.variantId = d.variantId || '';
          addCartBtn.disabled = Number(d.stock || 0) <= 0;
        }
        if (d.imageUrl) {
          setMainImage(d.imageUrl);
        }
      });
    });
  }
})();
