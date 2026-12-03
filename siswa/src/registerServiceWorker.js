/* eslint-disable no-console */

import { register } from 'register-service-worker'

// Service worker memakai skipWaiting + clientsClaim (lihat vue.config.js), jadi versi
// baru langsung aktif setelah deploy. Halaman yang sedang terbuka perlu dimuat ulang
// agar memakai aset baru: langsung jika baru saja dibuka, atau pada navigasi berikutnya
// supaya isian form yang sedang diketik tidak hilang.
const BATAS_RELOAD_LANGSUNG_MS = 15000
const dimuatPada = Date.now()

if (process.env.NODE_ENV === 'production' && 'serviceWorker' in navigator) {
  let sudahReload = false
  navigator.serviceWorker.addEventListener('controllerchange', () => {
    if (sudahReload) return
    if (Date.now() - dimuatPada < BATAS_RELOAD_LANGSUNG_MS) {
      sudahReload = true
      window.location.reload()
    } else {
      window.__versiBaruSiap = true
    }
  })

  register(`${process.env.BASE_URL}service-worker.js`, {
    registered (registration) {
      // Cek pembaruan berkala untuk tab yang dibiarkan terbuka lama.
      setInterval(() => registration.update(), 60 * 60 * 1000)
    },
    updated () {
      console.log('Versi baru aplikasi tersedia.')
    },
    error (error) {
      console.error('Gagal mendaftarkan service worker:', error)
    }
  })
}
