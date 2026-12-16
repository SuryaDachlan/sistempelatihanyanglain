import { useEffect, useRef, useState } from 'react';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';
import { AnimatePresence, motion } from 'motion/react';
import publicApi from './lib/api.js';

gsap.registerPlugin(ScrollTrigger);

const NAV_ITEMS = [
  { id: 'beranda', label: 'Beranda' },
  { id: 'pelatihan', label: 'Program Pelatihan' },
  { id: 'skkni', label: 'SKKNI & Kurikulum' },
  { id: 'instruktur', label: 'Kejuruan & Instruktur' },
  { id: 'pendaftaran', label: 'Pendaftaran Online' },
  { id: 'sertifikat', label: 'Verifikasi Sertifikat' },
];

function AbstractShapes() {
  return (
    <div className="pointer-events-none fixed inset-0 overflow-hidden z-0">
      <svg className="absolute -top-24 -right-24 w-[440px] h-[440px] opacity-35" viewBox="0 0 240 240" fill="none">
        <circle cx="120" cy="120" r="105" fill="#90CAF9" />
        <circle cx="72" cy="130" r="48" fill="#2196F3" />
        <rect x="140" y="30" width="60" height="60" rx="18" fill="#0D47A1" />
      </svg>
      <svg className="absolute -bottom-24 -left-24 w-[380px] h-[380px] opacity-25" viewBox="0 0 240 240" fill="none">
        <rect x="24" y="24" width="140" height="140" rx="36" fill="#90CAF9" />
        <circle cx="165" cy="160" r="44" fill="#0D47A1" />
      </svg>
    </div>
  );
}

export default function App() {
  const [section, setSection] = useState('beranda');
  const [summary, setSummary] = useState(null);
  const [kejuruans, setKejuruans] = useState([]);
  const [instrukturs, setInstrukturs] = useState([]);
  const [pelatihans, setPelatihans] = useState([]);
  const [selectedKejuruan, setSelectedKejuruan] = useState('');
  const [selectedStatus, setSelectedStatus] = useState('');
  const [search, setSearch] = useState('');
  const [selectedDetail, setSelectedDetail] = useState(null);

  // SKKNI & Kurikulum Publik
  const [skknis, setSkknis] = useState([]);
  const [skkniSearch, setSkkniSearch] = useState('');
  const [skkniKejuruan, setSkkniKejuruan] = useState('');
  const [selectedSkkniDetail, setSelectedSkkniDetail] = useState(null);
  const [activeUnitId, setActiveUnitId] = useState(null);

  // Public Auth (Dedicated Page: 'auth')
  const [publicToken, setPublicToken] = useState(() => localStorage.getItem('simpel_public_token') || '');
  const [publicUser, setPublicUser] = useState(null);
  const [authMode, setAuthMode] = useState('login'); // 'login' | 'register'
  const [authError, setAuthError] = useState('');
  const [pendingGoPendaftaran, setPendingGoPendaftaran] = useState(false);
  const [loginForm, setLoginForm] = useState({ username: '', password: '' });
  const [registerAccountForm, setRegisterAccountForm] = useState({
    nama_lengkap: '',
    username: '',
    email: '',
    telepon: '',
    password: '',
  });

  // Pendaftaran Kejuruan + Data Diri + Selfie
  const [regForm, setRegForm] = useState({
    id_kejuruan: '',
    nama: '',
    nik: '',
    tempat_lahir: '',
    tanggal_lahir: '',
    jenis_kelamin: 'Laki-laki',
    alamat: '',
    email: '',
    telepon: '',
    pendidikan_terakhir: 'SMA/SMK',
    instansi_asal: '',
    catatan: '',
  });
  const [selfieFile, setSelfieFile] = useState(null);
  const [selfiePreview, setSelfiePreview] = useState('');
  const [regNotice, setRegNotice] = useState('');
  const [regError, setRegError] = useState('');
  const [myPendaftarans, setMyPendaftarans] = useState([]);
  const [statusQuery, setStatusQuery] = useState('');
  const [statusResults, setStatusResults] = useState([]);

  // Sertifikat
  const [certQuery, setCertQuery] = useState('');
  const [certResult, setCertResult] = useState(null);
  const [certError, setCertError] = useState('');

  const containerRef = useRef(null);

  useEffect(() => {
    const lenis = new Lenis({ duration: 1.05, smoothWheel: true });
    lenis.on('scroll', ScrollTrigger.update);
    const tick = (time) => lenis.raf(time * 1000);
    gsap.ticker.add(tick);
    gsap.ticker.lagSmoothing(0);
    return () => {
      gsap.ticker.remove(tick);
      lenis.destroy();
    };
  }, []);

  useEffect(() => {
    publicApi.get('/public/summary').then((r) => setSummary(r.data)).catch(() => {});
    publicApi.get('/public/kejuruans').then((r) => setKejuruans(r.data.data || [])).catch(() => {});
    publicApi.get('/public/instrukturs').then((r) => setInstrukturs(r.data.data || [])).catch(() => {});
  }, []);

  useEffect(() => {
    if (!publicToken) {
      setPublicUser(null);
      setMyPendaftarans([]);
      return;
    }
    publicApi
      .get('/public/auth/me')
      .then((r) => {
        setPublicUser(r.data.user);
        setRegForm((prev) => ({
          ...prev,
          nama: prev.nama || r.data.user.nama_lengkap || '',
          email: prev.email || r.data.user.email || '',
          telepon: prev.telepon || r.data.user.telepon || '',
        }));
      })
      .catch(() => {
        localStorage.removeItem('simpel_public_token');
        setPublicToken('');
        setPublicUser(null);
      });

    publicApi.get('/public/pendaftaran/mine').then((r) => setMyPendaftarans(r.data.data || [])).catch(() => {});
  }, [publicToken]);

  useEffect(() => {
    publicApi
      .get('/public/pelatihans', {
        params: {
          ...(search ? { q: search } : {}),
          ...(selectedKejuruan ? { kejuruan_id: selectedKejuruan } : {}),
          ...(selectedStatus ? { status: selectedStatus } : {}),
        },
      })
      .then((r) => setPelatihans(r.data.data || []))
      .catch(() => {});
  }, [search, selectedKejuruan, selectedStatus]);

  useEffect(() => {
    publicApi
      .get('/public/skknis', {
        params: {
          ...(skkniSearch ? { q: skkniSearch } : {}),
          ...(skkniKejuruan ? { kejuruan_id: skkniKejuruan } : {}),
        },
      })
      .then((r) => setSkknis(r.data.data || []))
      .catch(() => {});
  }, [skkniSearch, skkniKejuruan]);

  useEffect(() => {
    if (!containerRef.current) return;
    const targets = containerRef.current.querySelectorAll('.gsap-reveal');
    if (targets.length === 0) return;
    const ctx = gsap.context(() => {
      gsap.from(targets, {
        y: 16,
        opacity: 0,
        duration: 0.45,
        stagger: 0.05,
        ease: 'power2.out',
        clearProps: 'transform,opacity',
        scrollTrigger: { trigger: containerRef.current, start: 'top 90%' },
      });
    }, containerRef);
    return () => ctx.revert();
  }, [section, summary, pelatihans, kejuruans, instrukturs]);

  function goToPendaftaran(kejuruanId = '') {
    if (kejuruanId) {
      setRegForm((prev) => ({ ...prev, id_kejuruan: String(kejuruanId) }));
    }
    if (!publicToken) {
      setPendingGoPendaftaran(true);
      setAuthMode('login');
      setAuthError('');
      setSection('auth');
      return;
    }
    setSection('pendaftaran');
  }

  async function handlePublicLogin(e) {
    e.preventDefault();
    setAuthError('');
    try {
      const res = await publicApi.post('/public/auth/login', {
        ...loginForm,
        device_name: 'public-portal',
      });
      localStorage.setItem('simpel_public_token', res.data.token);
      setPublicToken(res.data.token);
      setPublicUser(res.data.user);
      if (pendingGoPendaftaran) {
        setPendingGoPendaftaran(false);
        setSection('pendaftaran');
      } else {
        setSection('beranda');
      }
    } catch (err) {
      setAuthError(err.response?.data?.message || 'Username atau password salah.');
    }
  }

  async function handlePublicRegisterAccount(e) {
    e.preventDefault();
    setAuthError('');
    try {
      const res = await publicApi.post('/public/auth/register', registerAccountForm);
      localStorage.setItem('simpel_public_token', res.data.token);
      setPublicToken(res.data.token);
      setPublicUser(res.data.user);
      if (pendingGoPendaftaran) {
        setPendingGoPendaftaran(false);
        setSection('pendaftaran');
      } else {
        setSection('beranda');
      }
    } catch (err) {
      setAuthError(err.response?.data?.message || 'Gagal membuat akun. Periksa data Anda.');
    }
  }

  async function handlePublicLogout() {
    await publicApi.post('/public/auth/logout').catch(() => {});
    localStorage.removeItem('simpel_public_token');
    setPublicToken('');
    setPublicUser(null);
    if (section === 'pendaftaran') {
      setSection('beranda');
    }
  }

  async function openDetail(id) {
    const res = await publicApi.get(`/public/pelatihans/${id}`);
    setSelectedDetail(res.data.data);
  }

  async function openSkkniDetail(id) {
    const res = await publicApi.get(`/public/skknis/${id}`);
    const detail = res.data.data;
    setSelectedSkkniDetail(detail);
    setActiveUnitId(detail?.units?.[0]?.id_uk ?? null);
    setSection('skkni');
  }

  function handleSelfieChange(e) {
    const file = e.target.files?.[0];
    if (!file) return;
    setSelfieFile(file);
    setSelfiePreview(URL.createObjectURL(file));
  }

  async function handleSubmitPendaftaran(e) {
    e.preventDefault();
    setRegError('');
    if (!publicToken) {
      setSection('auth');
      return;
    }
    if (!selfieFile) {
      setRegError('Foto selfie wajib diunggah.');
      return;
    }

    const fd = new FormData();
    Object.entries(regForm).forEach(([k, v]) => {
      if (v !== '' && v !== null) fd.append(k, v);
    });
    fd.append('foto_selfie', selfieFile);

    try {
      const res = await publicApi.post('/public/pendaftaran', fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
      setRegNotice(res.data.message || 'Pendaftaran kejuruan berhasil dikirim.');
      setSelfieFile(null);
      setSelfiePreview('');
      setRegForm((prev) => ({ ...prev, id_kejuruan: '', nik: '', tempat_lahir: '', tanggal_lahir: '', alamat: '', instansi_asal: '', catatan: '' }));
      const mine = await publicApi.get('/public/pendaftaran/mine');
      setMyPendaftarans(mine.data.data || []);
      setTimeout(() => setRegNotice(''), 5000);
    } catch (err) {
      setRegError(err.response?.data?.message || 'Gagal mengirim pendaftaran. Pastikan seluruh data diri & foto selfie terisi.');
    }
  }

  async function handleCheckStatus(e) {
    e.preventDefault();
    if (!statusQuery.trim()) return;
    const res = await publicApi.get('/public/pendaftaran/status', { params: { q: statusQuery.trim() } });
    setStatusResults(res.data.data || []);
  }

  async function handleVerifyCert(e) {
    e.preventDefault();
    setCertError('');
    setCertResult(null);
    if (!certQuery.trim()) return;
    try {
      const res = await publicApi.get(`/public/sertifikat/verify/${encodeURIComponent(certQuery.trim())}`);
      setCertResult(res.data.data);
    } catch {
      setCertError('Nomor sertifikat tidak ditemukan.');
    }
  }

  return (
    <div ref={containerRef} className="min-h-screen bg-[#E3F2FD] text-[#0D47A1] flex flex-col relative">
      <AbstractShapes />

      {/* Public Navbar */}
      <header className="sticky top-0 z-40 bg-white border-b-2 border-[#90CAF9]">
        <div className="max-w-6xl mx-auto px-6 h-16 flex items-center justify-between gap-4">
          <button onClick={() => setSection('beranda')} className="flex items-center gap-3 cursor-pointer">
            <div className="w-9 h-9 rounded-xl bg-[#2196F3] text-white font-extrabold flex items-center justify-center">S</div>
            <div className="text-left">
              <div className="font-extrabold text-base leading-none">SIMPEL Layanan Publik</div>
              <div className="text-[11px] font-semibold text-[#2196F3] mt-0.5 leading-none">Portal Informasi &amp; Pendaftaran</div>
            </div>
          </button>

          <nav className="hidden md:flex items-center gap-1.5">
            {NAV_ITEMS.filter((i) => i.id !== 'pendaftaran' || publicUser).map((item) => (
              <button
                key={item.id}
                onClick={() => setSection(item.id)}
                className={`px-3.5 py-2 rounded-xl text-xs font-bold transition-colors cursor-pointer ${
                  section === item.id ? 'bg-[#2196F3] text-white' : 'text-[#0D47A1] hover:bg-[#E3F2FD]'
                }`}
              >
                {item.label}
              </button>
            ))}
          </nav>

          {/* Top-right Login / User + Daftar Sekarang */}
          <div className="flex items-center gap-2.5">
            {publicUser ? (
              <div className="flex items-center gap-2">
                <span className="hidden sm:inline text-xs font-bold px-3 py-1.5 rounded-xl bg-[#E3F2FD] text-[#0D47A1]">
                  {publicUser.nama_lengkap}
                </span>
                <button
                  onClick={handlePublicLogout}
                  className="px-3.5 py-2 rounded-xl bg-[#0D47A1] hover:bg-[#2196F3] text-white text-xs font-bold cursor-pointer"
                >
                  Logout
                </button>
              </div>
            ) : (
              <button
                onClick={() => {
                  setPendingGoPendaftaran(false);
                  setAuthMode('login');
                  setAuthError('');
                  setSection('auth');
                }}
                className="px-4 py-2 rounded-xl bg-white border-2 border-[#2196F3] hover:bg-[#E3F2FD] text-[#2196F3] text-xs font-bold cursor-pointer"
              >
                Login
              </button>
            )}
            <button
              onClick={() => goToPendaftaran()}
              className="px-4 py-2 rounded-xl bg-[#2196F3] hover:bg-[#0D47A1] text-white text-xs font-bold transition-colors cursor-pointer"
            >
              Daftar Sekarang
            </button>
          </div>
        </div>

        {/* Mobile Nav */}
        <div className="md:hidden px-4 pb-3 flex gap-1.5 overflow-x-auto">
          {NAV_ITEMS.filter((i) => i.id !== 'pendaftaran' || publicUser).map((item) => (
            <button
              key={item.id}
              onClick={() => setSection(item.id)}
              className={`px-3 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap ${
                section === item.id ? 'bg-[#2196F3] text-white' : 'bg-[#E3F2FD] text-[#0D47A1]'
              }`}
            >
              {item.label}
            </button>
          ))}
        </div>
      </header>

      <main className="relative z-10 flex-1 max-w-6xl mx-auto w-full p-6 md:p-8 space-y-8">
        {regNotice && (
          <div className="px-5 py-3.5 rounded-2xl bg-[#2196F3] text-white text-sm font-bold">{regNotice}</div>
        )}

        <AnimatePresence mode="wait">
          {/* ==================== BERANDA LAYANAN PUBLIK ==================== */}
          {section === 'beranda' && (
            <motion.div key="beranda" initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -10 }} className="space-y-8">
              <div className="bg-[#0D47A1] text-white rounded-3xl p-8 md:p-12 relative overflow-hidden">
                <svg className="absolute -right-10 -bottom-10 w-72 h-72 opacity-25 pointer-events-none" viewBox="0 0 200 200" fill="none">
                  <circle cx="100" cy="100" r="85" fill="#90CAF9" />
                  <rect x="20" y="20" width="75" height="75" rx="20" fill="#2196F3" />
                </svg>
                <div className="relative z-10 max-w-2xl space-y-4">
                  <span className="inline-block px-3.5 py-1 rounded-full bg-[#2196F3] text-white text-xs font-bold uppercase tracking-wider">
                    Layanan Pelatihan Kerja Terpadu
                  </span>
                  <h1 className="text-3xl md:text-4xl font-extrabold leading-tight">
                    Tingkatkan Kompetensi Kerja Bersama Program Pelatihan Resmi Berbasis SKKNI
                  </h1>
                  <p className="text-base text-[#E3F2FD]/85">
                    Akses informasi program pelatihan, profil instruktur &amp; kejuruan, pendaftaran peserta online, hingga verifikasi sertifikat secara transparan.
                  </p>
                  <div className="flex flex-wrap gap-3 pt-2">
                    <button onClick={() => setSection('pelatihan')} className="px-5 py-3 rounded-xl bg-[#2196F3] hover:bg-[#90CAF9] hover:text-[#0D47A1] text-white text-sm font-bold cursor-pointer">
                      Jelajahi Pelatihan
                    </button>
                    <button onClick={() => goToPendaftaran()} className="px-5 py-3 rounded-xl bg-white text-[#0D47A1] hover:bg-[#E3F2FD] text-sm font-bold cursor-pointer">
                      Daftar Sekarang
                    </button>
                    <button onClick={() => setSection('sertifikat')} className="px-5 py-3 rounded-xl border-2 border-[#90CAF9] text-white hover:bg-[#2196F3]/30 text-sm font-bold cursor-pointer">
                      Verifikasi Sertifikat
                    </button>
                  </div>
                </div>
              </div>

              {summary && (
                <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                  {[
                    ['Kejuruan', summary.total_kejuruan],
                    ['Standar SKKNI', summary.total_skkni],
                    ['Total Pelatihan', summary.total_pelatihan],
                    ['Sedang Berjalan', summary.pelatihan_berjalan],
                    ['Instruktur Aktif', summary.total_instruktur],
                    ['Total Peserta', summary.total_siswa],
                  ].map(([label, val]) => (
                    <div key={label} className="gsap-reveal bg-white p-4 rounded-2xl border-2 border-[#90CAF9]">
                      <div className="text-[11px] font-bold uppercase tracking-wider text-[#2196F3]">{label}</div>
                      <div className="text-3xl font-extrabold mt-1 text-[#0D47A1]">{val ?? 0}</div>
                    </div>
                  ))}
                </div>
              )}

              <div className="space-y-4">
                <h2 className="text-xl font-extrabold">Layanan Publik Utama</h2>
                <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                  {[
                    ['pelatihan', 'Program Pelatihan', 'Lihat daftar pelatihan, kurikulum SKKNI, dan jadwal sesi pembelajaran.'],
                    ['instruktur', 'Kejuruan & Instruktur', 'Kenali bidang kejuruan serta daftar instruktur aktif pengajar pelatihan.'],
                    ['sertifikat', 'Verifikasi Sertifikat', 'Cek keaslian nomor sertifikat lulusan pelatihan secara real-time.'],
                  ].map(([target, title, desc]) => (
                    <button
                      key={target}
                      onClick={() => setSection(target)}
                      className="gsap-reveal text-left bg-white p-5 rounded-2xl border-2 border-[#90CAF9] hover:border-[#2196F3] flex flex-col justify-between gap-3 cursor-pointer transition-colors"
                    >
                      <div>
                        <h3 className="font-bold text-base text-[#0D47A1]">{title}</h3>
                        <p className="text-xs text-[#0D47A1]/75 mt-1.5 leading-relaxed">{desc}</p>
                      </div>
                      <span className="text-xs font-bold text-[#2196F3]">Buka Layanan →</span>
                    </button>
                  ))}
                </div>
              </div>

              <div className="space-y-4">
                <div className="flex items-center justify-between">
                  <h2 className="text-xl font-extrabold">Program Pelatihan Terbaru</h2>
                  <button onClick={() => setSection('pelatihan')} className="text-sm font-bold text-[#2196F3] hover:underline cursor-pointer">
                    Lihat Semua →
                  </button>
                </div>
                <div className="grid md:grid-cols-2 gap-4">
                  {pelatihans.slice(0, 4).map((p) => (
                    <div key={p.id_pelatihan} className="bg-white p-5 rounded-2xl border-2 border-[#90CAF9] flex justify-between items-center gap-4">
                      <div>
                        <div className="text-xs font-mono font-bold text-[#2196F3]">{p.kode_pelatihan} • {p.status}</div>
                        <div className="font-bold text-base mt-1">{p.nama_pelatihan}</div>
                        <div className="text-xs text-[#0D47A1]/75 mt-0.5">{p.nama_kejuruan || '-'} • {p.siswa_count} Peserta</div>
                      </div>
                      <button onClick={() => openDetail(p.id_pelatihan)} className="px-4 py-2 rounded-xl bg-[#E3F2FD] hover:bg-[#90CAF9] text-xs font-bold shrink-0 cursor-pointer">
                        Detail
                      </button>
                    </div>
                  ))}
                </div>
              </div>
            </motion.div>
          )}

          {/* ==================== PROGRAM PELATIHAN ==================== */}
          {section === 'pelatihan' && (
            <motion.div key="pelatihan" initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -10 }} className="space-y-6">
              <div>
                <h1 className="text-2xl font-extrabold">Katalog Program Pelatihan</h1>
                <p className="text-sm text-[#0D47A1]/75">Pilih pelatihan untuk melihat kurikulum &amp; jadwal, atau daftar sesuai kejuruannya.</p>
              </div>

              <div className="bg-white p-5 rounded-2xl border-2 border-[#90CAF9] space-y-4">
                <div className="grid md:grid-cols-3 gap-3">
                  <input
                    className="md:col-span-2 bg-[#E3F2FD]/60 border-2 border-[#90CAF9] focus:border-[#2196F3] outline-none rounded-xl px-4 py-2.5 text-sm"
                    placeholder="Cari nama pelatihan, kode, atau kejuruan..."
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                  />
                  <select
                    className="bg-[#E3F2FD]/60 border-2 border-[#90CAF9] rounded-xl px-4 py-2.5 text-sm font-semibold"
                    value={selectedStatus}
                    onChange={(e) => setSelectedStatus(e.target.value)}
                  >
                    <option value="">-- Semua Status --</option>
                    <option value="Berjalan">Berjalan</option>
                    <option value="Draft">Draft / Persiapan</option>
                    <option value="Selesai">Selesai</option>
                  </select>
                </div>
                <div className="flex flex-wrap gap-2">
                  <button
                    onClick={() => setSelectedKejuruan('')}
                    className={`px-3.5 py-1.5 rounded-xl text-xs font-bold cursor-pointer ${
                      selectedKejuruan === '' ? 'bg-[#2196F3] text-white' : 'bg-[#E3F2FD] text-[#0D47A1]'
                    }`}
                  >
                    Semua Kejuruan
                  </button>
                  {kejuruans.map((k) => (
                    <button
                      key={k.id_kejuruan}
                      onClick={() => setSelectedKejuruan(String(k.id_kejuruan))}
                      className={`px-3.5 py-1.5 rounded-xl text-xs font-bold cursor-pointer ${
                        selectedKejuruan === String(k.id_kejuruan) ? 'bg-[#2196F3] text-white' : 'bg-[#E3F2FD] text-[#0D47A1]'
                      }`}
                    >
                      {k.nama_kejuruan} ({k.pelatihan_count})
                    </button>
                  ))}
                </div>
              </div>

              <div className="grid md:grid-cols-2 gap-5">
                {pelatihans.map((p) => (
                  <div key={p.id_pelatihan} className="bg-white p-6 rounded-2xl border-2 border-[#90CAF9] flex flex-col justify-between gap-4">
                    <div>
                      <div className="flex justify-between items-center">
                        <span className="text-xs font-mono font-bold text-[#2196F3]">{p.kode_pelatihan}</span>
                        <span className="px-3 py-0.5 rounded-full text-xs font-bold bg-[#E3F2FD]">{p.status}</span>
                      </div>
                      <h2 className="text-lg font-extrabold mt-2">{p.nama_pelatihan}</h2>
                      <p className="text-sm text-[#0D47A1]/75 mt-1">{p.nama_kejuruan || '-'} • SKKNI: {p.nomor_skkni || '-'}</p>
                      <div className="mt-3 flex flex-wrap gap-2 text-xs font-semibold">
                        <span className="px-2.5 py-1 rounded-lg bg-[#E3F2FD]">{p.kurikulum_count} Materi</span>
                        <span className="px-2.5 py-1 rounded-lg bg-[#E3F2FD]">{p.jadwal_count} Sesi Jadwal</span>
                        <span className="px-2.5 py-1 rounded-lg bg-[#E3F2FD]">{p.siswa_count} Peserta</span>
                      </div>
                    </div>
                    <div className="flex gap-2">
                      <button onClick={() => openDetail(p.id_pelatihan)} className="flex-1 py-2.5 rounded-xl bg-[#E3F2FD] hover:bg-[#90CAF9] text-xs font-bold cursor-pointer">
                        Detail &amp; Kurikulum
                      </button>
                      {publicUser && (
                        <button onClick={() => goToPendaftaran(p.id_kejuruan)} className="flex-1 py-2.5 rounded-xl bg-[#2196F3] hover:bg-[#0D47A1] text-white text-xs font-bold cursor-pointer">
                          Daftar Kejuruan Ini
                        </button>
                      )}
                    </div>
                  </div>
                ))}
              </div>
            </motion.div>
          )}

          {/* ==================== SKKNI & KURIKULUM ==================== */}
          {section === 'skkni' && (
            <motion.div key="skkni" initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -10 }} className="space-y-6">
              {!selectedSkkniDetail ? (
                <>
                  <div>
                    <h1 className="text-2xl font-extrabold">Standar Kompetensi (SKKNI) &amp; Acuan Kurikulum</h1>
                    <p className="text-sm text-[#0D47A1]/75 mt-1">
                      Daftar SKKNI yang dianut sebagai acuan kurikulum pelatihan beserta Unit Kompetensi, Elemen Kompetensi (EK), dan Kriteria Unjuk Kerja (KUK).
                    </p>
                  </div>

                  <div className="bg-white p-5 rounded-2xl border-2 border-[#90CAF9] grid md:grid-cols-3 gap-3">
                    <input
                      className="md:col-span-2 bg-[#E3F2FD]/60 border-2 border-[#90CAF9] focus:border-[#2196F3] outline-none rounded-xl px-4 py-2.5 text-sm"
                      placeholder="Cari nomor SKKNI, judul, atau kejuruan..."
                      value={skkniSearch}
                      onChange={(e) => setSkkniSearch(e.target.value)}
                    />
                    <select
                      className="bg-[#E3F2FD]/60 border-2 border-[#90CAF9] rounded-xl px-4 py-2.5 text-sm font-semibold"
                      value={skkniKejuruan}
                      onChange={(e) => setSkkniKejuruan(e.target.value)}
                    >
                      <option value="">-- Semua Kejuruan --</option>
                      {kejuruans.map((k) => (
                        <option key={k.id_kejuruan} value={k.id_kejuruan}>{k.nama_kejuruan}</option>
                      ))}
                    </select>
                  </div>

                  {skknis.length === 0 ? (
                    <div className="bg-white p-8 rounded-2xl border-2 border-[#90CAF9] text-center text-sm text-[#0D47A1]/70">
                      Belum ada data SKKNI yang sesuai dengan pencarian.
                    </div>
                  ) : (
                    <div className="grid md:grid-cols-2 gap-5">
                      {skknis.map((s) => (
                        <div key={s.id_skkni} className="bg-white p-6 rounded-2xl border-2 border-[#90CAF9] flex flex-col justify-between gap-4">
                          <div className="space-y-2.5">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                              <span className="text-xs font-mono font-bold px-2.5 py-1 rounded-lg bg-[#E3F2FD] text-[#2196F3]">
                                {s.nomor_skkni} ({s.tahun})
                              </span>
                              <span className="px-3 py-0.5 rounded-full text-xs font-bold bg-[#90CAF9]/35 text-[#0D47A1]">
                                {s.status || 'aktif'}
                              </span>
                            </div>
                            <h2 className="text-lg font-extrabold leading-snug">{s.tentang}</h2>
                            <p className="text-xs font-semibold text-[#2196F3]">{s.nama_kejuruan || 'Umum'}</p>
                            {s.deskripsi && <p className="text-xs text-[#0D47A1]/75 line-clamp-2">{s.deskripsi}</p>}
                            <div className="flex flex-wrap gap-2 pt-1 text-xs font-semibold">
                              <span className="px-2.5 py-1 rounded-lg bg-[#E3F2FD]">{s.unit_count} Unit Kompetensi</span>
                              <span className="px-2.5 py-1 rounded-lg bg-[#E3F2FD]">{s.pelatihan_count} Pelatihan Mengacu</span>
                            </div>
                          </div>
                          <button
                            onClick={() => openSkkniDetail(s.id_skkni)}
                            className="w-full py-2.5 rounded-xl bg-[#2196F3] hover:bg-[#0D47A1] text-white text-xs font-bold cursor-pointer"
                          >
                            Lihat Unit &amp; Kurikulum SKKNI →
                          </button>
                        </div>
                      ))}
                    </div>
                  )}
                </>
              ) : (
                <div className="space-y-6">
                  <div className="bg-white p-6 rounded-2xl border-2 border-[#90CAF9] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div className="space-y-1">
                      <div className="flex flex-wrap items-center gap-2">
                        <span className="text-xs font-mono font-bold px-2.5 py-1 rounded-lg bg-[#E3F2FD] text-[#2196F3]">
                          {selectedSkkniDetail.nomor_skkni} ({selectedSkkniDetail.tahun})
                        </span>
                        {selectedSkkniDetail.nama_kejuruan && (
                          <span className="text-xs font-bold px-2.5 py-1 rounded-lg bg-[#90CAF9]/35">
                            {selectedSkkniDetail.nama_kejuruan}
                          </span>
                        )}
                      </div>
                      <h1 className="text-2xl font-extrabold mt-1">{selectedSkkniDetail.tentang}</h1>
                      {selectedSkkniDetail.deskripsi && (
                        <p className="text-sm text-[#0D47A1]/75">{selectedSkkniDetail.deskripsi}</p>
                      )}
                    </div>
                    <button
                      onClick={() => { setSelectedSkkniDetail(null); setActiveUnitId(null); }}
                      className="px-4 py-2.5 rounded-xl bg-white border-2 border-[#90CAF9] hover:bg-[#E3F2FD] text-xs font-bold cursor-pointer shrink-0"
                    >
                      ← Kembali ke Daftar SKKNI
                    </button>
                  </div>

                  {(selectedSkkniDetail.pelatihans || []).length > 0 && (
                    <div className="bg-white p-5 rounded-2xl border-2 border-[#90CAF9] space-y-3">
                      <h2 className="text-sm font-extrabold uppercase tracking-wider text-[#2196F3]">
                        Program Pelatihan yang Menganut SKKNI Ini ({selectedSkkniDetail.pelatihans.length})
                      </h2>
                      <div className="flex flex-wrap gap-2">
                        {selectedSkkniDetail.pelatihans.map((p) => (
                          <button
                            key={p.id_pelatihan}
                            onClick={() => openDetail(p.id_pelatihan)}
                            className="px-3.5 py-2 rounded-xl bg-[#E3F2FD] hover:bg-[#90CAF9] text-xs font-bold text-[#0D47A1] cursor-pointer"
                          >
                            {p.kode_pelatihan} • {p.nama_pelatihan} ({p.status})
                          </button>
                        ))}
                      </div>
                    </div>
                  )}

                  <div className="grid lg:grid-cols-12 gap-6">
                    <div className="lg:col-span-5 bg-white rounded-2xl border-2 border-[#90CAF9] overflow-hidden">
                      <div className="px-5 py-4 border-b-2 border-[#E3F2FD]">
                        <h2 className="font-extrabold text-base">Daftar Unit Kompetensi ({(selectedSkkniDetail.units || []).length})</h2>
                        <p className="text-xs text-[#0D47A1]/70">Pilih unit untuk melihat EK &amp; KUK.</p>
                      </div>
                      <div className="divide-y divide-[#E3F2FD]">
                        {(selectedSkkniDetail.units || []).length === 0 && (
                          <div className="p-6 text-center text-xs text-[#0D47A1]/65">Belum ada unit kompetensi pada SKKNI ini.</div>
                        )}
                        {(selectedSkkniDetail.units || []).map((u) => (
                          <button
                            key={u.id_uk}
                            onClick={() => setActiveUnitId(u.id_uk)}
                            className={`w-full text-left p-4 transition-colors cursor-pointer ${
                              activeUnitId === u.id_uk ? 'bg-[#2196F3] text-white' : 'hover:bg-[#E3F2FD]/60'
                            }`}
                          >
                            <div className={`text-xs font-mono font-bold ${activeUnitId === u.id_uk ? 'text-[#E3F2FD]' : 'text-[#2196F3]'}`}>
                              {u.kode_unit}
                            </div>
                            <div className="font-bold text-sm mt-0.5">{u.nama_uk}</div>
                            <div className={`text-[11px] mt-1 font-semibold ${activeUnitId === u.id_uk ? 'text-white/85' : 'text-[#0D47A1]/65'}`}>
                              {u.elemen_count ?? 0} Elemen • {u.kriteria_count ?? 0} KUK
                            </div>
                          </button>
                        ))}
                      </div>
                    </div>

                    <div className="lg:col-span-7 bg-white rounded-2xl border-2 border-[#90CAF9] overflow-hidden">
                      {(() => {
                        const activeUnit = (selectedSkkniDetail.units || []).find((u) => u.id_uk === activeUnitId);
                        if (!activeUnit) {
                          return (
                            <div className="p-8 text-center text-sm text-[#0D47A1]/65">
                              Pilih salah satu Unit Kompetensi di sebelah kiri untuk melihat Elemen Kompetensi &amp; Kriteria Unjuk Kerja.
                            </div>
                          );
                        }
                        const elemens = activeUnit.elemen_kompetensis || [];
                        return (
                          <>
                            <div className="px-6 py-4 border-b-2 border-[#E3F2FD] bg-[#E3F2FD]/40">
                              <div className="text-xs font-mono font-bold text-[#2196F3]">{activeUnit.kode_unit}</div>
                              <h3 className="text-base font-extrabold">{activeUnit.nama_uk}</h3>
                            </div>
                            <table className="w-full text-xs sm:text-sm text-left">
                              <thead className="bg-[#90CAF9]/35">
                                <tr>
                                  <th className="p-3.5 w-12">No</th>
                                  <th className="p-3.5 w-1/3">Elemen Kompetensi (EK)</th>
                                  <th className="p-3.5 w-16">No KUK</th>
                                  <th className="p-3.5">Kriteria Unjuk Kerja (KUK)</th>
                                </tr>
                              </thead>
                              <tbody>
                                {elemens.length === 0 && (
                                  <tr>
                                    <td colSpan={4} className="p-6 text-center text-xs text-[#0D47A1]/65">
                                      Belum ada data Elemen Kompetensi &amp; KUK pada unit ini.
                                    </td>
                                  </tr>
                                )}
                                {elemens.map((ek, ekIdx) => {
                                  const kuks = ek.kriteria_kerjas || [];
                                  if (kuks.length === 0) {
                                    return (
                                      <tr key={ek.id_elemen || ekIdx} className="border-t border-[#E3F2FD]">
                                        <td className="p-3.5 font-bold text-[#2196F3] align-top">{ek.urutan || ekIdx + 1}</td>
                                        <td className="p-3.5 font-bold align-top">{ek.nama_elemen}</td>
                                        <td className="p-3.5 text-[#0D47A1]/50 align-top">-</td>
                                        <td className="p-3.5 text-[#0D47A1]/50 italic align-top">Belum ada KUK</td>
                                      </tr>
                                    );
                                  }
                                  return kuks.map((kuk, kIdx) => (
                                    <tr key={kuk.id_kriteria || `${ekIdx}-${kIdx}`} className="border-t border-[#E3F2FD]">
                                      {kIdx === 0 && (
                                        <>
                                          <td rowSpan={kuks.length} className="p-3.5 font-bold text-[#2196F3] align-top border-r border-[#E3F2FD]">
                                            {ek.urutan || ekIdx + 1}
                                          </td>
                                          <td rowSpan={kuks.length} className="p-3.5 font-bold align-top border-r border-[#E3F2FD]">
                                            {ek.nama_elemen}
                                          </td>
                                        </>
                                      )}
                                      <td className="p-3.5 font-mono font-bold text-[#2196F3] align-top">
                                        {ek.urutan || ekIdx + 1}.{kuk.urutan || kIdx + 1}
                                      </td>
                                      <td className="p-3.5 align-top">{kuk.deskripsi}</td>
                                    </tr>
                                  ));
                                })}
                              </tbody>
                            </table>
                          </>
                        );
                      })()}
                    </div>
                  </div>
                </div>
              )}
            </motion.div>
          )}

          {/* ==================== KEJURUAN & INSTRUKTUR ==================== */}
          {section === 'instruktur' && (
            <motion.div key="instruktur" initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -10 }} className="space-y-8">
              <div className="space-y-4">
                <h1 className="text-2xl font-extrabold">Daftar Kejuruan ({kejuruans.length})</h1>
                <div className="grid md:grid-cols-3 gap-4">
                  {kejuruans.map((k) => (
                    <div key={k.id_kejuruan} className="bg-white p-5 rounded-2xl border-2 border-[#90CAF9] flex flex-col justify-between gap-3">
                      <div className="space-y-2">
                        <span className="px-2.5 py-0.5 rounded-md bg-[#E3F2FD] text-xs font-mono font-bold text-[#2196F3]">{k.kode_kejuruan}</span>
                        <h2 className="text-lg font-bold">{k.nama_kejuruan}</h2>
                        <p className="text-xs text-[#0D47A1]/75">Ketua Kejuruan: <b>{k.ketua_kejuruan || '-'}</b></p>
                      </div>
                      {publicUser && (
                        <button onClick={() => goToPendaftaran(k.id_kejuruan)} className="w-full py-2 rounded-xl bg-[#2196F3] hover:bg-[#0D47A1] text-white text-xs font-bold cursor-pointer">
                          Daftar Kejuruan
                        </button>
                      )}
                    </div>
                  ))}
                </div>
              </div>

              <div className="space-y-4">
                <h2 className="text-2xl font-extrabold">Daftar Instruktur Aktif ({instrukturs.length})</h2>
                <div className="grid sm:grid-cols-2 md:grid-cols-3 gap-4">
                  {instrukturs.map((inst) => (
                    <div key={inst.id_user} className="bg-white p-5 rounded-2xl border-2 border-[#90CAF9] flex items-center gap-4">
                      <div className="w-12 h-12 rounded-2xl bg-[#2196F3] text-white font-extrabold flex items-center justify-center text-lg shrink-0">
                        {inst.nama_lengkap?.charAt(0).toUpperCase()}
                      </div>
                      <div>
                        <div className="font-bold text-base">{inst.nama_lengkap}</div>
                        <div className="text-xs font-semibold text-[#2196F3]">{inst.nama_kejuruan || 'Instruktur Umum'}</div>
                      </div>
                    </div>
                  ))}
                </div>
              </div>
            </motion.div>
          )}

          {/* ==================== PENDAFTARAN ONLINE (KEJURUAN + DATA DIRI + SELFIE) ==================== */}
          {section === 'pendaftaran' && (
            <motion.div key="pendaftaran" initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -10 }} className="grid lg:grid-cols-12 gap-6">
              <form onSubmit={handleSubmitPendaftaran} className="lg:col-span-7 bg-white p-6 md:p-8 rounded-3xl border-2 border-[#90CAF9] space-y-4">
                <div>
                  <h1 className="text-xl font-extrabold">Formulir Pendaftaran Kejuruan &amp; Kelengkapan Data Diri</h1>
                  <p className="text-xs text-[#0D47A1]/70 mt-1">Pilih kejuruan (sudah mencakup program pelatihan di dalamnya), lengkapi biodata, dan unggah foto selfie.</p>
                </div>

                {regError && <div className="p-3 rounded-xl bg-[#0D47A1] text-white text-xs font-bold">{regError}</div>}

                <div>
                  <label className="block text-[13px] font-semibold mb-1">Pilih Kejuruan <span className="text-rose-600">*</span></label>
                  <select required className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg bg-white text-[13px]" value={regForm.id_kejuruan} onChange={(e) => setRegForm({ ...regForm, id_kejuruan: e.target.value })}>
                    <option value="">-- Pilih Bidang Kejuruan --</option>
                    {kejuruans.map((k) => (
                      <option key={k.id_kejuruan} value={k.id_kejuruan}>{k.nama_kejuruan} ({k.kode_kejuruan})</option>
                    ))}
                  </select>
                </div>

                <div className="grid sm:grid-cols-2 gap-4">
                  <div>
                    <label className="block text-[13px] font-semibold mb-1">Nama Lengkap <span className="text-rose-600">*</span></label>
                    <input required className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px]" value={regForm.nama} onChange={(e) => setRegForm({ ...regForm, nama: e.target.value })} />
                  </div>
                  <div>
                    <label className="block text-[13px] font-semibold mb-1">NIK (KTP) <span className="text-rose-600">*</span></label>
                    <input required className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] font-mono" placeholder="16 digit NIK" value={regForm.nik} onChange={(e) => setRegForm({ ...regForm, nik: e.target.value })} />
                  </div>
                </div>

                <div className="grid sm:grid-cols-3 gap-4">
                  <div>
                    <label className="block text-[13px] font-semibold mb-1">Tempat Lahir <span className="text-rose-600">*</span></label>
                    <input required className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px]" value={regForm.tempat_lahir} onChange={(e) => setRegForm({ ...regForm, tempat_lahir: e.target.value })} />
                  </div>
                  <div>
                    <label className="block text-[13px] font-semibold mb-1">Tanggal Lahir <span className="text-rose-600">*</span></label>
                    <input type="date" required className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px]" value={regForm.tanggal_lahir} onChange={(e) => setRegForm({ ...regForm, tanggal_lahir: e.target.value })} />
                  </div>
                  <div>
                    <label className="block text-[13px] font-semibold mb-1">Jenis Kelamin <span className="text-rose-600">*</span></label>
                    <select className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg bg-white text-[13px]" value={regForm.jenis_kelamin} onChange={(e) => setRegForm({ ...regForm, jenis_kelamin: e.target.value })}>
                      <option value="Laki-laki">Laki-laki</option>
                      <option value="Perempuan">Perempuan</option>
                    </select>
                  </div>
                </div>

                <div className="grid sm:grid-cols-3 gap-4">
                  <div>
                    <label className="block text-[13px] font-semibold mb-1">No. Telepon / WA <span className="text-rose-600">*</span></label>
                    <input required className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px]" value={regForm.telepon} onChange={(e) => setRegForm({ ...regForm, telepon: e.target.value })} />
                  </div>
                  <div>
                    <label className="block text-[13px] font-semibold mb-1">Email</label>
                    <input type="email" className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px]" value={regForm.email} onChange={(e) => setRegForm({ ...regForm, email: e.target.value })} />
                  </div>
                  <div>
                    <label className="block text-[13px] font-semibold mb-1">Pendidikan Terakhir <span className="text-rose-600">*</span></label>
                    <select className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg bg-white text-[13px]" value={regForm.pendidikan_terakhir} onChange={(e) => setRegForm({ ...regForm, pendidikan_terakhir: e.target.value })}>
                      <option value="SMP">SMP</option>
                      <option value="SMA/SMK">SMA/SMK</option>
                      <option value="D3">D3</option>
                      <option value="S1/D4">S1/D4</option>
                      <option value="S2">S2</option>
                    </select>
                  </div>
                </div>

                <div>
                  <label className="block text-[13px] font-semibold mb-1">Alamat Lengkap <span className="text-rose-600">*</span></label>
                  <textarea required rows={2} className="w-full px-3.5 py-2 border border-[#90CAF9] rounded-lg text-[13px]" value={regForm.alamat} onChange={(e) => setRegForm({ ...regForm, alamat: e.target.value })} />
                </div>

                <div className="p-4 rounded-2xl bg-[#E3F2FD]/60 border border-[#90CAF9] space-y-2">
                  <label className="block text-[13px] font-semibold">Unggah Foto Selfie (Verifikasi Identitas) <span className="text-rose-600">*</span></label>
                  <input type="file" accept="image/*" capture="user" onChange={handleSelfieChange} className="text-xs" />
                  {selfiePreview && (
                    <img src={selfiePreview} alt="Preview Selfie" className="w-32 h-32 object-cover rounded-xl border-2 border-[#2196F3] mt-2" />
                  )}
                </div>

                <button className="w-full py-3.5 rounded-xl bg-[#2196F3] hover:bg-[#0D47A1] text-white text-sm font-bold cursor-pointer">
                  Kirim Pendaftaran Kejuruan
                </button>
              </form>

              <div className="lg:col-span-5 space-y-5">
                <div className="bg-white p-6 rounded-3xl border-2 border-[#90CAF9] space-y-3">
                  <h2 className="text-lg font-extrabold">Riwayat Pendaftaran Saya ({myPendaftarans.length})</h2>
                  {myPendaftarans.length === 0 ? (
                    <p className="text-xs text-[#0D47A1]/70">Belum ada pendaftaran pada akun ini.</p>
                  ) : (
                    myPendaftarans.map((mp) => (
                      <div key={mp.id} className="p-3.5 rounded-xl bg-[#E3F2FD]/60 flex justify-between items-center gap-3">
                        <div>
                          <div className="font-bold text-sm">{mp.nama_kejuruan || mp.nama_pelatihan}</div>
                          <div className="text-xs text-[#0D47A1]/70">NIK: {mp.nik || '-'}</div>
                        </div>
                        <span className="px-3 py-1 rounded-full text-xs font-bold uppercase bg-white border border-[#90CAF9]">{mp.status}</span>
                      </div>
                    ))
                  )}
                </div>

                <div className="bg-white p-6 rounded-3xl border-2 border-[#90CAF9] space-y-3">
                  <h2 className="text-lg font-extrabold">Cek Status Pendaftaran</h2>
                  <form onSubmit={handleCheckStatus} className="flex gap-2">
                    <input
                      className="flex-1 h-[42px] px-3.5 bg-[#E3F2FD]/60 border border-[#90CAF9] rounded-lg text-[13px]"
                      placeholder="Cari nama atau nomor telepon..."
                      value={statusQuery}
                      onChange={(e) => setStatusQuery(e.target.value)}
                    />
                    <button className="px-4 rounded-lg bg-[#0D47A1] text-white text-xs font-bold cursor-pointer">Cek</button>
                  </form>
                  <div className="space-y-2">
                    {statusResults.map((r) => (
                      <div key={r.id} className="p-3 rounded-xl bg-[#E3F2FD]/60 flex justify-between items-center gap-3">
                        <div>
                          <div className="font-bold text-sm">{r.nama}</div>
                          <div className="text-xs text-[#0D47A1]/75">{r.nama_pelatihan || '-'}</div>
                        </div>
                        <span className="px-3 py-1 rounded-full text-xs font-bold uppercase bg-white border border-[#90CAF9]">{r.status}</span>
                      </div>
                    ))}
                  </div>
                </div>
              </div>
            </motion.div>
          )}

          {/* ==================== HALAMAN KHUSUS LOGIN & DAFTAR AKUN PESERTA ==================== */}
          {section === 'auth' && (
            <motion.div
              key="auth"
              initial={{ opacity: 0, y: 16 }}
              animate={{ opacity: 1, y: 0 }}
              exit={{ opacity: 0, y: -16 }}
              className="min-h-[calc(100vh-11rem)] flex items-center justify-center py-4"
            >
              <div className="w-full max-w-5xl bg-white rounded-3xl border-2 border-[#90CAF9] overflow-hidden grid md:grid-cols-12">
                {/* Panel Kiri: Branding & Visual Flat Design */}
                <div className="md:col-span-5 bg-[#0D47A1] text-white p-10 md:p-12 flex flex-col justify-between relative overflow-hidden">
                  <svg className="absolute -bottom-14 -right-14 w-72 h-72 opacity-25 pointer-events-none" viewBox="0 0 220 220" fill="none">
                    <circle cx="110" cy="110" r="95" fill="#90CAF9" />
                    <circle cx="65" cy="70" r="42" fill="#2196F3" />
                    <rect x="25" y="130" width="60" height="60" rx="16" fill="#E3F2FD" />
                  </svg>

                  <div className="relative z-10 space-y-5">
                    <span className="inline-block px-3.5 py-1.5 rounded-full bg-[#2196F3] text-white text-xs font-bold uppercase tracking-widest">
                      SIMPEL • Portal Peserta
                    </span>
                    <h1 className="text-3xl md:text-4xl font-extrabold leading-tight">
                      {authMode === 'login' ? 'Selamat Datang Kembali' : 'Buat Akun Peserta Baru'}
                    </h1>
                    <p className="text-sm md:text-base text-[#E3F2FD]/85 leading-relaxed">
                      Satu akun untuk mendaftar kejuruan pilihan, melengkapi biodata &amp; foto selfie, serta memantau status verifikasi secara real-time.
                    </p>
                  </div>

                  <div className="relative z-10 space-y-3 pt-8">
                    {[
                      'Pendaftaran Kejuruan Online Berbasis SKKNI',
                      'Pantau Status Verifikasi Berkas Secara Real-Time',
                      'Terhubung ke Riwayat & Verifikasi Sertifikat',
                    ].map((item) => (
                      <div key={item} className="flex items-center gap-3 bg-[#2196F3]/25 border border-[#90CAF9]/40 rounded-xl px-4 py-2.5 text-xs font-semibold text-[#E3F2FD]">
                        <span className="w-2 h-2 rounded-full bg-[#90CAF9] shrink-0" />
                        <span>{item}</span>
                      </div>
                    ))}
                  </div>
                </div>

                {/* Panel Kanan: Form Besar & Jelas */}
                <div className="md:col-span-7 p-8 md:p-12 flex flex-col justify-center space-y-6">
                  <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="inline-flex bg-[#E3F2FD] p-1.5 rounded-2xl border border-[#90CAF9]">
                      <button
                        type="button"
                        onClick={() => { setAuthMode('login'); setAuthError(''); }}
                        className={`px-5 py-2.5 rounded-xl text-sm font-bold transition-colors cursor-pointer ${
                          authMode === 'login' ? 'bg-[#2196F3] text-white' : 'text-[#0D47A1] hover:bg-white/60'
                        }`}
                      >
                        Login Peserta
                      </button>
                      <button
                        type="button"
                        onClick={() => { setAuthMode('register'); setAuthError(''); }}
                        className={`px-5 py-2.5 rounded-xl text-sm font-bold transition-colors cursor-pointer ${
                          authMode === 'register' ? 'bg-[#2196F3] text-white' : 'text-[#0D47A1] hover:bg-white/60'
                        }`}
                      >
                        Daftar Akun
                      </button>
                    </div>

                    <button
                      type="button"
                      onClick={() => setSection('beranda')}
                      className="text-xs font-bold text-[#2196F3] hover:underline cursor-pointer"
                    >
                      ← Kembali ke Beranda
                    </button>
                  </div>

                  {pendingGoPendaftaran && (
                    <div className="p-4 rounded-2xl bg-[#E3F2FD] border border-[#90CAF9] text-sm font-semibold text-[#0D47A1]">
                      Silakan masuk atau daftar akun terlebih dahulu untuk melanjutkan ke formulir pendaftaran kejuruan.
                    </div>
                  )}

                  {authError && (
                    <div className="p-4 rounded-2xl bg-[#0D47A1] text-white text-sm font-bold">{authError}</div>
                  )}

                  {authMode === 'login' ? (
                    <form onSubmit={handlePublicLogin} className="space-y-5">
                      <div>
                        <label className="block text-xs font-bold uppercase tracking-wider text-[#2196F3] mb-2">
                          Username
                        </label>
                        <input
                          required
                          placeholder="Masukkan username akun Anda..."
                          className="w-full h-12 px-4 bg-[#E3F2FD]/50 border-2 border-[#90CAF9] focus:border-[#2196F3] outline-none rounded-xl text-base text-[#0D47A1]"
                          value={loginForm.username}
                          onChange={(e) => setLoginForm({ ...loginForm, username: e.target.value })}
                        />
                      </div>
                      <div>
                        <label className="block text-xs font-bold uppercase tracking-wider text-[#2196F3] mb-2">
                          Password
                        </label>
                        <input
                          type="password"
                          required
                          placeholder="Masukkan password..."
                          className="w-full h-12 px-4 bg-[#E3F2FD]/50 border-2 border-[#90CAF9] focus:border-[#2196F3] outline-none rounded-xl text-base text-[#0D47A1]"
                          value={loginForm.password}
                          onChange={(e) => setLoginForm({ ...loginForm, password: e.target.value })}
                        />
                      </div>
                      <button className="w-full py-4 rounded-xl bg-[#2196F3] hover:bg-[#0D47A1] transition-colors text-white text-base font-bold cursor-pointer">
                        Masuk Sekarang
                      </button>
                      <p className="text-center text-sm text-[#0D47A1]/75">
                        Belum punya akun?{' '}
                        <button type="button" onClick={() => setAuthMode('register')} className="font-bold text-[#2196F3] hover:underline cursor-pointer">
                          Daftar Akun di sini
                        </button>
                      </p>
                    </form>
                  ) : (
                    <form onSubmit={handlePublicRegisterAccount} className="space-y-4">
                      <div className="grid sm:grid-cols-2 gap-4">
                        <div>
                          <label className="block text-xs font-bold uppercase tracking-wider text-[#2196F3] mb-1.5">Nama Lengkap *</label>
                          <input
                            required
                            placeholder="Contoh: Siti Aminah"
                            className="w-full h-12 px-4 bg-[#E3F2FD]/50 border-2 border-[#90CAF9] focus:border-[#2196F3] outline-none rounded-xl text-sm text-[#0D47A1]"
                            value={registerAccountForm.nama_lengkap}
                            onChange={(e) => setRegisterAccountForm({ ...registerAccountForm, nama_lengkap: e.target.value })}
                          />
                        </div>
                        <div>
                          <label className="block text-xs font-bold uppercase tracking-wider text-[#2196F3] mb-1.5">Username *</label>
                          <input
                            required
                            placeholder="Username untuk login"
                            className="w-full h-12 px-4 bg-[#E3F2FD]/50 border-2 border-[#90CAF9] focus:border-[#2196F3] outline-none rounded-xl text-sm text-[#0D47A1]"
                            value={registerAccountForm.username}
                            onChange={(e) => setRegisterAccountForm({ ...registerAccountForm, username: e.target.value })}
                          />
                        </div>
                      </div>
                      <div className="grid sm:grid-cols-2 gap-4">
                        <div>
                          <label className="block text-xs font-bold uppercase tracking-wider text-[#2196F3] mb-1.5">Email</label>
                          <input
                            type="email"
                            placeholder="email@contoh.com"
                            className="w-full h-12 px-4 bg-[#E3F2FD]/50 border-2 border-[#90CAF9] focus:border-[#2196F3] outline-none rounded-xl text-sm text-[#0D47A1]"
                            value={registerAccountForm.email}
                            onChange={(e) => setRegisterAccountForm({ ...registerAccountForm, email: e.target.value })}
                          />
                        </div>
                        <div>
                          <label className="block text-xs font-bold uppercase tracking-wider text-[#2196F3] mb-1.5">No. Telepon / WA</label>
                          <input
                            placeholder="08xxxxxxxxxx"
                            className="w-full h-12 px-4 bg-[#E3F2FD]/50 border-2 border-[#90CAF9] focus:border-[#2196F3] outline-none rounded-xl text-sm text-[#0D47A1]"
                            value={registerAccountForm.telepon}
                            onChange={(e) => setRegisterAccountForm({ ...registerAccountForm, telepon: e.target.value })}
                          />
                        </div>
                      </div>
                      <div>
                        <label className="block text-xs font-bold uppercase tracking-wider text-[#2196F3] mb-1.5">Password (Min. 6 Karakter) *</label>
                        <input
                          type="password"
                          required
                          placeholder="Minimal 6 karakter"
                          className="w-full h-12 px-4 bg-[#E3F2FD]/50 border-2 border-[#90CAF9] focus:border-[#2196F3] outline-none rounded-xl text-sm text-[#0D47A1]"
                          value={registerAccountForm.password}
                          onChange={(e) => setRegisterAccountForm({ ...registerAccountForm, password: e.target.value })}
                        />
                      </div>
                      <button className="w-full py-4 rounded-xl bg-[#2196F3] hover:bg-[#0D47A1] transition-colors text-white text-base font-bold cursor-pointer">
                        Buat Akun &amp; Masuk
                      </button>
                      <p className="text-center text-sm text-[#0D47A1]/75">
                        Sudah punya akun?{' '}
                        <button type="button" onClick={() => setAuthMode('login')} className="font-bold text-[#2196F3] hover:underline cursor-pointer">
                          Login di sini
                        </button>
                      </p>
                    </form>
                  )}
                </div>
              </div>
            </motion.div>
          )}

          {/* ==================== VERIFIKASI SERTIFIKAT ==================== */}
          {section === 'sertifikat' && (
            <motion.div key="sertifikat" initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -10 }} className="max-w-2xl mx-auto bg-white p-8 rounded-3xl border-2 border-[#90CAF9] space-y-5">
              <div>
                <h1 className="text-2xl font-extrabold">Verifikasi Keaslian Sertifikat</h1>
                <p className="text-sm text-[#0D47A1]/75 mt-1">Masukkan nomor sertifikat resmi untuk memvalidasi kelulusan peserta.</p>
              </div>
              <form onSubmit={handleVerifyCert} className="flex gap-3">
                <input
                  className="flex-1 h-[44px] px-4 bg-[#E3F2FD]/60 border-2 border-[#90CAF9] rounded-xl text-sm font-mono"
                  placeholder="Contoh: SIMPEL/2026/001/0001"
                  value={certQuery}
                  onChange={(e) => setCertQuery(e.target.value)}
                />
                <button className="px-6 rounded-xl bg-[#2196F3] hover:bg-[#0D47A1] text-white text-sm font-bold cursor-pointer">
                  Verifikasi
                </button>
              </form>
              {certError && <div className="p-3.5 rounded-xl bg-[#0D47A1] text-white text-sm font-bold">{certError}</div>}
              {certResult && (
                <div className="p-5 rounded-2xl bg-[#E3F2FD] border-2 border-[#2196F3] space-y-2">
                  <div className="text-xs font-bold uppercase text-[#2196F3]">Sertifikat Terdaftar ({certResult.status.toUpperCase()})</div>
                  <div className="text-xl font-extrabold">{certResult.nama_siswa}</div>
                  <div className="text-sm">{certResult.nama_pelatihan} ({certResult.nama_kejuruan || '-'})</div>
                  <div className="text-xs font-mono text-[#0D47A1]/75">No: {certResult.nomor_sertifikat} • Terbit: {certResult.tanggal_terbit}</div>
                </div>
              )}
            </motion.div>
          )}
        </AnimatePresence>
      </main>

      <footer className="relative z-10 bg-white border-t-2 border-[#90CAF9] px-6 py-5 text-center text-xs font-semibold text-[#0D47A1]/70">
        SIMPEL Layanan Publik • Portal Informasi Pelatihan, Pendaftaran, Instruktur, &amp; Verifikasi Sertifikat
      </footer>

      {/* Modal Detail Pelatihan */}
      <AnimatePresence>
        {selectedDetail && (
          <motion.div initial={{ opacity: 0 }} animate={{ opacity: 1 }} exit={{ opacity: 0 }} className="fixed inset-0 z-50 bg-[#0D47A1]/45 backdrop-blur-[2px] flex items-center justify-center p-4" onClick={() => setSelectedDetail(null)}>
            <motion.div initial={{ opacity: 0, scale: 0.98 }} animate={{ opacity: 1, scale: 1 }} exit={{ opacity: 0, scale: 0.98 }} onClick={(e) => e.stopPropagation()} className="bg-white rounded-3xl max-w-3xl w-full max-h-[85vh] flex flex-col overflow-hidden border-2 border-[#2196F3]">
              <div className="px-6 py-4 border-b border-[#90CAF9]/50 bg-[#E3F2FD]/50 flex justify-between items-center">
                <div>
                  <span className="text-xs font-mono font-bold text-[#2196F3]">{selectedDetail.pelatihan.kode_pelatihan}</span>
                  <h3 className="font-extrabold text-lg">{selectedDetail.pelatihan.nama_pelatihan}</h3>
                </div>
                <button onClick={() => setSelectedDetail(null)} className="px-3 py-1 rounded-lg bg-white text-xs font-bold cursor-pointer">Tutup</button>
              </div>
              <div className="p-6 overflow-y-auto space-y-5">
                <p className="text-sm text-[#0D47A1]/80 flex flex-wrap items-center gap-2">
                  <span>Kejuruan: <b>{selectedDetail.pelatihan.nama_kejuruan || '-'}</b> |</span>
                  <span>
                    SKKNI:{' '}
                    {selectedDetail.pelatihan.id_skkni ? (
                      <button
                        onClick={() => {
                          const skkniId = selectedDetail.pelatihan.id_skkni;
                          setSelectedDetail(null);
                          openSkkniDetail(skkniId);
                        }}
                        className="font-bold text-[#2196F3] hover:underline cursor-pointer"
                      >
                        {selectedDetail.pelatihan.nomor_skkni} — {selectedDetail.pelatihan.judul_skkni || '-'}
                      </button>
                    ) : (
                      <b>{selectedDetail.pelatihan.judul_skkni || '-'}</b>
                    )}{' '}
                    |
                  </span>
                  <span>Peserta: <b>{selectedDetail.jumlah_siswa}</b></span>
                </p>
                <div className="grid md:grid-cols-2 gap-4">
                  <div className="p-4 rounded-2xl bg-[#E3F2FD]/60 space-y-2">
                    <h4 className="text-xs font-bold uppercase text-[#2196F3]">Kurikulum ({selectedDetail.kurikulum.length})</h4>
                    {selectedDetail.kurikulum.map((k) => (
                      <div key={k.id_kurikulum} className="bg-white p-2.5 rounded-xl border border-[#90CAF9] text-xs">
                        <div className="font-mono font-bold text-[#2196F3]">{k.kode_unit || k.kode_materi}</div>
                        <div className="font-bold">{k.judul_unit || k.nama_materi}</div>
                      </div>
                    ))}
                  </div>
                  <div className="p-4 rounded-2xl bg-[#E3F2FD]/60 space-y-2">
                    <h4 className="text-xs font-bold uppercase text-[#2196F3]">Jadwal ({selectedDetail.jadwal.length})</h4>
                    {selectedDetail.jadwal.map((j) => (
                      <div key={j.id_jadwal} className="bg-white p-2.5 rounded-xl border border-[#90CAF9] text-xs">
                        <div className="font-mono font-bold text-[#2196F3]">{j.tanggal?.slice(0, 10)} • JP {j.jp_mulai}-{j.jp_selesai}</div>
                        <div className="font-bold">{j.topik || '-'}</div>
                      </div>
                    ))}
                  </div>
                </div>
              </div>
            </motion.div>
          </motion.div>
        )}
      </AnimatePresence>
    </div>
  );
}
