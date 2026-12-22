  </main>

  <?php if (empty($isAdminPage)): ?>
    <button type="button" class="ai-launcher no-print" id="gida-ai-launcher" aria-expanded="false" aria-controls="gida-ai-widget">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
      AI Assistant
    </button>

    <section class="ai-widget no-print" id="gida-ai-widget" aria-label="GidaOnline AI Assistant">
      <div class="ai-widget-header">
        <div>
          <strong style="font-size:0.92rem;">GidaOnline AI Assistant</strong>
          <div style="font-size:0.72rem;color:#CBD5E1;">KSHRA Property &amp; Tenancy Guide</div>
        </div>
        <button type="button" id="gida-ai-close" class="btn btn-outline-light btn-sm" style="padding:4px 10px;">Close</button>
      </div>
      <div class="ai-widget-messages" id="gida-ai-messages">
        <div class="ai-msg ai-msg-bot">
          Hello! I am the GidaOnline AI Assistant. Ask me about finding verified properties, registration, or payment &amp; government tax breakdowns.
        </div>
      </div>
      <form class="ai-widget-form" id="gida-ai-form">
        <input type="text" id="gida-ai-input" class="form-control" placeholder="Ask a question..." required style="min-height:38px;">
        <button type="submit" class="btn btn-primary btn-sm">Send</button>
      </form>
    </section>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
      const launcher = document.getElementById('gida-ai-launcher');
      const widget = document.getElementById('gida-ai-widget');
      const closeBtn = document.getElementById('gida-ai-close');
      const form = document.getElementById('gida-ai-form');
      const input = document.getElementById('gida-ai-input');
      const box = document.getElementById('gida-ai-messages');
      if (!launcher || !widget || !form) return;

      const history = [];
      function toggle(open) {
        widget.classList.toggle('is-open', open);
        launcher.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) input.focus();
      }
      launcher.addEventListener('click', () => toggle(!widget.classList.contains('is-open')));
      closeBtn.addEventListener('click', () => toggle(false));

      function appendMsg(role, text) {
        const div = document.createElement('div');
        div.className = 'ai-msg ' + (role === 'user' ? 'ai-msg-user' : 'ai-msg-bot');
        div.textContent = text;
        box.appendChild(div);
        box.scrollTop = box.scrollHeight;
      }

      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const msg = input.value.trim();
        if (!msg) return;
        input.value = '';
        appendMsg('user', msg);
        history.push({ role: 'user', content: msg });

        const res = await window.GidaOnline.api('/api/ai_assistant.php', {
          method: 'POST',
          body: { message: msg, history: history.slice(-6) },
        });
        const reply = res.reply || res.error || 'Unable to reach AI Assistant.';
        appendMsg('assistant', reply);
        history.push({ role: 'assistant', content: reply });
      });
    });
    </script>
  <?php endif; ?>

  <footer class="site-footer">
    <div class="container">
      <div class="footer-bottom" style="border-top:none;padding-top:0;">
        <span>&copy; <?= date('Y') ?> <?= e(AUTHORITY_NAME) ?>. All rights reserved.</span>
        <span>Office Address: <?= e(AUTHORITY_ADDRESS) ?> &middot; Helpline: <?= e(AUTHORITY_HELPLINE) ?></span>
      </div>
    </div>
  </footer>
</body>
</html>
