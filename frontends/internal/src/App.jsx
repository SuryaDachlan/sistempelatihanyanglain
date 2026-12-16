import { useEffect, useRef, useState } from 'react';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';
import { AnimatePresence, motion } from 'motion/react';
import api, { ANALYTICS_BASE } from './lib/api.js';

gsap.registerPlugin(ScrollTrigger);

const API_BASE = import.meta.env.VITE_API_BASE || 'http://sistempelatihanyanglain.test/api/v1';

const MODE_LABELS = {
  'Super Admin': 'Super Admin',
  Instruktur: 'Instruktur',
  Manajemen: 'Manajemen (View Only)',
  ketua_kejuruan: 'Ketua Kejuruan',
  pj: 'Penanggung Jawab',
  tim: 'Tim Pelatihan',
};

function AbstractDecor() {
  return (
    <div className="pointer-events-none fixed inset-0 overflow-hidden z-0">
      <svg className="absolute -top-24 -right-24 w-[420px] h-[420px] opacity-35" viewBox="0 0 240 240" fill="none">
        <circle cx="120" cy="120" r="105" fill="#90CAF9" />
        <circle cx="165" cy="75" r="52" fill="#2196F3" />
        <rect x="35" y="135" width="70" height="70" rx="18" fill="#0D47A1" />
      </svg>
      <svg className="absolute -bottom-28 -left-24 w-[360px] h-[360px] opacity-25" viewBox="0 0 240 240" fill="none">
        <rect x="20" y="20" width="150" height="150" rx="40" fill="#90CAF9" />
        <circle cx="170" cy="160" r="48" fill="#2196F3" />
      </svg>
    </div>
  );
}

export default function App() {
  const [token, setToken] = useState(() => localStorage.getItem('simpel_internal_token') || '');
  const [activeAssignment, setActiveAssignment] = useState(() => localStorage.getItem('simpel_active_assignment') || '');
  const [sidebarOpen, setSidebarOpen] = useState(true);
  const [modeMenuOpen, setModeMenuOpen] = useState(false);

  const [user, setUser] = useState(null);
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');
  const [loadingLogin, setLoadingLogin] = useState(false);

  const [page, setPage] = useState('dashboard'); // dashboard | kejuruans | skknis | skkni-detail | unit-detail | pelatihans | pelatihan-detail | users
  const [dashboard, setDashboard] = useState(null);
  const [pelatihans, setPelatihans] = useState([]);
  const [pelatihanFilterKejuruan, setPelatihanFilterKejuruan] = useState('');
  const [workspace, setWorkspace] = useState(null);
  const [wsTab, setWsTab] = useState('kurikulum');

  const [kejuruans, setKejuruans] = useState([]);
  const [kejuruanSearch, setKejuruanSearch] = useState('');
  const [skknis, setSkknis] = useState([]);
  const [skkniSearch, setSkkniSearch] = useState('');
  const [skkniFilterKejuruan, setSkkniFilterKejuruan] = useState('');
  const [selectedSkkniDetail, setSelectedSkkniDetail] = useState(null);
  const [selectedUnitDetail, setSelectedUnitDetail] = useState(null);
  const [unitForm, setUnitForm] = useState({ kode_unit: '', judul_unit: '', template: null });
  const [unitTemplateInputKey, setUnitTemplateInputKey] = useState(0);
  const [unitSubmitting, setUnitSubmitting] = useState(false);
  const [editingUnit, setEditingUnit] = useState(null);
  const [editingElemenMode, setEditingElemenMode] = useState(false);
  const [elemenDraft, setElemenDraft] = useState([]);

  const [users, setUsers] = useState([]);
  const [userFilterStatus, setUserFilterStatus] = useState('aktif');
  const [userFilterRole, setUserFilterRole] = useState('');
  const [userSearch, setUserSearch] = useState('');

  // Modal state
  const [modal, setModal] = useState(null);

  // Form states
  const [newUser, setNewUser] = useState({ nama_lengkap: '', username: '', password: '', role: 'Super Admin', kejuruan_id: '', status_aktif: true });
  const [editingUser, setEditingUser] = useState(null);
  const [newKejuruan, setNewKejuruan] = useState({ kode_kejuruan: '', nama_kejuruan: '', id_ketua_kejuruan: '', deskripsi: '' });
  const [newSkkni, setNewSkkni] = useState({ nomor_skkni: '', tahun: '2026', tentang: '', id_kejuruan: '', deskripsi: '' });
  const [editingSkkni, setEditingSkkni] = useState(null);
  const [newPelatihan, setNewPelatihan] = useState({ kode_pelatihan: '', nama_pelatihan: '', id_kejuruan: '', id_skkni: '', id_penanggung_jawab: '', tanggal_mulai: '', tanggal_selesai: '', deskripsi: '', status: 'Draft' });
  const [pjDetail, setPjDetail] = useState({ nama_pelatihan: '', id_kasi_ps: '', id_kepala_upt: '', deskripsi: '' });
  const [assignUserId, setAssignUserId] = useState('');
  const [newSiswa, setNewSiswa] = useState({ nama: '', nomor_induk: '', instansi_asal: '', telepon: '' });
  const [selectedSkkniForKur, setSelectedSkkniForKur] = useState('');
  const [newKurikulum, setNewKurikulum] = useState({ id_uk: '', kelompok: 'unit_kompetensi', kode_materi: '', nama_materi: '', teori_jam: 2, praktek_jam: 4, id_instruktur: '' });
  const [newJadwal, setNewJadwal] = useState({ tanggal: '', jp_mulai: 1, jp_selesai: 2, topik: '', ruangan: 'Lab Utama', metode: 'Praktek', id_kurikulum: '', id_instruktur: '' });
  const [newBahan, setNewBahan] = useState({ nama_bahan_baku: '', jumlah_pakai: 1, satuan: 'pcs', kategori: 'Bahan Habis Pakai', spesifikasi: '' });

  // Instruktur KUK & Laporan
  const [gradeSiswaId, setGradeSiswaId] = useState('');
  const [gradeKurikulumId, setGradeKurikulumId] = useState('');
  const [kukElemens, setKukElemens] = useState([]);
  const [activeElemenIdx, setActiveElemenIdx] = useState(0);
  const [laporanText, setLaporanText] = useState({});

  // Pendaftaran, Presensi, Sertifikat, & Python Analytics
  const [pendaftaranList, setPendaftaranList] = useState([]);
  const [presensiList, setPresensiList] = useState([]);
  const [presensiForm, setPresensiForm] = useState({ id_jadwal: '', id_siswa: '', status: 'Hadir', keterangan: '' });
  const [sertifikatList, setSertifikatList] = useState([]);
  const [sertifikatSiswaId, setSertifikatSiswaId] = useState('');
  const [analyticsReport, setAnalyticsReport] = useState(null);
  const [analyticsError, setAnalyticsError] = useState('');

  const mainRef = useRef(null);

  useEffect(() => {
    const lenis = new Lenis({ duration: 1.0, smoothWheel: true });
    lenis.on('scroll', ScrollTrigger.update);
    const tick = (time) => lenis.raf(time * 1000);
    gsap.ticker.add(tick);
    gsap.ticker.lagSmoothing(0);
    return () => {
      gsap.ticker.remove(tick);
      lenis.destroy();
    };
  }, []);

  const authHeaders = {
    Authorization: `Bearer ${token}`,
    Accept: 'application/json',
    'Content-Type': 'application/json',
    ...(activeAssignment ? { 'X-Active-Assignment': activeAssignment } : {}),
  };

  function showNotice(msg) {
    setNotice(msg);
    setTimeout(() => setNotice(''), 3000);
  }

  function fetchDashboard() {
    if (!token) return;
    fetch(`${API_BASE}/internal/dashboard`, { headers: authHeaders })
      .then((r) => (r.ok ? r.json() : Promise.reject(r)))
      .then((res) => {
        setUser(res.user);
        setDashboard(res);
        setPelatihans(res.pelatihans || []);
        setKejuruans(res.kejuruans || []);
        setSkknis(res.skknis || []);
        setUsers(res.users_aktif || []);
      })
      .catch(() => {
        localStorage.removeItem('simpel_internal_token');
        setToken('');
      });
  }

  function fetchUsersList() {
    const url = new URL(`${API_BASE}/internal/users`);
    url.searchParams.set('status', userFilterStatus);
    if (userSearch) url.searchParams.set('q', userSearch);
    fetch(url, { headers: authHeaders })
      .then((r) => r.json())
      .then((res) => setUsers(res.data || []));
  }

  useEffect(() => {
    fetchDashboard();
  }, [token, activeAssignment]);

  useEffect(() => {
    if (!token) return;
    if (page === 'users') fetchUsersList();
    if (page === 'pendaftaran') {
      api.get('/internal/pendaftaran').then((r) => setPendaftaranList(r.data.data || [])).catch(() => {});
    }
    if (page === 'analytics') {
      setAnalyticsError('');
      api.get(`${ANALYTICS_BASE}/analytics/report`)
        .then((r) => setAnalyticsReport(r.data))
        .catch(() => setAnalyticsError('Service Python Analytics belum berjalan di port 8001. Jalankan: uvicorn main:app --port 8001'));
    }
  }, [token, page, userFilterStatus, userSearch]);

  useEffect(() => {
    if (!mainRef.current) return;
    const targets = mainRef.current.querySelectorAll('.gsap-stagger');
    if (targets.length === 0) return;
    const ctx = gsap.context(() => {
      gsap.from(targets, {
        y: 14,
        opacity: 0,
        duration: 0.4,
        stagger: 0.04,
        ease: 'power2.out',
        clearProps: 'transform,opacity',
        scrollTrigger: { trigger: mainRef.current, start: 'top 92%' },
      });
    }, mainRef);
    return () => ctx.revert();
  }, [page, dashboard, wsTab]);

  function handleSwitchMode(assignmentId) {
    setActiveAssignment(assignmentId);
    setModeMenuOpen(false);
    if (assignmentId) {
      localStorage.setItem('simpel_active_assignment', assignmentId);
    } else {
      localStorage.removeItem('simpel_active_assignment');
    }
    setPage('dashboard');
    showNotice('Mode kerja berhasil diganti.');
  }

  async function handleLogin(e) {
    e.preventDefault();
    setError('');
    setLoadingLogin(true);
    try {
      const res = await fetch(`${API_BASE}/auth/login`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ username, password, device_name: 'frontend-internal' }),
      });
      const data = await res.json();
      if (!res.ok) {
        setError(data.message || 'Username atau password salah.');
        setLoadingLogin(false);
        return;
      }
      localStorage.setItem('simpel_internal_token', data.token);
      localStorage.removeItem('simpel_active_assignment');
      setActiveAssignment('');
      setToken(data.token);
      setUser(data.user);
    } catch {
      setError('Gagal terhubung ke server API.');
    } finally {
      setLoadingLogin(false);
    }
  }

  async function handleLogout() {
    await fetch(`${API_BASE}/auth/logout`, { method: 'POST', headers: authHeaders }).catch(() => {});
    localStorage.removeItem('simpel_internal_token');
    localStorage.removeItem('simpel_active_assignment');
    setToken('');
    setActiveAssignment('');
    setUser(null);
    setDashboard(null);
  }

  async function openSkkniDetail(id) {
    const res = await fetch(`${API_BASE}/internal/skknis/${id}`, { headers: authHeaders });
    if (res.ok) {
      const json = await res.json();
      setSelectedSkkniDetail(json.data);
      setUnitForm({ kode_unit: '', judul_unit: '', template: null });
      setUnitTemplateInputKey((k) => k + 1);
      setPage('skkni-detail');
    } else {
      const err = await res.json().catch(() => ({}));
      showNotice(err.message || 'Gagal memuat detail SKKNI.');
    }
  }

  async function openUnitDetail(unitId) {
    const res = await fetch(`${API_BASE}/internal/units/${unitId}`, { headers: authHeaders });
    if (res.ok) {
      const json = await res.json();
      setSelectedUnitDetail(json.data);
      setEditingElemenMode(false);
      setPage('unit-detail');
    } else {
      const err = await res.json().catch(() => ({}));
      showNotice(err.message || 'Gagal memuat detail Unit Kompetensi.');
    }
  }

  async function handleDownloadUnitTemplate() {
    const res = await fetch(`${API_BASE}/internal/skknis/template-unit`, {
      headers: token ? { Authorization: `Bearer ${token}` } : {},
    });
    if (!res.ok) {
      showNotice('Gagal mengunduh template.');
      return;
    }
    const blob = await res.blob();
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'template-unit-kompetensi.xlsx';
    document.body.appendChild(a);
    a.click();
    a.remove();
    window.URL.revokeObjectURL(url);
  }

  async function handleCreateUnitKompetensi(e) {
    e.preventDefault();
    if (!selectedSkkniDetail || unitSubmitting) return;
    setUnitSubmitting(true);
    try {
      const formData = new FormData();
      if (unitForm.kode_unit.trim()) formData.append('kode_unit', unitForm.kode_unit.trim());
      if (unitForm.judul_unit.trim()) formData.append('judul_unit', unitForm.judul_unit.trim());
      if (unitForm.template) formData.append('template', unitForm.template);

      const headers = { Accept: 'application/json' };
      if (token) headers.Authorization = `Bearer ${token}`;
      if (activeAssignment) headers['X-Active-Assignment'] = String(activeAssignment);

      const res = await fetch(`${API_BASE}/internal/skknis/${selectedSkkniDetail.id_skkni}/units`, {
        method: 'POST',
        headers,
        body: formData,
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
        showNotice(firstErr || data.message || 'Gagal menambahkan Unit Kompetensi.');
        return;
      }
      showNotice(data.message || 'Unit Kompetensi berhasil ditambahkan.');
      setUnitForm({ kode_unit: '', judul_unit: '', template: null });
      setUnitTemplateInputKey((k) => k + 1);
      await fetchAll(token, activeAssignment);
      if (data.from_template && data.data?.id_uk) {
        await openUnitDetail(data.data.id_uk);
      } else {
        await openSkkniDetail(selectedSkkniDetail.id_skkni);
      }
    } finally {
      setUnitSubmitting(false);
    }
  }

  async function handleUpdateUnitKompetensi(e) {
    e.preventDefault();
    if (!editingUnit) return;
    const res = await fetch(`${API_BASE}/internal/units/${editingUnit.id_uk}`, {
      method: 'PUT',
      headers: authHeaders,
      body: JSON.stringify({
        kode_unit: editingUnit.kode_unit,
        judul_unit: editingUnit.nama_uk,
      }),
    });
    const data = await res.json().catch(() => ({}));
    showNotice(data.message || 'Unit Kompetensi diperbarui.');
    if (res.ok) {
      setEditingUnit(null);
      setModal(null);
      await fetchAll(token, activeAssignment);
      if (selectedSkkniDetail) await openSkkniDetail(selectedSkkniDetail.id_skkni);
    }
  }

  async function handleDeleteUnitKompetensi(unitId) {
    if (!window.confirm('Hapus Unit Kompetensi ini beserta seluruh Elemen & KUK di dalamnya?')) return;
    const res = await fetch(`${API_BASE}/internal/units/${unitId}`, {
      method: 'DELETE',
      headers: authHeaders,
    });
    const data = await res.json().catch(() => ({}));
    showNotice(data.message || 'Unit Kompetensi dihapus.');
    if (res.ok) {
      await fetchAll(token, activeAssignment);
      if (selectedSkkniDetail) await openSkkniDetail(selectedSkkniDetail.id_skkni);
    }
  }

  function startEditElemen() {
    if (!selectedUnitDetail) return;
    const mapped = (selectedUnitDetail.elemen_kompetensis || []).map((ek, idx) => ({
      nama_elemen: ek.nama_elemen || '',
      urutan: ek.urutan || idx + 1,
      kriteria: (ek.kriteria_kerjas || []).map((k, kIdx) => ({
        deskripsi: k.deskripsi || '',
        urutan: k.urutan || kIdx + 1,
      })),
    }));
    setElemenDraft(
      mapped.length > 0
        ? mapped
        : [{ nama_elemen: '', urutan: 1, kriteria: [{ deskripsi: '', urutan: 1 }] }]
    );
    setEditingElemenMode(true);
  }

  async function handleSaveElemenKompetensi(e) {
    e.preventDefault();
    if (!selectedUnitDetail || unitSubmitting) return;
    setUnitSubmitting(true);
    try {
      const payload = {
        elemen: elemenDraft
          .filter((ek) => ek.nama_elemen.trim() !== '')
          .map((ek, idx) => ({
            nama_elemen: ek.nama_elemen.trim(),
            urutan: Number(ek.urutan) || idx + 1,
            kriteria: (ek.kriteria || [])
              .filter((k) => k.deskripsi.trim() !== '')
              .map((k, kIdx) => ({
                deskripsi: k.deskripsi.trim(),
                urutan: Number(k.urutan) || kIdx + 1,
              })),
          })),
      };
      const res = await fetch(`${API_BASE}/internal/units/${selectedUnitDetail.id_uk}/elemen`, {
        method: 'PUT',
        headers: authHeaders,
        body: JSON.stringify(payload),
      });
      const data = await res.json().catch(() => ({}));
      showNotice(data.message || 'Elemen & KUK berhasil disimpan.');
      if (res.ok) {
        setSelectedUnitDetail(data.data);
        setEditingElemenMode(false);
        await fetchAll(token, activeAssignment);
      }
    } finally {
      setUnitSubmitting(false);
    }
  }

  async function openPelatihanDetail(id, defaultTab = 'kurikulum') {
    const res = await fetch(`${API_BASE}/internal/pelatihans/${id}/workspace`, { headers: authHeaders });
    if (res.ok) {
      const json = await res.json();
      setWorkspace(json.data);
      const p = json.data.pelatihan;
      setPjDetail({
        nama_pelatihan: p.nama_pelatihan || '',
        id_kasi_ps: p.id_kasi_ps ? String(p.id_kasi_ps) : '',
        id_kepala_upt: p.id_kepala_upt ? String(p.id_kepala_upt) : '',
        deskripsi: p.deskripsi || '',
      });
      const lapMap = {};
      (json.data.kurikulum || []).forEach((k) => {
        lapMap[k.id_kurikulum] = k.uraian_materi || '';
      });
      setLaporanText(lapMap);
      setWsTab(defaultTab);
      setPage('pelatihan-detail');
      api.get(`/internal/pelatihans/${id}/presensi`).then((r) => setPresensiList(r.data.data || [])).catch(() => {});
      api.get(`/internal/pelatihans/${id}/sertifikat`).then((r) => setSertifikatList(r.data.data || [])).catch(() => {});
    }
  }

  async function handleSavePresensi(e) {
    e.preventDefault();
    if (!workspace) return;
    const res = await api.post(`/internal/pelatihans/${workspace.pelatihan.id_pelatihan}/presensi`, {
      ...presensiForm,
      id_jadwal: Number(presensiForm.id_jadwal),
      id_siswa: Number(presensiForm.id_siswa),
    });
    showNotice(res.data.message || 'Presensi dicatat.');
    const listRes = await api.get(`/internal/pelatihans/${workspace.pelatihan.id_pelatihan}/presensi`);
    setPresensiList(listRes.data.data || []);
  }

  async function handleIssueSertifikat(e) {
    e.preventDefault();
    if (!workspace || !sertifikatSiswaId) return;
    const res = await api.post(`/internal/pelatihans/${workspace.pelatihan.id_pelatihan}/sertifikat`, {
      id_siswa: Number(sertifikatSiswaId),
    });
    showNotice(res.data.message || 'Sertifikat diterbitkan.');
    setSertifikatSiswaId('');
    const listRes = await api.get(`/internal/pelatihans/${workspace.pelatihan.id_pelatihan}/sertifikat`);
    setSertifikatList(listRes.data.data || []);
  }

  async function handleRevokeSertifikat(id) {
    await api.patch(`/internal/sertifikat/${id}/revoke`);
    showNotice('Sertifikat dicabut.');
    const listRes = await api.get(`/internal/pelatihans/${workspace.pelatihan.id_pelatihan}/sertifikat`);
    setSertifikatList(listRes.data.data || []);
  }

  async function handleUpdatePendaftaranStatus(id, status) {
    const res = await api.patch(`/internal/pendaftaran/${id}/status`, { status });
    showNotice(res.data.message || 'Status pendaftaran diperbarui.');
    const listRes = await api.get('/internal/pendaftaran');
    setPendaftaranList(listRes.data.data || []);
  }

  async function loadPenilaianKuk(pelatihanId, kurId, sisId) {
    if (!kurId || !sisId || !workspace) return;
    const kur = workspace.kurikulum.find((k) => String(k.id_kurikulum) === String(kurId));
    if (!kur?.id_uk) {
      setKukElemens([]);
      return;
    }
    const res = await fetch(`${API_BASE}/internal/pelatihans/${pelatihanId}/penilaian-kuk?id_uk=${kur.id_uk}&id_siswa=${sisId}`, {
      headers: authHeaders,
    });
    if (res.ok) {
      const json = await res.json();
      setKukElemens(json.data || []);
      setActiveElemenIdx(0);
    }
  }

  async function saveKukAttempt(kriteriaId, attemptField, val) {
    if (!workspace) return;
    const elem = kukElemens[activeElemenIdx];
    const krit = elem?.kriterias?.find((k) => k.id_kriteria === kriteriaId);
    if (!krit) return;
    const payload = {
      id_kurikulum: Number(gradeKurikulumId),
      id_siswa: Number(gradeSiswaId),
      id_kriteria: kriteriaId,
      percobaan_1: attemptField === 'percobaan_1' ? (val || null) : (krit.percobaan_1 || null),
      percobaan_2: attemptField === 'percobaan_2' ? (val || null) : (krit.percobaan_2 || null),
      percobaan_3: attemptField === 'percobaan_3' ? (val || null) : (krit.percobaan_3 || null),
    };
    const res = await fetch(`${API_BASE}/internal/pelatihans/${workspace.pelatihan.id_pelatihan}/penilaian-kuk`, {
      method: 'POST',
      headers: authHeaders,
      body: JSON.stringify(payload),
    });
    if (res.ok) {
      showNotice('Penilaian KUK tersimpan.');
      loadPenilaianKuk(workspace.pelatihan.id_pelatihan, gradeKurikulumId, gradeSiswaId);
    } else {
      const err = await res.json();
      showNotice(err.message || 'Gagal menyimpan.');
    }
  }

  async function handleSaveLaporan(kurId) {
    const res = await fetch(`${API_BASE}/internal/kurikulum/${kurId}/laporan-mengajar`, {
      method: 'PATCH',
      headers: authHeaders,
      body: JSON.stringify({ uraian_materi: laporanText[kurId] || '' }),
    });
    const data = await res.json();
    showNotice(data.message || 'Laporan mengajar tersimpan.');
  }

  async function handleCreateUser(e) {
    e.preventDefault();
    const res = await fetch(`${API_BASE}/internal/users`, { method: 'POST', headers: authHeaders, body: JSON.stringify(newUser) });
    const data = await res.json();
    showNotice(data.message || 'Selesai');
    if (res.ok) {
      setNewUser({ nama_lengkap: '', username: '', email: '', password: '', role: 'Instruktur' });
      setModal(null);
      fetchUsersList();
    }
  }

  async function handleUpdateUser(e) {
    e.preventDefault();
    const res = await fetch(`${API_BASE}/internal/users/${editingUser.id_user}`, { method: 'PUT', headers: authHeaders, body: JSON.stringify(editingUser) });
    const data = await res.json();
    showNotice(data.message || 'Selesai');
    if (res.ok) {
      setEditingUser(null);
      setModal(null);
      fetchUsersList();
    }
  }

  async function handleDeactivateUser(id) {
    const res = await fetch(`${API_BASE}/internal/users/${id}/deactivate`, { method: 'PATCH', headers: authHeaders });
    const data = await res.json();
    showNotice(data.message || 'User dinonaktifkan.');
    if (res.ok) fetchUsersList();
  }

  async function handleActivateUser(id) {
    const res = await fetch(`${API_BASE}/internal/users/${id}/activate`, { method: 'PATCH', headers: authHeaders });
    const data = await res.json();
    showNotice(data.message || 'User diaktifkan.');
    if (res.ok) fetchUsersList();
  }

  async function handleCreateKejuruan(e) {
    e.preventDefault();
    const res = await fetch(`${API_BASE}/internal/kejuruans`, {
      method: 'POST',
      headers: authHeaders,
      body: JSON.stringify({ ...newKejuruan, id_ketua_kejuruan: newKejuruan.id_ketua_kejuruan ? Number(newKejuruan.id_ketua_kejuruan) : null }),
    });
    const data = await res.json();
    showNotice(data.message || 'Selesai');
    if (res.ok) {
      setNewKejuruan({ kode_kejuruan: '', nama_kejuruan: '', id_ketua_kejuruan: '' });
      setModal(null);
      fetchDashboard();
    }
  }

  async function handleSaveSkkni(e) {
    e.preventDefault();
    const isEdit = Boolean(editingSkkni);
    const url = isEdit ? `${API_BASE}/internal/skknis/${editingSkkni.id_skkni}` : `${API_BASE}/internal/skknis`;
    const body = isEdit ? editingSkkni : newSkkni;
    const res = await fetch(url, {
      method: isEdit ? 'PUT' : 'POST',
      headers: authHeaders,
      body: JSON.stringify({ ...body, tahun: Number(body.tahun), id_kejuruan: Number(body.id_kejuruan) }),
    });
    const data = await res.json();
    showNotice(data.message || 'Selesai');
    if (res.ok) {
      setEditingSkkni(null);
      setNewSkkni({ nomor_skkni: '', tahun: '2026', tentang: '', id_kejuruan: '' });
      setModal(null);
      fetchDashboard();
    }
  }

  async function handleCreatePelatihan(e) {
    e.preventDefault();
    const res = await fetch(`${API_BASE}/internal/pelatihans`, {
      method: 'POST',
      headers: authHeaders,
      body: JSON.stringify({ ...newPelatihan, id_kejuruan: Number(newPelatihan.id_kejuruan), id_skkni: newPelatihan.id_skkni ? Number(newPelatihan.id_skkni) : null }),
    });
    const data = await res.json();
    showNotice(data.message || 'Selesai');
    if (res.ok) {
      setNewPelatihan({ kode_pelatihan: '', nama_pelatihan: '', id_kejuruan: '', id_skkni: '', status: 'Draft' });
      setModal(null);
      fetchDashboard();
    }
  }

  async function handleStatusChange(pelatihanId, status) {
    const res = await fetch(`${API_BASE}/internal/pelatihans/${pelatihanId}/status`, {
      method: 'PATCH',
      headers: authHeaders,
      body: JSON.stringify({ status }),
    });
    const data = await res.json();
    showNotice(data.message || 'Status diperbarui');
    if (res.ok) fetchDashboard();
  }

  async function handleSavePjDetail(e) {
    e.preventDefault();
    const res = await fetch(`${API_BASE}/internal/pelatihans/${workspace.pelatihan.id_pelatihan}/detail`, {
      method: 'PATCH',
      headers: authHeaders,
      body: JSON.stringify({
        nama_pelatihan: pjDetail.nama_pelatihan,
        id_kasi_ps: pjDetail.id_kasi_ps ? Number(pjDetail.id_kasi_ps) : null,
        id_kepala_upt: pjDetail.id_kepala_upt ? Number(pjDetail.id_kepala_upt) : null,
        deskripsi: pjDetail.deskripsi,
      }),
    });
    const data = await res.json();
    showNotice(data.message || 'Detail diperbarui.');
    if (res.ok) openPelatihanDetail(workspace.pelatihan.id_pelatihan, wsTab);
  }

  async function handleAssignSubRole(subRole) {
    if (!assignUserId || !workspace) return;
    const res = await fetch(`${API_BASE}/internal/pelatihans/${workspace.pelatihan.id_pelatihan}/assign`, {
      method: 'POST',
      headers: authHeaders,
      body: JSON.stringify({ user_id: Number(assignUserId), sub_role: subRole }),
    });
    const data = await res.json();
    showNotice(data.message || 'Penugasan ditambahkan.');
    if (res.ok) {
      setAssignUserId('');
      openPelatihanDetail(workspace.pelatihan.id_pelatihan, wsTab);
    }
  }

  async function handleAddSiswa(e) {
    e.preventDefault();
    const res = await fetch(`${API_BASE}/internal/pelatihans/${workspace.pelatihan.id_pelatihan}/siswa`, {
      method: 'POST',
      headers: authHeaders,
      body: JSON.stringify(newSiswa),
    });
    const data = await res.json();
    showNotice(data.message || 'Selesai');
    if (res.ok) {
      setNewSiswa({ nama: '', nomor_induk: '', instansi_asal: '', telepon: '' });
      setModal(null);
      openPelatihanDetail(workspace.pelatihan.id_pelatihan, 'siswa');
    }
  }

  async function handleAddKurikulum(e) {
    e.preventDefault();
    const res = await fetch(`${API_BASE}/internal/pelatihans/${workspace.pelatihan.id_pelatihan}/kurikulum`, {
      method: 'POST',
      headers: authHeaders,
      body: JSON.stringify({
        ...newKurikulum,
        id_uk: newKurikulum.id_uk ? Number(newKurikulum.id_uk) : null,
        teori_jam: Number(newKurikulum.teori_jam),
        praktek_jam: Number(newKurikulum.praktek_jam),
        id_instruktur: newKurikulum.id_instruktur ? Number(newKurikulum.id_instruktur) : null,
      }),
    });
    const data = await res.json();
    showNotice(data.message || 'Kurikulum ditambahkan.');
    if (res.ok) {
      setNewKurikulum({ id_uk: '', kelompok: 'unit_kompetensi', kode_materi: '', nama_materi: '', teori_jam: 2, praktek_jam: 4, id_instruktur: '' });
      setModal(null);
      openPelatihanDetail(workspace.pelatihan.id_pelatihan, 'kurikulum');
    }
  }

  async function handleAddJadwal(e) {
    e.preventDefault();
    const res = await fetch(`${API_BASE}/internal/pelatihans/${workspace.pelatihan.id_pelatihan}/jadwal`, {
      method: 'POST',
      headers: authHeaders,
      body: JSON.stringify({
        ...newJadwal,
        jp_mulai: Number(newJadwal.jp_mulai),
        jp_selesai: Number(newJadwal.jp_selesai),
        id_kurikulum: newJadwal.id_kurikulum ? Number(newJadwal.id_kurikulum) : null,
        id_instruktur: newJadwal.id_instruktur ? Number(newJadwal.id_instruktur) : null,
      }),
    });
    const data = await res.json();
    showNotice(data.message || 'Jadwal ditambahkan.');
    if (res.ok) {
      setNewJadwal({ tanggal: '', jp_mulai: 1, jp_selesai: 2, topik: '', ruangan: 'Lab Utama', metode: 'Praktek', id_kurikulum: '', id_instruktur: '' });
      setModal(null);
      openPelatihanDetail(workspace.pelatihan.id_pelatihan, 'jadwal');
    }
  }

  async function handleAddBahan(e) {
    e.preventDefault();
    const res = await fetch(`${API_BASE}/internal/pelatihans/${workspace.pelatihan.id_pelatihan}/bahan`, {
      method: 'POST',
      headers: authHeaders,
      body: JSON.stringify({ ...newBahan, jumlah_pakai: Number(newBahan.jumlah_pakai) }),
    });
    const data = await res.json();
    showNotice(data.message || 'Bahan ditambahkan.');
    if (res.ok) {
      setNewBahan({ nama_bahan_baku: '', jumlah_pakai: 1, satuan: 'pcs', kategori: 'Bahan Habis Pakai', spesifikasi: '' });
      setModal(null);
      openPelatihanDetail(workspace.pelatihan.id_pelatihan, 'barang');
    }
  }

  if (!token) {
    return (
      <div className="min-h-screen bg-[#E3F2FD] text-[#0D47A1] flex items-center justify-center p-6 md:p-10 relative">
        <AbstractDecor />
        <motion.div
          initial={{ opacity: 0, y: 20 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ duration: 0.45 }}
          className="relative z-10 w-full max-w-5xl bg-white rounded-3xl border-2 border-[#90CAF9] overflow-hidden grid md:grid-cols-2"
        >
          <div className="bg-[#0D47A1] text-white p-12 flex flex-col justify-between relative overflow-hidden">
            <svg className="absolute -bottom-12 -right-12 w-64 h-64 opacity-25" viewBox="0 0 200 200" fill="none">
              <circle cx="100" cy="100" r="90" fill="#90CAF9" />
              <circle cx="65" cy="70" r="40" fill="#2196F3" />
            </svg>
            <div className="relative z-10 space-y-4">
              <span className="inline-block px-4 py-1.5 rounded-full bg-[#2196F3] text-white text-xs font-bold uppercase tracking-widest">
                SIMPEL • Manajemen 1
              </span>
              <h1 className="text-4xl font-extrabold leading-tight">Sistem Manajemen Pelatihan</h1>
              <p className="text-[#E3F2FD]/85 text-base leading-relaxed">
                Sistem Manajemen Pelatihan Berbasis SKKNI &amp; Multi-Role Workspace.
              </p>
            </div>
            <div className="relative z-10 pt-8 grid grid-cols-3 gap-3 text-center">
              {['Super Admin', 'Instruktur', 'Manajemen'].map((r) => (
                <div key={r} className="bg-[#2196F3]/25 border border-[#90CAF9]/40 rounded-xl py-3 px-2 text-sm font-semibold text-[#E3F2FD]">
                  {r}
                </div>
              ))}
            </div>
          </div>

          <form onSubmit={handleLogin} className="p-12 flex flex-col justify-center space-y-6">
            <div>
              <h2 className="text-3xl font-bold text-[#0D47A1]">Masuk ke SIMPEL</h2>
              <p className="text-base text-[#0D47A1]/70 mt-1">Gunakan akun internal Anda untuk melanjutkan.</p>
            </div>
            {error && <div className="bg-[#0D47A1] text-white text-sm px-4 py-3 rounded-xl font-medium">{error}</div>}
            <div className="space-y-4">
              <div>
                <label className="block text-xs font-bold uppercase tracking-wider text-[#2196F3] mb-1.5">Username</label>
                <input
                  className="w-full bg-[#E3F2FD]/60 border-2 border-[#90CAF9] focus:border-[#2196F3] outline-none rounded-xl px-4 py-3.5 text-base text-[#0D47A1]"
                  placeholder="Masukkan username..."
                  value={username}
                  onChange={(e) => setUsername(e.target.value)}
                  required
                />
              </div>
              <div>
                <label className="block text-xs font-bold uppercase tracking-wider text-[#2196F3] mb-1.5">Password</label>
                <input
                  type="password"
                  className="w-full bg-[#E3F2FD]/60 border-2 border-[#90CAF9] focus:border-[#2196F3] outline-none rounded-xl px-4 py-3.5 text-base text-[#0D47A1]"
                  placeholder="Masukkan password..."
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  required
                />
              </div>
            </div>
            <button
              disabled={loadingLogin}
              className="w-full bg-[#2196F3] hover:bg-[#0D47A1] disabled:opacity-60 transition-colors text-white py-4 rounded-xl text-base font-bold cursor-pointer"
            >
              {loadingLogin ? 'Memproses...' : 'Masuk'}
            </button>
          </form>
        </motion.div>
      </div>
    );
  }

  const stats = dashboard?.stats || {};
  const mode = dashboard?.mode || { active_role: user?.role, available_assignments: [], capabilities: [] };
  const caps = mode.capabilities || [];
  const hasCap = (c) => caps.includes(c);
  const isSuperAdmin = user?.role === 'Super Admin';
  const isManajemen = user?.role === 'Manajemen';
  const isInstruktur = user?.role === 'Instruktur' && !mode.active_assignment;
  const activeAssign = mode.active_assignment;
  const selectedSkkniObj = skknis.find((s) => String(s.id_skkni) === String(selectedSkkniForKur));

  // User distribution for Super Admin dashboard
  const roleDist = ['Super Admin', 'Instruktur', 'Manajemen'].map((r) => ({
    label: r,
    count: users.filter((u) => u.role === r).length,
  }));

  const filteredKejuruans = kejuruans.filter((k) =>
    !kejuruanSearch || k.nama_kejuruan?.toLowerCase().includes(kejuruanSearch.toLowerCase()) || k.kode_kejuruan?.toLowerCase().includes(kejuruanSearch.toLowerCase())
  );

  const filteredSkknis = skknis.filter((s) => {
    const matchSearch = !skkniSearch || s.tentang?.toLowerCase().includes(skkniSearch.toLowerCase()) || s.nomor_skkni?.toLowerCase().includes(skkniSearch.toLowerCase());
    const matchKej = !skkniFilterKejuruan || String(s.id_kejuruan) === String(skkniFilterKejuruan);
    return matchSearch && matchKej;
  });

  const filteredPelatihans = pelatihans.filter((p) =>
    !pelatihanFilterKejuruan || String(p.id_kejuruan) === String(pelatihanFilterKejuruan)
  );

  const filteredUsers = users.filter((u) => !userFilterRole || u.role === userFilterRole);

  return (
    <div className="min-h-screen bg-[#E3F2FD] text-[#0D47A1] flex flex-col relative">
      <AbstractDecor />

      {/* Top Navbar (Mirrors SIMPEL layouts/app.blade.php) */}
      <header className="sticky top-0 z-40 bg-white border-b-2 border-[#90CAF9] px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
        <div className="flex items-center gap-3.5">
          <button
            onClick={() => setSidebarOpen((v) => !v)}
            className="w-10 h-10 rounded-xl border-2 border-[#90CAF9] bg-[#E3F2FD]/50 hover:bg-[#E3F2FD] flex items-center justify-center text-[#0D47A1] cursor-pointer"
            title="Toggle Sidebar"
          >
            ☰
          </button>
          <button onClick={() => setPage('dashboard')} className="flex items-center gap-3 text-left cursor-pointer">
            <div className="w-10 h-10 rounded-xl bg-[#2196F3] flex items-center justify-center text-white font-extrabold text-lg">
              S
            </div>
            <div>
              <div className="text-base font-extrabold tracking-tight text-[#0D47A1] leading-none">SIMPEL</div>
              <div className="hidden sm:block text-xs text-[#2196F3] font-semibold mt-1 leading-none">Sistem Manajemen Pelatihan</div>
            </div>
          </button>
        </div>

        <div className="flex items-center gap-3 sm:gap-4">
          {/* Switch Mode Dropdown (matches SIMPEL) */}
          {(mode.available_assignments || []).length > 0 && (
            <div className="relative">
              <button
                onClick={() => setModeMenuOpen((v) => !v)}
                className="h-10 flex items-center gap-2.5 px-3.5 rounded-xl border-2 border-[#90CAF9] bg-[#E3F2FD]/60 hover:bg-[#E3F2FD] text-sm font-bold cursor-pointer"
              >
                <span className="hidden sm:inline text-xs uppercase tracking-wider text-[#2196F3]">Mode</span>
                <span className={`px-2.5 py-0.5 rounded-lg text-xs font-bold ${activeAssign ? 'bg-[#2196F3] text-white' : 'bg-white text-[#0D47A1] border border-[#90CAF9]'}`}>
                  {MODE_LABELS[mode.active_role] || mode.active_role}
                </span>
                <span className="text-xs">▾</span>
              </button>

              {modeMenuOpen && (
                <div className="absolute right-0 mt-2 w-80 bg-white rounded-2xl border-2 border-[#2196F3] p-2 z-50 space-y-1">
                  <div className="px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-[#2196F3] border-b border-[#E3F2FD]">
                    Pilih Mode Kerja
                  </div>
                  <button
                    onClick={() => handleSwitchMode('')}
                    className={`w-full text-left px-3 py-2.5 rounded-xl text-xs font-bold cursor-pointer ${!activeAssignment ? 'bg-[#E3F2FD] text-[#2196F3]' : 'hover:bg-[#E3F2FD]/50'}`}
                  >
                    Mode Utama: {user?.role}
                  </button>
                  {(mode.available_assignments || []).map((a) => (
                    <button
                      key={a.id}
                      onClick={() => handleSwitchMode(String(a.id))}
                      className={`w-full text-left px-3 py-2.5 rounded-xl text-xs font-bold cursor-pointer ${String(activeAssignment) === String(a.id) ? 'bg-[#2196F3] text-white' : 'hover:bg-[#E3F2FD]/50'}`}
                    >
                      {MODE_LABELS[a.sub_role] || a.sub_role} — {a.nama_pelatihan || a.nama_kejuruan}
                    </button>
                  ))}
                </div>
              )}
            </div>
          )}

          <div className="text-right hidden sm:block">
            <div className="text-sm font-bold text-[#0D47A1] leading-tight">{user?.nama_lengkap}</div>
            <div className="text-xs font-semibold text-[#2196F3] leading-tight">{MODE_LABELS[mode.active_role] || mode.active_role}</div>
          </div>

          <button
            onClick={handleLogout}
            className="h-10 px-4 rounded-xl bg-[#0D47A1] hover:bg-[#2196F3] text-white text-sm font-bold transition-colors cursor-pointer"
          >
            Logout
          </button>
        </div>
      </header>

      <div className="relative z-10 flex flex-1">
        {/* Left Sidebar (Mirrors SIMPEL layouts/app.blade.php exactly per role) */}
        {sidebarOpen && (
          <aside className="w-64 bg-[#0D47A1] text-white flex flex-col justify-between p-4 shrink-0">
            <div className="space-y-6">
              <div>
                <p className="px-3 text-[11px] font-bold text-[#90CAF9] uppercase tracking-wider mb-2">Menu Utama</p>
                <nav className="space-y-1">
                  <button
                    onClick={() => { setPage('dashboard'); setWorkspace(null); }}
                    className={`w-full text-left px-3.5 py-2.5 rounded-xl text-sm font-semibold cursor-pointer ${page === 'dashboard' ? 'bg-white text-[#0D47A1]' : 'text-white/90 hover:bg-[#2196F3]/30'}`}
                  >
                    {isInstruktur || isManajemen ? 'Beranda' : 'Dashboard'}
                  </button>

                  {(!isInstruktur || mode.active_role === 'ketua_kejuruan') && (
                    <button
                      onClick={() => { setPage('kejuruans'); setPelatihanFilterKejuruan(''); }}
                      className={`w-full text-left px-3.5 py-2.5 rounded-xl text-sm font-semibold cursor-pointer ${page === 'kejuruans' ? 'bg-white text-[#0D47A1]' : 'text-white/90 hover:bg-[#2196F3]/30'}`}
                    >
                      Kejuruan
                    </button>
                  )}

                  <button
                    onClick={() => setPage('skknis')}
                    className={`w-full text-left px-3.5 py-2.5 rounded-xl text-sm font-semibold cursor-pointer ${page === 'skknis' || page === 'skkni-detail' || page === 'unit-detail' ? 'bg-white text-[#0D47A1]' : 'text-white/90 hover:bg-[#2196F3]/30'}`}
                  >
                    {isManajemen ? 'SKKNI All' : 'SKKNI & Kompetensi'}
                  </button>

                  <button
                    onClick={() => setPage('pendaftaran')}
                    className={`w-full text-left px-3.5 py-2.5 rounded-xl text-sm font-semibold cursor-pointer ${page === 'pendaftaran' ? 'bg-white text-[#0D47A1]' : 'text-white/90 hover:bg-[#2196F3]/30'}`}
                  >
                    Pendaftaran
                  </button>

                  <button
                    onClick={() => setPage('analytics')}
                    className={`w-full text-left px-3.5 py-2.5 rounded-xl text-sm font-semibold cursor-pointer ${page === 'analytics' ? 'bg-white text-[#0D47A1]' : 'text-white/90 hover:bg-[#2196F3]/30'}`}
                  >
                    Analitik &amp; Laporan
                  </button>
                </nav>
              </div>

              {activeAssign && (
                <div className="pt-4 border-t border-white/15">
                  <p className="px-3 text-[11px] font-bold text-[#90CAF9] uppercase tracking-wider mb-2">
                    Mode: {MODE_LABELS[activeAssign.sub_role]}
                  </p>
                  <nav className="space-y-1">
                    {hasCap('create-pelatihan') && (
                      <button
                        onClick={() => setModal('add-pelatihan')}
                        className="w-full text-left px-3.5 py-2.5 rounded-xl text-sm font-semibold text-white/90 hover:bg-[#2196F3]/30 cursor-pointer"
                      >
                        + Buat Pelatihan
                      </button>
                    )}
                    <button
                      onClick={() => { setPage('pelatihans'); setPelatihanFilterKejuruan(''); }}
                      className={`w-full text-left px-3.5 py-2.5 rounded-xl text-sm font-semibold cursor-pointer ${page === 'pelatihans' || page === 'pelatihan-detail' ? 'bg-white text-[#0D47A1]' : 'text-white/90 hover:bg-[#2196F3]/30'}`}
                    >
                      Kelola Pelatihan
                    </button>
                  </nav>
                </div>
              )}

              {isInstruktur && (
                <div className="pt-4 border-t border-white/15">
                  <p className="px-3 text-[11px] font-bold text-[#90CAF9] uppercase tracking-wider mb-2">Instruktur</p>
                  <nav className="space-y-1">
                    <button
                      onClick={() => { setPage('pelatihans'); setPelatihanFilterKejuruan(''); }}
                      className={`w-full text-left px-3.5 py-2.5 rounded-xl text-sm font-semibold cursor-pointer ${page === 'pelatihans' || page === 'pelatihan-detail' ? 'bg-white text-[#0D47A1]' : 'text-white/90 hover:bg-[#2196F3]/30'}`}
                    >
                      Kelola Pelatihan
                    </button>
                  </nav>
                </div>
              )}

              {isSuperAdmin && (
                <div className="pt-4 border-t border-white/15">
                  <p className="px-3 text-[11px] font-bold text-[#90CAF9] uppercase tracking-wider mb-2">Super Admin</p>
                  <nav className="space-y-1">
                    <button
                      onClick={() => setPage('users')}
                      className={`w-full text-left px-3.5 py-2.5 rounded-xl text-sm font-semibold cursor-pointer ${page === 'users' ? 'bg-white text-[#0D47A1]' : 'text-white/90 hover:bg-[#2196F3]/30'}`}
                    >
                      Kelola Akun User
                    </button>
                  </nav>
                </div>
              )}
            </div>

            <div className="bg-[#2196F3]/25 p-3.5 rounded-xl border border-[#90CAF9]/30 mt-4">
              <div className="flex items-center gap-2 mb-1">
                <span className="w-2.5 h-2.5 rounded-full bg-[#90CAF9]" />
                <span className="text-xs font-bold text-white">Status Sesi Aktif</span>
              </div>
              <p className="text-[11px] text-[#E3F2FD]/85 leading-relaxed">
                Sistem Manajemen Pelatihan Berbasis SKKNI &amp; Multi-Role Workspace.
              </p>
            </div>
          </aside>
        )}

        {/* Main Content */}
        <main ref={mainRef} className="flex-1 p-6 md:p-8 max-w-7xl mx-auto w-full space-y-6 text-base">
          {notice && <div className="px-5 py-3 rounded-xl bg-[#2196F3] text-white text-sm font-bold">{notice}</div>}

          <AnimatePresence mode="wait">
            {/* ==================== DASHBOARD / BERANDA ==================== */}
            {page === 'dashboard' && dashboard && (
              <motion.div key="dashboard" initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -10 }} className="space-y-6">
                {/* Header */}
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4">
                  <div>
                    <h1 className="text-2xl font-extrabold text-[#0D47A1]">Selamat Datang, {user?.nama_lengkap}</h1>
                    <p className="text-sm text-[#0D47A1]/70 mt-1">
                      {isSuperAdmin && 'Ringkasan data kejuruan, standar kompetensi SKKNI, dan aktivitas pengguna sistem.'}
                      {isManajemen && 'Pantau perkembangan kejuruan, program pelatihan, jadwal, dan peserta secara real-time.'}
                      {(isInstruktur || activeAssign) && 'Pusat kendali standar kompetensi nasional dan pemantauan program pelatihan vokasi aktif Anda.'}
                    </p>
                  </div>
                  <div className="flex flex-wrap gap-2.5">
                    {hasCap('create-pelatihan') && (
                      <button onClick={() => setModal('add-pelatihan')} className="px-4 py-2.5 rounded-xl bg-[#2196F3] hover:bg-[#0D47A1] text-white text-xs font-bold cursor-pointer">
                        + Buat Pelatihan Baru
                      </button>
                    )}
                    {!isInstruktur && (
                      <button onClick={() => setPage('kejuruans')} className="px-4 py-2.5 rounded-xl bg-[#2196F3] hover:bg-[#0D47A1] text-white text-xs font-bold cursor-pointer">
                        Lihat Kejuruan
                      </button>
                    )}
                    {(isInstruktur || activeAssign) && (
                      <button onClick={() => setPage('pelatihans')} className="px-4 py-2.5 rounded-xl bg-[#2196F3] hover:bg-[#0D47A1] text-white text-xs font-bold cursor-pointer">
                        Lihat Pelatihan
                      </button>
                    )}
                    <button onClick={() => setPage('skknis')} className="px-4 py-2.5 rounded-xl bg-white border-2 border-[#90CAF9] hover:bg-[#E3F2FD] text-[#0D47A1] text-xs font-bold cursor-pointer">
                      {isInstruktur ? 'Buka Menu SKKNI' : 'Lihat SKKNI'}
                    </button>
                  </div>
                </div>

                {/* Super Admin Dashboard (Mirrors dashboard/index.blade.php) */}
                {isSuperAdmin && (
                  <>
                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                      <button onClick={() => setPage('kejuruans')} className="gsap-stagger text-left bg-white p-6 rounded-2xl border-2 border-[#90CAF9] hover:border-[#2196F3] cursor-pointer">
                        <p className="text-xs font-bold uppercase tracking-wider text-[#2196F3]">Jumlah Kejuruan</p>
                        <p className="text-3xl font-extrabold text-[#0D47A1] mt-2">{stats.kejuruans ?? 0}</p>
                        <p className="text-xs text-[#0D47A1]/65 mt-1">Bidang keahlian aktif</p>
                      </button>
                      <button onClick={() => setPage('skknis')} className="gsap-stagger text-left bg-white p-6 rounded-2xl border-2 border-[#90CAF9] hover:border-[#2196F3] cursor-pointer">
                        <p className="text-xs font-bold uppercase tracking-wider text-[#2196F3]">Jumlah SKKNI</p>
                        <p className="text-3xl font-extrabold text-[#0D47A1] mt-2">{stats.skknis ?? 0}</p>
                        <p className="text-xs text-[#0D47A1]/65 mt-1">Standar kompetensi terdaftar</p>
                      </button>
                      <button onClick={() => setPage('users')} className="gsap-stagger text-left bg-white p-6 rounded-2xl border-2 border-[#90CAF9] hover:border-[#2196F3] cursor-pointer">
                        <p className="text-xs font-bold uppercase tracking-wider text-[#2196F3]">Jumlah Pengguna</p>
                        <p className="text-3xl font-extrabold text-[#0D47A1] mt-2">{stats.users ?? 0}</p>
                        <p className="text-xs text-[#0D47A1]/65 mt-1">Total akun aktif lintas role</p>
                      </button>
                    </div>

                    <div className="gsap-stagger bg-white rounded-2xl border-2 border-[#90CAF9] overflow-hidden">
                      <div className="px-6 py-4 border-b-2 border-[#E3F2FD] flex items-center justify-between">
                        <div>
                          <h2 className="text-base font-bold">Distribusi Pengguna</h2>
                          <p className="text-xs text-[#0D47A1]/70">Komposisi akun berdasarkan role utama</p>
                        </div>
                        <span className="px-3 py-1 rounded-lg bg-[#E3F2FD] text-xs font-bold">Total {users.length} User</span>
                      </div>
                      <div className="p-6 space-y-3">
                        {roleDist.map((item) => {
                          const pct = users.length > 0 ? Math.round((item.count / users.length) * 100) : 0;
                          return (
                            <div key={item.label} className="space-y-1">
                              <div className="flex justify-between text-sm font-bold">
                                <span>{item.label}</span>
                                <span>{item.count} ({pct}%)</span>
                              </div>
                              <div className="h-3 rounded-full bg-[#E3F2FD] overflow-hidden">
                                <div className="h-full bg-[#2196F3] rounded-full" style={{ width: `${pct}%` }} />
                              </div>
                            </div>
                          );
                        })}
                      </div>
                    </div>
                  </>
                )}

                {/* Manajemen Dashboard (Mirrors dashboard/manajemen.blade.php) */}
                {isManajemen && (
                  <>
                    <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
                      {[
                        ['Total Kejuruan', stats.kejuruans],
                        ['Total Pelatihan', stats.pelatihans],
                        ['Pelatihan Aktif', pelatihans.filter((p) => p.status === 'Berjalan').length],
                        ['Total Peserta', stats.siswa],
                      ].map(([label, val]) => (
                        <div key={label} className="gsap-stagger bg-white p-5 rounded-2xl border-2 border-[#90CAF9]">
                          <p className="text-xs font-bold uppercase text-[#2196F3]">{label}</p>
                          <p className="text-3xl font-extrabold mt-2">{val ?? 0}</p>
                        </div>
                      ))}
                    </div>

                    <div className="grid lg:grid-cols-12 gap-6">
                      <div className="lg:col-span-5 bg-white rounded-2xl border-2 border-[#90CAF9] overflow-hidden">
                        <div className="px-6 py-4 border-b-2 border-[#E3F2FD] flex justify-between items-center">
                          <h2 className="font-bold">Daftar Kejuruan</h2>
                          <button onClick={() => setPage('kejuruans')} className="text-xs font-bold text-[#2196F3] hover:underline">Lihat Semua →</button>
                        </div>
                        <div className="divide-y divide-[#E3F2FD]">
                          {kejuruans.map((k) => (
                            <div key={k.id_kejuruan} className="px-6 py-4 flex items-center justify-between gap-3">
                              <div>
                                <div className="font-bold text-sm">{k.nama_kejuruan}</div>
                                <div className="text-xs text-[#0D47A1]/70">{k.kode_kejuruan} • {k.ketua_kejuruan || 'Ketua Belum Ditunjuk'}</div>
                              </div>
                              <button
                                onClick={() => { setPelatihanFilterKejuruan(String(k.id_kejuruan)); setPage('pelatihans'); }}
                                className="px-3 py-1.5 rounded-xl bg-[#E3F2FD] hover:bg-[#90CAF9] text-xs font-bold cursor-pointer"
                              >
                                Lihat Detail
                              </button>
                            </div>
                          ))}
                        </div>
                      </div>

                      <div className="lg:col-span-7 bg-white rounded-2xl border-2 border-[#90CAF9] overflow-hidden">
                        <div className="px-6 py-4 border-b-2 border-[#E3F2FD] flex justify-between items-center">
                          <h2 className="font-bold">Daftar Pelatihan</h2>
                          <button onClick={() => setPage('pelatihans')} className="text-xs font-bold text-[#2196F3] hover:underline">Lihat Semua →</button>
                        </div>
                        <div className="divide-y divide-[#E3F2FD]">
                          {pelatihans.map((p) => (
                            <div key={p.id_pelatihan} className="px-6 py-4 flex items-center justify-between gap-3">
                              <div>
                                <div className="font-bold text-sm">{p.nama_pelatihan}</div>
                                <div className="text-xs text-[#0D47A1]/70">{p.nama_kejuruan} • {p.siswa_count} Peserta</div>
                              </div>
                              <button
                                onClick={() => openPelatihanDetail(p.id_pelatihan)}
                                className="px-3 py-1.5 rounded-xl bg-[#2196F3] text-white text-xs font-bold cursor-pointer"
                              >
                                Buka
                              </button>
                            </div>
                          ))}
                        </div>
                      </div>
                    </div>
                  </>
                )}

                {/* Instruktur / Sub Role Dashboard (Mirrors dashboard/instruktur.blade.php) */}
                {(isInstruktur || activeAssign) && (
                  <>
                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                      <div className="gsap-stagger bg-white p-6 rounded-2xl border-2 border-[#90CAF9]">
                        <p className="text-xs font-bold uppercase text-[#2196F3]">SKKNI Terverifikasi</p>
                        <p className="text-3xl font-extrabold mt-2">{stats.skknis ?? 0}</p>
                      </div>
                      <div className="gsap-stagger bg-white p-6 rounded-2xl border-2 border-[#90CAF9]">
                        <p className="text-xs font-bold uppercase text-[#2196F3]">Pelatihan Aktif</p>
                        <p className="text-3xl font-extrabold mt-2">{pelatihans.filter((p) => p.status === 'Berjalan').length}</p>
                      </div>
                      <div className="gsap-stagger bg-white p-6 rounded-2xl border-2 border-[#90CAF9]">
                        <p className="text-xs font-bold uppercase text-[#2196F3]">Peserta</p>
                        <p className="text-3xl font-extrabold mt-2">{stats.siswa ?? 0}</p>
                      </div>
                    </div>

                    <div className="grid lg:grid-cols-12 gap-6">
                      <div className="lg:col-span-5 bg-white rounded-2xl border-2 border-[#90CAF9] overflow-hidden">
                        <div className="px-6 py-4 border-b-2 border-[#E3F2FD] flex justify-between items-center">
                          <h2 className="font-bold">Layanan Instruktur (SKKNI)</h2>
                          <button onClick={() => setPage('skknis')} className="text-xs font-bold text-[#2196F3] hover:underline">Lihat Semua →</button>
                        </div>
                        <div className="p-5 space-y-3">
                          {skknis.slice(0, 4).map((s) => (
                            <div key={s.id_skkni} className="p-4 rounded-xl bg-[#E3F2FD]/60 flex justify-between items-center gap-3">
                              <div>
                                <div className="text-xs font-mono font-bold text-[#2196F3]">{s.nomor_skkni}</div>
                                <div className="font-bold text-sm">{s.tentang}</div>
                              </div>
                              <button onClick={() => { setSelectedSkkniDetail(s); setPage('skkni-detail'); }} className="px-3 py-1.5 rounded-lg bg-white border border-[#90CAF9] text-xs font-bold cursor-pointer">
                                Detail
                              </button>
                            </div>
                          ))}
                        </div>
                      </div>

                      <div className="lg:col-span-7 bg-white rounded-2xl border-2 border-[#90CAF9] overflow-hidden">
                        <div className="px-6 py-4 border-b-2 border-[#E3F2FD] flex justify-between items-center">
                          <h2 className="font-bold">Pelatihan Berjalan &amp; Penugasan</h2>
                          <button onClick={() => setPage('pelatihans')} className="text-xs font-bold text-[#2196F3] hover:underline">Lihat Semua →</button>
                        </div>
                        <div className="p-5 space-y-3">
                          {pelatihans.map((p) => (
                            <div key={p.id_pelatihan} className="p-4 rounded-xl bg-[#E3F2FD]/60 flex flex-wrap justify-between items-center gap-3">
                              <div>
                                <div className="text-xs font-mono font-bold text-[#2196F3]">{p.kode_pelatihan} • {p.status}</div>
                                <div className="font-bold text-base">{p.nama_pelatihan}</div>
                                <div className="text-xs text-[#0D47A1]/75">{p.nama_kejuruan || '-'} • {p.siswa_count} Siswa</div>
                              </div>
                              <button onClick={() => openPelatihanDetail(p.id_pelatihan)} className="px-4 py-2 rounded-xl bg-[#2196F3] text-white text-xs font-bold cursor-pointer">
                                Masuk Workspace
                              </button>
                            </div>
                          ))}
                        </div>
                      </div>
                    </div>
                  </>
                )}
              </motion.div>
            )}

            {/* ==================== KEJURUAN (Mirrors kejuruans/index.blade.php) ==================== */}
            {page === 'kejuruans' && (
              <motion.div key="kejuruans" initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -10 }} className="space-y-6">
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                  <div>
                    <h1 className="text-2xl font-extrabold">Daftar Kejuruan</h1>
                    <p className="text-sm text-[#0D47A1]/70">Klik kartu kejuruan untuk melihat daftar program pelatihan di dalamnya.</p>
                  </div>
                  {hasCap('manage-kejuruan') && (
                    <button onClick={() => setModal('add-kejuruan')} className="px-4 py-2.5 rounded-xl bg-[#2196F3] hover:bg-[#0D47A1] text-white text-xs font-bold cursor-pointer">
                      + Tambah Kejuruan Baru
                    </button>
                  )}
                </div>

                <div className="bg-white rounded-2xl border-2 border-[#90CAF9] overflow-hidden">
                  <div className="px-6 py-4 border-b-2 border-[#E3F2FD]">
                    <input
                      className="w-full max-w-md bg-[#E3F2FD]/50 border-2 border-[#90CAF9] rounded-xl px-4 py-2 text-sm"
                      placeholder="Cari nama atau kode kejuruan..."
                      value={kejuruanSearch}
                      onChange={(e) => setKejuruanSearch(e.target.value)}
                    />
                  </div>
                  <div className="p-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    {filteredKejuruans.map((k) => (
                      <div
                        key={k.id_kejuruan}
                        onClick={() => { setPelatihanFilterKejuruan(String(k.id_kejuruan)); setPage('pelatihans'); }}
                        className="bg-white rounded-2xl border-2 border-[#90CAF9] hover:border-[#2196F3] p-5 flex flex-col justify-between cursor-pointer transition-colors"
                      >
                        <div>
                          <span className="px-2.5 py-0.5 rounded-md text-xs font-mono font-bold bg-[#E3F2FD] text-[#2196F3]">
                            {k.kode_kejuruan}
                          </span>
                          <h2 className="text-lg font-bold mt-3 mb-3">{k.nama_kejuruan}</h2>
                          <div className="p-3 rounded-xl bg-[#E3F2FD]/60 text-xs">
                            <div className="text-[11px] font-bold uppercase text-[#2196F3] mb-1">Kepala Kejuruan</div>
                            <div className="font-bold">{k.ketua_kejuruan || 'Belum ditunjuk'}</div>
                          </div>
                        </div>
                        <div className="mt-4 pt-3 border-t border-[#E3F2FD] flex justify-between text-xs font-bold text-[#2196F3]">
                          <span>Lihat Pelatihan ({k.pelatihan_count})</span>
                          <span>→</span>
                        </div>
                      </div>
                    ))}
                  </div>
                </div>
              </motion.div>
            )}

            {/* ==================== SKKNI (Mirrors skknis/index.blade.php) ==================== */}
            {page === 'skknis' && (
              <motion.div key="skknis" initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -10 }} className="space-y-6">
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                  <div>
                    <h1 className="text-2xl font-extrabold">Standar Kompetensi Kerja Nasional Indonesia (SKKNI)</h1>
                    <p className="text-sm text-[#0D47A1]/70">Kumpulan rujukan kurikulum dan unit kompetensi nasional.</p>
                  </div>
                  {hasCap('manage-skkni') && (
                    <button onClick={() => { setEditingSkkni(null); setModal('add-skkni'); }} className="px-4 py-2.5 rounded-xl bg-[#2196F3] hover:bg-[#0D47A1] text-white text-xs font-bold cursor-pointer">
                      + Tambah SKKNI
                    </button>
                  )}
                </div>

                <div className="bg-white rounded-2xl border-2 border-[#90CAF9] overflow-hidden">
                  <div className="px-6 py-4 border-b-2 border-[#E3F2FD] grid sm:grid-cols-3 gap-3">
                    <input
                      className="sm:col-span-2 bg-[#E3F2FD]/50 border-2 border-[#90CAF9] rounded-xl px-4 py-2 text-sm"
                      placeholder="Cari judul SKKNI atau nomor penetapan..."
                      value={skkniSearch}
                      onChange={(e) => setSkkniSearch(e.target.value)}
                    />
                    <select
                      className="bg-[#E3F2FD]/50 border-2 border-[#90CAF9] rounded-xl px-4 py-2 text-sm"
                      value={skkniFilterKejuruan}
                      onChange={(e) => setSkkniFilterKejuruan(e.target.value)}
                    >
                      <option value="">-- Semua Kejuruan --</option>
                      {kejuruans.map((k) => (<option key={k.id_kejuruan} value={k.id_kejuruan}>{k.nama_kejuruan}</option>))}
                    </select>
                  </div>

                  <table className="w-full text-sm text-left">
                    <thead className="bg-[#90CAF9]/35">
                      <tr>
                        <th className="p-4">Nomor</th>
                        <th className="p-4">Tahun</th>
                        <th className="p-4">Tentang</th>
                        <th className="p-4">Status</th>
                        <th className="p-4 text-right">Aksi</th>
                      </tr>
                    </thead>
                    <tbody>
                      {filteredSkknis.map((s) => (
                        <tr key={s.id_skkni} className="border-t border-[#E3F2FD]">
                          <td className="p-4 font-mono font-bold text-[#2196F3]">{s.nomor_skkni}</td>
                          <td className="p-4 font-bold">{s.tahun}</td>
                          <td className="p-4 font-medium">{s.tentang}</td>
                          <td className="p-4"><span className="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#E3F2FD]">{s.status}</span></td>
                          <td className="p-4 text-right space-x-2">
                            <button onClick={() => openSkkniDetail(s.id_skkni)} className="px-3 py-1.5 rounded-lg bg-[#E3F2FD] hover:bg-[#90CAF9] text-xs font-bold cursor-pointer">
                              Detail Unit ({s.unit_count})
                            </button>
                            {hasCap('manage-skkni') && (
                              <button onClick={() => { setEditingSkkni(s); setModal('edit-skkni'); }} className="px-3 py-1.5 rounded-lg bg-white border border-[#90CAF9] text-xs font-bold cursor-pointer">
                                Edit
                              </button>
                            )}
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </motion.div>
            )}

            {/* ==================== SKKNI DETAIL UNIT ==================== */}
            {page === 'skkni-detail' && selectedSkkniDetail && (
              <motion.div key="skkni-detail" initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -10 }} className="space-y-6">
                <div className="bg-white p-6 rounded-2xl border-2 border-[#90CAF9] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                  <div>
                    <div className="flex flex-wrap items-center gap-2">
                      <span className="text-xs font-mono font-bold px-2.5 py-1 rounded-lg bg-[#E3F2FD] text-[#2196F3]">
                        {selectedSkkniDetail.nomor_skkni} ({selectedSkkniDetail.tahun})
                      </span>
                      {selectedSkkniDetail.nama_kejuruan && (
                        <span className="text-xs font-bold px-2.5 py-1 rounded-lg bg-[#90CAF9]/35 text-[#0D47A1]">
                          {selectedSkkniDetail.nama_kejuruan}
                        </span>
                      )}
                    </div>
                    <h1 className="text-2xl font-extrabold mt-2">{selectedSkkniDetail.tentang}</h1>
                    {selectedSkkniDetail.deskripsi && (
                      <p className="text-sm text-[#0D47A1]/75 mt-1">{selectedSkkniDetail.deskripsi}</p>
                    )}
                  </div>
                  <button onClick={() => setPage('skknis')} className="px-4 py-2.5 rounded-xl bg-white border-2 border-[#90CAF9] hover:bg-[#E3F2FD] text-xs font-bold cursor-pointer shrink-0">
                    ← Kembali ke SKKNI
                  </button>
                </div>

                {hasCap('manage-skkni') && (
                  <form onSubmit={handleCreateUnitKompetensi} className="bg-white p-6 rounded-2xl border-2 border-[#90CAF9] space-y-4">
                    <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b-2 border-[#E3F2FD] pb-4">
                      <div>
                        <h2 className="text-lg font-extrabold text-[#0D47A1]">Tambah Unit Kompetensi</h2>
                        <p className="text-xs text-[#0D47A1]/70 mt-0.5">
                          Isi Kode Unit &amp; Judul Unit secara manual, atau unggah file template CSV / Excel (.xlsx) resmi dari instruktur untuk langsung mengisi Unit, Elemen (EK), dan KUK.
                        </p>
                      </div>
                      <button
                        type="button"
                        onClick={handleDownloadUnitTemplate}
                        className="px-3.5 py-2 rounded-xl bg-[#E3F2FD] hover:bg-[#90CAF9] text-xs font-bold text-[#0D47A1] cursor-pointer shrink-0"
                      >
                        Unduh Contoh Template (.xlsx)
                      </button>
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                      <div>
                        <label className="block text-xs font-bold text-[#0D47A1] mb-1.5">Kode Unit</label>
                        <input
                          type="text"
                          placeholder="Contoh: J.620100.001.01"
                          value={unitForm.kode_unit}
                          onChange={(e) => setUnitForm({ ...unitForm, kode_unit: e.target.value })}
                          className="w-full h-[42px] px-3.5 bg-[#E3F2FD]/40 border-2 border-[#90CAF9] rounded-xl text-sm font-mono focus:border-[#2196F3] focus:outline-none"
                        />
                        <p className="text-[11px] text-[#0D47A1]/60 mt-1">Opsional jika sudah tertulis di baris Kode Unit pada file.</p>
                      </div>
                      <div>
                        <label className="block text-xs font-bold text-[#0D47A1] mb-1.5">Judul Unit</label>
                        <input
                          type="text"
                          placeholder="Contoh: Menggunakan Struktur Data"
                          value={unitForm.judul_unit}
                          onChange={(e) => setUnitForm({ ...unitForm, judul_unit: e.target.value })}
                          className="w-full h-[42px] px-3.5 bg-[#E3F2FD]/40 border-2 border-[#90CAF9] rounded-xl text-sm focus:border-[#2196F3] focus:outline-none"
                        />
                        <p className="text-[11px] text-[#0D47A1]/60 mt-1">Opsional jika sudah tertulis di baris Judul Unit pada file.</p>
                      </div>
                      <div>
                        <label className="block text-xs font-bold text-[#0D47A1] mb-1.5">File Template (CSV / Excel .xlsx)</label>
                        <input
                          key={unitTemplateInputKey}
                          type="file"
                          accept=".xlsx,.csv,.txt"
                          onChange={(e) => setUnitForm({ ...unitForm, template: e.target.files?.[0] || null })}
                          className="w-full h-[42px] px-3 py-2 bg-[#E3F2FD]/40 border-2 border-[#90CAF9] rounded-xl text-xs file:mr-3 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:bg-[#2196F3] file:text-white file:font-bold cursor-pointer"
                        />
                        <p className="text-[11px] text-[#0D47A1]/60 mt-1">Format: .xlsx, .csv, atau .txt (maks. 5 MB).</p>
                      </div>
                    </div>

                    <div className="flex justify-end">
                      <button
                        type="submit"
                        disabled={unitSubmitting}
                        className="px-5 py-2.5 rounded-xl bg-[#2196F3] hover:bg-[#0D47A1] disabled:opacity-60 text-white text-xs font-bold cursor-pointer"
                      >
                        {unitSubmitting ? 'Menyimpan...' : '+ Simpan Unit Kompetensi'}
                      </button>
                    </div>
                  </form>
                )}

                <div className="bg-white rounded-2xl border-2 border-[#90CAF9] overflow-hidden">
                  <div className="px-6 py-4 border-b-2 border-[#E3F2FD] flex items-center justify-between">
                    <div>
                      <h2 className="text-base font-extrabold">Daftar Unit Kompetensi ({(selectedSkkniDetail.units || []).length})</h2>
                      <p className="text-xs text-[#0D47A1]/70">Klik unit kompetensi untuk membuka halaman Elemen Kompetensi (EK) &amp; Kriteria Unjuk Kerja (KUK).</p>
                    </div>
                  </div>
                  <table className="w-full text-sm text-left">
                    <thead className="bg-[#90CAF9]/35">
                      <tr>
                        <th className="p-4">Kode Unit</th>
                        <th className="p-4">Judul Unit Kompetensi</th>
                        <th className="p-4 text-center">EK / KUK</th>
                        <th className="p-4 text-right">Aksi</th>
                      </tr>
                    </thead>
                    <tbody>
                      {(selectedSkkniDetail.units || []).length === 0 && (
                        <tr>
                          <td colSpan={4} className="p-8 text-center text-sm text-[#0D47A1]/65">
                            Belum ada Unit Kompetensi pada SKKNI ini. Tambahkan secara manual atau unggah template CSV/Excel di atas.
                          </td>
                        </tr>
                      )}
                      {(selectedSkkniDetail.units || []).map((u) => (
                        <tr
                          key={u.id_uk}
                          onClick={() => openUnitDetail(u.id_uk)}
                          className="border-t border-[#E3F2FD] hover:bg-[#E3F2FD]/45 cursor-pointer transition-colors"
                        >
                          <td className="p-4 font-mono font-bold text-[#2196F3] whitespace-nowrap">{u.kode_unit}</td>
                          <td className="p-4 font-bold">{u.nama_uk}</td>
                          <td className="p-4 text-center whitespace-nowrap">
                            <span className="px-2.5 py-1 rounded-lg bg-[#E3F2FD] text-xs font-bold">
                              {u.elemen_count ?? 0} EK • {u.kriteria_count ?? 0} KUK
                            </span>
                          </td>
                          <td className="p-4 text-right space-x-2 whitespace-nowrap" onClick={(e) => e.stopPropagation()}>
                            <button
                              onClick={() => openUnitDetail(u.id_uk)}
                              className="px-3 py-1.5 rounded-lg bg-[#2196F3] hover:bg-[#0D47A1] text-white text-xs font-bold cursor-pointer"
                            >
                              EK &amp; KUK →
                            </button>
                            {hasCap('manage-skkni') && (
                              <>
                                <button
                                  onClick={() => { setEditingUnit({ ...u }); setModal('edit-unit'); }}
                                  className="px-3 py-1.5 rounded-lg bg-white border border-[#90CAF9] hover:bg-[#E3F2FD] text-xs font-bold cursor-pointer"
                                >
                                  Edit
                                </button>
                                <button
                                  onClick={() => handleDeleteUnitKompetensi(u.id_uk)}
                                  className="px-3 py-1.5 rounded-lg bg-[#0D47A1] text-white text-xs font-bold cursor-pointer"
                                >
                                  Hapus
                                </button>
                              </>
                            )}
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </motion.div>
            )}

            {/* ==================== UNIT KOMPETENSI DETAIL (EK & KUK) ==================== */}
            {page === 'unit-detail' && selectedUnitDetail && (
              <motion.div key="unit-detail" initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -10 }} className="space-y-6">
                <div className="bg-white p-6 rounded-2xl border-2 border-[#90CAF9] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                  <div>
                    <div className="flex flex-wrap items-center gap-2">
                      <span className="text-xs font-mono font-bold px-2.5 py-1 rounded-lg bg-[#E3F2FD] text-[#2196F3]">
                        {selectedUnitDetail.kode_unit}
                      </span>
                      {selectedUnitDetail.skkni && (
                        <span className="text-xs font-bold px-2.5 py-1 rounded-lg bg-[#90CAF9]/35 text-[#0D47A1]">
                          SKKNI {selectedUnitDetail.skkni.nomor_skkni}
                        </span>
                      )}
                    </div>
                    <h1 className="text-2xl font-extrabold mt-2">{selectedUnitDetail.nama_uk}</h1>
                    <p className="text-xs text-[#0D47A1]/70 mt-1">
                      Daftar Elemen Kompetensi (EK) dan Kriteria Unjuk Kerja (KUK)
                    </p>
                  </div>
                  <div className="flex flex-wrap gap-2 shrink-0">
                    {hasCap('manage-skkni') && !editingElemenMode && (
                      <button
                        onClick={startEditElemen}
                        className="px-4 py-2.5 rounded-xl bg-[#2196F3] hover:bg-[#0D47A1] text-white text-xs font-bold cursor-pointer"
                      >
                        + Kelola / Edit EK &amp; KUK
                      </button>
                    )}
                    <button
                      onClick={() => selectedUnitDetail.id_skkni ? openSkkniDetail(selectedUnitDetail.id_skkni) : setPage('skknis')}
                      className="px-4 py-2.5 rounded-xl bg-white border-2 border-[#90CAF9] hover:bg-[#E3F2FD] text-xs font-bold cursor-pointer"
                    >
                      ← Kembali ke Detail SKKNI
                    </button>
                  </div>
                </div>

                {!editingElemenMode ? (
                  <div className="bg-white rounded-2xl border-2 border-[#90CAF9] overflow-hidden">
                    <div className="px-6 py-4 border-b-2 border-[#E3F2FD] flex items-center justify-between">
                      <h2 className="text-base font-extrabold">
                        Tabel Elemen Kompetensi &amp; Kriteria Unjuk Kerja ({(selectedUnitDetail.elemen_kompetensis || []).length} Elemen)
                      </h2>
                    </div>
                    <table className="w-full text-sm text-left">
                      <thead className="bg-[#90CAF9]/35">
                        <tr>
                          <th className="p-4 w-16">No</th>
                          <th className="p-4 w-1/3">Elemen Kompetensi (EK)</th>
                          <th className="p-4 w-20">No KUK</th>
                          <th className="p-4">Kriteria Unjuk Kerja (KUK)</th>
                        </tr>
                      </thead>
                      <tbody>
                        {(selectedUnitDetail.elemen_kompetensis || []).length === 0 && (
                          <tr>
                            <td colSpan={4} className="p-8 text-center text-sm text-[#0D47A1]/65">
                              Belum ada Elemen Kompetensi &amp; Kriteria Unjuk Kerja pada unit ini.
                              {hasCap('manage-skkni') && ' Klik "+ Kelola / Edit EK & KUK" untuk menambahkan.'}
                            </td>
                          </tr>
                        )}
                        {(selectedUnitDetail.elemen_kompetensis || []).map((ek, ekIdx) => {
                          const kuks = ek.kriteria_kerjas || [];
                          if (kuks.length === 0) {
                            return (
                              <tr key={ek.id_elemen || ekIdx} className="border-t border-[#E3F2FD]">
                                <td className="p-4 font-bold text-[#2196F3] align-top">{ek.urutan || ekIdx + 1}</td>
                                <td className="p-4 font-bold align-top">{ek.nama_elemen}</td>
                                <td className="p-4 text-[#0D47A1]/50 align-top">-</td>
                                <td className="p-4 text-[#0D47A1]/50 italic align-top">Belum ada KUK</td>
                              </tr>
                            );
                          }
                          return kuks.map((kuk, kIdx) => (
                            <tr key={kuk.id_kriteria || `${ekIdx}-${kIdx}`} className="border-t border-[#E3F2FD] hover:bg-[#E3F2FD]/30">
                              {kIdx === 0 && (
                                <>
                                  <td rowSpan={kuks.length} className="p-4 font-bold text-[#2196F3] align-top border-r border-[#E3F2FD]">
                                    {ek.urutan || ekIdx + 1}
                                  </td>
                                  <td rowSpan={kuks.length} className="p-4 font-bold align-top border-r border-[#E3F2FD]">
                                    {ek.nama_elemen}
                                  </td>
                                </>
                              )}
                              <td className="p-4 font-mono font-bold text-[#2196F3] align-top">
                                {ek.urutan || ekIdx + 1}.{kuk.urutan || kIdx + 1}
                              </td>
                              <td className="p-4 align-top">{kuk.deskripsi}</td>
                            </tr>
                          ));
                        })}
                      </tbody>
                    </table>
                  </div>
                ) : (
                  <form onSubmit={handleSaveElemenKompetensi} className="bg-white p-6 rounded-2xl border-2 border-[#90CAF9] space-y-5">
                    <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b-2 border-[#E3F2FD] pb-4">
                      <div>
                        <h2 className="text-lg font-extrabold">Editor Elemen Kompetensi &amp; Kriteria Unjuk Kerja</h2>
                        <p className="text-xs text-[#0D47A1]/70">Tambahkan atau ubah Elemen Kompetensi beserta daftar KUK di bawahnya.</p>
                      </div>
                      <button
                        type="button"
                        onClick={() =>
                          setElemenDraft([
                            ...elemenDraft,
                            { nama_elemen: '', urutan: elemenDraft.length + 1, kriteria: [{ deskripsi: '', urutan: 1 }] },
                          ])
                        }
                        className="px-3.5 py-2 rounded-xl bg-[#E3F2FD] hover:bg-[#90CAF9] text-xs font-bold text-[#0D47A1] cursor-pointer"
                      >
                        + Tambah Elemen Kompetensi
                      </button>
                    </div>

                    <div className="space-y-4">
                      {elemenDraft.map((ek, ekIdx) => (
                        <div key={ekIdx} className="p-5 rounded-2xl border-2 border-[#90CAF9] bg-[#E3F2FD]/30 space-y-3">
                          <div className="flex flex-col sm:flex-row gap-3 items-start sm:items-center">
                            <div className="w-20">
                              <label className="block text-[11px] font-bold mb-1">No. EK</label>
                              <input
                                type="number"
                                min="1"
                                value={ek.urutan}
                                onChange={(e) => {
                                  const next = [...elemenDraft];
                                  next[ekIdx].urutan = e.target.value;
                                  setElemenDraft(next);
                                }}
                                className="w-full h-[38px] px-3 bg-white border border-[#90CAF9] rounded-lg text-sm font-bold"
                              />
                            </div>
                            <div className="flex-1 w-full">
                              <label className="block text-[11px] font-bold mb-1">Nama Elemen Kompetensi</label>
                              <input
                                type="text"
                                required
                                placeholder="Contoh: Mengidentifikasi struktur data yang dibutuhkan"
                                value={ek.nama_elemen}
                                onChange={(e) => {
                                  const next = [...elemenDraft];
                                  next[ekIdx].nama_elemen = e.target.value;
                                  setElemenDraft(next);
                                }}
                                className="w-full h-[38px] px-3 bg-white border border-[#90CAF9] rounded-lg text-sm font-semibold"
                              />
                            </div>
                            <button
                              type="button"
                              onClick={() => setElemenDraft(elemenDraft.filter((_, i) => i !== ekIdx))}
                              className="px-3 py-2 rounded-lg bg-[#0D47A1] text-white text-xs font-bold cursor-pointer sm:mt-5"
                            >
                              Hapus EK
                            </button>
                          </div>

                          <div className="pl-4 border-l-2 border-[#2196F3] space-y-2">
                            <div className="flex items-center justify-between">
                              <span className="text-xs font-bold text-[#2196F3]">Kriteria Unjuk Kerja (KUK)</span>
                              <button
                                type="button"
                                onClick={() => {
                                  const next = [...elemenDraft];
                                  next[ekIdx].kriteria = [
                                    ...(next[ekIdx].kriteria || []),
                                    { deskripsi: '', urutan: (next[ekIdx].kriteria?.length || 0) + 1 },
                                  ];
                                  setElemenDraft(next);
                                }}
                                className="px-2.5 py-1 rounded-lg bg-white border border-[#90CAF9] hover:bg-[#E3F2FD] text-xs font-bold cursor-pointer"
                              >
                                + Tambah KUK
                              </button>
                            </div>

                            {(ek.kriteria || []).map((kuk, kIdx) => (
                              <div key={kIdx} className="flex gap-2 items-center">
                                <input
                                  type="number"
                                  min="1"
                                  value={kuk.urutan}
                                  onChange={(e) => {
                                    const next = [...elemenDraft];
                                    next[ekIdx].kriteria[kIdx].urutan = e.target.value;
                                    setElemenDraft(next);
                                  }}
                                  className="w-16 h-[36px] px-2.5 bg-white border border-[#90CAF9] rounded-lg text-xs font-bold"
                                />
                                <input
                                  type="text"
                                  required
                                  placeholder="Deskripsi Kriteria Unjuk Kerja..."
                                  value={kuk.deskripsi}
                                  onChange={(e) => {
                                    const next = [...elemenDraft];
                                    next[ekIdx].kriteria[kIdx].deskripsi = e.target.value;
                                    setElemenDraft(next);
                                  }}
                                  className="flex-1 h-[36px] px-3 bg-white border border-[#90CAF9] rounded-lg text-xs"
                                />
                                <button
                                  type="button"
                                  onClick={() => {
                                    const next = [...elemenDraft];
                                    next[ekIdx].kriteria = next[ekIdx].kriteria.filter((_, i) => i !== kIdx);
                                    setElemenDraft(next);
                                  }}
                                  className="px-2.5 py-1.5 rounded-lg bg-white border border-[#90CAF9] text-xs font-bold text-[#0D47A1] cursor-pointer"
                                >
                                  ✕
                                </button>
                              </div>
                            ))}
                          </div>
                        </div>
                      ))}
                    </div>

                    <div className="flex justify-end gap-2.5 pt-2">
                      <button
                        type="button"
                        onClick={() => setEditingElemenMode(false)}
                        className="px-4 py-2.5 rounded-xl bg-white border-2 border-[#90CAF9] text-xs font-bold cursor-pointer"
                      >
                        Batal
                      </button>
                      <button
                        type="submit"
                        disabled={unitSubmitting}
                        className="px-5 py-2.5 rounded-xl bg-[#2196F3] hover:bg-[#0D47A1] disabled:opacity-60 text-white text-xs font-bold cursor-pointer"
                      >
                        {unitSubmitting ? 'Menyimpan...' : 'Simpan Semua EK & KUK'}
                      </button>
                    </div>
                  </form>
                )}
              </motion.div>
            )}

            {/* ==================== KELOLA PELATIHAN (Mirrors pelatihans/index.blade.php) ==================== */}
            {page === 'pelatihans' && (
              <motion.div key="pelatihans" initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -10 }} className="space-y-6">
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                  <div>
                    <h1 className="text-2xl font-extrabold">Program Pelatihan</h1>
                    <p className="text-sm text-[#0D47A1]/70">Pilih pelatihan untuk membuka Workspace (Kurikulum, Jadwal, Bahan, Siswa, Penilaian).</p>
                  </div>
                  {hasCap('create-pelatihan') && (
                    <button onClick={() => setModal('add-pelatihan')} className="px-4 py-2.5 rounded-xl bg-[#2196F3] hover:bg-[#0D47A1] text-white text-xs font-bold cursor-pointer">
                      + Buat Pelatihan Baru
                    </button>
                  )}
                </div>

                <div className="grid md:grid-cols-2 gap-5">
                  {filteredPelatihans.map((p) => (
                    <div key={p.id_pelatihan} className="bg-white p-6 rounded-2xl border-2 border-[#90CAF9] flex flex-col justify-between gap-4">
                      <div>
                        <div className="flex justify-between items-center gap-2">
                          <span className="text-xs font-mono font-bold text-[#2196F3]">{p.kode_pelatihan}</span>
                          {hasCap('update-status-pelatihan') ? (
                            <select value={p.status} onChange={(e) => handleStatusChange(p.id_pelatihan, e.target.value)} className="px-3 py-1 rounded-full text-xs font-bold bg-[#E3F2FD] border border-[#90CAF9]">
                              <option value="Draft">Draft</option>
                              <option value="Berjalan">Berjalan</option>
                              <option value="Selesai">Selesai</option>
                            </select>
                          ) : (
                            <span className="px-3 py-1 rounded-full text-xs font-bold bg-[#E3F2FD]">{p.status}</span>
                          )}
                        </div>
                        <h3 className="text-xl font-bold mt-2">{p.nama_pelatihan}</h3>
                        <p className="text-sm text-[#0D47A1]/75 mt-1">{p.nama_kejuruan || '-'} • PJ: {p.penanggung_jawab || '-'}</p>
                        <div className="mt-3 flex flex-wrap gap-2 text-xs font-bold">
                          <span className="px-3 py-1 rounded-lg bg-[#E3F2FD]">{p.kurikulum_count} Kurikulum</span>
                          <span className="px-3 py-1 rounded-lg bg-[#E3F2FD]">{p.jadwal_count} Jadwal</span>
                          <span className="px-3 py-1 rounded-lg bg-[#E3F2FD]">{p.siswa_count} Siswa</span>
                          <span className="px-3 py-1 rounded-lg bg-[#E3F2FD]">{p.bahan_count} Bahan</span>
                        </div>
                      </div>
                      <button onClick={() => openPelatihanDetail(p.id_pelatihan)} className="w-full py-2.5 rounded-xl bg-[#2196F3] hover:bg-[#0D47A1] text-white text-sm font-bold cursor-pointer">
                        Buka Detail Pelatihan →
                      </button>
                    </div>
                  ))}
                </div>
              </motion.div>
            )}

            {/* ==================== DETAIL PELATIHAN / WORKSPACE (Mirrors pelatihans/show.blade.php) ==================== */}
            {page === 'pelatihan-detail' && workspace && (
              <motion.div key="pelatihan-detail" initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -10 }} className="space-y-6">
                <div className="bg-white p-6 rounded-2xl border-2 border-[#90CAF9] flex flex-wrap items-center justify-between gap-4">
                  <div>
                    <span className="text-xs font-mono font-bold text-[#2196F3]">{workspace.pelatihan.kode_pelatihan} • {workspace.pelatihan.status}</span>
                    <h1 className="text-2xl font-extrabold mt-1">{workspace.pelatihan.nama_pelatihan}</h1>
                    <p className="text-sm text-[#0D47A1]/75 mt-1">
                      Kejuruan: {workspace.pelatihan.nama_kejuruan || '-'} • PJ: {workspace.pelatihan.penanggung_jawab || '-'} • Kasi PS: {workspace.pelatihan.kasi_nama || '-'} • KA UPT: {workspace.pelatihan.kepala_upt_nama || '-'}
                    </p>
                  </div>
                  <button onClick={() => setPage('pelatihans')} className="px-4 py-2 rounded-xl bg-[#E3F2FD] text-xs font-bold cursor-pointer">
                    ← Daftar Pelatihan
                  </button>
                </div>

                {/* Exact SIMPEL Workspace Tabs */}
                <div className="flex flex-wrap gap-2 bg-white p-2 rounded-2xl border-2 border-[#90CAF9]">
                  {[
                    ['kurikulum', 'Kurikulum'],
                    ['jadwal', 'Jadwal'],
                    ['presensi', 'Presensi'],
                    ['laporan', 'Laporan Mengajar'],
                    ['barang', 'Bahan Pelatihan'],
                    ['siswa', 'Siswa & Penilaian'],
                    ['sertifikat', 'Sertifikat'],
                    ['penugasan', 'Penugasan & Identitas'],
                  ].map(([id, label]) => (
                    <button
                      key={id}
                      onClick={() => setWsTab(id)}
                      className={`px-4 py-2 rounded-xl text-xs font-bold cursor-pointer ${wsTab === id ? 'bg-[#2196F3] text-white' : 'text-[#0D47A1] hover:bg-[#E3F2FD]'}`}
                    >
                      {label}
                    </button>
                  ))}
                </div>

                {wsTab === 'kurikulum' && (
                  <div className="bg-white p-6 rounded-2xl border-2 border-[#90CAF9] space-y-4">
                    <div className="flex justify-between items-center">
                      <h2 className="text-lg font-bold">Struktur Kurikulum ({workspace.kurikulum.length})</h2>
                      {hasCap('manage-kurikulum') && (
                        <button onClick={() => setModal('add-kurikulum')} className="px-4 py-2 rounded-xl bg-[#2196F3] text-white text-xs font-bold cursor-pointer">
                          + Tambah Kurikulum
                        </button>
                      )}
                    </div>
                    <table className="w-full text-sm text-left">
                      <thead className="bg-[#90CAF9]/35">
                        <tr>
                          <th className="p-3.5">Kode</th>
                          <th className="p-3.5">Unit Kompetensi / Materi</th>
                          <th className="p-3.5">Instruktur</th>
                          <th className="p-3.5 text-center">JP (T / P / Total)</th>
                        </tr>
                      </thead>
                      <tbody>
                        {workspace.kurikulum.map((k) => (
                          <tr key={k.id_kurikulum} className="border-t border-[#E3F2FD]">
                            <td className="p-3.5 font-mono text-[#2196F3] font-bold">{k.kode_unit || k.kode_materi || '-'}</td>
                            <td className="p-3.5 font-bold">{k.nama_uk || k.nama_materi}</td>
                            <td className="p-3.5">{k.nama_instruktur || '-'}</td>
                            <td className="p-3.5 text-center font-mono">{k.teori_jam} / {k.praktek_jam} / <b>{k.total_jam}</b></td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                )}

                {wsTab === 'jadwal' && (
                  <div className="bg-white p-6 rounded-2xl border-2 border-[#90CAF9] space-y-4">
                    <div className="flex justify-between items-center">
                      <h2 className="text-lg font-bold">Jadwal Pembelajaran ({workspace.jadwal.length})</h2>
                      {hasCap('set-jadwal') && (
                        <button onClick={() => setModal('add-jadwal')} className="px-4 py-2 rounded-xl bg-[#2196F3] text-white text-xs font-bold cursor-pointer">
                          + Tambah Jadwal
                        </button>
                      )}
                    </div>
                    <table className="w-full text-sm text-left">
                      <thead className="bg-[#90CAF9]/35">
                        <tr>
                          <th className="p-3.5">Tanggal</th>
                          <th className="p-3.5">Slot JP</th>
                          <th className="p-3.5">Topik</th>
                          <th className="p-3.5">Instruktur</th>
                          <th className="p-3.5">Ruangan</th>
                        </tr>
                      </thead>
                      <tbody>
                        {workspace.jadwal.map((j) => (
                          <tr key={j.id_jadwal} className="border-t border-[#E3F2FD]">
                            <td className="p-3.5 font-mono text-[#2196F3]">{j.tanggal?.slice(0, 10)}</td>
                            <td className="p-3.5 font-bold">JP {j.jp_mulai} - {j.jp_selesai}</td>
                            <td className="p-3.5">{j.topik || '-'}</td>
                            <td className="p-3.5">{j.instruktur_nama || '-'}</td>
                            <td className="p-3.5">{j.ruangan || '-'}</td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                )}

                {wsTab === 'laporan' && (
                  <div className="bg-white p-6 rounded-2xl border-2 border-[#90CAF9] space-y-4">
                    <h2 className="text-lg font-bold">Laporan Mengajar Instruktur</h2>
                    {workspace.kurikulum.map((k) => (
                      <div key={k.id_kurikulum} className="p-4 rounded-xl bg-[#E3F2FD]/60 space-y-2">
                        <div className="font-bold text-sm">{k.kode_unit || k.kode_materi} — {k.nama_uk || k.nama_materi}</div>
                        <textarea
                          rows={3}
                          disabled={!hasCap('laporan-mengajar')}
                          className="w-full bg-white border border-[#90CAF9] rounded-xl p-3 text-sm"
                          placeholder="Uraian laporan mengajar..."
                          value={laporanText[k.id_kurikulum] ?? ''}
                          onChange={(e) => setLaporanText({ ...laporanText, [k.id_kurikulum]: e.target.value })}
                        />
                        {hasCap('laporan-mengajar') && (
                          <button onClick={() => handleSaveLaporan(k.id_kurikulum)} className="px-4 py-2 rounded-xl bg-[#2196F3] text-white text-xs font-bold cursor-pointer">
                            Simpan Laporan Mengajar
                          </button>
                        )}
                      </div>
                    ))}
                  </div>
                )}

                {wsTab === 'barang' && (
                  <div className="bg-white p-6 rounded-2xl border-2 border-[#90CAF9] space-y-4">
                    <div className="flex justify-between items-center">
                      <h2 className="text-lg font-bold">Penggunaan Bahan Pelatihan ({workspace.bahan.length})</h2>
                      {hasCap('manage-bahan') && (
                        <button onClick={() => setModal('add-bahan')} className="px-4 py-2 rounded-xl bg-[#2196F3] text-white text-xs font-bold cursor-pointer">
                          + Tambah Bahan
                        </button>
                      )}
                    </div>
                    <table className="w-full text-sm text-left">
                      <thead className="bg-[#90CAF9]/35">
                        <tr>
                          <th className="p-3.5">Nama Bahan</th>
                          <th className="p-3.5">Jumlah</th>
                          <th className="p-3.5">Satuan</th>
                          <th className="p-3.5">Spesifikasi</th>
                        </tr>
                      </thead>
                      <tbody>
                        {workspace.bahan.map((b) => (
                          <tr key={b.id_bahan} className="border-t border-[#E3F2FD]">
                            <td className="p-3.5 font-bold">{b.nama_bahan_baku}</td>
                            <td className="p-3.5 font-mono text-[#2196F3] font-bold">{b.jumlah_pakai}</td>
                            <td className="p-3.5">{b.satuan}</td>
                            <td className="p-3.5">{b.spesifikasi || '-'}</td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                )}

                {wsTab === 'siswa' && (
                  <div className="space-y-6">
                    <div className="bg-white p-6 rounded-2xl border-2 border-[#90CAF9] space-y-4">
                      <div className="flex justify-between items-center">
                        <h2 className="text-lg font-bold">Daftar Siswa ({workspace.siswa.length})</h2>
                        {hasCap('add-siswa') && (
                          <button onClick={() => setModal('add-siswa')} className="px-4 py-2 rounded-xl bg-[#2196F3] text-white text-xs font-bold cursor-pointer">
                            + Tambah Siswa
                          </button>
                        )}
                      </div>
                      <table className="w-full text-sm text-left">
                        <thead className="bg-[#90CAF9]/35">
                          <tr>
                            <th className="p-3.5">No. Induk</th>
                            <th className="p-3.5">Nama</th>
                            <th className="p-3.5">Instansi Asal</th>
                            <th className="p-3.5">Telepon</th>
                          </tr>
                        </thead>
                        <tbody>
                          {workspace.siswa.map((s) => (
                            <tr key={s.id_siswa} className="border-t border-[#E3F2FD]">
                              <td className="p-3.5 font-mono text-[#2196F3]">{s.nomor_induk || '-'}</td>
                              <td className="p-3.5 font-bold">{s.nama}</td>
                              <td className="p-3.5">{s.instansi_asal || '-'}</td>
                              <td className="p-3.5">{s.telepon || '-'}</td>
                            </tr>
                          ))}
                        </tbody>
                      </table>
                    </div>

                    {/* Penilaian KUK per Unit & Elemen */}
                    <div className="bg-white p-6 rounded-2xl border-2 border-[#90CAF9] space-y-4">
                      <h2 className="text-lg font-bold">Penilaian KUK per Elemen (Max 3 Kesempatan)</h2>
                      <div className="grid md:grid-cols-3 gap-3 bg-[#E3F2FD] p-4 rounded-xl">
                        <select
                          className="bg-white border border-[#90CAF9] rounded-xl px-3 py-2 text-sm font-semibold"
                          value={gradeSiswaId}
                          onChange={(e) => {
                            setGradeSiswaId(e.target.value);
                            loadPenilaianKuk(workspace.pelatihan.id_pelatihan, gradeKurikulumId, e.target.value);
                          }}
                        >
                          <option value="">1. Pilih Siswa...</option>
                          {workspace.siswa.map((s) => (<option key={s.id_siswa} value={s.id_siswa}>{s.nama}</option>))}
                        </select>
                        <select
                          className="bg-white border border-[#90CAF9] rounded-xl px-3 py-2 text-sm font-semibold md:col-span-2"
                          value={gradeKurikulumId}
                          onChange={(e) => {
                            setGradeKurikulumId(e.target.value);
                            loadPenilaianKuk(workspace.pelatihan.id_pelatihan, e.target.value, gradeSiswaId);
                          }}
                        >
                          <option value="">2. Pilih Unit Kompetensi...</option>
                          {workspace.kurikulum.filter((k) => k.id_uk).map((k) => (
                            <option key={k.id_kurikulum} value={k.id_kurikulum}>{k.kode_unit} — {k.nama_uk}</option>
                          ))}
                        </select>
                      </div>

                      {kukElemens.length > 0 && (
                        <div className="space-y-4">
                          <div className="flex flex-wrap gap-2">
                            {kukElemens.map((el, idx) => (
                              <button
                                key={el.id_elemen}
                                onClick={() => setActiveElemenIdx(idx)}
                                className={`px-3.5 py-2 rounded-xl text-xs font-bold cursor-pointer ${activeElemenIdx === idx ? 'bg-[#2196F3] text-white' : 'bg-[#E3F2FD]'}`}
                              >
                                Elemen {idx + 1}: {el.nama_elemen}
                              </button>
                            ))}
                          </div>
                          {kukElemens[activeElemenIdx] && (
                            <div className="border-2 border-[#90CAF9] rounded-2xl overflow-hidden">
                              <table className="w-full text-sm text-left">
                                <thead className="bg-[#90CAF9]/35">
                                  <tr>
                                    <th className="p-3.5">Kriteria Unjuk Kerja (KUK)</th>
                                    <th className="p-3.5 text-center">Kesempatan 1</th>
                                    <th className="p-3.5 text-center">Kesempatan 2</th>
                                    <th className="p-3.5 text-center">Kesempatan 3</th>
                                  </tr>
                                </thead>
                                <tbody>
                                  {kukElemens[activeElemenIdx].kriterias.map((kk, kIdx) => (
                                    <tr key={kk.id_kriteria} className="border-t border-[#E3F2FD]">
                                      <td className="p-3.5">
                                        <span className="font-mono font-bold text-[#2196F3] mr-2">{activeElemenIdx + 1}.{kIdx + 1}</span>
                                        {kk.deskripsi}
                                      </td>
                                      {['percobaan_1', 'percobaan_2', 'percobaan_3'].map((field) => (
                                        <td key={field} className="p-3.5 text-center">
                                          <select
                                            disabled={!hasCap('grade-siswa')}
                                            value={kk[field] || ''}
                                            onChange={(e) => saveKukAttempt(kk.id_kriteria, field, e.target.value)}
                                            className="border border-[#90CAF9] rounded-lg px-2.5 py-1 text-xs font-bold bg-[#E3F2FD]"
                                          >
                                            <option value="">-</option>
                                            <option value="K">K</option>
                                            <option value="BK">BK</option>
                                          </select>
                                        </td>
                                      ))}
                                    </tr>
                                  ))}
                                </tbody>
                              </table>
                            </div>
                          )}
                        </div>
                      )}
                    </div>
                  </div>
                )}

                {wsTab === 'penugasan' && (
                  <div className="grid md:grid-cols-2 gap-5">
                    {hasCap('edit-pelatihan-detail') && (
                      <form onSubmit={handleSavePjDetail} className="bg-white p-6 rounded-2xl border-2 border-[#90CAF9] space-y-3">
                        <h3 className="font-bold text-base">Edit Detail &amp; Set Kasi / KA UPT (PJ)</h3>
                        <input className="w-full border-2 border-[#90CAF9] rounded-xl px-3.5 py-2 text-sm" placeholder="Nama Pelatihan" value={pjDetail.nama_pelatihan} onChange={(e) => setPjDetail({ ...pjDetail, nama_pelatihan: e.target.value })} />
                        <select className="w-full border-2 border-[#90CAF9] rounded-xl px-3.5 py-2 text-sm" value={pjDetail.id_kasi_ps} onChange={(e) => setPjDetail({ ...pjDetail, id_kasi_ps: e.target.value })}>
                          <option value="">Pilih Kasi PS...</option>
                          {users.map((u) => (<option key={u.id_user} value={u.id_user}>{u.nama_lengkap} ({u.role})</option>))}
                        </select>
                        <select className="w-full border-2 border-[#90CAF9] rounded-xl px-3.5 py-2 text-sm" value={pjDetail.id_kepala_upt} onChange={(e) => setPjDetail({ ...pjDetail, id_kepala_upt: e.target.value })}>
                          <option value="">Pilih Kepala UPT...</option>
                          {users.map((u) => (<option key={u.id_user} value={u.id_user}>{u.nama_lengkap} ({u.role})</option>))}
                        </select>
                        <button className="px-4 py-2.5 rounded-xl bg-[#2196F3] text-white text-sm font-bold cursor-pointer">Simpan Detail</button>
                      </form>
                    )}

                    {(hasCap('assign-pj') || hasCap('assign-tim')) && (
                      <div className="bg-white p-6 rounded-2xl border-2 border-[#90CAF9] space-y-3">
                        <h3 className="font-bold text-base">Penunjukan {hasCap('assign-pj') ? 'PJ (oleh Kajur)' : 'Tim (oleh PJ)'}</h3>
                        <select className="w-full border-2 border-[#90CAF9] rounded-xl px-3.5 py-2 text-sm" value={assignUserId} onChange={(e) => setAssignUserId(e.target.value)}>
                          <option value="">Pilih User Instruktur...</option>
                          {users.filter((u) => u.role === 'Instruktur').map((u) => (<option key={u.id_user} value={u.id_user}>{u.nama_lengkap}</option>))}
                        </select>
                        {hasCap('assign-pj') && (
                          <button onClick={() => handleAssignSubRole('pj')} className="px-4 py-2.5 rounded-xl bg-[#2196F3] text-white text-sm font-bold cursor-pointer">Tunjuk sebagai PJ</button>
                        )}
                        {hasCap('assign-tim') && (
                          <button onClick={() => handleAssignSubRole('tim')} className="px-4 py-2.5 rounded-xl bg-[#2196F3] text-white text-sm font-bold cursor-pointer">Tunjuk sebagai Tim</button>
                        )}
                      </div>
                    )}

                  <div className="md:col-span-2 bg-white p-6 rounded-2xl border-2 border-[#90CAF9] space-y-2">
                      <h3 className="font-bold text-base">Daftar Penugasan Pelatihan Ini</h3>
                      {workspace.penugasan.map((pg) => (
                        <div key={pg.id} className="p-3 rounded-xl bg-[#E3F2FD]/60 flex justify-between text-sm">
                          <span className="font-bold">{pg.user_nama}</span>
                          <span className="uppercase font-mono text-[#2196F3] font-bold">{pg.sub_role} ({pg.status})</span>
                        </div>
                      ))}
                    </div>
                  </div>
                )}

                {wsTab === 'presensi' && (
                  <div className="bg-white p-6 rounded-2xl border-2 border-[#90CAF9] space-y-5">
                    <h2 className="text-lg font-bold">Presensi Peserta ({presensiList.length})</h2>
                    <form onSubmit={handleSavePresensi} className="grid md:grid-cols-5 gap-3 bg-[#E3F2FD] p-4 rounded-xl items-end">
                      <select required className="bg-white border border-[#90CAF9] rounded-xl px-3 py-2 text-sm" value={presensiForm.id_jadwal} onChange={(e) => setPresensiForm({ ...presensiForm, id_jadwal: e.target.value })}>
                        <option value="">Pilih Sesi Jadwal...</option>
                        {workspace.jadwal.map((j) => (<option key={j.id_jadwal} value={j.id_jadwal}>{j.tanggal?.slice(0, 10)} (JP {j.jp_mulai}-{j.jp_selesai})</option>))}
                      </select>
                      <select required className="bg-white border border-[#90CAF9] rounded-xl px-3 py-2 text-sm" value={presensiForm.id_siswa} onChange={(e) => setPresensiForm({ ...presensiForm, id_siswa: e.target.value })}>
                        <option value="">Pilih Siswa...</option>
                        {workspace.siswa.map((s) => (<option key={s.id_siswa} value={s.id_siswa}>{s.nama}</option>))}
                      </select>
                      <select className="bg-white border border-[#90CAF9] rounded-xl px-3 py-2 text-sm" value={presensiForm.status} onChange={(e) => setPresensiForm({ ...presensiForm, status: e.target.value })}>
                        <option value="Hadir">Hadir</option>
                        <option value="Izin">Izin</option>
                        <option value="Sakit">Sakit</option>
                        <option value="Alpha">Alpha</option>
                      </select>
                      <input className="bg-white border border-[#90CAF9] rounded-xl px-3 py-2 text-sm" placeholder="Keterangan (opsional)" value={presensiForm.keterangan} onChange={(e) => setPresensiForm({ ...presensiForm, keterangan: e.target.value })} />
                      <button className="bg-[#2196F3] text-white py-2.5 rounded-xl text-xs font-bold cursor-pointer">Catat Presensi</button>
                    </form>
                    <table className="w-full text-sm text-left">
                      <thead className="bg-[#90CAF9]/35">
                        <tr>
                          <th className="p-3.5">Tanggal &amp; JP</th>
                          <th className="p-3.5">Nama Siswa</th>
                          <th className="p-3.5">Status</th>
                          <th className="p-3.5">Keterangan</th>
                        </tr>
                      </thead>
                      <tbody>
                        {presensiList.map((pr) => (
                          <tr key={pr.id} className="border-t border-[#E3F2FD]">
                            <td className="p-3.5 font-mono text-xs">{pr.tanggal?.slice(0, 10)} JP {pr.jp_mulai}-{pr.jp_selesai}</td>
                            <td className="p-3.5 font-bold">{pr.nama_siswa}</td>
                            <td className="p-3.5"><span className="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#E3F2FD]">{pr.status}</span></td>
                            <td className="p-3.5 text-xs">{pr.keterangan || '-'}</td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                )}

                {wsTab === 'sertifikat' && (
                  <div className="bg-white p-6 rounded-2xl border-2 border-[#90CAF9] space-y-5">
                    <h2 className="text-lg font-bold">Sertifikat Pelatihan ({sertifikatList.length})</h2>
                    <form onSubmit={handleIssueSertifikat} className="flex flex-wrap gap-3 bg-[#E3F2FD] p-4 rounded-xl items-center">
                      <select required className="flex-1 min-w-[220px] bg-white border border-[#90CAF9] rounded-xl px-3 py-2 text-sm" value={sertifikatSiswaId} onChange={(e) => setSertifikatSiswaId(e.target.value)}>
                        <option value="">Pilih Siswa untuk Terbitkan Sertifikat...</option>
                        {workspace.siswa.map((s) => (<option key={s.id_siswa} value={s.id_siswa}>{s.nama} ({s.nomor_induk || '-'})</option>))}
                      </select>
                      <button className="px-5 py-2.5 rounded-xl bg-[#2196F3] text-white text-xs font-bold cursor-pointer">+ Terbitkan Sertifikat</button>
                    </form>
                    <table className="w-full text-sm text-left">
                      <thead className="bg-[#90CAF9]/35">
                        <tr>
                          <th className="p-3.5">Nomor Sertifikat</th>
                          <th className="p-3.5">Nama Siswa</th>
                          <th className="p-3.5">Tanggal Terbit</th>
                          <th className="p-3.5">Status</th>
                          <th className="p-3.5 text-right">Aksi</th>
                        </tr>
                      </thead>
                      <tbody>
                        {sertifikatList.map((sr) => (
                          <tr key={sr.id} className="border-t border-[#E3F2FD]">
                            <td className="p-3.5 font-mono font-bold text-[#2196F3]">{sr.nomor_sertifikat}</td>
                            <td className="p-3.5 font-bold">{sr.nama_siswa}</td>
                            <td className="p-3.5">{sr.tanggal_terbit}</td>
                            <td className="p-3.5"><span className="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#E3F2FD]">{sr.status}</span></td>
                            <td className="p-3.5 text-right">
                              {sr.status === 'terbit' && (
                                <button onClick={() => handleRevokeSertifikat(sr.id)} className="px-3 py-1 rounded-lg bg-[#0D47A1] text-white text-xs font-bold cursor-pointer">
                                  Cabut
                                </button>
                              )}
                            </td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                )}
              </motion.div>
            )}

            {/* ==================== PENDAFTARAN PESERTA ==================== */}
            {page === 'pendaftaran' && (
              <motion.div key="pendaftaran" initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -10 }} className="space-y-6">
                <div>
                  <h1 className="text-2xl font-extrabold">Pendaftaran Peserta Pelatihan</h1>
                  <p className="text-sm text-[#0D47A1]/70">Verifikasi pendaftar dari Portal Publik. Jika diterima, peserta otomatis masuk ke daftar siswa pelatihan.</p>
                </div>
                <div className="bg-white rounded-2xl border-2 border-[#90CAF9] overflow-hidden">
                  <table className="w-full text-sm text-left">
                    <thead className="bg-[#90CAF9]/35">
                      <tr>
                        <th className="p-4">Nama &amp; NIK</th>
                        <th className="p-4">Kejuruan / Pelatihan</th>
                        <th className="p-4">Biodata &amp; Kontak</th>
                        <th className="p-4">Selfie</th>
                        <th className="p-4">Status</th>
                        <th className="p-4 text-right">Aksi</th>
                      </tr>
                    </thead>
                    <tbody>
                      {pendaftaranList.map((pd) => (
                        <tr key={pd.id} className="border-t border-[#E3F2FD]">
                          <td className="p-4">
                            <div className="font-bold">{pd.nama}</div>
                            <div className="text-xs font-mono text-[#2196F3]">{pd.nik || '-'}</div>
                          </td>
                          <td className="p-4">
                            <div className="font-bold">{pd.nama_kejuruan || '-'}</div>
                            <div className="text-xs text-[#0D47A1]/70">{pd.nama_pelatihan || '-'}</div>
                          </td>
                          <td className="p-4 text-xs">
                            <div>{pd.tempat_lahir || '-'}, {pd.tanggal_lahir || '-'} ({pd.jenis_kelamin || '-'})</div>
                            <div>{pd.telepon || '-'} • {pd.pendidikan_terakhir || '-'}</div>
                          </td>
                          <td className="p-4">
                            {pd.foto_selfie ? (
                              <a href={`http://sistempelatihanyanglain.test${pd.foto_selfie}`} target="_blank" rel="noreferrer" className="text-xs font-bold text-[#2196F3] underline">
                                Lihat Selfie
                              </a>
                            ) : '-'}
                          </td>
                          <td className="p-4"><span className="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#E3F2FD]">{pd.status}</span></td>
                          <td className="p-4 text-right space-x-2">
                            {pd.status === 'menunggu' && (
                              <>
                                <button onClick={() => handleUpdatePendaftaranStatus(pd.id, 'diterima')} className="px-3 py-1.5 rounded-lg bg-[#2196F3] text-white text-xs font-bold cursor-pointer">Terima</button>
                                <button onClick={() => handleUpdatePendaftaranStatus(pd.id, 'ditolak')} className="px-3 py-1.5 rounded-lg bg-[#0D47A1] text-white text-xs font-bold cursor-pointer">Tolak</button>
                              </>
                            )}
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </motion.div>
            )}

            {/* ==================== ANALITIK & LAPORAN (PYTHON FASTAPI) ==================== */}
            {page === 'analytics' && (
              <motion.div key="analytics" initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -10 }} className="space-y-6">
                <div>
                  <h1 className="text-2xl font-extrabold">Analitik &amp; Laporan Statistik Periodik (Python Service)</h1>
                  <p className="text-sm text-[#0D47A1]/70">Data mentah database diolah oleh FastAPI + Pandas + Matplotlib/Plotly.</p>
                </div>
                {analyticsError && (
                  <div className="p-4 rounded-2xl bg-white border-2 border-[#2196F3] text-sm font-semibold">{analyticsError}</div>
                )}
                {analyticsReport && (
                  <div className="space-y-6">
                    <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
                      {Object.entries(analyticsReport.ringkasan || {}).map(([k, v]) => (
                        <div key={k} className="bg-white p-5 rounded-2xl border-2 border-[#90CAF9]">
                          <div className="text-xs font-bold uppercase text-[#2196F3]">{k.replace(/_/g, ' ')}</div>
                          <div className="text-3xl font-extrabold mt-1">{v}</div>
                        </div>
                      ))}
                    </div>
                    <div className="bg-white p-6 rounded-2xl border-2 border-[#90CAF9] space-y-3">
                      <h2 className="font-bold text-lg">Grafik Pelatihan per Status (Matplotlib)</h2>
                      <img src={`${ANALYTICS_BASE}/analytics/charts/pelatihan.png`} alt="Grafik Pelatihan" className="max-w-xl rounded-xl border border-[#90CAF9]" />
                    </div>
                  </div>
                )}
              </motion.div>
            )}

            {/* ==================== KELOLA AKUN USER (Mirrors users/index.blade.php) ==================== */}
            {page === 'users' && (
              <motion.div key="users" initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -10 }} className="space-y-6">
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                  <div>
                    <span className="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#2196F3] text-white uppercase tracking-wide">
                      Khusus Super Admin
                    </span>
                    <h1 className="text-2xl font-extrabold mt-1">Manajemen Pengguna &amp; Penugasan Role</h1>
                    <p className="text-sm text-[#0D47A1]/70">Tabel hanya menampilkan akun aktif; gunakan filter Akun Nonaktif untuk mengaktifkan kembali.</p>
                  </div>
                  {hasCap('manage-users') && (
                    <button onClick={() => setModal('add-user')} className="px-4 py-2.5 rounded-xl bg-[#2196F3] hover:bg-[#0D47A1] text-white text-xs font-bold cursor-pointer shrink-0">
                      + Tambah User Baru
                    </button>
                  )}
                </div>

                <div className="bg-white rounded-2xl border-2 border-[#90CAF9] overflow-hidden">
                  <div className="px-6 py-4 border-b-2 border-[#E3F2FD] grid sm:grid-cols-3 gap-3">
                    <input
                      className="bg-[#E3F2FD]/50 border-2 border-[#90CAF9] rounded-xl px-4 py-2 text-sm"
                      placeholder="Cari nama atau username..."
                      value={userSearch}
                      onChange={(e) => setUserSearch(e.target.value)}
                    />
                    <select
                      className="bg-[#E3F2FD]/50 border-2 border-[#90CAF9] rounded-xl px-4 py-2 text-sm"
                      value={userFilterRole}
                      onChange={(e) => setUserFilterRole(e.target.value)}
                    >
                      <option value="">-- Semua Role Utama --</option>
                      <option value="Super Admin">Super Admin</option>
                      <option value="Instruktur">Instruktur</option>
                      <option value="Manajemen">Manajemen (View Only)</option>
                    </select>
                    <select
                      className="bg-[#E3F2FD]/50 border-2 border-[#90CAF9] rounded-xl px-4 py-2 text-sm"
                      value={userFilterStatus}
                      onChange={(e) => setUserFilterStatus(e.target.value)}
                    >
                      <option value="aktif">Akun Aktif</option>
                      <option value="nonaktif">Akun Nonaktif</option>
                    </select>
                  </div>

                  <table className="w-full text-sm text-left">
                    <thead className="bg-[#90CAF9]/35">
                      <tr>
                        <th className="p-4">Nama &amp; Akun</th>
                        <th className="p-4">Role Utama</th>
                        <th className="p-4">Status</th>
                        <th className="p-4 text-right">Aksi</th>
                      </tr>
                    </thead>
                    <tbody>
                      {filteredUsers.map((u) => (
                        <tr key={u.id_user} className="border-t border-[#E3F2FD]">
                          <td className="p-4">
                            <div className="font-bold text-base">{u.nama_lengkap}</div>
                            <div className="text-xs text-[#0D47A1]/70">Username: <span className="font-mono font-bold text-[#2196F3]">{u.username}</span></div>
                          </td>
                          <td className="p-4">
                            <span className="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#E3F2FD]">{u.role}</span>
                          </td>
                          <td className="p-4">
                            <span className={`px-3 py-1 rounded-full text-xs font-bold ${u.status_aktif ? 'bg-[#2196F3] text-white' : 'bg-[#0D47A1] text-white'}`}>
                              {u.status_aktif ? 'Aktif' : 'Nonaktif'}
                            </span>
                          </td>
                          <td className="p-4 text-right space-x-2">
                            {hasCap('manage-users') && u.status_aktif && (
                              <>
                                <button onClick={() => { setEditingUser({ ...u, password: '' }); setModal('edit-user'); }} className="px-3 py-1.5 rounded-lg bg-[#E3F2FD] hover:bg-[#90CAF9] text-xs font-bold cursor-pointer">
                                  Edit
                                </button>
                                {u.role !== 'Super Admin' && (
                                  <button onClick={() => handleDeactivateUser(u.id_user)} className="px-3 py-1.5 rounded-lg bg-[#0D47A1] text-white text-xs font-bold cursor-pointer">
                                    Nonaktifkan
                                  </button>
                                )}
                              </>
                            )}
                            {hasCap('manage-users') && !u.status_aktif && (
                              <button onClick={() => handleActivateUser(u.id_user)} className="px-3 py-1.5 rounded-lg bg-[#2196F3] text-white text-xs font-bold cursor-pointer">
                                Aktifkan
                              </button>
                            )}
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </motion.div>
            )}
          </AnimatePresence>
        </main>
      </div>

      {/* Modal Dialog (Persis SIMPEL UI/UX dengan Palet Flat Design) */}
      <AnimatePresence>
        {modal && (
          <motion.div
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            className="fixed inset-0 z-50 overflow-y-auto bg-[#0D47A1]/45 backdrop-blur-[2px] flex items-center justify-center p-4"
            onClick={() => setModal(null)}
          >
            <motion.div
              initial={{ opacity: 0, scale: 0.98 }}
              animate={{ opacity: 1, scale: 1 }}
              exit={{ opacity: 0, scale: 0.98 }}
              onClick={(e) => e.stopPropagation()}
              className={`bg-white rounded-2xl ${modal === 'add-pelatihan' ? 'max-w-2xl' : 'max-w-lg'} w-full max-h-[90vh] flex flex-col overflow-hidden border-2 border-[#90CAF9]`}
            >
              {/* Modal Header */}
              <div className="px-6 py-4 border-b border-[#90CAF9]/50 bg-[#E3F2FD]/50 flex items-center justify-between gap-4 shrink-0">
                <h3 className="text-base font-bold tracking-tight text-[#0D47A1]">
                  {modal === 'add-user' && 'Tambah Akun Pengguna Baru'}
                  {modal === 'edit-user' && 'Edit Akun Pengguna'}
                  {modal === 'add-kejuruan' && 'Tambah Kejuruan Baru'}
                  {(modal === 'add-skkni' || modal === 'edit-skkni') && (editingSkkni ? 'Edit SKKNI' : 'Tambah SKKNI')}
                  {modal === 'edit-unit' && 'Edit Unit Kompetensi'}
                  {modal === 'add-pelatihan' && 'Buat Program Pelatihan Baru'}
                  {modal === 'add-kurikulum' && 'Tambah Kurikulum'}
                  {modal === 'add-jadwal' && 'Tambah Jadwal Pembelajaran'}
                  {modal === 'add-bahan' && 'Tambah Bahan Pelatihan'}
                  {modal === 'add-siswa' && 'Tambah Siswa Baru'}
                </h3>
                <button
                  onClick={() => setModal(null)}
                  type="button"
                  className="w-8 h-8 rounded-lg text-[#0D47A1]/70 hover:text-[#0D47A1] hover:bg-[#90CAF9]/40 inline-flex items-center justify-center shrink-0 cursor-pointer"
                  aria-label="Tutup modal"
                >
                  <svg className="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                    <path d="M18 6 6 18M6 6l12 12" />
                  </svg>
                </button>
              </div>

              {/* ==================== EDIT UNIT KOMPETENSI ==================== */}
              {modal === 'edit-unit' && editingUnit && (
                <form onSubmit={handleUpdateUnitKompetensi} className="flex flex-col flex-1 min-h-0 overflow-hidden">
                  <div className="p-6 space-y-4 overflow-y-auto flex-1">
                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                        Kode Unit <span className="text-rose-600">*</span>
                      </label>
                      <input
                        type="text"
                        required
                        value={editingUnit.kode_unit}
                        onChange={(e) => setEditingUnit({ ...editingUnit, kode_unit: e.target.value })}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] font-mono text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      />
                    </div>
                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                        Judul Unit Kompetensi <span className="text-rose-600">*</span>
                      </label>
                      <input
                        type="text"
                        required
                        value={editingUnit.nama_uk}
                        onChange={(e) => setEditingUnit({ ...editingUnit, nama_uk: e.target.value })}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      />
                    </div>
                  </div>
                  <div className="bg-[#E3F2FD]/50 border-t border-[#90CAF9]/50 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                    <button onClick={() => { setEditingUnit(null); setModal(null); }} type="button" className="h-[38px] px-4 bg-white border border-[#90CAF9] rounded-lg hover:bg-[#E3F2FD] text-xs font-semibold text-[#0D47A1] cursor-pointer">
                      Batal
                    </button>
                    <button type="submit" className="h-[38px] px-4 bg-[#2196F3] hover:bg-[#0D47A1] text-white text-xs font-semibold rounded-lg cursor-pointer">
                      Simpan Unit
                    </button>
                  </div>
                </form>
              )}

              {/* ==================== TAMBAH AKUN PENGGUNA BARU ==================== */}
              {modal === 'add-user' && (
                <form
                  onSubmit={(e) => {
                    e.preventDefault();
                    fetch(`${API_BASE}/internal/users`, {
                      method: 'POST',
                      headers: authHeaders,
                      body: JSON.stringify({
                        ...newUser,
                        username: newUser.nama_lengkap,
                        kejuruan_id: newUser.kejuruan_id ? Number(newUser.kejuruan_id) : null,
                      }),
                    })
                      .then(async (r) => ({ ok: r.ok, data: await r.json() }))
                      .then(({ ok, data }) => {
                        showNotice(data.message || 'Selesai');
                        if (ok) {
                          setNewUser({ nama_lengkap: '', username: '', password: '', role: 'Super Admin', kejuruan_id: '', status_aktif: true });
                          setModal(null);
                          fetchUsersList();
                        }
                      });
                  }}
                  className="flex flex-col flex-1 min-h-0 overflow-hidden"
                >
                  <div className="p-6 space-y-4 overflow-y-auto flex-1">
                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                        Nama Lengkap <span className="text-rose-600">*</span>
                      </label>
                      <input
                        type="text"
                        required
                        placeholder="Contoh: Budi Santoso"
                        value={newUser.nama_lengkap}
                        onChange={(e) => setNewUser({ ...newUser, nama_lengkap: e.target.value })}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      />
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                      <div>
                        <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">Username (untuk login)</label>
                        <div className="h-[42px] px-3.5 border border-[#90CAF9]/70 rounded-lg bg-[#E3F2FD]/50 text-[13px] font-semibold text-[#0D47A1] flex items-center truncate">
                          {newUser.nama_lengkap || 'Mengikuti Nama Lengkap'}
                        </div>
                        <p className="text-[11px] text-[#0D47A1]/65 mt-1">
                          Username sama persis dengan Nama Lengkap; boleh memakai spasi.
                        </p>
                      </div>
                      <div>
                        <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                          Kata Sandi <span className="text-rose-600">*</span>
                        </label>
                        <input
                          type="password"
                          required
                          placeholder="Minimal 6 karakter"
                          value={newUser.password}
                          onChange={(e) => setNewUser({ ...newUser, password: e.target.value })}
                          className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                        />
                      </div>
                    </div>

                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                        Role Utama <span className="text-rose-600">*</span>
                      </label>
                      <select
                        required
                        value={newUser.role}
                        onChange={(e) => setNewUser({ ...newUser, role: e.target.value })}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg bg-white text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      >
                        <option value="Super Admin">Super Admin</option>
                        <option value="Instruktur">Instruktur</option>
                        <option value="Manajemen">Manajemen (View Only)</option>
                      </select>
                      <p className="text-[11px] text-[#0D47A1]/65 mt-1">
                        Sub role tidak dipilih di sini; sub role mengikuti penugasan yang diberikan.
                      </p>
                    </div>

                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">Kejuruan (Opsional)</label>
                      <select
                        value={newUser.kejuruan_id}
                        onChange={(e) => setNewUser({ ...newUser, kejuruan_id: e.target.value })}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg bg-white text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      >
                        <option value="">-- Tanpa Kejuruan --</option>
                        {kejuruans.map((k) => (
                          <option key={k.id_kejuruan} value={k.id_kejuruan}>{k.nama_kejuruan}</option>
                        ))}
                      </select>
                    </div>

                    <p className="text-[11px] text-[#0D47A1]/65">
                      Password hanya dapat diatur/diubah oleh Super Admin. Tidak ada fitur lupa password.
                    </p>

                    <div className="flex items-center gap-2 pt-1">
                      <input
                        type="checkbox"
                        id="is_active_add"
                        checked={newUser.status_aktif}
                        onChange={(e) => setNewUser({ ...newUser, status_aktif: e.target.checked })}
                        className="w-4 h-4 rounded border-[#90CAF9] accent-[#2196F3]"
                      />
                      <label htmlFor="is_active_add" className="text-[13px] text-[#0D47A1] font-medium">
                        Akun langsung aktif
                      </label>
                    </div>
                  </div>

                  <div className="bg-[#E3F2FD]/50 border-t border-[#90CAF9]/50 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                    <button onClick={() => setModal(null)} type="button" className="h-[38px] px-4 bg-white border border-[#90CAF9] rounded-lg hover:bg-[#E3F2FD] text-xs font-semibold text-[#0D47A1] cursor-pointer">
                      Batal
                    </button>
                    <button type="submit" className="h-[38px] px-4 bg-[#2196F3] hover:bg-[#0D47A1] text-white text-xs font-semibold rounded-lg cursor-pointer">
                      Simpan User
                    </button>
                  </div>
                </form>
              )}

              {/* ==================== EDIT AKUN PENGGUNA ==================== */}
              {modal === 'edit-user' && editingUser && (
                <form onSubmit={handleUpdateUser} className="flex flex-col flex-1 min-h-0 overflow-hidden">
                  <div className="p-6 space-y-4 overflow-y-auto flex-1">
                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                        Nama Lengkap <span className="text-rose-600">*</span>
                      </label>
                      <input
                        type="text"
                        required
                        value={editingUser.nama_lengkap}
                        onChange={(e) => setEditingUser({ ...editingUser, nama_lengkap: e.target.value })}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      />
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                      <div>
                        <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">Username (untuk login)</label>
                        <input
                          type="text"
                          required
                          value={editingUser.username}
                          onChange={(e) => setEditingUser({ ...editingUser, username: e.target.value })}
                          className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                        />
                      </div>
                      <div>
                        <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">Kata Sandi Baru (Opsional)</label>
                        <input
                          type="password"
                          placeholder="Kosongkan jika tetap"
                          value={editingUser.password || ''}
                          onChange={(e) => setEditingUser({ ...editingUser, password: e.target.value })}
                          className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                        />
                      </div>
                    </div>

                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                        Role Utama <span className="text-rose-600">*</span>
                      </label>
                      <select
                        required
                        value={editingUser.role}
                        onChange={(e) => setEditingUser({ ...editingUser, role: e.target.value })}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg bg-white text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      >
                        <option value="Super Admin">Super Admin</option>
                        <option value="Instruktur">Instruktur</option>
                        <option value="Manajemen">Manajemen (View Only)</option>
                      </select>
                    </div>

                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">Kejuruan (Opsional)</label>
                      <select
                        value={editingUser.kejuruan_id || ''}
                        onChange={(e) => setEditingUser({ ...editingUser, kejuruan_id: e.target.value })}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg bg-white text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      >
                        <option value="">-- Tanpa Kejuruan --</option>
                        {kejuruans.map((k) => (
                          <option key={k.id_kejuruan} value={k.id_kejuruan}>{k.nama_kejuruan}</option>
                        ))}
                      </select>
                    </div>
                  </div>

                  <div className="bg-[#E3F2FD]/50 border-t border-[#90CAF9]/50 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                    <button onClick={() => setModal(null)} type="button" className="h-[38px] px-4 bg-white border border-[#90CAF9] rounded-lg hover:bg-[#E3F2FD] text-xs font-semibold text-[#0D47A1] cursor-pointer">
                      Batal
                    </button>
                    <button type="submit" className="h-[38px] px-4 bg-[#2196F3] hover:bg-[#0D47A1] text-white text-xs font-semibold rounded-lg cursor-pointer">
                      Simpan Perubahan
                    </button>
                  </div>
                </form>
              )}

              {/* ==================== TAMBAH KEJURUAN BARU ==================== */}
              {modal === 'add-kejuruan' && (
                <form onSubmit={handleCreateKejuruan} className="flex flex-col flex-1 min-h-0 overflow-hidden">
                  <div className="p-6 space-y-4 overflow-y-auto flex-1">
                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                      <div>
                        <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                          Kode Kejuruan <span className="text-rose-600">*</span>
                        </label>
                        <input
                          type="text"
                          required
                          placeholder="Contoh: TIK-01"
                          value={newKejuruan.kode_kejuruan}
                          onChange={(e) => setNewKejuruan({ ...newKejuruan, kode_kejuruan: e.target.value.toUpperCase() })}
                          className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] font-mono font-semibold uppercase text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                        />
                      </div>
                      <div className="sm:col-span-2">
                        <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                          Nama Kejuruan <span className="text-rose-600">*</span>
                        </label>
                        <input
                          type="text"
                          required
                          placeholder="Contoh: Teknologi Informasi dan Komunikasi"
                          value={newKejuruan.nama_kejuruan}
                          onChange={(e) => setNewKejuruan({ ...newKejuruan, nama_kejuruan: e.target.value })}
                          className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                        />
                      </div>
                    </div>

                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">Tunjuk Ketua Kejuruan</label>
                      <select
                        value={newKejuruan.id_ketua_kejuruan}
                        onChange={(e) => setNewKejuruan({ ...newKejuruan, id_ketua_kejuruan: e.target.value })}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg bg-white text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      >
                        <option value="">-- Pilih User Sebagai Ketua --</option>
                        {users.filter((u) => u.role === 'Instruktur').map((u) => (
                          <option key={u.id_user} value={u.id_user}>{u.nama_lengkap}</option>
                        ))}
                      </select>
                    </div>

                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">Deskripsi &amp; Ruang Lingkup</label>
                      <textarea
                        rows={3}
                        placeholder="Jelaskan ruang lingkup bidang keahlian kejuruan..."
                        value={newKejuruan.deskripsi || ''}
                        onChange={(e) => setNewKejuruan({ ...newKejuruan, deskripsi: e.target.value })}
                        className="w-full px-3.5 py-2.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      />
                    </div>
                  </div>

                  <div className="bg-[#E3F2FD]/50 border-t border-[#90CAF9]/50 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                    <button onClick={() => setModal(null)} type="button" className="h-[38px] px-4 bg-white border border-[#90CAF9] rounded-lg hover:bg-[#E3F2FD] text-xs font-semibold text-[#0D47A1] cursor-pointer">
                      Batal
                    </button>
                    <button type="submit" className="h-[38px] px-4 bg-[#2196F3] hover:bg-[#0D47A1] text-white text-xs font-semibold rounded-lg cursor-pointer">
                      Simpan Kejuruan
                    </button>
                  </div>
                </form>
              )}

              {/* ==================== TAMBAH / EDIT SKKNI ==================== */}
              {(modal === 'add-skkni' || modal === 'edit-skkni') && (
                <form onSubmit={handleSaveSkkni} className="flex flex-col flex-1 min-h-0 overflow-hidden">
                  <div className="p-6 space-y-4 overflow-y-auto flex-1">
                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                      <div className="sm:col-span-2">
                        <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                          Nomor Penetapan SKKNI <span className="text-rose-600">*</span>
                        </label>
                        <input
                          type="text"
                          required
                          placeholder="Contoh: KEP.123/MEN/V/2024"
                          value={editingSkkni ? editingSkkni.nomor_skkni : newSkkni.nomor_skkni}
                          onChange={(e) => editingSkkni ? setEditingSkkni({ ...editingSkkni, nomor_skkni: e.target.value }) : setNewSkkni({ ...newSkkni, nomor_skkni: e.target.value })}
                          className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] font-mono text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                        />
                      </div>
                      <div>
                        <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                          Tahun <span className="text-rose-600">*</span>
                        </label>
                        <input
                          type="number"
                          required
                          value={editingSkkni ? editingSkkni.tahun : newSkkni.tahun}
                          onChange={(e) => editingSkkni ? setEditingSkkni({ ...editingSkkni, tahun: e.target.value }) : setNewSkkni({ ...newSkkni, tahun: e.target.value })}
                          className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                        />
                      </div>
                    </div>

                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                        Tentang / Judul SKKNI <span className="text-rose-600">*</span>
                      </label>
                      <input
                        type="text"
                        required
                        placeholder="Contoh: Pengoperasian Komputer dan Jaringan Dasar"
                        value={editingSkkni ? editingSkkni.tentang : newSkkni.tentang}
                        onChange={(e) => editingSkkni ? setEditingSkkni({ ...editingSkkni, tentang: e.target.value }) : setNewSkkni({ ...newSkkni, tentang: e.target.value })}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      />
                    </div>

                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                        Bidang Kejuruan <span className="text-rose-600">*</span>
                      </label>
                      <select
                        required
                        value={editingSkkni ? editingSkkni.id_kejuruan : newSkkni.id_kejuruan}
                        onChange={(e) => editingSkkni ? setEditingSkkni({ ...editingSkkni, id_kejuruan: e.target.value }) : setNewSkkni({ ...newSkkni, id_kejuruan: e.target.value })}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg bg-white text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      >
                        <option value="">-- Pilih Kejuruan --</option>
                        {kejuruans.map((k) => (
                          <option key={k.id_kejuruan} value={k.id_kejuruan}>{k.nama_kejuruan}</option>
                        ))}
                      </select>
                    </div>

                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">Deskripsi</label>
                      <textarea
                        rows={3}
                        placeholder="Uraian singkat ruang lingkup standar kompetensi..."
                        value={editingSkkni ? (editingSkkni.deskripsi || '') : (newSkkni.deskripsi || '')}
                        onChange={(e) => editingSkkni ? setEditingSkkni({ ...editingSkkni, deskripsi: e.target.value }) : setNewSkkni({ ...newSkkni, deskripsi: e.target.value })}
                        className="w-full px-3.5 py-2.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      />
                    </div>
                  </div>

                  <div className="bg-[#E3F2FD]/50 border-t border-[#90CAF9]/50 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                    <button onClick={() => setModal(null)} type="button" className="h-[38px] px-4 bg-white border border-[#90CAF9] rounded-lg hover:bg-[#E3F2FD] text-xs font-semibold text-[#0D47A1] cursor-pointer">
                      Batal
                    </button>
                    <button type="submit" className="h-[38px] px-4 bg-[#2196F3] hover:bg-[#0D47A1] text-white text-xs font-semibold rounded-lg cursor-pointer">
                      {editingSkkni ? 'Simpan Perubahan' : 'Simpan SKKNI'}
                    </button>
                  </div>
                </form>
              )}

              {/* ==================== BUAT PROGRAM PELATIHAN BARU ==================== */}
              {modal === 'add-pelatihan' && (
                <form onSubmit={handleCreatePelatihan} className="flex flex-col flex-1 min-h-0 overflow-hidden">
                  <div className="p-6 space-y-4 overflow-y-auto flex-1">
                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                      <div className="sm:col-span-2">
                        <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                          Bidang Kejuruan <span className="text-rose-600">*</span>
                        </label>
                        <select
                          required
                          value={newPelatihan.id_kejuruan}
                          onChange={(e) => setNewPelatihan({ ...newPelatihan, id_kejuruan: e.target.value })}
                          className="w-full h-[42px] px-3.5 bg-white border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                        >
                          <option value="">-- Pilih Kejuruan --</option>
                          {kejuruans.map((k) => (
                            <option key={k.id_kejuruan} value={k.id_kejuruan}>{k.nama_kejuruan} ({k.kode_kejuruan})</option>
                          ))}
                        </select>
                      </div>
                      <div>
                        <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                          Kode Pelatihan <span className="text-rose-600">*</span>
                        </label>
                        <input
                          type="text"
                          required
                          placeholder="Contoh: PLT-2026-001"
                          value={newPelatihan.kode_pelatihan}
                          onChange={(e) => setNewPelatihan({ ...newPelatihan, kode_pelatihan: e.target.value.toUpperCase() })}
                          className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] font-mono uppercase text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                        />
                      </div>
                    </div>

                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                        Nama Lengkap Program Pelatihan <span className="text-rose-600">*</span>
                      </label>
                      <input
                        type="text"
                        required
                        placeholder="Contoh: Pelatihan Fullstack Web Developer Berbasis Laravel"
                        value={newPelatihan.nama_pelatihan}
                        onChange={(e) => setNewPelatihan({ ...newPelatihan, nama_pelatihan: e.target.value })}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      />
                    </div>

                    <div className="p-4 rounded-xl bg-[#E3F2FD]/60 border border-[#90CAF9]">
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1">Tunjuk Penanggung Jawab Pelatihan</label>
                      <p className="text-[11px] text-[#0D47A1]/65 mb-2.5">
                        Ketua Kejuruan menunjuk satu pengguna yang bertanggung jawab mengelola dan mengawal jalannya pelatihan.
                      </p>
                      <select
                        value={newPelatihan.id_penanggung_jawab || ''}
                        onChange={(e) => setNewPelatihan({ ...newPelatihan, id_penanggung_jawab: e.target.value })}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg bg-white text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      >
                        <option value="">-- Tunjuk Penanggung Jawab (Atau Tetapkan Nanti) --</option>
                        {users.filter((u) => u.role === 'Instruktur').map((u) => (
                          <option key={u.id_user} value={u.id_user}>{u.nama_lengkap}</option>
                        ))}
                      </select>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                      <div>
                        <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">Tanggal Mulai</label>
                        <input
                          type="date"
                          value={newPelatihan.tanggal_mulai || ''}
                          onChange={(e) => setNewPelatihan({ ...newPelatihan, tanggal_mulai: e.target.value })}
                          className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                        />
                      </div>
                      <div>
                        <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">Tanggal Selesai</label>
                        <input
                          type="date"
                          value={newPelatihan.tanggal_selesai || ''}
                          onChange={(e) => setNewPelatihan({ ...newPelatihan, tanggal_selesai: e.target.value })}
                          className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                        />
                      </div>
                      <div>
                        <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">Status Awal</label>
                        <select
                          value={newPelatihan.status}
                          onChange={(e) => setNewPelatihan({ ...newPelatihan, status: e.target.value })}
                          className="w-full h-[42px] px-3.5 bg-white border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                        >
                          <option value="Draft">Draf Persiapan</option>
                          <option value="Berjalan">Langsung Berjalan</option>
                        </select>
                      </div>
                    </div>

                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">Uraian &amp; Sasaran Pelatihan</label>
                      <textarea
                        rows={3}
                        placeholder="Jelaskan tujuan pelatihan, kriteria peserta, dan target capaian kompetensi..."
                        value={newPelatihan.deskripsi || ''}
                        onChange={(e) => setNewPelatihan({ ...newPelatihan, deskripsi: e.target.value })}
                        className="w-full px-3.5 py-2.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      />
                    </div>
                  </div>

                  <div className="bg-[#E3F2FD]/50 border-t border-[#90CAF9]/50 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                    <button onClick={() => setModal(null)} type="button" className="h-[38px] px-4 bg-white border border-[#90CAF9] rounded-lg hover:bg-[#E3F2FD] text-xs font-semibold text-[#0D47A1] cursor-pointer">
                      Batal
                    </button>
                    <button type="submit" className="h-[38px] px-4 bg-[#2196F3] hover:bg-[#0D47A1] text-white text-xs font-semibold rounded-lg cursor-pointer">
                      Buat Pelatihan &amp; Buka Workspace
                    </button>
                  </div>
                </form>
              )}

              {/* ==================== TAMBAH KURIKULUM ==================== */}
              {modal === 'add-kurikulum' && (
                <form onSubmit={handleAddKurikulum} className="flex flex-col flex-1 min-h-0 overflow-hidden">
                  <div className="p-6 space-y-4 overflow-y-auto flex-1">
                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">Rujukan SKKNI</label>
                      <select
                        value={selectedSkkniForKur}
                        onChange={(e) => setSelectedSkkniForKur(e.target.value)}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg bg-white text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      >
                        <option value="">-- Pilih SKKNI --</option>
                        {skknis.map((s) => (
                          <option key={s.id_skkni} value={s.id_skkni}>{s.nomor_skkni} — {s.tentang}</option>
                        ))}
                      </select>
                    </div>

                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">Unit Kompetensi (dari SKKNI)</label>
                      <select
                        value={newKurikulum.id_uk}
                        onChange={(e) => {
                          const uk = selectedSkkniObj?.units?.find((u) => String(u.id_uk) === e.target.value);
                          setNewKurikulum({ ...newKurikulum, id_uk: e.target.value, nama_materi: uk ? uk.nama_uk : newKurikulum.nama_materi, kode_materi: uk ? uk.kode_unit : newKurikulum.kode_materi });
                        }}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg bg-white text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      >
                        <option value="">-- Pilih Unit Kompetensi --</option>
                        {(selectedSkkniObj?.units || []).map((u) => (
                          <option key={u.id_uk} value={u.id_uk}>{u.kode_unit} — {u.nama_uk}</option>
                        ))}
                      </select>
                    </div>

                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                        Nama Materi / Unit <span className="text-rose-600">*</span>
                      </label>
                      <input
                        type="text"
                        required
                        placeholder="Nama materi pembelajaran"
                        value={newKurikulum.nama_materi}
                        onChange={(e) => setNewKurikulum({ ...newKurikulum, nama_materi: e.target.value })}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      />
                    </div>

                    <div className="grid grid-cols-2 gap-4">
                      <div>
                        <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">Jam Teori (JP)</label>
                        <input
                          type="number"
                          min="0"
                          value={newKurikulum.teori_jam}
                          onChange={(e) => setNewKurikulum({ ...newKurikulum, teori_jam: e.target.value })}
                          className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                        />
                      </div>
                      <div>
                        <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">Jam Praktek (JP)</label>
                        <input
                          type="number"
                          min="0"
                          value={newKurikulum.praktek_jam}
                          onChange={(e) => setNewKurikulum({ ...newKurikulum, praktek_jam: e.target.value })}
                          className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                        />
                      </div>
                    </div>

                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">Tunjuk Instruktur</label>
                      <select
                        value={newKurikulum.id_instruktur}
                        onChange={(e) => setNewKurikulum({ ...newKurikulum, id_instruktur: e.target.value })}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg bg-white text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      >
                        <option value="">-- Pilih Instruktur --</option>
                        {users.filter((u) => u.role === 'Instruktur').map((u) => (
                          <option key={u.id_user} value={u.id_user}>{u.nama_lengkap}</option>
                        ))}
                      </select>
                    </div>
                  </div>

                  <div className="bg-[#E3F2FD]/50 border-t border-[#90CAF9]/50 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                    <button onClick={() => setModal(null)} type="button" className="h-[38px] px-4 bg-white border border-[#90CAF9] rounded-lg hover:bg-[#E3F2FD] text-xs font-semibold text-[#0D47A1] cursor-pointer">
                      Batal
                    </button>
                    <button type="submit" className="h-[38px] px-4 bg-[#2196F3] hover:bg-[#0D47A1] text-white text-xs font-semibold rounded-lg cursor-pointer">
                      Simpan Kurikulum
                    </button>
                  </div>
                </form>
              )}

              {/* ==================== TAMBAH JADWAL ==================== */}
              {modal === 'add-jadwal' && (
                <form onSubmit={handleAddJadwal} className="flex flex-col flex-1 min-h-0 overflow-hidden">
                  <div className="p-6 space-y-4 overflow-y-auto flex-1">
                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                        Tanggal Pelaksanaan <span className="text-rose-600">*</span>
                      </label>
                      <input
                        type="date"
                        required
                        value={newJadwal.tanggal}
                        onChange={(e) => setNewJadwal({ ...newJadwal, tanggal: e.target.value })}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      />
                    </div>

                    <div className="grid grid-cols-2 gap-4">
                      <div>
                        <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                          JP Mulai <span className="text-rose-600">*</span>
                        </label>
                        <input
                          type="number"
                          min="1"
                          max="12"
                          required
                          value={newJadwal.jp_mulai}
                          onChange={(e) => setNewJadwal({ ...newJadwal, jp_mulai: e.target.value })}
                          className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                        />
                      </div>
                      <div>
                        <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                          JP Selesai <span className="text-rose-600">*</span>
                        </label>
                        <input
                          type="number"
                          min="1"
                          max="12"
                          required
                          value={newJadwal.jp_selesai}
                          onChange={(e) => setNewJadwal({ ...newJadwal, jp_selesai: e.target.value })}
                          className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                        />
                      </div>
                    </div>

                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                        Topik / Materi <span className="text-rose-600">*</span>
                      </label>
                      <input
                        type="text"
                        required
                        placeholder="Contoh: Pengenalan Konsep Dasar"
                        value={newJadwal.topik}
                        onChange={(e) => setNewJadwal({ ...newJadwal, topik: e.target.value })}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      />
                    </div>

                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">Tunjuk Instruktur</label>
                      <select
                        value={newJadwal.id_instruktur}
                        onChange={(e) => setNewJadwal({ ...newJadwal, id_instruktur: e.target.value })}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg bg-white text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      >
                        <option value="">-- Pilih Instruktur --</option>
                        {users.filter((u) => u.role === 'Instruktur').map((u) => (
                          <option key={u.id_user} value={u.id_user}>{u.nama_lengkap}</option>
                        ))}
                      </select>
                    </div>
                  </div>

                  <div className="bg-[#E3F2FD]/50 border-t border-[#90CAF9]/50 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                    <button onClick={() => setModal(null)} type="button" className="h-[38px] px-4 bg-white border border-[#90CAF9] rounded-lg hover:bg-[#E3F2FD] text-xs font-semibold text-[#0D47A1] cursor-pointer">
                      Batal
                    </button>
                    <button type="submit" className="h-[38px] px-4 bg-[#2196F3] hover:bg-[#0D47A1] text-white text-xs font-semibold rounded-lg cursor-pointer">
                      Simpan Jadwal
                    </button>
                  </div>
                </form>
              )}

              {/* ==================== TAMBAH BAHAN PELATIHAN ==================== */}
              {modal === 'add-bahan' && (
                <form onSubmit={handleAddBahan} className="flex flex-col flex-1 min-h-0 overflow-hidden">
                  <div className="p-6 space-y-4 overflow-y-auto flex-1">
                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                        Nama Bahan Baku <span className="text-rose-600">*</span>
                      </label>
                      <input
                        type="text"
                        required
                        placeholder="Contoh: Kabel UTP Cat6"
                        value={newBahan.nama_bahan_baku}
                        onChange={(e) => setNewBahan({ ...newBahan, nama_bahan_baku: e.target.value })}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      />
                    </div>

                    <div className="grid grid-cols-2 gap-4">
                      <div>
                        <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                          Jumlah Pakai <span className="text-rose-600">*</span>
                        </label>
                        <input
                          type="number"
                          min="1"
                          required
                          value={newBahan.jumlah_pakai}
                          onChange={(e) => setNewBahan({ ...newBahan, jumlah_pakai: e.target.value })}
                          className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                        />
                      </div>
                      <div>
                        <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">Satuan</label>
                        <input
                          type="text"
                          placeholder="pcs / unit / meter"
                          value={newBahan.satuan}
                          onChange={(e) => setNewBahan({ ...newBahan, satuan: e.target.value })}
                          className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                        />
                      </div>
                    </div>

                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">Spesifikasi</label>
                      <input
                        type="text"
                        placeholder="Keterangan / spesifikasi bahan"
                        value={newBahan.spesifikasi}
                        onChange={(e) => setNewBahan({ ...newBahan, spesifikasi: e.target.value })}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      />
                    </div>
                  </div>

                  <div className="bg-[#E3F2FD]/50 border-t border-[#90CAF9]/50 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                    <button onClick={() => setModal(null)} type="button" className="h-[38px] px-4 bg-white border border-[#90CAF9] rounded-lg hover:bg-[#E3F2FD] text-xs font-semibold text-[#0D47A1] cursor-pointer">
                      Batal
                    </button>
                    <button type="submit" className="h-[38px] px-4 bg-[#2196F3] hover:bg-[#0D47A1] text-white text-xs font-semibold rounded-lg cursor-pointer">
                      Simpan Bahan
                    </button>
                  </div>
                </form>
              )}

              {/* ==================== TAMBAH SISWA ==================== */}
              {modal === 'add-siswa' && workspace && (
                <form onSubmit={handleAddSiswa} className="flex flex-col flex-1 min-h-0 overflow-hidden">
                  <div className="p-6 space-y-4 overflow-y-auto flex-1">
                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">
                        Nama Lengkap Siswa <span className="text-rose-600">*</span>
                      </label>
                      <input
                        type="text"
                        required
                        placeholder="Contoh: Ahmad Fauzi"
                        value={newSiswa.nama}
                        onChange={(e) => setNewSiswa({ ...newSiswa, nama: e.target.value })}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      />
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                      <div>
                        <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">Nomor Induk</label>
                        <input
                          type="text"
                          placeholder="Contoh: 2026001"
                          value={newSiswa.nomor_induk}
                          onChange={(e) => setNewSiswa({ ...newSiswa, nomor_induk: e.target.value })}
                          className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                        />
                      </div>
                      <div>
                        <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">Telepon</label>
                        <input
                          type="text"
                          placeholder="08xxxxxxxxxx"
                          value={newSiswa.telepon}
                          onChange={(e) => setNewSiswa({ ...newSiswa, telepon: e.target.value })}
                          className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                        />
                      </div>
                    </div>

                    <div>
                      <label className="block text-[13px] font-semibold text-[#0D47A1] mb-1.5">Instansi Asal / Alamat</label>
                      <input
                        type="text"
                        placeholder="Asal instansi atau domisili peserta"
                        value={newSiswa.instansi_asal}
                        onChange={(e) => setNewSiswa({ ...newSiswa, instansi_asal: e.target.value })}
                        className="w-full h-[42px] px-3.5 border border-[#90CAF9] rounded-lg text-[13px] text-[#0D47A1] focus:border-[#2196F3] focus:outline-none"
                      />
                    </div>
                  </div>

                  <div className="bg-[#E3F2FD]/50 border-t border-[#90CAF9]/50 px-6 py-3.5 flex items-center justify-end gap-2.5 shrink-0">
                    <button onClick={() => setModal(null)} type="button" className="h-[38px] px-4 bg-white border border-[#90CAF9] rounded-lg hover:bg-[#E3F2FD] text-xs font-semibold text-[#0D47A1] cursor-pointer">
                      Batal
                    </button>
                    <button type="submit" className="h-[38px] px-4 bg-[#2196F3] hover:bg-[#0D47A1] text-white text-xs font-semibold rounded-lg cursor-pointer">
                      Simpan Siswa
                    </button>
                  </div>
                </form>
              )}
            </motion.div>
          </motion.div>
        )}
      </AnimatePresence>
    </div>
  );
}
