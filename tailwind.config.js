/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    "./resources/**/*.blade.php",
    "./resources/**/*.js",
    "./resources/**/*.vue",
  ],
  theme: {
    extend: {
      colors: {
        geonusa: {
          primary: '#142211',
          accent: '#82B82E',
          lime: '#C9F330',
          'lime-ink': '#142608',
          teal: '#2B4721',
          green: '#65A30D',
          gold: '#C5A059',
          'gold-light': '#DFBE7A',
          bg: '#F9FBF6',
          card: '#FFFFFF',
          text: '#111C10',
          muted: '#5A6B58',
          border: '#EDF2E6',
        },
      },
      fontFamily: {
        sans: ['"Google Sans Text"', '"Google Sans"', '"Plus Jakarta Sans"', '-apple-system', 'BlinkMacSystemFont', 'sans-serif'],
        display: ['"Google Sans Display"', '"Google Sans"', '"Plus Jakarta Sans"', '-apple-system', 'BlinkMacSystemFont', 'sans-serif'],
        mono: ['"DM Mono"', 'ui-monospace', 'SFMono-Regular', 'monospace'],
        hero: ['"Inter"', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', 'Roboto', 'sans-serif'],
      },
    },
  },
  plugins: [],
};

