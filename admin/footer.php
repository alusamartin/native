      </div><!-- /.as-shell -->
    </div><!-- /.main-content -->

<button type="button" class="as-nav-backdrop" aria-label="Close menu" tabindex="-1"></button>

<!--footer section start-->
<footer>
  <p>&copy; <?php echo date('Y'); ?> Church Admin Panel. All Rights Reserved | <a href="https://gracefellowship.co.ke" target="_blank">Grace Fellowship Church Kenya</a></p>
</footer>
<!--footer section end-->
</section>
<!-- Native scrollbars only: the old jquery.nicescroll plugin is gone so the
     page, sidebar and data tables all scroll on a normal touch drag. -->
<script src="js/scripts.js?v=<?php echo (int) @filemtime(__DIR__ . '/js/scripts.js'); ?>"></script>
<!-- Bootstrap Core JavaScript -->
<script src="js/bootstrap.min.js"></script>
<script>
// Off-canvas admin menu for phones and tablets.
(function () {
  var body = document.body;
  var btn = document.querySelector('.as-mobile-nav-btn');
  var backdrop = document.querySelector('.as-nav-backdrop');
  if (!btn) return;

  function openNav() {
    body.classList.add('as-nav-open');
    btn.setAttribute('aria-expanded', 'true');
  }

  function closeNav() {
    body.classList.remove('as-nav-open');
    btn.setAttribute('aria-expanded', 'false');
  }

  btn.addEventListener('click', function () {
    if (body.classList.contains('as-nav-open')) { closeNav(); } else { openNav(); }
  });

  if (backdrop) backdrop.addEventListener('click', closeNav);

  document.querySelectorAll('.as-drawer-close').forEach(function (el) {
    el.addEventListener('click', closeNav);
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeNav();
  });

  // Close after following a menu link on small screens.
  document.querySelectorAll('#asSidebar a').forEach(function (link) {
    link.addEventListener('click', function () {
      if (window.innerWidth <= 991) setTimeout(closeNav, 120);
    });
  });

  window.addEventListener('resize', function () {
    if (window.innerWidth > 991) closeNav();
  });
})();

// Give every data table a horizontal scroll box. On a phone the columns keep
// their useful width and the table scrolls, instead of the whole page.
(function () {
  var tables = document.querySelectorAll('table.table');
  Array.prototype.forEach.call(tables, function (table) {
    if (table.closest('.table-responsive, .as-table-scroll')) return;

    // Already scrollable through an ancestor? Leave it alone.
    var parent = table.parentElement;
    var depth = 0;
    while (parent && depth < 4) {
      var ox = window.getComputedStyle(parent).overflowX;
      if (ox === 'auto' || ox === 'scroll') return;
      parent = parent.parentElement;
      depth++;
    }

    var wrap = document.createElement('div');
    wrap.className = 'as-table-scroll';
    wrap.setAttribute('role', 'region');
    wrap.setAttribute('tabindex', '0');
    wrap.setAttribute('aria-label', 'Table (scrolls sideways on small screens)');
    table.parentNode.insertBefore(wrap, table);
    wrap.appendChild(table);
  });
})();
</script>
</body>
</html>
