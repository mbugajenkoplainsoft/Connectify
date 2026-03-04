/** @type {import('tailwindcss').Config} */
export default {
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
         },
       },
       backgroundImage: {
         'y2k-gradient': "linear-gradient(135deg,#4421F5 0%,#9B42F5 35%,#D625FA 65%,#F54CC5 100%)",
       },
       boxShadow: {
         'y2k-glow': '0 4px 24px rgba(68,33,245,0.18), 0 0 40px rgba(214,37,250,0.12)',
       },
     },
   },
   plugins: [],
 }
