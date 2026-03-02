import anime from 'animejs';

export class GradientButton {
  constructor(selector) {
    this.buttons = document.querySelectorAll(selector);
    this.init();
  }
  
  init() {
    this.buttons.forEach(button => {
      this.setupButton(button);
    });
  }
  
  setupButton(button) {
    // Create gradient layers
    const gradient1 = document.createElement('div');
    const gradient2 = document.createElement('div');
    
    gradient1.className = 'absolute inset-0 bg-y2k-gradient transition-opacity duration-500';
    gradient2.className = 'absolute inset-0 bg-y2k-gradient-reverse opacity-0 transition-opacity duration-500';
    gradient1.style.backgroundSize = '200% 200%';
    gradient2.style.backgroundSize = '200% 200%';
    
    button.style.position = 'relative';
    button.style.overflow = 'hidden';
    button.appendChild(gradient1);
    button.appendChild(gradient2);
    
    // Move content above gradients
    const content = button.innerHTML;
    button.innerHTML = '';
    const contentDiv = document.createElement('div');
    contentDiv.className = 'relative z-10';
    contentDiv.innerHTML = content;
    button.appendChild(contentDiv);
    button.appendChild(gradient1);
    button.appendChild(gradient2);
    
    // Hover animation
    button.addEventListener('mouseenter', () => {
      anime({
        targets: gradient2,
        opacity: 1,
        duration: 600,
        easing: 'easeInOutQuad',
      });
      
      anime({
        targets: button,
        scale: 1.02,
        duration: 300,
        easing: 'easeOutQuad',
      });
      
      // Animate gradient position
      anime({
        targets: [gradient1, gradient2],
        backgroundPosition: ['0% 50%', '100% 50%', '0% 50%'],
        duration: 3000,
        easing: 'linear',
        loop: true,
      });
    });
    
    button.addEventListener('mouseleave', () => {
      anime({
        targets: gradient2,
        opacity: 0,
        duration: 600,
        easing: 'easeInOutQuad',
      });
      
      anime({
        targets: button,
        scale: 1,
        duration: 300,
        easing: 'easeOutQuad',
      });
    });
    
    // Click animation
    button.addEventListener('click', (e) => {
      const rect = button.getBoundingClientRect();
      const x = e.clientX - rect.left;
      const y = e.clientY - rect.top;
      
      const ripple = document.createElement('div');
      ripple.className = 'absolute bg-white/30 rounded-full pointer-events-none';
      ripple.style.left = `${x}px`;
      ripple.style.top = `${y}px`;
      ripple.style.transform = 'translate(-50%, -50%) scale(0)';
      ripple.style.width = '20px';
      ripple.style.height = '20px';
      
      button.appendChild(ripple);
      
      anime({
        targets: ripple,
        width: ['20px', '200px'],
        height: ['20px', '200px'],
        opacity: [1, 0],
        duration: 600,
        easing: 'easeOutExpo',
        complete: () => ripple.remove(),
      });
    });
  }
}

export default GradientButton;