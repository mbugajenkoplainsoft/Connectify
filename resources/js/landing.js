import { animate, stagger, spring } from 'animejs';

// ─── Canvas sparkle background ────────────────────────────────────────────────
class LandingBackground {
  constructor() {
    this.canvas = document.getElementById('animated-bg');
    if (!this.canvas) return;

    this.ctx   = this.canvas.getContext('2d');
    this.stars = [];

    this.resize();
    window.addEventListener('resize', () => this.resize());
    this.spawnStars();
    this.tick();
  }

  resize() {
    this.canvas.width  = window.innerWidth;
    this.canvas.height = window.innerHeight;
  }

  spawnStars() {
    const count = Math.min(Math.floor(window.innerWidth / 12), 90);
    const palette = [
      [68,  33,  245],
      [214, 37,  250],
      [155, 66,  245],
      [110, 130, 245],
      [245, 76,  197],
      [196, 147, 245],
    ];
    for (let i = 0; i < count; i++) {
      const c = palette[i % palette.length];
      this.stars.push({
        x:     Math.random() * this.canvas.width,
        y:     Math.random() * this.canvas.height,
        r:     Math.random() * 2.2 + 0.6,
        vx:    (Math.random() - 0.5) * 0.35,
        vy:    (Math.random() - 0.5) * 0.35,
        alpha: Math.random() * 0.55 + 0.2,
        pulse: Math.random() * Math.PI * 2,
        color: c,
        // connection partner tracking
        connections: [],
      });
    }
  }

  tick() {
    const ctx = this.ctx;
    const W = this.canvas.width;
    const H = this.canvas.height;

    ctx.clearRect(0, 0, W, H);

    this.stars.forEach(s => {
      s.pulse += 0.022;
      s.x += s.vx;
      s.y += s.vy;

      if (s.x < 0)  s.x = W;
      if (s.x > W)  s.x = 0;
      if (s.y < 0)  s.y = H;
      if (s.y > H)  s.y = 0;

      const a = s.alpha * (0.75 + Math.sin(s.pulse) * 0.25);
      const [r, g, b] = s.color;

      // Draw star dot with a soft radial glow
      const grad = ctx.createRadialGradient(s.x, s.y, 0, s.x, s.y, s.r * 3.5);
      grad.addColorStop(0,   `rgba(${r},${g},${b},${a})`);
      grad.addColorStop(1,   `rgba(${r},${g},${b},0)`);

      ctx.beginPath();
      ctx.arc(s.x, s.y, s.r * 3.5, 0, Math.PI * 2);
      ctx.fillStyle = grad;
      ctx.fill();
    });

    // Draw connections (within 130px)
    for (let i = 0; i < this.stars.length; i++) {
      for (let j = i + 1; j < this.stars.length; j++) {
        const dx   = this.stars[i].x - this.stars[j].x;
        const dy   = this.stars[i].y - this.stars[j].y;
        const dist = Math.sqrt(dx * dx + dy * dy);

        if (dist < 130) {
          const [r, g, b] = this.stars[i].color;
          const opacity   = (1 - dist / 130) * 0.18;
          ctx.beginPath();
          ctx.moveTo(this.stars[i].x, this.stars[i].y);
          ctx.lineTo(this.stars[j].x, this.stars[j].y);
          ctx.strokeStyle = `rgba(${r},${g},${b},${opacity})`;
          ctx.lineWidth   = 0.8;
          ctx.stroke();
        }
      }
    }

    requestAnimationFrame(() => this.tick());
  }
}

// ─── Apply CSS letter-glow loop after entrance settles ────────────────────────
function startLetterGlowCycle() {
  const letters = document.querySelectorAll('.letter');
  if (!letters.length) return;
  letters.forEach((el, i) => {
    el.style.animation = `letterGlow 3.2s ease-in-out ${(i * 0.18).toFixed(2)}s infinite`;
  });
}

// ─── Animate panel fields when it becomes visible ─────────────────────────────
function animatePanel(panel) {
  const items = panel.querySelectorAll('h2, p, label, .input-y2k, button[type="submit"], a[href]');
  if (!items.length) return;

  animate(items, {
    opacity:    [0, 1],
    translateX: [-18, 0],
    delay:      stagger(42, { start: 80 }),
    duration:   280,
    ease:       'easeOutCubic',
  });
}

// ─── Main boot ────────────────────────────────────────────────────────────────
// Vite loads this as type="module" (deferred) so the DOM is already parsed.
const motionOK =
  !document.documentElement.classList.contains('motion-reduce') &&
  !window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Canvas background always on
new LandingBackground();

// If reduced-motion just ensure all elements are visible and exit early
if (!motionOK) {
  document.querySelectorAll(
    '#landing-subtitle, #landing-tagline, #landing-footer, .landing-btn, .deco-star'
  ).forEach(el => (el.style.opacity = '1'));
} else {
  // ── Split title text into letter <span>s ─────────────────────────────────────
  const titleEl = document.getElementById('landing-title');
  if (titleEl) {
    titleEl.innerHTML = [...titleEl.textContent.trim()].map(c =>
      `<span class="letter inline-block" style="opacity:0">${c}</span>`
    ).join('');
  }

  // ── Pre-hide elements that anime.js will animate in ──────────────────────────
  document.querySelectorAll('#landing-subtitle, #landing-tagline, #landing-footer')
    .forEach(el => (el.style.opacity = '0'));

  document.querySelectorAll('.landing-btn')
    .forEach(el => { el.style.opacity = '0'; });

  document.querySelectorAll('.deco-star')
    .forEach(el => (el.style.opacity = '0'));

  // ── Title letters spring in from below ───────────────────────────────────────
  animate('.letter', {
    opacity:    [0, 1],
    translateY: [32, 0],
    scale:      [0.35, 1],
    delay:      stagger(58, { start: 250 }),
    ease:       spring({ bounce: 0.52, duration: 720 }),
  });

  // ── Subtitle slide up ────────────────────────────────────────────────────────
  animate('#landing-subtitle', {
    opacity:    [0, 1],
    translateY: [22, 0],
    delay:      880,
    duration:   520,
    ease:       'easeOutCubic',
  });

  // ── Tagline fade in ───────────────────────────────────────────────────────────
  animate('#landing-tagline', {
    opacity:    [0, 1],
    translateY: [14, 0],
    delay:      1080,
    duration:   450,
    ease:       'easeOutCubic',
  });

  // ── Buttons pop in with stagger ───────────────────────────────────────────────
  animate('.landing-btn', {
    opacity:    [0, 1],
    scale:      [0.7, 1],
    translateY: [18, 0],
    delay:      stagger(115, { start: 1230 }),
    ease:       spring({ bounce: 0.58, duration: 680 }),
  });

  // ── Footer slide up ───────────────────────────────────────────────────────────
  animate('#landing-footer', {
    opacity:    [0, 1],
    translateY: [10, 0],
    delay:      1680,
    duration:   440,
    ease:       'easeOutCubic',
  });

  // ── Decorative stars: scale-pop entrance ─────────────────────────────────────
  animate('.deco-star', {
    opacity:  [0, 1],
    scale:    [0.15, 1],
    delay:    stagger(230, { start: 350 }),
    duration: 650,
    ease:     'easeOutBack',
  });

  // ── Subtle pulse on subtitle (starts after entrance) ─────────────────────────
  setTimeout(() => {
    animate('#landing-subtitle', {
      scale: [
        { to: 1.028, duration: 1350, ease: 'easeInOutSine' },
        { to: 1,     duration: 1350, ease: 'easeInOutSine' },
      ],
      loop: true,
    });
  }, 2200);

  // ── Letter glow cycle after entrance ─────────────────────────────────────────
  setTimeout(startLetterGlowCycle, 2000);

  // ── Panel field stagger on open ───────────────────────────────────────────────
  document.querySelectorAll('.landing-panel').forEach(panel => {
    let prevHidden = true;

    const obs = new MutationObserver(() => {
      const isHidden = panel.style.display === 'none';
      if (!isHidden && prevHidden) {
        // Panel just became visible; wait for Alpine's x-transition to finish
        setTimeout(() => animatePanel(panel), 200);
      }
      prevHidden = isHidden;
    });

    obs.observe(panel, { attributes: true, attributeFilter: ['style'] });
  });
}
