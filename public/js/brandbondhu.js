// BrandBondhu front-end helpers. Plain JavaScript, no build step needed.
(function () {
  'use strict';

  var meta = function (name) {
    var el = document.querySelector('meta[name="' + name + '"]');
    return el ? el.getAttribute('content') : '';
  };
  var csrf = meta('csrf-token');

  function escapeHtml(text) {
    var div = document.createElement('div');
    div.textContent = text == null ? '' : String(text);
    return div.innerHTML;
  }

  // ---------- Mobile sidebar ----------
  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-toggle-sidebar]')) {
      document.body.classList.toggle('sidebar-open');
    } else if (document.body.classList.contains('sidebar-open') && !e.target.closest('.sidebar')) {
      document.body.classList.remove('sidebar-open');
    }
  });

  // ---------- Confirm before dangerous actions ----------
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form.dataset && form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
      e.preventDefault();
    }
  });

  // ---------- Copy buttons ----------
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-copy]');
    if (!btn) return;
    var text = btn.getAttribute('data-copy');
    var done = function () {
      var old = btn.textContent;
      btn.textContent = 'Copied!';
      setTimeout(function () { btn.textContent = old; }, 1500);
    };
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(done);
    } else {
      var area = document.createElement('textarea');
      area.value = text;
      document.body.appendChild(area);
      area.select();
      try { document.execCommand('copy'); } catch (err) { /* ignore */ }
      document.body.removeChild(area);
      done();
    }
  });

  // ---------- Feature 7: notification bell with polling ----------
  var bell = document.querySelector('[data-notif]');
  if (bell) {
    var feedUrl = meta('notifications-feed');
    var panel = bell.querySelector('[data-notif-panel]');
    var list = bell.querySelector('[data-notif-list]');
    var countEl = bell.querySelector('[data-notif-count]');
    var sideCount = document.querySelector('[data-notif-side-count]');
    var lastUnread = null;

    bell.querySelector('[data-notif-toggle]').addEventListener('click', function (e) {
      e.stopPropagation();
      panel.hidden = !panel.hidden;
      if (!panel.hidden) poll();
    });
    document.addEventListener('click', function (e) {
      if (!panel.hidden && !e.target.closest('[data-notif]')) panel.hidden = true;
    });

    var toast = function (title, message) {
      var wrap = document.querySelector('[data-toasts]');
      if (!wrap) return;
      var el = document.createElement('div');
      el.className = 'toast';
      el.innerHTML = '<strong>' + escapeHtml(title) + '</strong>' + escapeHtml(message);
      wrap.appendChild(el);
      setTimeout(function () { el.remove(); }, 6000);
    };

    var render = function (data) {
      var unread = data.unread || 0;
      countEl.textContent = unread > 99 ? '99+' : unread;
      countEl.hidden = unread === 0;
      if (sideCount) {
        sideCount.textContent = unread;
        sideCount.hidden = unread === 0;
      }

      if (!data.items || !data.items.length) {
        list.innerHTML = '<p class="muted" style="padding:14px;margin:0">No notifications yet.</p>';
      } else {
        list.innerHTML = data.items.map(function (n) {
          return '<a class="notif-item' + (n.read ? '' : ' unread') + '" href="' + escapeHtml(n.open_url) + '">' +
            '<strong>' + escapeHtml(n.title) + '</strong>' +
            '<span>' + escapeHtml(n.message) + '</span>' +
            '<span>' + escapeHtml(n.time) + '</span></a>';
        }).join('');
      }

      // Show a toast when a new notification arrives while the page is open.
      if (lastUnread !== null && unread > lastUnread && data.items && data.items.length) {
        var newest = data.items[0];
        toast(newest.title, newest.message);
      }
      lastUnread = unread;
    };

    var poll = function () {
      if (!feedUrl) return;
      fetch(feedUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) { if (data) render(data); })
        .catch(function () { /* offline: try again next time */ });
    };

    poll();
    setInterval(poll, 20000);
  }

  // ---------- Feature 6: payment method tabs ----------
  document.querySelectorAll('[data-pay-tab]').forEach(function (tab) {
    tab.addEventListener('click', function () {
      var method = tab.getAttribute('data-pay-tab');
      document.querySelectorAll('[data-pay-tab]').forEach(function (t) { t.classList.toggle('active', t === tab); });
      document.querySelectorAll('[data-pay-panel]').forEach(function (p) { p.hidden = p.getAttribute('data-pay-panel') !== method; });
    });
  });

  // Card number spacing: 4242424242424242 -> 4242 4242 4242 4242
  document.querySelectorAll('[data-card-number]').forEach(function (input) {
    input.addEventListener('input', function () {
      var digits = input.value.replace(/\D/g, '').slice(0, 19);
      input.value = digits.replace(/(.{4})/g, '$1 ').trim();
    });
  });

  // ---------- Feature 10: AI caption generator ----------
  var gen = document.querySelector('[data-caption-generator]');
  if (gen) {
    var button = gen.querySelector('[data-generate]');
    var results = gen.querySelector('[data-results]');
    var creditsEl = gen.querySelector('[data-credits]');
    var captionField = document.querySelector('#caption');
    var hashtagField = document.querySelector('#hashtags');
    var titleField = document.querySelector('#title');
    var topicField = gen.querySelector('[name="ai_topic"]');

    if (titleField && topicField) {
      titleField.addEventListener('input', function () {
        if (!topicField.dataset.touched) topicField.value = titleField.value;
      });
      topicField.addEventListener('input', function () { topicField.dataset.touched = '1'; });
    }

    button.addEventListener('click', function () {
      var value = function (name) { var el = gen.querySelector('[name="' + name + '"]'); return el ? el.value : ''; };
      var emojis = gen.querySelector('[name="ai_emojis"]');
      var platform = document.querySelector('[name="platform"]');

      if (!value('ai_topic').trim()) {
        results.innerHTML = '<div class="alert alert-warn">Write what the post is about first.</div>';
        return;
      }

      button.disabled = true;
      button.textContent = 'Generating...';
      results.innerHTML = '';

      fetch(gen.getAttribute('data-url'), {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify({
          topic: value('ai_topic'),
          details: value('ai_details'),
          tone: value('ai_tone'),
          language: value('ai_language'),
          platform: platform ? platform.value : 'facebook',
          emojis: emojis && emojis.checked ? 1 : 0
        })
      })
        .then(function (r) { return r.json().then(function (body) { return { ok: r.ok, body: body }; }); })
        .then(function (res) {
          if (!res.ok) {
            var msg = res.body.message || 'Could not generate captions.';
            if (res.body.errors) msg = Object.values(res.body.errors).map(function (e) { return e[0]; }).join(' ');
            results.innerHTML = '<div class="alert alert-error">' + escapeHtml(msg) + '</div>';
            return;
          }
          if (typeof res.body.credits !== 'undefined') {
            if (creditsEl) creditsEl.textContent = res.body.credits;
            var sideCredits = document.querySelector('[data-sidebar-credits]');
            if (sideCredits) sideCredits.textContent = res.body.credits;
          }
          var tags = (res.body.hashtags || []).join(' ');
          results.innerHTML = res.body.captions.map(function (c, i) {
            return '<div class="caption-result"><div>' + escapeHtml(c) + '</div>' +
              '<div class="row"><button type="button" class="btn btn-sm" data-use="' + i + '">Use this caption</button></div></div>';
          }).join('') + '<p class="help mt">Suggested hashtags: ' + escapeHtml(tags) + '</p>';

          results.querySelectorAll('[data-use]').forEach(function (b) {
            b.addEventListener('click', function () {
              if (captionField) captionField.value = res.body.captions[parseInt(b.getAttribute('data-use'), 10)];
              if (hashtagField && !hashtagField.value.trim()) hashtagField.value = tags;
              b.textContent = 'Added to the post';
            });
          });
        })
        .catch(function () {
          results.innerHTML = '<div class="alert alert-error">Network error. Please try again.</div>';
        })
        .finally(function () {
          button.disabled = false;
          button.textContent = 'Generate captions';
        });
    });
  }

  // ---------- Post form: hide schedule fields for drafts ----------
  var statusSelect = document.querySelector('[data-post-status]');
  if (statusSelect) {
    var toggleSchedule = function () {
      var box = document.querySelector('[data-schedule-fields]');
      if (box) box.style.display = statusSelect.value === 'scheduled' ? '' : 'none';
    };
    statusSelect.addEventListener('change', toggleSchedule);
    toggleSchedule();
  }

  // ---------- Live colour preview on the brand kit edit page ----------
  document.querySelectorAll('[data-color-input]').forEach(function (input) {
    var text = document.querySelector('[data-color-text="' + input.getAttribute('data-color-input') + '"]');
    input.addEventListener('input', function () { if (text) text.value = input.value.toUpperCase(); });
    if (text) text.addEventListener('input', function () { if (/^#[0-9a-f]{6}$/i.test(text.value)) input.value = text.value; });
  });

  // ---------- Feature 11: AI Hashtag & SEO generator ----------
  var seoBox = document.querySelector('[data-seo-generator]');
  if (seoBox) {
    var seoBtn = seoBox.querySelector('[data-seo-run]');
    var seoOut = seoBox.querySelector('[data-seo-results]');
    var seoCredits = document.querySelector('[data-seo-credits]');

    seoBtn.addEventListener('click', function () {
      var val = function (n) { var el = seoBox.querySelector('[name="' + n + '"]'); return el ? el.value : ''; };
      if (!val('topic').trim()) {
        seoOut.innerHTML = '<div class="alert alert-warn">Enter a product, campaign or topic first.</div>';
        return;
      }
      seoBtn.disabled = true;
      seoBtn.textContent = 'Generating...';
      seoOut.innerHTML = '';

      fetch(seoBox.getAttribute('data-url'), {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify({
          topic: val('topic'),
          industry: val('industry'),
          platform: val('platform'),
          language: val('language'),
          keywords: val('keywords')
        })
      })
        .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, body: b }; }); })
        .then(function (res) {
          if (!res.ok) {
            var msg = res.body.message || 'Could not generate SEO copy.';
            if (res.body.errors) msg = Object.values(res.body.errors).map(function (e) { return e[0]; }).join(' ');
            seoOut.innerHTML = '<div class="alert alert-error">' + escapeHtml(msg) + '</div>';
            return;
          }
          if (typeof res.body.credits !== 'undefined') {
            if (seoCredits) seoCredits.textContent = res.body.credits;
            var sc = document.querySelector('[data-sidebar-credits]');
            if (sc) sc.textContent = res.body.credits;
          }
          var tagsStr = (res.body.hashtags || []).join(' ');
          var kwStr = (res.body.seo_keywords || []).join(', ');
          seoOut.innerHTML =
            '<div class="seo-result-box">' +
              '<div><strong>Hashtags</strong><p style="margin-top:4px">' + escapeHtml(tagsStr) + '</p></div>' +
              '<div><strong>SEO Title</strong><p style="margin-top:4px">' + escapeHtml(res.body.seo_title || '') + '</p></div>' +
              '<div><strong>SEO Description</strong><p style="margin-top:4px">' + escapeHtml(res.body.seo_description || '') + '</p></div>' +
              '<div><strong>Keywords</strong><p class="small muted" style="margin-top:4px">' + escapeHtml(kwStr) + '</p></div>' +
              '<div class="row mt">' +
                '<button type="button" class="btn btn-sm" data-seo-fill-form>Use in template form</button>' +
                '<button type="button" class="btn btn-secondary btn-sm" data-copy="' + escapeHtml(tagsStr) + '">Copy hashtags</button>' +
              '</div>' +
            '</div>';

          var fillBtn = seoOut.querySelector('[data-seo-fill-form]');
          if (fillBtn) {
            fillBtn.addEventListener('click', function () {
              var form = document.querySelector('[data-seo-save-form]');
              if (!form) return;
              form.querySelector('[name="name"]').value = val('topic').slice(0, 80) + ' template';
              form.querySelector('[name="category"]').value = val('industry');
              form.querySelector('[name="language"]').value = val('language');
              form.querySelector('[name="hashtags"]').value = tagsStr;
              form.querySelector('[name="seo_title"]').value = res.body.seo_title || '';
              form.querySelector('[name="seo_description"]').value = res.body.seo_description || '';
              form.querySelector('[name="seo_keywords"]').value = kwStr;
              fillBtn.textContent = 'Filled in form →';
            });
          }
        })
        .catch(function () {
          seoOut.innerHTML = '<div class="alert alert-error">Network error. Please try again.</div>';
        })
        .finally(function () {
          seoBtn.disabled = false;
          seoBtn.textContent = 'Generate hashtags & SEO';
        });
    });
  }

  // ---------- Feature 12: Live Banner & Template Editor ----------
  var bannerEd = document.querySelector('[data-banner-editor]');
  if (bannerEd) {
    var pv = bannerEd.querySelector('[data-banner-preview]');
    var pvDims = bannerEd.querySelector('[data-preview-dims]');
    var getBe = function (k) { var el = bannerEd.querySelector('[data-be="' + k + '"]'); return el ? el.value : ''; };

    var syncBanner = function () {
      if (!pv) return;
      pv.style.backgroundColor = getBe('bg_color') || '#4F46E5';
      pv.style.color = getBe('text_color') || '#FFFFFF';
      pv.style.fontFamily = "'" + (getBe('font') || 'Poppins') + "', system-ui, sans-serif";
      pv.className = 'banner-preview banner-layout-' + (getBe('layout') || 'centered');

      var badge = pv.querySelector('[data-pv-badge]');
      var hl = pv.querySelector('[data-pv-headline]');
      var sub = pv.querySelector('[data-pv-subheadline]');
      var cta = pv.querySelector('[data-pv-cta]');
      var accent = getBe('accent_color') || '#F59E0B';

      if (badge) { badge.textContent = getBe('badge'); badge.hidden = !getBe('badge').trim(); badge.style.background = accent; }
      if (hl) hl.textContent = getBe('headline');
      if (sub) { sub.textContent = getBe('subheadline'); sub.hidden = !getBe('subheadline').trim(); }
      if (cta) { cta.textContent = getBe('cta'); cta.hidden = !getBe('cta').trim(); cta.style.background = accent; }
      if (pvDims) pvDims.textContent = (getBe('width') || 1080) + '×' + (getBe('height') || 1080);
    };

    bannerEd.querySelectorAll('[data-be]').forEach(function (el) {
      el.addEventListener('input', syncBanner);
      el.addEventListener('change', syncBanner);
    });

    var catSel = bannerEd.querySelector('[data-banner-category]');
    if (catSel) {
      catSel.addEventListener('change', function () {
        var opt = catSel.options[catSel.selectedIndex];
        if (opt && opt.dataset.w && opt.dataset.h) {
          bannerEd.querySelector('[data-be="width"]').value = opt.dataset.w;
          bannerEd.querySelector('[data-be="height"]').value = opt.dataset.h;
          syncBanner();
        }
      });
    }

    var kitBtn = bannerEd.querySelector('[data-apply-brand-kit]');
    if (kitBtn) {
      kitBtn.addEventListener('click', function () {
        bannerEd.querySelector('[data-be="bg_color"]').value = kitBtn.dataset.bg || '#4F46E5';
        bannerEd.querySelector('[data-be="accent_color"]').value = kitBtn.dataset.accent || '#F59E0B';
        bannerEd.querySelector('[data-be="text_color"]').value = kitBtn.dataset.text || '#FFFFFF';
        if (kitBtn.dataset.headline) bannerEd.querySelector('[data-be="headline"]').value = kitBtn.dataset.headline;
        if (kitBtn.dataset.subheadline) bannerEd.querySelector('[data-be="subheadline"]').value = kitBtn.dataset.subheadline;
        syncBanner();
      });
    }

    var bgFileInput = bannerEd.querySelector('#b_bg_image');
    var activeBgUrl = pv ? (pv.getAttribute('data-bg-url') || '') : '';
    if (bgFileInput && pv) {
      bgFileInput.addEventListener('change', function () {
        if (bgFileInput.files && bgFileInput.files[0]) {
          activeBgUrl = URL.createObjectURL(bgFileInput.files[0]);
          pv.style.backgroundImage = 'linear-gradient(rgba(0,0,0,.45),rgba(0,0,0,.45)),url("' + activeBgUrl + '")';
          pv.style.backgroundSize = 'cover';
          pv.style.backgroundPosition = 'center';
        }
      });
    }

    var dlBtn = bannerEd.querySelector('[data-banner-download]');
    if (dlBtn) {
      dlBtn.addEventListener('click', function () {
        var w = Math.min(1600, Math.max(400, parseInt(getBe('width'), 10) || 1080));
        var h = Math.min(1920, Math.max(400, parseInt(getBe('height'), 10) || 1080));
        var canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        var ctx = canvas.getContext('2d');

        var finishDraw = function () {
          var accent = getBe('accent_color') || '#F59E0B';
          var textCol = getBe('text_color') || '#FFFFFF';
          var centered = getBe('layout') === 'centered';
          var x = centered ? w / 2 : 90;
          ctx.textAlign = centered ? 'center' : 'left';

          if (getBe('layout') === 'split') {
            ctx.fillStyle = accent;
            ctx.fillRect(0, 0, 28, h);
          }

          var badgeTxt = getBe('badge').trim();
          if (badgeTxt) {
            ctx.font = 'bold 26px sans-serif';
            ctx.fillStyle = accent;
            ctx.fillText(badgeTxt.toUpperCase(), x, h * 0.34);
          }

          ctx.fillStyle = textCol;
          ctx.font = 'bold ' + Math.round(w * 0.068) + 'px ' + (getBe('font') || 'sans-serif');
          ctx.fillText(getBe('headline') || 'BrandBondhu', x, h * 0.48, w - 160);

          if (getBe('subheadline').trim()) {
            ctx.font = Math.round(w * 0.032) + 'px sans-serif';
            ctx.fillText(getBe('subheadline'), x, h * 0.58, w - 160);
          }

          if (getBe('cta').trim()) {
            ctx.font = 'bold 30px sans-serif';
            ctx.fillStyle = accent;
            ctx.fillText('[ ' + getBe('cta') + ' ]', x, h * 0.72, w - 160);
          }

          var link = document.createElement('a');
          link.download = (document.querySelector('#b_name')?.value || 'banner').toLowerCase().replace(/[^a-z0-9]+/g, '-') + '.png';
          link.href = canvas.toDataURL('image/png');
          link.click();
        };

        ctx.fillStyle = getBe('bg_color') || '#4F46E5';
        ctx.fillRect(0, 0, w, h);

        if (activeBgUrl) {
          var img = new Image();
          img.crossOrigin = 'anonymous';
          img.onload = function () {
            ctx.drawImage(img, 0, 0, w, h);
            ctx.fillStyle = 'rgba(0,0,0,0.45)';
            ctx.fillRect(0, 0, w, h);
            finishDraw();
          };
          img.onerror = finishDraw;
          img.src = activeBgUrl;
        } else {
          finishDraw();
        }
      });
    }

    syncBanner();
  }

  // ---------- Feature 13: auto-pull product data into caption generator ----------
  var prodPull = document.querySelector('[data-product-pull]');
  if (prodPull) {
    prodPull.addEventListener('change', function () {
      var opt = prodPull.options[prodPull.selectedIndex];
      if (!opt || !opt.value) return;
      var topicEl = document.querySelector('#ai_topic');
      var detailsEl = document.querySelector('#ai_details');
      var titleEl = document.querySelector('#title');
      if (topicEl && opt.dataset.name) { topicEl.value = opt.dataset.name; topicEl.dataset.touched = '1'; }
      if (detailsEl && opt.dataset.details) detailsEl.value = opt.dataset.details;
      if (titleEl && !titleEl.value.trim() && opt.dataset.name) titleEl.value = opt.dataset.name;
    });
  }

  // ---------- Feature 21: AI Product Description Writer ----------
  var prodAi = document.querySelector('[data-product-ai]');
  if (prodAi) {
    var pdBtn = prodAi.querySelector('[data-ai-generate]');
    var pdOut = prodAi.querySelector('[data-ai-output]');
    var pdCredits = prodAi.querySelector('[data-ai-credits]');

    var runProductAi = function () {
      var fd = new FormData();
      fd.append('keywords', prodAi.querySelector('[name="ai_keywords"]')?.value || '');
      fd.append('tone', prodAi.querySelector('[name="ai_tone"]')?.value || 'friendly');
      fd.append('language', prodAi.querySelector('[name="ai_language"]')?.value || 'en');
      fd.append('category', document.querySelector('#p_category')?.value || '');
      fd.append('price', document.querySelector('#p_price')?.value || '');
      if (prodAi.dataset.productId) fd.append('product_id', prodAi.dataset.productId);
      var saveDirect = prodAi.querySelector('[name="ai_save_direct"]');
      if (saveDirect && saveDirect.checked) fd.append('save_to_product', '1');
      var photoInput = prodAi.querySelector('[name="ai_photo"]');
      if (photoInput && photoInput.files && photoInput.files[0]) {
        fd.append('photo', photoInput.files[0]);
      }

      pdBtn.disabled = true;
      pdBtn.textContent = 'Generating...';
      pdOut.innerHTML = '';

      fetch(prodAi.getAttribute('data-url'), {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
        body: fd
      })
        .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, body: b }; }); })
        .then(function (res) {
          if (!res.ok) {
            var msg = res.body.message || 'Could not generate product description.';
            if (res.body.errors) msg = Object.values(res.body.errors).map(function (e) { return e[0]; }).join(' ');
            pdOut.innerHTML = '<div class="alert alert-error">' + escapeHtml(msg) + '</div>';
            return;
          }
          if (typeof res.body.credits !== 'undefined') {
            if (pdCredits) pdCredits.textContent = res.body.credits;
            var sc = document.querySelector('[data-sidebar-credits]');
            if (sc) sc.textContent = res.body.credits;
          }
          var bullets = (res.body.highlights || []).map(function (h) { return '<li>' + escapeHtml(h) + '</li>'; }).join('');
          pdOut.innerHTML =
            '<div class="seo-result-box">' +
              '<strong>' + escapeHtml(res.body.title) + '</strong>' +
              '<p class="small mt">' + escapeHtml(res.body.description) + '</p>' +
              '<ul class="bullets small">' + bullets + '</ul>' +
              (res.body.saved ? '<div class="badge badge-green mt">Saved to product</div>' : '') +
              '<div class="row mt">' +
                '<button type="button" class="btn btn-sm" data-pd-apply>Apply to form</button>' +
                '<button type="button" class="btn btn-secondary btn-sm" data-pd-regen>Regenerate</button>' +
              '</div>' +
            '</div>';

          var apply = function () {
            var n = document.querySelector('#p_name');
            var d = document.querySelector('#p_description');
            var h = document.querySelector('#p_highlights');
            if (n) n.value = res.body.title;
            if (d) d.value = res.body.description;
            if (h) h.value = (res.body.highlights || []).join('\n');
          };

          if (res.body.saved) apply();
          pdOut.querySelector('[data-pd-apply]')?.addEventListener('click', function (e) {
            apply();
            e.target.textContent = 'Applied ✓';
          });
          pdOut.querySelector('[data-pd-regen]')?.addEventListener('click', runProductAi);
        })
        .catch(function () {
          pdOut.innerHTML = '<div class="alert alert-error">Network error. Please try again.</div>';
        })
        .finally(function () {
          pdBtn.disabled = false;
          pdBtn.textContent = 'Generate description';
        });
    };

    pdBtn.addEventListener('click', runProductAi);
  }

  // ---------- Features 18 & 20: Order builder & live coupon validation ----------
  var ob = document.querySelector('[data-order-builder]');
  if (ob) {
    var itemsWrap = ob.querySelector('[data-order-items]');
    var addBtn = ob.querySelector('[data-add-item]');
    var deliveryEl = ob.querySelector('[data-delivery-fee]');
    var couponInput = ob.querySelector('[data-coupon-input]');
    var couponBtn = ob.querySelector('[data-check-coupon]');
    var couponFb = ob.querySelector('[data-coupon-feedback]');
    var existCust = ob.querySelector('[data-existing-customer]');
    var newCustBox = ob.querySelector('[data-new-customer-fields]');
    var appliedDiscount = 0;

    var toggleNewCustomer = function () {
      if (!existCust || !newCustBox) return;
      newCustBox.style.display = existCust.value ? 'none' : '';
    };
    if (existCust) { existCust.addEventListener('change', toggleNewCustomer); toggleNewCustomer(); }

    var reindex = function () {
      itemsWrap.querySelectorAll('[data-order-line]').forEach(function (row, idx) {
        row.querySelector('[data-line-product]').name = 'items[' + idx + '][product_id]';
        row.querySelector('[data-line-qty]').name = 'items[' + idx + '][quantity]';
      });
    };

    var recalc = function () {
      var subtotal = 0;
      itemsWrap.querySelectorAll('[data-order-line]').forEach(function (row) {
        var sel = row.querySelector('[data-line-product]');
        var qty = Math.max(1, parseInt(row.querySelector('[data-line-qty]').value, 10) || 1);
        var price = sel && sel.options[sel.selectedIndex] ? parseInt(sel.options[sel.selectedIndex].dataset.price, 10) || 0 : 0;
        var line = price * qty;
        subtotal += line;
        row.querySelector('[data-line-total]').textContent = '৳' + line.toLocaleString();
      });
      var delivery = Math.max(0, parseInt(deliveryEl?.value, 10) || 0);
      var discount = Math.min(subtotal, appliedDiscount);
      var total = Math.max(0, subtotal - discount) + delivery;
      ob.querySelector('[data-sum-subtotal]').textContent = '৳' + subtotal.toLocaleString();
      ob.querySelector('[data-sum-discount]').textContent = '-৳' + discount.toLocaleString();
      ob.querySelector('[data-sum-delivery]').textContent = '৳' + delivery.toLocaleString();
      ob.querySelector('[data-sum-total]').textContent = '৳' + total.toLocaleString();
      return subtotal;
    };

    itemsWrap.addEventListener('input', function () { appliedDiscount = 0; recalc(); });
    itemsWrap.addEventListener('change', function () { appliedDiscount = 0; recalc(); });
    deliveryEl?.addEventListener('input', recalc);

    addBtn?.addEventListener('click', function () {
      var first = itemsWrap.querySelector('[data-order-line]');
      if (!first) return;
      var clone = first.cloneNode(true);
      clone.querySelector('[data-line-qty]').value = 1;
      itemsWrap.appendChild(clone);
      reindex();
      recalc();
    });

    itemsWrap.addEventListener('click', function (e) {
      if (!e.target.closest('[data-remove-item]')) return;
      if (itemsWrap.querySelectorAll('[data-order-line]').length <= 1) return;
      e.target.closest('[data-order-line]').remove();
      reindex();
      appliedDiscount = 0;
      recalc();
    });

    couponBtn?.addEventListener('click', function () {
      var code = (couponInput?.value || '').trim();
      var subtotal = recalc();
      if (!code) { couponFb.innerHTML = '<span class="error">Enter a coupon code first.</span>'; return; }

      fetch(ob.getAttribute('data-validate-url'), {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify({ code: code, subtotal: subtotal })
      })
        .then(function (r) { return r.json().then(function (b) { return { ok: r.ok, body: b }; }); })
        .then(function (res) {
          if (!res.ok) {
            appliedDiscount = 0;
            couponFb.innerHTML = '<span class="error">' + escapeHtml(res.body.message || 'Invalid coupon.') + '</span>';
          } else {
            appliedDiscount = res.body.discount || 0;
            couponFb.innerHTML = '<span class="yes">Applied ' + escapeHtml(res.body.code) + ' (' + escapeHtml(res.body.label) + ') — saves ৳' + appliedDiscount.toLocaleString() + '</span>';
          }
          recalc();
        });
    });

    recalc();
  }
})();
