<div class="pg-support-wrap">
      <div id="pg-support-box" class="pg-support-popover" hidden>
        <strong>Parcel Support</strong>
        <p>Hi! Need help finding your parcel? Paste your tracking number above to see parcel information.</p>
      </div>
      <button type="button" id="pg-support-toggle" class="pg-support-btn" aria-expanded="false" aria-controls="pg-support-box" aria-label="Parcel Support">
        <svg viewBox="0 0 24 24" width="26" height="26" fill="currentColor" aria-hidden="true">
          <path d="M12 3a9 9 0 0 0-9 9v5a2 2 0 0 0 2 2h2v-7H5a7 7 0 0 1 14 0h-2v7h2a2 2 0 0 0 2-2v-5a9 9 0 0 0-9-9zm-4 11h8v2H8v-2zm1 4h6v2H9v-2z"/>
        </svg>
      </button>
    </div>
  </div>

  <script>
    const supportBtn = document.getElementById('pg-support-toggle');
    const supportBox = document.getElementById('pg-support-box');
    if (supportBtn && supportBox) {
      supportBtn.addEventListener('click', () => {
        const isOpen = !supportBox.hidden;
        supportBox.hidden = isOpen;
        supportBtn.setAttribute('aria-expanded', String(!isOpen));
      });
    }
  </script>
</body>
</html>