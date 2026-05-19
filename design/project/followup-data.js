// Follow-Up screen data. Indonesian names matching Pelanggan list set.
// Status mix per spec: 6 Belum, 3 SudahWA, 2 Menunggu, 2 Terkontok, 1 Diabaikan, 1 Gagal.
window.FOLLOWUP_ROWS = [
  { id: 1,  name: "Siti Nuraini",     masked: "siti_n***",    phone: "0812-3456-7890", mp: "shopee", stage: "vip",    orders: 18, product: "Amura Ginseng PDRN Serum 30ml",   date: "18 Mei 2026", status: "belum",     note: "Tertarik bundle, minta diskon" },
  { id: 2,  name: "Budi Hartono",     masked: "budi.h***",    phone: "0813-2901-4521", mp: "tiktok", stage: "vip",    orders: 14, product: "Amura Ginseng PDRN Series Set",   date: "17 Mei 2026", status: "sudahwa",   note: "Sudah pakai 2 minggu, hasil ok" },
  { id: 3,  name: "Dewi Lestari",     masked: "dewi_l***",    phone: "0856-7890-1234", mp: "shopee", stage: "vip",    orders: 12, product: "Reglow Rice PDRN Essence 50ml",   date: "17 Mei 2026", status: "menunggu",  note: "Minta waktu, sibuk kerja" },
  { id: 4,  name: "Ahmad Fauzi",      masked: "ahmad_f***",   phone: "0821-4567-8123", mp: "tiktok", stage: "repeat", orders: 6,  product: "Reglow Rice PDRN Sunscreen 30ml", date: "16 Mei 2026", status: "belum",     note: "" },
  { id: 5,  name: "Ratna Sari",       masked: "ratnasr***",   phone: "0878-3210-9876", mp: "shopee", stage: "repeat", orders: 5,  product: "Amura Ginseng PDRN Cream 50g",    date: "16 Mei 2026", status: "terkontok", note: "Setuju pesan ulang minggu depan" },
  { id: 6,  name: "Indra Wijaya",     masked: "indra_w***",   phone: "0852-6789-3450", mp: "tiktok", stage: "new",    orders: 1,  product: "Reglow Rice PDRN Sunscreen 30ml", date: "15 Mei 2026", status: "belum",     note: "" },
  { id: 7,  name: "Maya Anggraini",   masked: "maya_a***",    phone: "0813-7654-3210", mp: "shopee", stage: "vip",    orders: 7,  product: "Amura Ginseng PDRN Series Set",   date: "15 Mei 2026", status: "sudahwa",   note: "Tanya stok bundle besar" },
  { id: 8,  name: "Reza Pratama",     masked: "reza_p***",    phone: "0822-1098-7654", mp: "tiktok", stage: "repeat", orders: 4,  product: "Reglow Rice PDRN Toner 100ml",    date: "14 Mei 2026", status: "menunggu",  note: "Tidak balas sejak Jumat" },
  { id: 9,  name: "Linda Kusuma",     masked: "linda_k***",   phone: "0857-3456-9087", mp: "shopee", stage: "repeat", orders: 4,  product: "Amura Ginseng PDRN Serum 30ml",   date: "14 Mei 2026", status: "belum",     note: "" },
  { id: 10, name: "Andi Permana",     masked: "andi_p***",    phone: "0812-9876-5432", mp: "tiktok", stage: "new",    orders: 2,  product: "Reglow Rice PDRN Essence 50ml",   date: "13 Mei 2026", status: "diabaikan", note: "Mark abaikan — sudah refund" },
  { id: 11, name: "Putri Handayani",  masked: "putri_h***",   phone: "0815-2304-9912", mp: "shopee", stage: "repeat", orders: 3,  product: "Amura Ginseng PDRN Cream 50g",    date: "13 Mei 2026", status: "sudahwa",   note: "" },
  { id: 12, name: "Bayu Setiawan",    masked: "bayu_s***",    phone: "0853-4567-1290", mp: "tiktok", stage: "atrisk", orders: 4,  product: "Reglow Rice PDRN Sunscreen 30ml", date: "12 Mei 2026", status: "gagal",     note: "Nomor tidak aktif" },
  { id: 13, name: "Nining Suryani",   masked: "nining_s***",  phone: "0815-7890-2345", mp: "shopee", stage: "new",    orders: 1,  product: "Amura Ginseng PDRN Serum 30ml",   date: "12 Mei 2026", status: "belum",     note: "" },
  { id: 14, name: "Hendra Gunawan",   masked: "hendra_g***",  phone: null,             mp: "tiktok", stage: "atrisk", orders: 5,  product: "Reglow Rice PDRN Toner 100ml",    date: "10 Mei 2026", status: "belum",     note: "No HP belum diisi" },
  { id: 15, name: "Anisa Rahmawati",  masked: "anisa_r***",   phone: "0813-2345-6789", mp: "shopee", stage: "repeat", orders: 6,  product: "Amura Ginseng PDRN Series Set",   date: "10 Mei 2026", status: "terkontok", note: "" },
];

window.STATUS_OPTIONS = [
  { id: "belum",     label: "Belum Dihubungi",  bg: "#ffdad6", color: "#93000a", italic: false },
  { id: "sudahwa",   label: "Sudah Di-WA",      bg: "#d6e0f4", color: "#1a3a7a", italic: false },
  { id: "menunggu",  label: "Menunggu Balasan", bg: "#e0e3e3", color: "#3f4949", italic: false },
  { id: "terkontok", label: "Terkontok",        bg: "#d4edda", color: "#155724", italic: false },
  { id: "diabaikan", label: "Diabaikan",        bg: "#ffdad6", color: "#93000a", italic: true  },
  { id: "gagal",     label: "Gagal Hubungi",    bg: "#ffeaa7", color: "#6e3815", italic: false },
];

window.STAGE_PILL = {
  new:    { cls: "pill pill-new",    label: "New" },
  repeat: { cls: "pill pill-repeat", label: "Repeat" },
  vip:    { cls: "pill pill-vip",    label: "VIP" },
  atrisk: { cls: "pill pill-atrisk", label: "At Risk" },
  lost:   { cls: "pill pill-lost",   label: "Lost" },
};
