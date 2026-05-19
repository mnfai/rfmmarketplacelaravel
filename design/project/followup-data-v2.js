// ─────────────────────────────────────────────────────────────────────────
// FollowUp v2 — Two queues
//   Tab 1 "Perjalanan Pesanan" — delivery-journey touchpoints
//   Tab 2 "Segmen Pelanggan"   — RFM-segment relationship management
// Names + products reuse the cast from Pelanggan / Pesanan / Dashboard.
// ─────────────────────────────────────────────────────────────────────────

// ── Tab 1 — Perjalanan Pesanan ──────────────────────────────────────────
// timing buckets:
//   overdue: 1–3   (5d, 3d, 2d late)
//   today:   4–5
//   soon:    6–10  (1..4 days remaining)
//   done:    11–13 (Selesai)
//   skipped: 14–15 (Dilewati)
window.JOURNEY_ROWS = [
  // OVERDUE (rows 1–3)
  { id: 1,  selected: true,  name: "Siti Nuraini",   masked: "siti_n***",   platform: "shopee", product: "Amura Ginseng PDRN Serum 30ml",   touchpoint: "d35",  due: "13 Mei 2026", daysLeft: -5, status: "pending", note: "" },
  { id: 2,  selected: false, name: "Budi Hartono",   masked: "budi.h***",   platform: "tiktok", product: "Reglow Rice PDRN Essence 50ml",   touchpoint: "d14",  due: "15 Mei 2026", daysLeft: -3, status: "pending", note: "Tidak balas kemarin" },
  { id: 3,  selected: true,  name: "Dewi Lestari",   masked: "dewi_l***",   platform: "shopee", product: "Amura Ginseng PDRN Cream 50g",    touchpoint: "d35",  due: "16 Mei 2026", daysLeft: -2, status: "pending", note: "" },

  // DUE TODAY (rows 4–5)
  { id: 4,  selected: true,  name: "Ahmad Fauzi",    masked: "ahmad_f***",  platform: "tiktok", product: "Reglow Rice PDRN Toner 100ml",    touchpoint: "deliv", due: "18 Mei 2026", daysLeft: 0,  status: "pending", note: "" },
  { id: 5,  selected: true,  name: "Ratna Sari",     masked: "ratnasr***",  platform: "shopee", product: "Amura Ginseng PDRN Serum 30ml",   touchpoint: "d14",  due: "18 Mei 2026", daysLeft: 0,  status: "pending", note: "", statusOpen: true },

  // DUE SOON (rows 6–10)
  { id: 6,  selected: false, name: "Indra Wijaya",   masked: "indra_w***",  platform: "tiktok", product: "Reglow Rice PDRN Sunscreen 30ml", touchpoint: "deliv", due: "19 Mei 2026", daysLeft: 1,  status: "pending", note: "" },
  { id: 7,  selected: false, name: "Maya Anggraini", masked: "maya_a***",   platform: "shopee", product: "Amura Ginseng PDRN Series Set",   touchpoint: "d14",  due: "20 Mei 2026", daysLeft: 2,  status: "pending", note: "Order ulang ke-2" },
  { id: 8,  selected: false, name: "Reza Pratama",   masked: "reza_p***",   platform: "tiktok", product: "Reglow Rice PDRN Toner 100ml",    touchpoint: "d35",  due: "21 Mei 2026", daysLeft: 3,  status: "pending", note: "" },
  { id: 9,  selected: false, name: "Linda Kusuma",   masked: "linda_k***",  platform: "shopee", product: "Amura Ginseng PDRN Serum 30ml",   touchpoint: "deliv", due: "22 Mei 2026", daysLeft: 4,  status: "pending", note: "" },
  { id: 10, selected: false, name: "Andi Permana",   masked: "andi_p***",   platform: "tiktok", product: "Reglow Rice PDRN Essence 50ml",   touchpoint: "d14",  due: "22 Mei 2026", daysLeft: 4,  status: "pending", note: "" },

  // COMPLETED TODAY (rows 11–13) — muted bg
  { id: 11, selected: false, name: "Putri Handayani", masked: "putri_h***", platform: "shopee", product: "Amura Ginseng PDRN Cream 50g",    touchpoint: "d35",  due: "17 Mei 2026", daysLeft: 0,  status: "selesai", note: "" },
  { id: 12, selected: false, name: "Bayu Setiawan",   masked: "bayu_s***",  platform: "tiktok", product: "Reglow Rice PDRN Sunscreen 30ml", touchpoint: "d14",  due: "17 Mei 2026", daysLeft: 0,  status: "selesai", note: "Reply, akan reorder bulan depan" },
  { id: 13, selected: false, name: "Nining Suryani",  masked: "nining_s***",platform: "shopee", product: "Amura Ginseng PDRN Series Set",   touchpoint: "d14",  due: "18 Mei 2026", daysLeft: 0,  status: "selesai", note: "Sudah dibalas, tertarik reorder", justSaved: true },

  // SKIPPED (rows 14–15)
  { id: 14, selected: false, name: "Hendra Gunawan",  masked: "hendra_g***",platform: "tiktok", product: "Reglow Rice PDRN Toner 100ml",    touchpoint: "d35",  due: "17 Mei 2026", daysLeft: -1, status: "dilewati", note: "Pesanan dikembalikan, skip" },
  { id: 15, selected: false, name: "Anisa Rahmawati", masked: "anisa_r***", platform: "shopee", product: "Amura Ginseng PDRN Serum 30ml",   touchpoint: "deliv", due: "17 Mei 2026", daysLeft: -1, status: "dilewati", note: "" },
];

// Touchpoint config
window.TOUCHPOINTS = {
  deliv: { label: "Paket Terkirim",      short: "Paket Terkirim",       bg: "#d6e0f4", color: "#1a3a7a", icon: "Package"  },
  d14:   { label: "14 Hari Setelah Terima", short: "14 Hari",            bg: "#fef3c7", color: "#92400e", icon: "Clock"    },
  d35:   { label: "35 Hari Setelah Terima", short: "35 Hari",            bg: "#d4edda", color: "#155724", icon: "RefreshCw" },
};

// Tab-1 status (Perjalanan Pesanan)
window.JOURNEY_STATUSES = [
  { id: "pending",  label: "Pending",  bg: "#ffdad6", color: "#93000a", dot: "#ba1a1a" },
  { id: "selesai",  label: "Selesai",  bg: "#d4edda", color: "#155724", dot: "#15803d" },
  { id: "dilewati", label: "Dilewati", bg: "#e0e3e3", color: "#3f4949", dot: "#6f797a" },
];

// ── Tab 2 — Segmen Pelanggan ─────────────────────────────────────────────
window.SEGMENT_ROWS = [
  // CHAMPIONS — rows 1–4
  { id: 1,  name: "Siti Nuraini",     masked: "siti_n***",    platform: "shopee", segment: "champion", rfm: "4-4-4", topSpender: true,  orders: 18, spend: "Rp 18.700.000", lastOrder: "16 Mei 2026", lastContact: "10 Mei 2026",  status: "sudah",     note: "Senang dgn hasil, minta rec" },
  { id: 2,  name: "Maya Anggraini",   masked: "maya_a***",    platform: "tiktok", segment: "champion", rfm: "4-4-3", topSpender: true,  orders: 14, spend: "Rp 12.400.000", lastOrder: "15 Mei 2026", lastContact: null,           status: "belum",     note: "", highlight: true },
  { id: 3,  name: "Budi Hartono",     masked: "budi.h***",    platform: "shopee", segment: "champion", rfm: "4-3-4", topSpender: true,  orders: 11, spend: "Rp 14.200.000", lastOrder: "14 Mei 2026", lastContact: "05 Mei 2026",  status: "terkontak", note: "" },
  { id: 4,  name: "Dewi Lestari",     masked: "dewi_l***",    platform: "tiktok", segment: "champion", rfm: "3-4-3", topSpender: false, orders: 9,  spend: "Rp 8.900.000",  lastOrder: "12 Mei 2026", lastContact: "01 Mei 2026",  status: "menunggu",  note: "Tanya soal bundle promo" },

  // LOYAL — rows 5–8
  { id: 5,  name: "Ahmad Fauzi",      masked: "ahmad_f***",   platform: "tiktok", segment: "loyal",    rfm: "3-3-3", topSpender: false, orders: 6,  spend: "Rp 4.620.000",  lastOrder: "11 Mei 2026", lastContact: "08 Mei 2026",  status: "sudah",     note: "" },
  { id: 6,  name: "Linda Kusuma",     masked: "linda_k***",   platform: "shopee", segment: "loyal",    rfm: "3-3-2", topSpender: false, orders: 5,  spend: "Rp 2.840.000",  lastOrder: "08 Mei 2026", lastContact: null,           status: "belum",     note: "" },
  { id: 7,  name: "Ratna Sari",       masked: "ratnasr***",   platform: "shopee", segment: "loyal",    rfm: "3-2-3", topSpender: true,  orders: 4,  spend: "Rp 6.180.000",  lastOrder: "07 Mei 2026", lastContact: "02 Mei 2026",  status: "terkontak", note: "Order bundle promo" },
  { id: 8,  name: "Reza Pratama",     masked: "reza_p***",    platform: "tiktok", segment: "loyal",    rfm: "2-3-2", topSpender: false, orders: 4,  spend: "Rp 1.920.000",  lastOrder: "03 Mei 2026", lastContact: "28 Apr 2026",  status: "menunggu",  note: "", statusHover: true },

  // AT RISK — rows 9–10
  { id: 9,  name: "Indra Wijaya",     masked: "indra_w***",   platform: "tiktok", segment: "atrisk",   rfm: "1-3-2", topSpender: false, orders: 5,  spend: "Rp 2.350.000",  lastOrder: "02 Feb 2026", lastContact: "10 Feb 2026",  status: "tidak",     note: "Sempat aktif, tiba-tiba stop" },
  { id: 10, name: "Bayu Setiawan",    masked: "bayu_s***",    platform: "tiktok", segment: "atrisk",   rfm: "1-2-3", topSpender: true,  orders: 4,  spend: "Rp 5.420.000",  lastOrder: "28 Jan 2026", lastContact: "30 Jan 2026",  status: "tidak",     note: "" },

  // LOST — rows 11–12 (muted)
  { id: 11, name: "Andi Permana",     masked: "andi_p***",    platform: "tiktok", segment: "lost",     rfm: "1-1-1", topSpender: false, orders: 2,  spend: "Rp 540.000",    lastOrder: "10 Okt 2025", lastContact: null,           status: "belum",     note: "" },
  { id: 12, name: "Hendra Gunawan",   masked: "hendra_g***",  platform: "tiktok", segment: "lost",     rfm: "1-2-1", topSpender: false, orders: 3,  spend: "Rp 1.180.000",  lastOrder: "22 Sep 2025", lastContact: null,           status: "belum",     note: "" },
];

window.SEGMENTS = {
  champion: { label: "Champion", bg: "#fef3c7", color: "#92400e" },
  loyal:    { label: "Loyal",    bg: "#ede9fe", color: "#5b21b6" },
  atrisk:   { label: "At Risk",  bg: "#ffdad6", color: "#93000a" },
  lost:     { label: "Lost",     bg: "#e0e3e3", color: "#3f4949" },
};

// Tab-2 contact status
window.CONTACT_STATUSES = [
  { id: "belum",     label: "Belum Dihubungi",  bg: "#ffdad6", color: "#93000a", dot: "#ba1a1a" },
  { id: "sudah",     label: "Sudah Dihubungi",  bg: "#d6e0f4", color: "#1a3a7a", dot: "#1a3a7a" },
  { id: "menunggu",  label: "Menunggu Balasan", bg: "#e0e3e3", color: "#3f4949", dot: "#6f797a" },
  { id: "terkontak", label: "Terkontak",        bg: "#d4edda", color: "#155724", dot: "#15803d" },
  { id: "tidak",     label: "Tidak Responsif",  bg: "#ffeaa7", color: "#6e3815", dot: "#b45309" },
];

// RFM digit color
window.RFM_DIGIT_COLOR = {
  "4": "#01696f",
  "3": "#3f4949",
  "2": "#6e3815",
  "1": "#ba1a1a",
};
