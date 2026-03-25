const REDUCED_MOTION_QUERY = '(prefers-reduced-motion: reduce)';

export function hasEffectiveReducedMotion() {
  if (typeof document !== 'undefined' && document.documentElement.classList.contains('motion-reduce')) {
    return true;
  }

  if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') {
    return false;
  }

  return window.matchMedia(REDUCED_MOTION_QUERY).matches;
}

export { REDUCED_MOTION_QUERY };
