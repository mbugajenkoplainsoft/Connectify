/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./resources/**/*.blade.php",
    "./resources/**/*.js",
    "./resources/**/*.vue",
  ],
  theme: {
    fontFamily: {
      header: ["Philologic XP", "ui-serif", "Georgia", "serif"],
      subheader: ["DotGothic16", "ui-sans-serif", "system-ui"],
      sans: ["NType82", "ui-sans-serif", "system-ui"],
    },
    extend: {
      colors: {
        y2k: {
          DEFAULT: "#4421F5",
          pink: "#D625FA",
          violet: "#9B42F5",
          blue: "#6E82F5",
          magenta: "#F54CC5",
          lavender: "#C493F5",
          pastel: "#B8A9FF",
          "pink-pastel": "#F0A9FF",
          "violet-pastel": "#D4B9FF",
          "blue-pastel": "#B8C9FF",
          "lavender-pastel": "#E0D0FF",
        },
      },
      backgroundImage: {
        "y2k-gradient": "linear-gradient(135deg, #B8A9FF 0%, #D4B9FF 35%, #F0A9FF 65%, #FFB8E0 100%)",
        "y2k-gradient-soft": "linear-gradient(135deg, #B8C9FF 0%, #D4B9FF 50%, #E0D0FF 100%)",
        "y2k-gradient-reverse": "linear-gradient(135deg, #FFB8E0 0%, #F0A9FF 35%, #D4B9FF 65%, #B8A9FF 100%)",
      },
      borderRadius: {
        "y2k": "16px",
        "y2k-lg": "24px",
        "y2k-xl": "32px",
        "y2k-full": "9999px",
      },
      boxShadow: {
        "y2k-glow": "0 4px 24px rgba(68,33,245,0.20), 0 0 40px rgba(214,37,250,0.15)",
        "y2k-glow-lg": "0 8px 32px rgba(68,33,245,0.30), 0 0 60px rgba(214,37,250,0.25)",
        "y2k-soft": "0 4px 16px rgba(68,33,245,0.12), 0 2px 8px rgba(155,66,245,0.08)",
      },
      animation: {
        "fade-in": "fadeIn 0.8s ease forwards",
        "gradient-shift": "gradientShift 20s ease infinite",
        "float": "float 6s ease-in-out infinite",
      },
      keyframes: {
        fadeIn: {
          "from": { opacity: "0", transform: "translateY(20px)" },
          "to": { opacity: "1", transform: "translateY(0)" },
        },
        gradientShift: {
          "0%": { backgroundPosition: "0% 50%" },
          "50%": { backgroundPosition: "100% 50%" },
          "100%": { backgroundPosition: "0% 50%" },
        },
        float: {
          "0%, 100%": { transform: "translateY(0)" },
          "50%": { transform: "translateY(-20px)" },
        },
      },
    },
  },
  plugins: [],
}
