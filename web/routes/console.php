<?php

// Scheduled jobs (CompletePastBookings, DetectNoShows, ExpireUnpaidBookings)
// DIHAPUS sesuai keputusan scope PRD: fitur "Automated Jobs" tidak termasuk MVP.
// Status booking dikelola manual oleh admin melalui panel web
// (approve -> bayar -> serah terima -> pengembalian/selesai).
//
// Jika di masa depan ingin mengaktifkan lagi, buat ulang Job-nya lalu daftarkan
// di sini dengan Schedule::job(...).
