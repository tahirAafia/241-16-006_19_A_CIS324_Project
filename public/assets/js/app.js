(function () {
  const KEY = 'lms-theme';

  function preferred() {
    return localStorage.getItem(KEY) || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
  }

  function apply(t) {
    document.documentElement.setAttribute('data-theme', t === 'dark' ? 'dark' : 'light');
    localStorage.setItem(KEY, t);
  }

  apply(preferred());

  document.addEventListener('DOMContentLoaded', () => {
    // Theme toggle
    const btn = document.getElementById('theme-toggle');
    if (btn) {
      btn.addEventListener('click', () => {
        const cur = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
        apply(cur === 'dark' ? 'light' : 'dark');
      });
    }

    // Mobile menu
    const menu = document.getElementById('menu-toggle');
    const side = document.querySelector('.sidebar');
    if (menu && side) {
      menu.addEventListener('click', () => side.classList.toggle('open'));
    }

    // Confirm dialogs
    document.querySelectorAll('[data-confirm]').forEach(el => {
      el.addEventListener('click', e => {
        if (!confirm(el.getAttribute('data-confirm'))) e.preventDefault();
      });
    });

    // Live search via JSON API
    const liveSearch = document.getElementById('live-search');
    const resultsBox = document.getElementById('api-results');

    if (liveSearch && resultsBox) {
      let timer = null;

      liveSearch.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
          fetchBooks(liveSearch.value.trim());
        }, 300);
      });

      // Initial load
      fetchBooks(liveSearch.value.trim());
    }
  });

  function getFilterParams() {
    const params = new URLSearchParams(window.location.search);
    return {
      genre: params.get('genre') || '',
      available: params.has('available') ? '1' : '0'
    };
  }

  function fetchBooks(query) {
    const resultsBox = document.getElementById('api-results');
    if (!resultsBox) return;

    resultsBox.innerHTML = '<div class="muted">Loading…</div>';

    const filters = getFilterParams();
    let apiUrl = 'api/books.php?q=' + encodeURIComponent(query);

    if (filters.genre) {
      apiUrl += '&genre=' + encodeURIComponent(filters.genre);
    }
    if (filters.available === '1') {
      apiUrl += '&status=available';
    } else {
      apiUrl += '&status=all';
    }

    fetch(apiUrl, {
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin'
    })
      .then(res => {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json();
      })
      .then(json => {
        if (!json.success) {
          resultsBox.innerHTML = '<div class="empty">Could not load books.</div>';
          return;
        }

        if (json.count === 0) {
          resultsBox.innerHTML = '<div class="empty">No books found.</div>';
          return;
        }

        // Render book cards with Borrow / Reserve / Wishlist buttons
        let html = '<div class="book-grid">';
        json.data.forEach(function (b) {
          const canBorrow = b.available_copies > 0 && b.status === 'available';
          html += '<div class="book-card">';
          html += '<h3>' + escapeHtml(b.title) + '</h3>';
          html += '<div class="meta">' + escapeHtml(b.author) + '</div>';
          html += '<div class="meta">' + escapeHtml(b.genre || 'Uncategorized') + (b.isbn ? ' · ' + escapeHtml(b.isbn) : '') + '</div>';
          html += '<div>';
          if (canBorrow) {
            html += '<span class="badge b-green">' + b.available_copies + ' available</span>';
          } else {
            html += '<span class="badge b-gray">Unavailable</span>';
          }
          html += '</div>';
          html += '<div class="actions">';

          if (canBorrow) {
            html += '<form method="post" style="display:inline">' +
              '<input type="hidden" name="action" value="borrow">' +
              '<input type="hidden" name="book_id" value="' + b.id + '">' +
              '<button class="btn btn-primary btn-sm" type="submit">Borrow</button>' +
              '</form>';
          } else {
            html += '<form method="post" style="display:inline">' +
              '<input type="hidden" name="action" value="reserve">' +
              '<input type="hidden" name="book_id" value="' + b.id + '">' +
              '<button class="btn btn-outline btn-sm" type="submit">Reserve</button>' +
              '</form>';
          }

          html += '<form method="post" style="display:inline">' +
            '<input type="hidden" name="action" value="wish">' +
            '<input type="hidden" name="book_id" value="' + b.id + '">' +
            '<button class="btn btn-outline btn-sm" type="submit">♥ Wishlist</button>' +
            '</form>';

          html += '</div></div>';
        });
        html += '</div>';
        html += '<p class="muted" style="margin-top:.75rem;font-size:.85rem">' + json.count + ' book(s) found</p>';
        resultsBox.innerHTML = html;
      })
      .catch(function (err) {
        console.error('API error:', err);
        resultsBox.innerHTML = '<div class="empty">Error loading data. Open browser console (F12) for details.</div>';
      });
  }

  function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"']/g, function (m) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m];
    });
  }
})();
