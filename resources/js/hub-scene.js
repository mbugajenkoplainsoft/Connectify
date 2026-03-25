import { animate, createAnimatable, createDraggable, spring } from 'animejs';
import hoverSoundSrc   from '../audio/selection_hover.wav';
import clickSoundSrc   from '../audio/selection_click.wav';
import startupSoundSrc from '../audio/hub_startup_sound.wav';
import welcomeSoundSrc from '../audio/welcome.mp3';
import chatSoundSrc    from '../audio/chat.mp3';
import connectSoundSrc from '../audio/connect.mp3';
import profileSoundSrc from '../audio/profile.mp3';
import logOutSoundSrc  from '../audio/log_out.wav';
import byeByeSoundSrc  from '../audio/bye-bye.mp3';
import { hasEffectiveReducedMotion } from './reduced-motion';

// ── Sound helpers ─────────────────────────────
const hoverAudio = new Audio(hoverSoundSrc);
const clickAudio  = new Audio(clickSoundSrc);
const chatAudio    = new Audio(chatSoundSrc);
const connectAudio = new Audio(connectSoundSrc);
const profileAudio = new Audio(profileSoundSrc);
hoverAudio.volume  = 0.45;
clickAudio.volume  = 0.6;
chatAudio.volume   = 0.5;
connectAudio.volume = 0.5;
profileAudio.volume = 0.5;

function playHover() {
  hoverAudio.currentTime = 0;
  hoverAudio.play().catch(() => {});
}
function playClick() {
  clickAudio.currentTime = 0;
  clickAudio.play().catch(() => {});
}

// ─────────────────────────────────────────────
//  FLUID BACKGROUND
//  Takes over #animated-bg canvas and renders
//  soft magnetic-fluid blobs that gravitate
//  toward the active menu node.
// ─────────────────────────────────────────────
class FluidBackground {
  constructor() {
    this.canvas = document.getElementById('animated-bg');
    if (!this.canvas) return;

    this.ctx    = this.canvas.getContext('2d');
    this.blobs  = [];
    this.target = null; // { x, y } attraction point

    this.resize();
    window.addEventListener('resize', () => this.resize());
    this.createBlobs();
    this.tick();
  }

  resize() {
    if (!this.canvas) return;
    this.canvas.width  = window.innerWidth;
    this.canvas.height = window.innerHeight;
  }

  createBlobs() {
    const palette = [
      [68,  33,  245],   // y2k
      [214, 37,  250],   // y2k-pink
      [155, 66,  245],   // y2k-violet
      [110, 130, 245],   // y2k-blue
      [245, 76,  197],   // y2k-magenta
      [196, 147, 245],   // y2k-lavender
    ];

    const W = this.canvas.width;
    const H = this.canvas.height;

    for (let i = 0; i < 11; i++) {
      const c = palette[i % palette.length];
      this.blobs.push({
        x:     0.1 * W + Math.random() * 0.8 * W,
        y:     0.1 * H + Math.random() * 0.8 * H,
        homeX: 0.2 * W + Math.random() * 0.6 * W,
        homeY: 0.2 * H + Math.random() * 0.6 * H,
        r:     70 + Math.random() * 110,
        vx:    0,
        vy:    0,
        phase: Math.random() * Math.PI * 2,
        color: c,
        alpha: 0.11 + Math.random() * 0.10,
      });
    }
  }

  attractTo(x, y) { this.target = { x, y }; }
  release()        { this.target = null; }

  tick() {
    const ctx = this.ctx;
    if (!ctx) return;

    const W = this.canvas.width;
    const H = this.canvas.height;

    ctx.clearRect(0, 0, W, H);

    this.blobs.forEach((b, idx) => {
      b.phase += 0.007;

      let tx, ty, speed;

      if (this.target) {
        // Spiral-cluster toward the target with per-blob spread
        const spread = (idx - this.blobs.length / 2) * 45;
        tx    = this.target.x + Math.cos(b.phase * 0.9) * 55 + spread * 0.4;
        ty    = this.target.y + Math.sin(b.phase * 0.7) * 55 + spread * 0.4;
        speed = 0.045;
      } else {
        // Gentle wander around home position
        tx    = b.homeX + Math.sin(b.phase * 0.75) * 70;
        ty    = b.homeY + Math.cos(b.phase * 0.60) * 70;
        speed = 0.010;
      }

      b.vx += (tx - b.x) * speed;
      b.vy += (ty - b.y) * speed;
      b.vx *= 0.87;
      b.vy *= 0.87;
      b.x  += b.vx;
      b.y  += b.vy;

      // Dynamic opacity — blobs pulse and brighten when attracted
      const pulse = this.target
        ? b.alpha * (1.6 + Math.sin(b.phase * 2.1) * 0.55)
        : b.alpha * (1.0 + Math.sin(b.phase) * 0.2);
      const a = Math.min(pulse, 0.38);

      const [r, g, blue] = b.color;
      const grad = ctx.createRadialGradient(b.x, b.y, 0, b.x, b.y, b.r);
      grad.addColorStop(0,   `rgba(${r},${g},${blue},${a})`);
      grad.addColorStop(0.5, `rgba(${r},${g},${blue},${a * 0.28})`);
      grad.addColorStop(1,   `rgba(${r},${g},${blue},0)`);

      ctx.beginPath();
      ctx.arc(b.x, b.y, b.r, 0, Math.PI * 2);
      ctx.fillStyle = grad;
      ctx.fill();
    });

    requestAnimationFrame(() => this.tick());
  }
}

// ─────────────────────────────────────────────
//  HUB SCENE
//  Positions menu nodes radially, runs entry
//  animation, lets you drag nodes freely, and
//  drifts them slowly while unfocused.
// ─────────────────────────────────────────────
class HubScene {
  constructor() {
    this.nodes           = [];
    this.nodeAnimatables = [];
    this.draggables      = [];
    // Per-node drift state
    this.driftState      = [];
    this.activeIndex     = -1;
    this.ready           = false;
    this.mouse           = { x: -9999, y: -9999 };
    this.center          = { x: 0, y: 0 };
    this.radiusX         = 0;
    this.radiusY         = 0;
    this.reducedMotion   = hasEffectiveReducedMotion();

    this.fluid = this.reducedMotion ? null : new FluidBackground();
    this.init();
  }

  // ── Setup ──────────────────────────────────
  init() {
    this.nodes = Array.from(document.querySelectorAll('.hub-node'));
    this.updateSceneMetrics();
    this.positionNodes();
    if (this.reducedMotion) {
      this.showStaticState();
    } else {
      this.animateIn();
    }
    this.bindEvents();
    window.addEventListener('resize', () => this.onResize());
  }

  updateSceneMetrics() {
    const width = window.innerWidth;
    const height = window.innerHeight;
    const compact = width < 900;

    this.center = {
      x: width / 2,
      y: height * (compact ? 0.42 : 0.46),
    };
    this.radiusX = Math.min(width * (compact ? 0.24 : 0.28), compact ? 180 : 320);
    this.radiusY = Math.min(height * (compact ? 0.20 : 0.23), compact ? 150 : 240);
  }

  getLayoutPreset() {
    const compact = window.innerWidth < 900;
    const hasAdmin = this.nodes.some((node) => node.dataset.hubSlot === 'admin');

    if (hasAdmin) {
      return compact
        ? {
            admin:      { x: 0,     y: -1.0 },
            profile:    { x: -0.92, y:  0.02 },
            connectify: { x: 0.92,  y:  0.02 },
            chat:       { x: 0,     y:  1.0 },
          }
        : {
            admin:      { x: 0,     y: -1.0 },
            profile:    { x: -1.04, y: -0.02 },
            connectify: { x: 1.04,  y: -0.02 },
            chat:       { x: 0,     y:  1.02 },
          };
    }

    return compact
      ? {
          profile:    { x: -0.84, y: 0.1 },
          connectify: { x: 0.84,  y: 0.1 },
          chat:       { x: 0,     y: 1.02 },
        }
      : {
          profile:    { x: -0.96, y: -0.28 },
          connectify: { x: 0.96,  y: -0.28 },
          chat:       { x: 0,     y: 0.98 },
        };
  }

  getPosition(index) {
    const preset = this.getLayoutPreset();
    const node = this.nodes[index];
    const slot = node?.dataset.hubSlot;

    if (slot && preset[slot]) {
      return {
        x: this.center.x + preset[slot].x * this.radiusX,
        y: this.center.y + preset[slot].y * this.radiusY,
        angle: Math.atan2(preset[slot].y, preset[slot].x || 0.001),
      };
    }

    const n     = this.nodes.length;
    const angle = (index / n) * Math.PI * 2 - Math.PI / 2 + (Math.PI / n) * 0.5;
    return {
      x: this.center.x + Math.cos(angle) * this.radiusX,
      y: this.center.y + Math.sin(angle) * this.radiusY,
      angle,
    };
  }

  positionNodes() {
    this.nodes.forEach((node, i) => {
      const pos  = this.getPosition(i);
      node._pos  = pos;
      // Set the final resting position immediately; entry anim uses translateX/Y offset
      const x = pos.x - node.offsetWidth  / 2;
      const y = pos.y - node.offsetHeight / 2;
      Object.assign(node.style, {
        position: 'fixed',
        left:     `${x}px`,
        top:      `${y}px`,
        opacity:  this.reducedMotion ? '1' : '0',
        zIndex:   '10',
      });
      node._homeX = x;
      node._homeY = y;
    });
  }

  showStaticState() {
    const hubCenter = document.getElementById('hub-center');
    const hubRing = document.getElementById('hub-ring');

    if (hubCenter) {
      hubCenter.style.opacity = '1';
      hubCenter.style.transform = 'none';
    }

    if (hubRing) {
      hubRing.style.opacity = '0.35';
      hubRing.style.transform = 'none';
    }

    this.nodes.forEach((node) => {
      node.style.opacity = '1';
      node.style.transform = 'none';
      node.style.zIndex = '10';
      node.classList.remove('hub-node--active');
    });
  }

  // ── Entry animation ────────────────────────
  animateIn() {
    const cx = this.center.x;
    const cy = this.center.y;

    // Hub center pops in with spring
    animate('#hub-center', {
      scale:   [0, 1],
      opacity: [0, 1],
      delay:   150,
      ease:    spring({ bounce: 0.3, duration: 750 }),
    });

    // Pulsing ring behind hub center
    animate('#hub-ring', {
      scale:   [1, 1.45],
      opacity: [0.5, 0],
      duration: 1800,
      loop:     true,
      ease:    'easeOutQuad',
    });

    // Nodes fly in from the center outward with staggered spring
    this.nodes.forEach((node, i) => {
      const offsetX = node._homeX - (cx - node.offsetWidth  / 2);
      const offsetY = node._homeY - (cy - node.offsetHeight / 2);

      animate(node, {
        translateX: [-(offsetX * 0.65), 0],
        translateY: [-(offsetY * 0.65), 0],
        scale:      [0.25, 1],
        opacity:    [0, 1],
        delay:      550 + i * 140,
        ease:       spring({ bounce: 0.2, duration: 900 }),
      });
    });

    // Mark ready after all entry animations have settled
    const allDone = 550 + (this.nodes.length - 1) * 140 + 1500;
    setTimeout(() => {
      this.ready = true;
      this.buildAnimatables();
      this.setupDraggables();
      this.startDriftLoop();
    }, allDone);
  }

  // ── Animatable instances for hover states ──
  buildAnimatables() {
    this.nodeAnimatables = this.nodes.map(node =>
      createAnimatable(node, {
        scale:   { ease: spring({ bounce: 0.2, duration: 320 }) },
        opacity: { duration: 250, ease: 'easeOutQuad' },
      })
    );
  }

  // ── Draggable ──────────────────────────────
  //  Each node is freely draggable within the viewport.
  //  Grabbing pauses its drift; releasing resumes it from
  //  whatever position the draggable settles at.
  setupDraggables() {
    this.nodes.forEach((node, i) => {
      // Drift state: phases start at 0 so sin=0 and drift begins from the
      // current position without a visible jump.
      this.driftState[i] = {
        phaseX:    0,
        phaseY:    Math.PI / 2,               // cos(PI/2)=0 so no jump on Y either
        speedX:    0.00018 + Math.random() * 0.00012,  // radians/ms — very slow
        speedY:    0.00014 + Math.random() * 0.00014,
        ampX:      22 + Math.random() * 18,             // px amplitude
        ampY:      18 + Math.random() * 22,
        baseX:     0,   // draggable x after last settle
        baseY:     0,   // draggable y after last settle
        paused:    false,
        lastTime:  performance.now(),
      };

      const draggable = createDraggable(node, {
        container:        document.documentElement,
        containerPadding: 12,
        releaseStiffness: 260,
        releaseDamping:   28,
        releaseMass:      1.2,
        cursor:           { onGrab: 'grabbing', default: 'grab' },
        onGrab: () => {
          this.driftState[i].paused = true;
          node.style.zIndex = '30';
        },
        onSettle: () => {
          const ds   = this.driftState[i];
          // Re-anchor: the draggable's current x/y is our new base.
          // Reset phases to 0 so sin(phaseX)*amp = 0 and there's no
          // position discontinuity on the first drift frame.
          ds.baseX   = draggable.x;
          ds.baseY   = draggable.y;
          ds.phaseX  = 0;
          ds.phaseY  = Math.PI / 2;
          ds.lastTime = performance.now();
          ds.paused  = false;
          node.style.zIndex = '10';
        },
      });

      this.draggables.push(draggable);
    });
  }

  // ── Autonomous slow drift ──────────────────
  //  Each unfocused node drifts with independent sinusoidal motion
  //  layered on top of its drag-settled base position.
  startDriftLoop() {
    const tick = (now) => {
      this.nodes.forEach((node, i) => {
        const ds = this.driftState[i];
        if (ds.paused) return;

        const dt    = now - ds.lastTime;
        ds.lastTime = now;
        ds.phaseX  += ds.speedX * dt;
        ds.phaseY  += ds.speedY * dt;

        const dx = ds.baseX + Math.sin(ds.phaseX) * ds.ampX;
        const dy = ds.baseY + Math.cos(ds.phaseY) * ds.ampY;

        const d = this.draggables[i];
        if (d) {
          d.setX(dx);
          d.setY(dy);
        }
      });

      requestAnimationFrame(tick);
    };

    requestAnimationFrame(tick);
  }

  // ── Event binding ──────────────────────────
  bindEvents() {
    if (!this.reducedMotion) {
      document.addEventListener('mousemove', (e) => {
        this.mouse.x = e.clientX;
        this.mouse.y = e.clientY;
        if (this.ready) this.handleProximity();
      });

      document.addEventListener('mouseleave', () => {
        if (this.ready) this.setActive(-1);
      });
    }

    // Click sound on node selection — delay navigation so the sound can echo
    this.nodes.forEach(node => {
      node.addEventListener('click', (e) => {
        const href = node.getAttribute('href');
        if (!href || href === '#') return; // nothing to delay
        e.preventDefault();
        playClick();
        if (href.includes('chat')) {
          chatAudio.currentTime = 0;
          chatAudio.play().catch(() => {});
        } else if (href.includes('connectify')) {
          connectAudio.currentTime = 0;
          connectAudio.play().catch(() => {});
        } else if (href.includes('profile')) {
          profileAudio.currentTime = 0;
          profileAudio.play().catch(() => {});
        }
        setTimeout(() => { window.location.href = href; }, 420);
      });
    });
  }

  // Find the closest node within the trigger radius
  handleProximity() {
    const THRESHOLD = 210;
    let nearest     = -1;
    let nearestDist = THRESHOLD;

    this.nodes.forEach((node, i) => {
      const rect = node.getBoundingClientRect();
      const cx   = rect.left + rect.width  / 2;
      const cy   = rect.top  + rect.height / 2;
      const dist = Math.hypot(this.mouse.x - cx, this.mouse.y - cy);
      if (dist < nearestDist) {
        nearest     = i;
        nearestDist = dist;
      }
    });

    if (nearest !== this.activeIndex) this.setActive(nearest);
  }

  setActive(index) {
    if (this.reducedMotion) return;
    if (index >= 0 && index !== this.activeIndex) playHover();
    this.activeIndex = index;
    if (!this.nodeAnimatables.length) return;

    // Update node scale / opacity
    this.nodeAnimatables.forEach((anim, i) => {
      if (index === -1) {
        anim.scale(1);
        anim.opacity(1);
        this.nodes[i].classList.remove('hub-node--active');
      } else if (i === index) {
        anim.scale(1.14);
        anim.opacity(1);
        this.nodes[i].classList.add('hub-node--active');
      } else {
        anim.scale(0.88);
        anim.opacity(0.22);
        this.nodes[i].classList.remove('hub-node--active');
      }
    });

    // Update hub-center pulse ring color hint
    const ring = document.getElementById('hub-ring');
    if (ring && index >= 0) {
      const colors = ['#D625FA', '#4421F5', '#9B42F5', '#F54CC5'];
      ring.style.borderColor = colors[index % colors.length];
    }

    // Drive the fluid background
    if (!this.fluid) {
      return;
    }

    if (index >= 0) {
      const rect = this.nodes[index].getBoundingClientRect();
      this.fluid.attractTo(rect.left + rect.width / 2, rect.top + rect.height / 2);
    } else {
      this.fluid.release();
    }
  }

  onResize() {
    this.updateSceneMetrics();

    const lines = document.querySelectorAll('.hub-line');

    this.nodes.forEach((node, i) => {
      const pos   = this.getPosition(i);
      node._pos   = pos;
      const x     = pos.x - node.offsetWidth  / 2;
      const y     = pos.y - node.offsetHeight / 2;
      node.style.left = `${x}px`;
      node.style.top  = `${y}px`;
      node._homeX = x;
      node._homeY = y;

      if (lines[i]) {
        lines[i].setAttribute('x1', this.center.x);
        lines[i].setAttribute('y1', this.center.y);
        lines[i].setAttribute('x2', pos.x);
        lines[i].setAttribute('y2', pos.y);
      }
    });
  }
}

// ── Boot ──────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  // Play startup sound always; welcome only on fresh login
  const startupAudio = new Audio(startupSoundSrc);
  startupAudio.play().catch(() => {});

  if (window.__hubJustLoggedIn) {
    const welcomeAudio = new Audio(welcomeSoundSrc);
    welcomeAudio.volume = 0.5;
    welcomeAudio.play().catch(() => {});
  }

  // Intercept logout to play log_out.wav + bye-bye.mp3 before submitting
  const logoutForm = document.getElementById('hub-logout');
  if (logoutForm) {
    logoutForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const logOutAudio = new Audio(logOutSoundSrc);
      const byeByeAudio = new Audio(byeByeSoundSrc);
      byeByeAudio.volume = 0.5;
      logOutAudio.play().catch(() => {});
      byeByeAudio.play().catch(() => {});
      const longerDuration = Math.max(
        (logOutAudio.duration || 0),
        (byeByeAudio.duration || 0)
      ) * 1000;
      const delay = longerDuration > 0 ? longerDuration : 1200;
      setTimeout(() => logoutForm.submit(), delay);
    });
  }

  new HubScene();
});
