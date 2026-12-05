<!-- Newsletter Band -->
  <div class="newsletter-band">
    <div class="container">
      <div class="newsletter-grid">
        <div>
          <h3 class="newsletter-title"><i class="fa fa-envelope"></i> <?php echo e(content('footer.newsletter.title')); ?></h3>
          <p class="newsletter-desc"><?php echo e(content('footer.newsletter.desc')); ?></p>
        </div>
        <?php if (isset($_GET['subscribed'])):
            $subscribedState = $_GET['subscribed'] === '1' ? 'ok' : ($_GET['subscribed'] === 'invalid' ? 'invalid' : ($_GET['subscribed'] === 'pending' ? 'pending' : ($_GET['subscribed'] === 'already' ? 'already' : 'failed')));
        ?>
        <p class="newsletter-note newsletter-note-<?= e($subscribedState) ?>" role="status" style="margin:0 0 12px; font-size:0.9375rem;">
          <?php if ($subscribedState === 'ok'): ?>
          <i class="fa fa-check-circle"></i> Thank you — you are subscribed to The Weekly Encouragement.
          <?php elseif ($subscribedState === 'pending'): ?>
          <i class="fa fa-envelope-open"></i> Almost there — check your inbox and press the confirm link we just sent.
          <?php elseif ($subscribedState === 'already'): ?>
          <i class="fa fa-check-circle"></i> You are already subscribed — thank you.
          <?php elseif ($subscribedState === 'invalid'): ?>
          <i class="fa fa-exclamation-circle"></i> Please enter a valid email address.
          <?php else: ?>
          <i class="fa fa-exclamation-circle"></i> Something went wrong. Please try again later.
          <?php endif; ?>
        </p>
        <?php endif; ?>
        <form method="post" action="handlers/save-subscribe.php" class="newsletter-form">
          <?= csrf_field() ?>
          <input type="hidden" name="back" value="<?= e(basename($_SERVER['SCRIPT_NAME'] ?? 'index.php')) ?>">
          <label class="visually-hidden" for="newsletter-email">Email address</label>
          <input id="newsletter-email" type="email" name="email" class="form-control" placeholder="Your email address *" required>
          <button type="submit" class="btn btn-accent">Subscribe</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Footer -->
  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <!-- About -->
        <div class="footer-brand">
          <div class="footer-logo">
            <img src="images/brand/logo-white.svg" alt="<?php echo $churchName; ?>" onerror="this.style.display='none'">
          </div>
          <p class="footer-tagline">
            <?php
            $footerTagline = trim((string) content('footer.tagline'));
            if ($footerTagline !== '') {
              echo e($footerTagline);
            } else {
              try {
                $result = $db->prepare("SELECT * FROM welcome LIMIT 1");
                $result->execute();
                $row = $result->fetch(PDO::FETCH_ASSOC);
                if ($row && !empty($row['body'])) {
                  // Add a space at block boundaries before stripping tags, so
                  // two paragraphs never fuse into one word.
                  $plain = preg_replace('/<\/(p|h[1-6]|div|li|section|blockquote|br)\s*>/i', ' $0', $row['body']);
                  $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($plain)));
                  echo e(substr($plain, 0, 180)) . '...';
                } else {
                  echo $churchName . ' is a place of worship, community, and spiritual growth in ' . $churchCity . '. Join us every Sunday as we worship God and grow together in faith.';
                }
              } catch (Exception $e) {
                echo 'Welcome to ' . $churchName . '. A place of worship, love, and community.';
              }
            }
            ?>
          </p>
          <div class="footer-social">
            <?php
            // Site Settings stores handles, while Messaging → Social accepts a
            // full Facebook address. Normalise either shape into one safe link.
            $socialHref = function ($value, $base) {
              $value = trim((string) $value);
              if ($value === '') { return ''; }
              if (preg_match('#^https?://#i', $value)) { return $value; }
              if (preg_match('#^[a-z0-9.-]+\.[a-z]{2,}(/|$)#i', $value)) { return 'https://' . ltrim($value, '/'); }
              return rtrim($base, '/') . '/' . ltrim($value, '@/');
            };
            $facebookHref = $socialHref($siteSettings['facebook'] ?? '', 'https://www.facebook.com');
            $twitterHref = $socialHref($siteSettings['twitter'] ?? '', 'https://twitter.com');
            $instagramHref = $socialHref($siteSettings['status'] ?? '', 'https://instagram.com');
            ?>
            <?php if ($facebookHref !== '') { ?>
            <a href="<?= e($facebookHref) ?>" target="_blank" rel="noopener" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
            <?php } ?>
            <?php if ($twitterHref !== '') { ?>
            <a href="<?= e($twitterHref) ?>" target="_blank" rel="noopener" aria-label="Twitter"><i class="fa-brands fa-twitter"></i></a>
            <?php } ?>
            <?php if ($instagramHref !== '') { ?>
            <a href="<?= e($instagramHref) ?>" target="_blank" rel="noopener" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
            <?php } ?>
            <?php
            // Messaging → Social saves WhatsApp in whatsapp_number. Older
            // rows kept the same phone in linkedin, so fall back to that.
            $whatsappNumber = trim((string) ($siteSettings['whatsapp_number'] ?? ''));
            if ($whatsappNumber === '') {
              $whatsappNumber = trim((string) ($siteSettings['linkedin'] ?? ''));
            }
            if ($whatsappNumber !== '') { ?>
            <a href="https://wa.me/<?= htmlspecialchars(preg_replace('/[^0-9]/', '', $whatsappNumber)) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
            <?php } ?>
          </div>
        </div>

        <!-- Quick Links -->
        <div>
          <h4 class="footer-widget-title">Quick Links</h4>
          <ul class="footer-links">
            <li><a href="index.php">Home</a></li>
            <li><a href="plan-your-visit.php">Plan Your Visit</a></li>
            <li><a href="sermons.php">Sermons</a></li>
            <li><a href="watch-live.php">Watch Live</a></li>
            <li><a href="ministries.php">Ministries</a></li>
            <li><a href="get-connected.php">Get Connected</a></li>
            <li><a href="prayer.php">Prayer & Testimonies</a></li>
            <li><a href="about.php">About Us</a></li>
            <li><a href="programmes.php">Programmes</a></li>
            <li><a href="events.php">Events</a></li>
            <li><a href="news-updates.php">News</a></li>
            <li><a href="gallery.php">Gallery</a></li>
            <li><a href="contact.php">Contact Us</a></li>
            <li><a href="donate.php">Give / Support</a></li>
            <li><a href="my-giving.php">My Giving</a></li>
          </ul>
        </div>

        <!-- Service Times -->
        <div>
          <h4 class="footer-widget-title">Service Times</h4>
          <ul class="footer-links">
            <?php for ($slot = 1; $slot <= 5; $slot++): ?>
            <li><a href="#"><i class="fa fa-calendar-day"></i> <?php echo e(content("home.services.{$slot}.day")); ?> <span><?php echo e(content("home.services.{$slot}.time")); ?></span></a></li>
            <?php endfor; ?>
          </ul>
        </div>

        <!-- Contact -->
        <div>
          <h4 class="footer-widget-title">Contact Information</h4>
          <ul class="footer-contact">
            <li><i class="fa fa-phone"></i> <div><a href="tel:<?php echo preg_replace('/[^0-9+]/', '', $churchPhone); ?>"><?php echo $churchPhone; ?></a></div></li>
            <li><i class="fa fa-map-marker-alt"></i> <div><?php echo $churchLocation; ?></div></li>
            <li><i class="fa fa-envelope"></i> <div><a href="mailto:<?php echo $churchEmail; ?>"><?php echo $churchEmail; ?></a></div></li>
          </ul>
          <a href="plan-your-visit.php" class="btn btn-outline-primary btn-block mt-4">Plan Your Visit</a>
        </div>
      </div>
    </div>

    <!-- Footer Bottom -->
    <div class="footer-bottom">
      <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-4">
          <p class="mb-0"><?php
            $copyright = trim((string) content('footer.copyright'));
            echo $copyright !== '' ? e($copyright) : '&copy; ' . date('Y') . ' ' . $churchName . '. All Rights Reserved.';
          ?></p>
          <ul class="footer-bottom-links">
            <li><a href="unsubscribe.php">Unsubscribe</a></li>
            <li><a href="sms-opt-out.php">SMS opt-out</a></li>
            <li><a href="sitemap.php">Sitemap</a></li>
          </ul>
        </div>
      </div>
    </div>
  </footer>

  <!-- Mobile Sticky CTA -->
  <nav class="mobile-sticky-cta" aria-label="Quick actions">
    <a href="watch-live.php" class="btn btn-outline-primary"><i class="fa fa-video"></i> Watch</a>
    <a href="plan-your-visit.php" class="btn btn-primary">Visit</a>
    <a href="donate.php" class="btn btn-accent"><i class="fa fa-heart"></i> Give</a>
  </nav>

  <!-- Back to Top -->
  <button class="back-to-top" aria-label="Back to top" title="Back to top"><i class="fa fa-chevron-up"></i></button>

</div> <!-- / .body -->

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

<!-- Custom Scripts -->
<script>
// ---------------------------------------------------------------------------
// Header sizing — keeps the fixed header from covering page content.
// The measured height feeds --gfc-header-height, which drives the hero and
// banner offsets, scroll-margin and every in-page anchor target.
// ---------------------------------------------------------------------------
const header = document.getElementById('siteHeader');
const headerRoot = document.documentElement;

function syncHeaderHeight() {
  if (!header) return;
  const h = Math.round(header.getBoundingClientRect().height);
  if (h > 0) headerRoot.style.setProperty('--gfc-header-height', h + 'px');
}
syncHeaderHeight();
window.addEventListener('load', syncHeaderHeight);
// The observer catches every layout change of the header itself (fonts, breakpoint
// switches, bar wrapping); the resize listener below covers browsers without it.
if ('ResizeObserver' in window && header) new ResizeObserver(syncHeaderHeight).observe(header);

// Scroll state, reading progress and back-to-top visibility — one rAF pass
const scrollProgressBar = document.getElementById('scrollProgressBar');
const backToTop = document.querySelector('.back-to-top');
let scrollTicking = false;
let headerCompact = null;
function onScroll() {
  scrollTicking = false;
  const y = window.scrollY;
  if (header) {
    // Only the header's background changes on scroll (its height is fixed), so
    // the class flip is purely visual; the change check avoids re-toggling it
    // on every scroll event.
    const compact = y > 50;
    if (compact !== headerCompact) {
      headerCompact = compact;
      header.classList.toggle('scrolled', compact);
      syncHeaderHeight();
    }
  }
  if (backToTop) backToTop.classList.toggle('visible', y > 300);
  if (scrollProgressBar) {
    const max = document.documentElement.scrollHeight - window.innerHeight;
    scrollProgressBar.style.width = (max > 0 ? Math.min(100, (y / max) * 100) : 0) + '%';
  }
}
window.addEventListener('scroll', () => {
  if (!scrollTicking) {
    scrollTicking = true;
    window.requestAnimationFrame(onScroll);
  }
}, { passive: true });
onScroll();

// Mobile menu toggle
const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
const mobileMenuOverlay = document.getElementById('mobileMenuOverlay');
const mobileMenuPanel = document.getElementById('mobileMenuPanel');
const mobileMenuClose = document.querySelector('.mobile-menu-close');

function openMobileMenu() {
  mobileMenuOverlay.classList.add('open');
  mobileMenuOverlay.setAttribute('aria-hidden', 'false');
  mobileMenuPanel.setAttribute('aria-hidden', 'false');
  document.body.style.overflow = 'hidden';
  mobileMenuBtn.setAttribute('aria-expanded', 'true');
  window.requestAnimationFrame(() => mobileMenuClose?.focus({ preventScroll: true }));
}

function closeMobileMenu() {
  mobileMenuOverlay.classList.remove('open');
  mobileMenuOverlay.setAttribute('aria-hidden', 'true');
  mobileMenuPanel.setAttribute('aria-hidden', 'true');
  document.body.style.overflow = '';
  mobileMenuBtn.setAttribute('aria-expanded', 'false');
  mobileMenuBtn?.focus({ preventScroll: true });
}

document.addEventListener('keydown', (e) => {
  if (!mobileMenuOverlay?.classList.contains('open')) return;
  if (e.key === 'Escape') {
    e.preventDefault();
    closeMobileMenu();
    return;
  }
  if (e.key === 'Tab' && mobileMenuPanel) {
    const focusable = [...mobileMenuPanel.querySelectorAll('a[href], button:not([disabled])')]
      .filter(element => !element.closest('[hidden]'));
    if (!focusable.length) return;
    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    if (e.shiftKey && document.activeElement === first) {
      e.preventDefault();
      last.focus();
    } else if (!e.shiftKey && document.activeElement === last) {
      e.preventDefault();
      first.focus();
    }
  }
});

// Single resize pass: re-measure the header, and never leave the page
// scroll-locked when the menu row grows back to desktop width.
window.addEventListener('resize', () => {
  syncHeaderHeight();
  if (window.innerWidth >= 1200 && mobileMenuOverlay?.classList.contains('open')) closeMobileMenu();
});

mobileMenuBtn?.addEventListener('click', openMobileMenu);
mobileMenuClose?.addEventListener('click', closeMobileMenu);
mobileMenuOverlay?.addEventListener('click', (e) => {
  if (e.target === mobileMenuOverlay) closeMobileMenu();
});

// Mobile submenu disclosure buttons. Parent labels remain normal links.
document.querySelectorAll('.mobile-menu-nav .mobile-submenu-toggle').forEach(toggle => {
  const item = toggle.closest('li');
  const submenu = item?.querySelector(':scope > .mobile-submenu');
  toggle.setAttribute('aria-expanded', 'false');
  submenu?.setAttribute('hidden', '');
  toggle.addEventListener('click', (e) => {
    if (submenu && submenu.classList.contains('mobile-submenu')) {
      const isOpen = submenu.classList.toggle('open');
      toggle.setAttribute('aria-expanded', String(isOpen));
      toggle.setAttribute('aria-label', `${isOpen ? 'Close' : 'Open'} ${item?.querySelector(':scope > .mobile-menu-parent .mobile-menu-parent-link')?.textContent.trim() || 'menu'} submenu`);
      if (isOpen) submenu.removeAttribute('hidden');
      else submenu.setAttribute('hidden', '');
      toggle.querySelector('.fa-chevron-down')?.classList.toggle('fa-chevron-up', isOpen);
      toggle.querySelector('.fa-chevron-up')?.classList.toggle('fa-chevron-down', !isOpen);
    }
  });
});

// Desktop menubar: touch-safe disclosures plus complete roving-arrow-key support.
(function () {
  const menubar = document.querySelector('.navbar-menu');
  if (!menubar) return;
  const topItems = [...menubar.querySelectorAll(':scope > li')];
  const topLinks = topItems.map(li => li.querySelector(':scope > a')).filter(Boolean);
  let lastTouch = 0;
  document.addEventListener('touchstart', () => { lastTouch = Date.now(); }, { passive: true, capture: true });

  const setOpen = (li, open, focusTarget) => {
    const trigger = li.querySelector(':scope > a[aria-haspopup="true"]');
    if (!trigger) return;
    li.classList.toggle('dropdown-open', open);
    trigger.setAttribute('aria-expanded', String(open));
    if (open && focusTarget) focusTarget.focus();
  };
  const closeAll = (except = null) => {
    topItems.forEach(li => {
      if (li !== except && li.classList.contains('dropdown-open')) setOpen(li, false);
    });
  };
  const moveTop = (current, delta) => {
    const index = topLinks.indexOf(current);
    if (index < 0) return;
    const next = topLinks[(index + delta + topLinks.length) % topLinks.length];
    topLinks.forEach(link => link.setAttribute('tabindex', link === next ? '0' : '-1'));
    closeAll();
    next.focus();
  };
  const openSubmenu = (li, last = false) => {
    const submenu = li.querySelector(':scope > .dropdown-menu');
    const first = submenu?.querySelector('a');
    const links = submenu ? [...submenu.querySelectorAll('a')] : [];
    setOpen(li, true, last ? links[links.length - 1] : first);
  };

  topItems.forEach(li => {
    const trigger = li.querySelector(':scope > a');
    const submenu = li.querySelector(':scope > .dropdown-menu');
    if (!trigger) return;
    trigger.addEventListener('click', (e) => {
      const isTouch = Date.now() - lastTouch < 800 || window.matchMedia('(hover: none)').matches;
      if (!isTouch || !submenu) return;
      if (li.classList.contains('dropdown-open')) return; // second tap follows the destination link
      e.preventDefault();
      closeAll(li);
      openSubmenu(li);
    });
    trigger.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowRight') { e.preventDefault(); moveTop(trigger, 1); return; }
      if (e.key === 'ArrowLeft') { e.preventDefault(); moveTop(trigger, -1); return; }
      if (e.key === 'Home') { e.preventDefault(); moveTop(trigger, -topLinks.indexOf(trigger)); return; }
      if (e.key === 'End') { e.preventDefault(); moveTop(trigger, topLinks.length - 1 - topLinks.indexOf(trigger)); return; }
      if (!submenu) return;
      if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        if (e.key === 'Enter' && li.classList.contains('dropdown-open')) { trigger.click(); return; }
        closeAll(li);
        openSubmenu(li);
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        closeAll(li);
        openSubmenu(li, true);
      } else if (e.key === 'Escape') {
        e.preventDefault();
        setOpen(li, false);
      }
    });
    li.addEventListener('mouseenter', () => setOpen(li, true));
    li.addEventListener('mouseleave', () => {
      if (!li.contains(document.activeElement)) setOpen(li, false);
    });
    li.addEventListener('focusout', (e) => {
      if (!li.contains(e.relatedTarget)) setOpen(li, false);
    });
    submenu?.querySelectorAll('a').forEach((link, index, links) => {
      link.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
          e.preventDefault();
          links[(index + (e.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length].focus();
        } else if (e.key === 'Home') {
          e.preventDefault(); links[0].focus();
        } else if (e.key === 'End') {
          e.preventDefault(); links[links.length - 1].focus();
        } else if (e.key === 'Escape') {
          e.preventDefault(); setOpen(li, false); trigger.focus();
        } else if (e.key === 'ArrowLeft') {
          e.preventDefault(); setOpen(li, false); moveTop(trigger, -1);
        } else if (e.key === 'ArrowRight') {
          e.preventDefault(); setOpen(li, false); moveTop(trigger, 1);
        }
      });
    });
  });
  document.addEventListener('click', (e) => {
    if (!e.target.closest('.navbar-menu > li')) closeAll();
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeAll();
  });
})();

// Back to top button (its visibility is toggled in onScroll above)
backToTop?.addEventListener('click', () => {
  window.scrollTo({ top: 0, behavior: 'smooth' });
});

// Highlight the current page in both menus
(function markActiveNav() {
  const current = (location.pathname.split('/').pop() || 'index.php').toLowerCase();
  document.querySelectorAll('.navbar-menu > li, .mobile-menu-nav li').forEach(li => {
    const link = li.querySelector(':scope > a, :scope > .mobile-menu-parent > a');
    if (!link) return;
    const href = (link.getAttribute('href') || '').split('?')[0].split('#')[0].toLowerCase();
    if (!href) return;
    if (href === current) {
      li.classList.add('active');
      link.setAttribute('aria-current', 'page');
      if (li.parentElement?.matches('.navbar-menu')) {
        document.querySelectorAll('.navbar-menu > li > a[role="menuitem"]').forEach(item => item.setAttribute('tabindex', '-1'));
        link.setAttribute('tabindex', '0');
      }
      const parent = li.parentElement?.closest('li');
      const parentLink = parent?.querySelector(':scope > a, :scope > .mobile-menu-parent > a');
      if (parent && parentLink) parent.classList.add('active');
    }
  });
})();

// Form enhancement
document.querySelectorAll('.form-control').forEach(input => {
  input.addEventListener('focus', () => input.parentElement?.classList.add('focused'));
  input.addEventListener('blur', () => input.parentElement?.classList.remove('focused'));
});

// Card hover effects for touch devices
if ('ontouchstart' in window) {
  document.querySelectorAll('.card, .feature-card, .ministry-card, .sermon-card, .event-card, .news-card, .home-card, .value-card, .leader-card, .belief-card, .visit-card, .giving-method').forEach(card => {
    card.addEventListener('touchstart', () => {}, { passive: true });
  });
}
</script>
</body>
</html>
