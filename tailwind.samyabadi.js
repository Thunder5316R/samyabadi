/** Samyabadi design tokens — reused unchanged in the Laravel build */
module.exports = {
  content: ['./resources/views/**/*.blade.php', './public/assets/app.js', './app/**/*.php'],
  theme: {
    extend: {
      colors: {
        ink: '#0d0d0d', ink2: '#3b3b3b', muted: '#6b6b6b', line: '#e6e6e6', soft: '#f5f5f4',
        brand: { DEFAULT: '#cf030b', dark: '#a30208', tint: '#fdecec' },
        bar: '#0a0a0a',
      },
      fontFamily: {
        display: ['"Anek Bangla"', 'system-ui', 'sans-serif'],
        serif: ['"Noto Serif Bengali"', 'Georgia', 'serif'],
        sans: ['"Anek Bangla"', 'system-ui', 'sans-serif'],
      },
      maxWidth: { site: '1280px' },
    },
  },
  plugins: [],
};
