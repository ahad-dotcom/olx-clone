// OLX Pakistan - Main JavaScript

document.addEventListener('DOMContentLoaded', function() {

  // Auto-dismiss alerts after 4s
  setTimeout(() => {
    document.querySelectorAll('.alert').forEach(a => {
      const bsAlert = new bootstrap.Alert(a);
      bsAlert.close();
    });
  }, 4000);

  // Image upload preview
  const uploadInput = document.getElementById('adImages');
  const previewGrid = document.getElementById('previewGrid');
  if (uploadInput && previewGrid) {
    uploadInput.addEventListener('change', function() {
      previewGrid.innerHTML = '';
      Array.from(this.files).forEach((file, i) => {
        if (!file.type.startsWith('image/')) return;
        const reader = new FileReader();
        reader.onload = e => {
          const div = document.createElement('div');
          div.className = 'preview-item';
          div.innerHTML = `<img src="${e.target.result}" alt="preview">
            <button type="button" class="preview-remove" onclick="this.parentElement.remove()">
              <i class="fas fa-times"></i>
            </button>
            ${i === 0 ? '<span class="badge-featured" style="position:absolute;bottom:4px;left:4px;font-size:9px;padding:2px 6px;border-radius:8px">Primary</span>' : ''}`;
          previewGrid.appendChild(div);
        };
        reader.readAsDataURL(file);
      });
    });

    // Drag & drop
    const dropZone = document.querySelector('.image-upload-zone');
    if (dropZone) {
      dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.classList.add('dragover'); });
      dropZone.addEventListener('dragleave', () => dropZone.classList.remove('dragover'));
      dropZone.addEventListener('drop', e => {
        e.preventDefault();
        dropZone.classList.remove('dragover');
        uploadInput.files = e.dataTransfer.files;
        uploadInput.dispatchEvent(new Event('change'));
      });
    }
  }

  // Ad image gallery
  const mainImg = document.getElementById('mainAdImg');
  if (mainImg) {
    document.querySelectorAll('.ad-thumb').forEach(thumb => {
      thumb.addEventListener('click', function() {
        mainImg.src = this.dataset.src;
        document.querySelectorAll('.ad-thumb').forEach(t => t.classList.remove('active'));
        this.classList.add('active');
      });
    });
  }

  // Price range live update
  const minPrice = document.getElementById('minPrice');
  const maxPrice = document.getElementById('maxPrice');
  if (minPrice && maxPrice) {
    [minPrice, maxPrice].forEach(input => {
      input.addEventListener('input', function() {
        const url = new URL(window.location);
        url.searchParams.set('min_price', minPrice.value);
        url.searchParams.set('max_price', maxPrice.value);
      });
    });
  }

  // Chat auto-scroll
  const chatMessages = document.querySelector('.chat-messages');
  if (chatMessages) {
    chatMessages.scrollTop = chatMessages.scrollHeight;
  }

  // Chat auto-resize textarea
  const chatTextarea = document.querySelector('.chat-input-bar textarea');
  if (chatTextarea) {
    chatTextarea.addEventListener('input', function() {
      this.style.height = 'auto';
      this.style.height = Math.min(this.scrollHeight, 120) + 'px';
    });

    // Send on Enter (Shift+Enter for newline)
    chatTextarea.addEventListener('keydown', function(e) {
      if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        document.getElementById('chatSendBtn')?.click();
      }
    });
  }

  // Lazy load images with Intersection Observer
  const lazyImgs = document.querySelectorAll('img[data-lazy]');
  if ('IntersectionObserver' in window && lazyImgs.length) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(e => {
        if (e.isIntersecting) {
          e.target.src = e.target.dataset.lazy;
          observer.unobserve(e.target);
        }
      });
    }, { rootMargin: '200px' });
    lazyImgs.forEach(img => observer.observe(img));
  }

  // Confirm delete
  document.querySelectorAll('.confirm-delete').forEach(btn => {
    btn.addEventListener('click', function(e) {
      if (!confirm('Are you sure you want to delete this ad? This cannot be undone.')) {
        e.preventDefault();
      }
    });
  });

  // Animate elements on scroll
  const animateEls = document.querySelectorAll('.animate-on-scroll');
  if ('IntersectionObserver' in window && animateEls.length) {
    const obsAnim = new IntersectionObserver((entries) => {
      entries.forEach(e => {
        if (e.isIntersecting) {
          e.target.classList.add('animate-up');
          obsAnim.unobserve(e.target);
        }
      });
    }, { threshold: 0.1 });
    animateEls.forEach(el => obsAnim.observe(el));
  }

  // Search form - category sync between hero and navbar
  const heroSearch = document.getElementById('heroSearchForm');
  if (heroSearch) {
    heroSearch.addEventListener('submit', function(e) {
      const q = this.querySelector('input[name=q]').value.trim();
      if (!q) { e.preventDefault(); }
    });
  }

  // Tooltip init
  const tooltips = document.querySelectorAll('[data-bs-toggle="tooltip"]');
  tooltips.forEach(el => new bootstrap.Tooltip(el));

  // Number formatter for price inputs
  document.querySelectorAll('.format-price').forEach(input => {
    input.addEventListener('blur', function() {
      const val = parseFloat(this.value.replace(/,/g, ''));
      if (!isNaN(val)) this.value = val;
    });
  });

});

// Chat polling
function startChatPolling(adId, otherId) {
  setInterval(() => {
    fetch(`/olx/chat/ajax.php?action=fetch&ad_id=${adId}&other_id=${otherId}`)
      .then(r => r.json())
      .then(data => {
        if (data.html) {
          const cm = document.querySelector('.chat-messages');
          if (cm && data.html !== cm.dataset.lastHash) {
            cm.innerHTML = data.html;
            cm.scrollTop = cm.scrollHeight;
            cm.dataset.lastHash = data.html;
          }
        }
      });
  }, 3000);
}

// Copy phone number
function copyPhone(phone) {
  navigator.clipboard.writeText(phone).then(() => {
    showToast('Phone number copied!', 'success');
  });
}

// Toast notification
function showToast(message, type = 'info') {
  const toastEl = document.createElement('div');
  toastEl.className = `toast align-items-center text-bg-${type === 'success' ? 'success' : type === 'error' ? 'danger' : 'primary'} border-0 position-fixed`;
  toastEl.style.cssText = 'bottom: 24px; right: 24px; z-index: 9999; min-width: 250px;';
  toastEl.innerHTML = `
    <div class="d-flex">
      <div class="toast-body fw-500">${message}</div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
    </div>`;
  document.body.appendChild(toastEl);
  const t = new bootstrap.Toast(toastEl, { delay: 3000 });
  t.show();
  toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
}
