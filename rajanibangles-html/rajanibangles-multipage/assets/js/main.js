/* Rajni Bangles - Shared JS */

document.addEventListener('DOMContentLoaded', () => {
  // Mobile Menu
  const toggle = document.getElementById('mobileToggle');
  const menu = document.getElementById('mobileMenu');
  if (toggle && menu) {
    toggle.addEventListener('click', () => {
      menu.classList.toggle('open');
      const icon = toggle.querySelector('i');
      if (icon) {
        icon.classList.toggle('fa-bars');
        icon.classList.toggle('fa-times');
      }
    });
  }

  // Navbar scroll
  const navbar = document.getElementById('navbar');
  if (navbar) {
    window.addEventListener('scroll', () => {
      navbar.classList.toggle('scrolled', window.scrollY > 40);
    });
  }

  // Close mobile on link click
  document.querySelectorAll('#mobileMenu a').forEach(link => {
    link.addEventListener('click', () => {
      if (menu) menu.classList.remove('open');
      if (toggle) {
        const icon = toggle.querySelector('i');
        if (icon) {
          icon.classList.add('fa-bars');
          icon.classList.remove('fa-times');
        }
      }
    });
  });

  // Hero Slider
  initHeroSlider();

  // YouTube auto play/pause on scroll
  initVideoAutoPlay();
});

/* ========== Hero Slider ========== */
function initHeroSlider() {
  const slides = document.querySelectorAll('.hero-slide');
  const dots = document.querySelectorAll('.hero-dot');
  if (!slides.length) return;

  let current = 0;
  let timer = null;
  const INTERVAL = 5500;

  function goTo(index) {
    slides[current].classList.remove('active');
    if (dots[current]) dots[current].classList.remove('active');
    current = (index + slides.length) % slides.length;
    slides[current].classList.add('active');
    if (dots[current]) dots[current].classList.add('active');
  }

  function next() { goTo(current + 1); }
  function prev() { goTo(current - 1); }

  function startAuto() {
    stopAuto();
    timer = setInterval(next, INTERVAL);
  }
  function stopAuto() {
    if (timer) clearInterval(timer);
  }

  dots.forEach((dot, i) => {
    dot.addEventListener('click', () => {
      goTo(i);
      startAuto();
    });
  });

  const prevBtn = document.querySelector('.hero-arrows .prev');
  const nextBtn = document.querySelector('.hero-arrows .next');
  if (prevBtn) prevBtn.addEventListener('click', () => { prev(); startAuto(); });
  if (nextBtn) nextBtn.addEventListener('click', () => { next(); startAuto(); });

  const slider = document.querySelector('.hero-slider');
  if (slider) {
    slider.addEventListener('mouseenter', stopAuto);
    slider.addEventListener('mouseleave', startAuto);
  }

  startAuto();
}

/* ========== YouTube Play/Pause on Scroll ========== */
function initVideoAutoPlay() {
  const section = document.getElementById('videoSection');
  const iframe = document.getElementById('ytPlayer');
  if (!section || !iframe) return;

  let player = null;

  function loadYTApi() {
    if (window.YT && window.YT.Player) {
      createPlayer();
      return;
    }
    const tag = document.createElement('script');
    tag.src = 'https://www.youtube.com/iframe_api';
    document.head.appendChild(tag);
    window.onYouTubeIframeAPIReady = createPlayer;
  }

  function createPlayer() {
    try {
      player = new YT.Player('ytPlayer', {
        events: {
          onReady: function () {
            observeVideo();
          }
        }
      });
    } catch (e) {
      console.warn('YT Player init failed', e);
    }
  }

  function observeVideo() {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (!player) return;
          try {
            if (entry.isIntersecting && entry.intersectionRatio >= 0.4) {
              if (typeof player.playVideo === 'function') player.playVideo();
            } else {
              if (typeof player.pauseVideo === 'function') player.pauseVideo();
            }
          } catch (err) {}
        });
      },
      { threshold: [0, 0.4, 0.6] }
    );
    observer.observe(section);
  }

  loadYTApi();
  // Safety retry
  setTimeout(() => {
    if (player && typeof player.playVideo === 'function') observeVideo();
  }, 2500);
}

/* ========== Inquiry Modal ========== */
function openInquiry() {
  const modal = document.getElementById('inquiryModal');
  if (modal) {
    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
  }
}

function closeInquiry() {
  const modal = document.getElementById('inquiryModal');
  if (modal) {
    modal.classList.remove('open');
    document.body.style.overflow = '';
  }
}

function handleInquiry(e) {
  e.preventDefault();
  closeInquiry();
  showToast('Inquiry submitted successfully! We will contact you soon.');
  e.target.reset();
}

function handleContact(e) {
  e.preventDefault();
  showToast('Message sent! Thank you for contacting Rajni Bangles.');
  e.target.reset();
}

function showToast(msg) {
  const toast = document.getElementById('toast');
  if (!toast) return;
  const msgEl = document.getElementById('toastMsg');
  if (msgEl) msgEl.textContent = msg;
  toast.classList.add('show');
  setTimeout(() => toast.classList.remove('show'), 3500);
}

document.addEventListener('click', (e) => {
  if (e.target.classList.contains('modal-overlay')) closeInquiry();
});

/* ========== Product Filter ========== */
function filterProducts(category) {
  const cards = document.querySelectorAll('.product-card');
  const buttons = document.querySelectorAll('.filter-btn');

  buttons.forEach(btn => {
    btn.classList.remove('active');
    if (btn.dataset.filter === category) btn.classList.add('active');
  });

  cards.forEach(card => {
    if (category === 'all' || card.dataset.category === category) {
      card.style.display = '';
    } else {
      card.style.display = 'none';
    }
  });
}
