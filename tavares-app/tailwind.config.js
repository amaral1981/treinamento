/** @type {import('tailwindcss').Config} */
export default {
  content: ["./index.html", "./src/**/*.{js,ts,jsx,tsx}"],
  theme: {
    extend: {
      colors: {
        tav: {
          navy: "#0a1628",
          navy2: "#0f2744",
          orange: "#e85d04",
          orangeDark: "#c2410c",
          field: "#111827",
        },
      },
      fontFamily: {
        tav: ["system-ui", "Segoe UI", "Roboto", "sans-serif"],
      },
    },
  },
  plugins: [],
};
