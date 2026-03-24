import anime from 'animejs';
import { hasEffectiveReducedMotion } from './reduced-motion';

class AnimatedBackground {
  constructor(canvasId = 'animated-bg') {
    this.canvas = document.getElementById(canvasId);
    if (!this.canvas) return;

    if (hasEffectiveReducedMotion()) {
      this.canvas.style.display = 'none';
      return;
    }
    
    this.ctx = this.canvas.getContext('2d');
    this.particles = [];
    this.connections = [];
    this.mouse = { x: null, y: null, radius: 150 };
    
    this.init();
    this.animate();
    this.handleEvents();
  }
  
  init() {
    this.resize();
    this.createParticles();
  }
  
  resize() {
    this.canvas.width = window.innerWidth;
    this.canvas.height = window.innerHeight;
  }
  
  createParticles() {
    const particleCount = Math.min(Math.floor(window.innerWidth / 10), 100);
    
    for (let i = 0; i < particleCount; i++) {
      this.particles.push({
        x: Math.random() * this.canvas.width,
        y: Math.random() * this.canvas.height,
        size: Math.random() * 3 + 1,
        speedX: (Math.random() - 0.5) * 0.5,
        speedY: (Math.random() - 0.5) * 0.5,
        color: this.getRandomY2KColor(),
        opacity: Math.random() * 0.5 + 0.2,
      });
    }
  }
  
  getRandomY2KColor() {
    const colors = [
      'rgba(68, 33, 245,',
      'rgba(214, 37, 250,',
      'rgba(155, 66, 245,',
      'rgba(110, 130, 245,',
      'rgba(245, 76, 197,',
      'rgba(196, 147, 245,',
    ];
    return colors[Math.floor(Math.random() * colors.length)];
  }
  
  handleEvents() {
    window.addEventListener('resize', () => this.resize());
    
    window.addEventListener('mousemove', (e) => {
      this.mouse.x = e.x;
      this.mouse.y = e.y;
    });
    
    window.addEventListener('mouseleave', () => {
      this.mouse.x = null;
      this.mouse.y = null;
    });
  }
  
  drawParticle(particle) {
    this.ctx.beginPath();
    this.ctx.arc(particle.x, particle.y, particle.size, 0, Math.PI * 2);
    this.ctx.fillStyle = `${particle.color} ${particle.opacity})`;
    this.ctx.fill();
  }
  
  connectParticles() {
    for (let i = 0; i < this.particles.length; i++) {
      for (let j = i + 1; j < this.particles.length; j++) {
        const dx = this.particles[i].x - this.particles[j].x;
        const dy = this.particles[i].y - this.particles[j].y;
        const distance = Math.sqrt(dx * dx + dy * dy);
        
        if (distance < 120) {
          this.ctx.beginPath();
          this.ctx.strokeStyle = `rgba(155, 66, 245, ${0.2 * (1 - distance / 120)})`;
          this.ctx.lineWidth = 1;
          this.ctx.moveTo(this.particles[i].x, this.particles[i].y);
          this.ctx.lineTo(this.particles[j].x, this.particles[j].y);
          this.ctx.stroke();
        }
      }
      
      // Connect to mouse
      if (this.mouse.x != null) {
        const dx = this.particles[i].x - this.mouse.x;
        const dy = this.particles[i].y - this.mouse.y;
        const distance = Math.sqrt(dx * dx + dy * dy);
        
        if (distance < this.mouse.radius) {
          this.ctx.beginPath();
          this.ctx.strokeStyle = `rgba(214, 37, 250, ${0.3 * (1 - distance / this.mouse.radius)})`;
          this.ctx.lineWidth = 1.5;
          this.ctx.moveTo(this.particles[i].x, this.particles[i].y);
          this.ctx.lineTo(this.mouse.x, this.mouse.y);
          this.ctx.stroke();
        }
      }
    }
  }
  
  animate() {
    this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
    
    this.particles.forEach((particle) => {
      particle.x += particle.speedX;
      particle.y += particle.speedY;
      
      // Bounce off edges
      if (particle.x < 0 || particle.x > this.canvas.width) particle.speedX *= -1;
      if (particle.y < 0 || particle.y > this.canvas.height) particle.speedY *= -1;
      
      this.drawParticle(particle);
    });
    
    this.connectParticles();
    
    anime({
      targets: this.particles,
      opacity: {
        value: () => anime.random(20, 70) / 100,
        duration: 2000,
        easing: 'easeInOutQuad',
      },
    });
    
    requestAnimationFrame(() => this.animate());
  }
}

export default AnimatedBackground;
