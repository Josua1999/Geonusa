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
          primary: '#0B2522', // Deep forest/teal - Header, dark mode background, teks utama, elemen serius/pemerintahan yang elegan
          accent: '#82B82E',  // Logo bright green - Tombol utama (CTA), ikon aktif, badge, penanda polygon WKP di peta, highlights
          teal: '#114B43',    // Secondary dark teal - Card background, pembatas section, hover state, elemen geospasial sekunder
          green: '#4B9B1C',   // Solid green - Indikator sukses, grafik data statistik, tombol interactive
          bg: '#F8F9F8',      // Clean off-white background - Background halaman utama (bersih, off-white segar, tidak silau di mata)
          card: '#FFFFFF',    // Pure white for cards/panels - Card, panel samping peta (sidebar), modal, kontainer form
          text: '#16221D',    // Dark charcoal text - Teks paragraf utama, judul, label data penting
          muted: '#6A7B73',   // Muted secondary text - Subteks, keterangan waktu, metadata, placeholder pencarian
          border: '#D9E2DC',  // Soft clean border - Garis pembatas tipis, outline input, pemisah section minimalis
        },
      },
      fontFamily: {
        sans: ['Inter', 'Geist', 'Manrope', 'sans-serif'],
      },
    },
  },
  plugins: [],
};

