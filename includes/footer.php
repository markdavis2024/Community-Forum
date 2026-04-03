<?php // includes/footer.php ?>
</main><!-- /page-main -->

<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-brand">
      <div class="logo-mark" style="width:28px;height:28px;font-size:.8rem">NF</div>
      <span><strong>NexusForum</strong> &mdash; Community Platform</span>
    </div>
    <div class="footer-credits">
      IAI Cameroon &bull; BA2A Group 9 &bull; NGWA Prince Mark Davis &bull; <?= date('Y') ?>
    </div>
  </div>
</footer>

<script>
/* ── Dropdown ── */
function toggleUserMenu(){
  document.getElementById('userDropdown').classList.toggle('show');
}
document.addEventListener('click', e => {
  const m = document.getElementById('userMenu');
  if(m && !m.contains(e.target))
    document.getElementById('userDropdown')?.classList.remove('show');
});

/* ── Mobile nav ── */
function toggleMobileMenu(){
  document.getElementById('hamburger').classList.toggle('open');
  document.getElementById('mainNav').classList.toggle('mobile-show');
  document.getElementById('topbarRight').classList.toggle('mobile-show');
}

/* ── Flash auto-dismiss ── */
setTimeout(()=>document.getElementById('flashBar')?.remove(), 5000);

/* ── Active nav highlight ── */
document.querySelectorAll('.nav-link').forEach(a=>{
  if(a.href === location.href) a.classList.add('active');
});
</script>
</body>
</html>
