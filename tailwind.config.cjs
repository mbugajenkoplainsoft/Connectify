/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    "./resources/**/*.blade.php",
    "./resources/**/*.js",
    "./resources/**/*.vue",
  ],
  theme: {
    fontFamily: {
      header: ['"Philologic XP"', 'ui-serif', 'Georgia', 'serif'],
      subheader: ['"DotGothic16"', 'ui-sans-serif', 'system-ui'],
      sans: ['"NType82"', 'ui-sans-serif', 'system-ui'],
    },
    extend: {
      colors: {
        y2k: {
          DEFAULT: '#4421F5',
          pink: '#D625FA',
          violet: '#9B42F5',
          blue: '#6E82F5',
          magenta: '#F54CC5',
          lavender: '#C493F5',
        },
      },
      backgroundImage: {
        'y2k-gradient': "linear-gradient(135deg, #4421F5 0%, #9B42F5 35%, #D625FA 65%, #F54CC5 100%)",
        'y2k-gradient-soft': "linear-gradient(135deg, #6E82F5 0%, #9B42F5 50%, #C493F5 100%)",
        'y2k-gradient-reverse': "linear-gradient(135deg, #F54CC5 0%, #D625FA 35%, #9B42F5 65%, #4421F5 100%)",
        'y2k-gradient-horizontal': "linear-gradient(90deg, #4421F5 0%, #9B42F5 50%, #D625FA 100%)",
      },
      borderRadius: {
        'y2k': '16px',
        'y2k-lg': '24px',
        'y2k-xl': '32px',
        'y2k-full': '9999px',
      },
      boxShadow: {
        'y2k-glow': '0 4px 24px rgba(68,33,245,0.18), 0 0 40px rgba(214,37,250,0.12)',
        'y2k-glow-lg': '0 8px 32px rgba(68,33,245,0.25), 0 0 60px rgba(214,37,250,0.20)',
        'y2k-soft': '0 2px 16px rgba(155,66,245,0.15), 0 0 24px rgba(196,147,245,0.10)',
        'y2k-inner': 'inset 0 2px 8px rgba(255,255,255,0.15), inset 0 -2px 8px rgba(0,0,0,0.10)',
      },
      animation: {
        'gradient-shift': 'gradientShift 8s ease infinite',
        'float': 'float 6s ease-in-out infinite',
        'pulse-slow': 'pulse 4s cubic-bezier(0.4, 0, 0.6, 1) infinite',
        'glow': 'glow 2s ease-in-out infinite alternate',
      },
      keyframes: {
        gradientShift: {
          '0%': { backgroundPosition: '0% 50%' },
          '50%': { backgroundPosition: '100% 50%' },
          '100%': { backgroundPosition: '0% 50%' },
        },
        float: {
          '0%, 100%': { transform: 'translateY(0px)' },
          '50%': { transform: 'translateY(-20px)' },
        },
        glow: {
          '0%': { boxShadow: '0 0 20px rgba(68,33,245,0.3)' },
          '100%': { boxShadow: '0 0 40px rgba(214,37,250,0.6), 0 0 60px rgba(155,66,245,0.4)' },
        },
      },
    },
  },
  plugins: [],
}