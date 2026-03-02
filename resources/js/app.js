import './bootstrap';
import AnimatedBackground from './AnimatedBackground';
import { GradientButton } from './components/Button';

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
  // Initialize animated background
  new AnimatedBackground();
  
  // Initialize all gradient buttons
  new GradientButton('.btn-gradient, button, .btn');
  
  
  // Add entrance animations
  const animatedElements = document.querySelectorAll('.card-y2k, .input-y2k, .btn-gradient');
  
  animatedElements.forEach((el, index) => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(20px)';
    
    setTimeout(() => {
      el.style.transition = 'all 0.6s ease';
      el.style.opacity = '1';
      el.style.transform = 'translateY(0)';
    }, index * 100);
  });
});