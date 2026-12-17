"""
JEC Biometrik - jembatan antara halaman web pendaftaran dan aplikasi verifikasi
biometrik BPJS (Frista dan Aplikasi Sidik Jari) pada komputer yang sama.

Berjalan sebagai server lokal (default http://127.0.0.1:5000). Web memanggil
endpoint-nya; program membuka aplikasi BPJS, login otomatis, dan mengisi nomor peserta.

Endpoint (kompatibel dengan versi sebelumnya):
    GET /run_exe?no_peserta=NOKA          buka Frista (wajah); NOKA = 13 digit BPJS atau 16 digit NIK
    GET /run_finger_exe?no_peserta=NOKA   buka aplikasi sidik jari
    GET /stop_exe                         tutup Frista
    GET /stop_finger_exe                  tutup aplikasi sidik jari
Tambahan:
    GET /status                           keadaan makro (idle/starting/logging_in/ready/error)
    GET /health                           cek program hidup
    GET /jendela?app=frista|finger        daftar jendela aplikasi (judul + teks), untuk menyelidiki
    GET /uji_login[?app=finger]           uji akun: buka aplikasi, login dengan config.json, laporkan hasilnya
"""
import array
import collections
import base64
import ctypes
import json
import logging
import os
import re
import subprocess
import sys
import threading
import time

import autoit
from flask import Flask, jsonify, request
from flask_cors import CORS

APP_NAME = "JEC Biometrik"
VERSION = "1.5.10"
CREATE_NO_WINDOW = 0x08000000


# --------------------------------------------------------------------------- #
# Konfigurasi
# --------------------------------------------------------------------------- #
def base_dir() -> str:
    """Folder tempat program berada (config.json dibaca dari sini, bukan dari folder kerja)."""
    if getattr(sys, "frozen", False):
        return os.path.dirname(sys.executable)
    return os.path.dirname(os.path.abspath(__file__))


DEFAULT_CONFIG = {
    "frista_path": r"C:\autobiometric\frista\frista.exe",
    "finger_path": r"C:\Program Files (x86)\BPJS Kesehatan\Aplikasi Sidik Jari BPJS Kesehatan\After.exe",
    "username": "",
    "password": "",
    "host": "127.0.0.1",
    "port": 5000,
    # Alamat web yang boleh memanggil program ini (selain localhost). Contoh: "https://anjungan.jec.local"
    "allowed_origins": [],
    # Judul jendela. Dicocokkan sebagai awalan, jadi tetap jalan walau nomor versi Frista berubah.
    "frista_login_title": "Login Frista",
    "frista_main_title": "Frista (Face Recognition BPJS Kesehatan)",
    "finger_title": "Aplikasi Registrasi Sidik Jari",
    "frista_noka_control": "TkChild2",
    "timeout_sec": 30,
    "key_delay_sec": 0.15,
    "finger_login_wait_sec": 3,
    "finger_send_noka": True,
    "finger_select_radio": True,                 # pilih radio "No. Kartu BPJS" / "Nomer Induk Kependudukan" sesuai panjang nomor
    "finger_radio_bpjs": "kartu|bpjs",           # pola (regex) nama radio untuk nomor BPJS 13 digit
    "finger_radio_nik": "induk|kependudukan|\\bnik\\b",  # pola (regex) nama radio untuk NIK 16 digit
    "block_input": True,
    # true = buka aplikasi dan cari jendelanya, tapi TIDAK mengetik apa pun (untuk uji).
    "dry_run": False,
    # Deteksi "verifikasi selesai": daftar pola regex (tidak peka huruf besar/kecil) yang dicari pada judul/teks
    # jendela aplikasi setelah siap. Kosong = tidak ada deteksi otomatis. Pola yang SUDAH ada saat aplikasi
    # siap diabaikan, jadi teks tetap di layar tidak dianggap tanda selesai.
    "frista_success_patterns": [],
    "finger_success_patterns": [],
    # true = catat setiap perubahan jendela aplikasi ke jec-biometrik.log (awalan [belajar]) untuk
    # menemukan pola yang tepat. Catatan bisa memuat data pasien: jangan dibagikan tanpa disamarkan.
    "learn": False,
    "verify_poll_sec": 1.0,
    # true = bila aplikasi (Frista / sidik jari) menutup sendiri setelah siap, dianggap verifikasi selesai.
    # Penutupan lewat tombol Tutup atau oleh program ini tidak dihitung. Aplikasi yang macet/ditutup paksa
    # oleh pihak lain tidak bisa dibedakan, jadi bila itu sering terjadi, ubah ke false.
    "detect_app_closed": True,
    # true = baca teks jendela aplikasi sidik jari (WPF) lewat UI Automation, untuk deteksi dan mode belajar.
    "finger_uia": True,
    # true = Frista: klik otomatis "Ambil Foto" (setelah wajah pas di kotak biru) lalu "Verifikasi Wajah".
    # Bila verifikasi gagal / wajah tidak dikenali, kembali ke pengambilan foto sampai berhasil.
    "frista_auto_click": True,
    "frista_photo_delay_sec": 3.0,        # jeda awal sebelum mulai memantau kotak biru
    "frista_require_blue": True,          # true = tunggu kotak biru (wajah pas); false = klik setelah jeda saja
    "frista_blue_min_pixels": 500,        # jumlah piksel biru murni minimal agar kotak dianggap ada
    "frista_photo_retry_sec": 4.0,        # jeda minimal antar klik "Ambil Foto"
    "frista_verif_wait_sec": 20.0,        # tunggu hasil sebelum "Verifikasi Wajah" diklik lagi
    "frista_auto_max_sec": 170,           # batas total (halaman anjungan membatasi 3 menit)
}


def load_config() -> dict:
    path = os.path.join(base_dir(), "config.json")
    cfg = dict(DEFAULT_CONFIG)
    if not os.path.exists(path):
        with open(path, "w", encoding="utf-8") as f:
            json.dump(DEFAULT_CONFIG, f, indent=4, ensure_ascii=False)
        print(f"[!] config.json belum ada. Contoh dibuat di: {path}\n"
              f"    Isi username dan password, lalu jalankan ulang.")
    else:
        with open(path, "r", encoding="utf-8-sig") as f:
            cfg.update(json.load(f))
    return cfg


CFG = load_config()

logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s %(levelname)s %(message)s",
    handlers=[
        logging.StreamHandler(sys.stdout),
        logging.FileHandler(os.path.join(base_dir(), "jec-biometrik.log"), encoding="utf-8"),
    ],
)
log = logging.getLogger("jec-biometrik")
logging.getLogger("werkzeug").setLevel(logging.ERROR)


# --------------------------------------------------------------------------- #
# Keadaan makro (satu makro pada satu waktu)
# --------------------------------------------------------------------------- #
_state_lock = threading.Lock()
_state = {"state": "idle", "app": None, "message": "", "since": time.time(), "verified": False, "fails": 0}
_run_lock = threading.Lock()
_prewarm_lock = threading.Lock()       # sedang menyiapkan Frista di latar
_prewarm_at = 0.0                     # waktu Frista siap di latar (0 = tidak ada)
PREWARM_TTL_SEC = 600                 # Frista yang disiapkan tapi tak terpakai ditutup setelah 10 menit


def set_state(state: str, app: str | None = None, message: str = "") -> None:
    with _state_lock:
        if app is not None or state == "idle":
            _state["app"] = app
        _state.update(state=state, message=message, since=time.time(), verified=False, fails=0)
    log.info("state=%s app=%s %s", state, _state["app"], message)


# --------------------------------------------------------------------------- #
# Alat bantu Windows
# --------------------------------------------------------------------------- #
class MacroError(Exception):
    pass


def kill_process(image: str) -> bool:
    r = subprocess.run(["taskkill", "/F", "/T", "/IM", image],
                       capture_output=True, creationflags=CREATE_NO_WINDOW)
    return r.returncode == 0


_input_blocked = threading.Event()
_input_watchdog: threading.Timer | None = None


def block_input(on: bool) -> None:
    """Kunci/lepas keyboard dan mouse. Selalu dilepas otomatis oleh pengaman waktu."""
    global _input_watchdog
    if not CFG["block_input"]:
        return
    try:
        ctypes.windll.user32.BlockInput(bool(on))
    except Exception:
        log.exception("BlockInput gagal")
        return
    if _input_watchdog:
        _input_watchdog.cancel()
        _input_watchdog = None
    if on:
        _input_blocked.set()
        _input_watchdog = threading.Timer(CFG["timeout_sec"] + 5, lambda: block_input(False))
        _input_watchdog.daemon = True
        _input_watchdog.start()
    else:
        _input_blocked.clear()


def title_spec(prefix: str) -> str:
    """Spesifikasi jendela AutoIt: judul diawali teks tertentu."""
    return "[REGEXPTITLE:^" + re.escape(prefix) + ".*]"


def wait_until(fn, timeout: float, step: float = 0.1) -> bool:
    end = time.time() + timeout
    while time.time() < end:
        try:
            if fn():
                return True
        except Exception:
            pass
        time.sleep(step)
    return False


def window_exists(spec: str) -> bool:
    return bool(autoit.win_exists(spec))


def control_exists(spec: str, control: str) -> bool:
    try:
        autoit.control_get_pos(spec, control)   # melempar kesalahan bila kontrol tidak ada
        return True
    except Exception:
        return False


def send_raw(spec: str, control: str, text: str) -> None:
    """Ketik teks apa adanya (karakter seperti ! + ^ { tidak ditafsirkan sebagai perintah)."""
    autoit.control_send(spec, control, text, 1)


def send_keys(spec: str, control: str, keys: str) -> None:
    """Kirim tombol khusus, mis. {TAB} atau {SPACE}."""
    autoit.control_send(spec, control, keys, 0)


def pause() -> None:
    time.sleep(CFG["key_delay_sec"])


def launch(path: str) -> None:
    if not os.path.isfile(path):
        raise MacroError(f"File aplikasi tidak ditemukan: {path}")
    subprocess.Popen([path], cwd=os.path.dirname(path))


# --------------------------------------------------------------------------- #
# Makro Frista (verifikasi wajah)
# --------------------------------------------------------------------------- #
def macro_frista(noka: str | None) -> None:
    T = CFG["timeout_sec"]
    login = title_spec(CFG["frista_login_title"])
    main = title_spec(CFG["frista_main_title"])

    global _prewarm_at
    set_state("starting", "frista", "Membuka Frista")
    # Frista yang sudah disiapkan di latar (lihat prewarm_frista) dipakai langsung: membuka Frista
    # memakan 6-25 detik, sedangkan pasien biasanya masih mengetik nomor pada saat itu.
    if _prewarm_lock.locked():
        wait_until(lambda: not _prewarm_lock.locked(), T, 0.2)
    if _prewarm_at and window_exists(login):
        log.info("Memakai Frista yang sudah disiapkan (%.0f dtk lalu).", time.time() - _prewarm_at)
    else:
        kill_process("frista.exe")
        launch(CFG["frista_path"])
    _prewarm_at = 0.0

    if not wait_until(lambda: window_exists(login), T):
        raise MacroError("Jendela login Frista tidak muncul.")
    if not wait_until(lambda: control_exists(login, "TkChild4") and control_exists(login, "TkChild3"), 10):
        raise MacroError("Kolom login Frista belum siap.")

    set_state("logging_in", "frista", "Login otomatis")
    if CFG["dry_run"]:
        log.info("[dry_run] jendela login ditemukan; tidak mengetik.")
        set_state("ready", "frista", "dry_run: tidak ada yang diketik")
        return

    autoit.win_activate(login)
    block_input(True)
    try:
        # Tk punya fokus sendiri: kolom username sudah terfokus saat jendela terbuka,
        # lalu {TAB} memindahkan fokus ke password (urutan yang sama dengan program lama).
        autoit.control_focus(login, "TkChild4")
        send_raw(login, "TkChild4", CFG["username"])       # kolom atas: username
        pause()
        send_keys(login, "TkChild4", "{TAB}")
        pause()
        send_raw(login, "TkChild3", CFG["password"])       # kolom bawah: password
        pause()
        # PENTING: pindahkan fokus Tk ke tombol Login dulu. Tanpa {TAB}, spasi berikutnya
        # masuk ke kolom password dan membuat password salah.
        send_keys(login, "TkChild3", "{TAB}")
        pause()
        send_keys(login, "Button1", "{SPACE}")             # tombol Login

        # Cadangan bila Login belum terpicu: klik tombol, lalu tekan Enter di kolom password.
        if not wait_until(lambda: window_exists(main), 5):
            log.info("Login belum terpicu; mencoba klik tombol Login.")
            autoit.control_click(login, "Button1")
            if not wait_until(lambda: window_exists(main), 4):
                log.info("Mencoba Enter di kolom password.")
                send_keys(login, "TkChild3", "{ENTER}")
        if not wait_until(lambda: window_exists(main), T):
            raise MacroError("Jendela utama Frista tidak muncul. Periksa username/password dan koneksi internet.")
        if noka:
            ctrl = CFG["frista_noka_control"]
            if not wait_until(lambda: control_exists(main, ctrl), 10):
                raise MacroError("Kolom nomor peserta di Frista belum siap.")
            autoit.win_activate(main)
            autoit.control_focus(main, ctrl)
            send_raw(main, ctrl, noka)
    finally:
        block_input(False)
    set_state("ready", "frista", "Nomor peserta terisi" if noka else "Login berhasil (uji akun)")
    if noka:
        watch_verification("frista")
        if CFG["frista_auto_click"] and not CFG["dry_run"]:
            auto_click_frista(_state["since"])


def frista_running() -> bool:
    r = subprocess.run(["tasklist", "/FI", "IMAGENAME eq frista.exe", "/NH"],
                       capture_output=True, text=True, creationflags=CREATE_NO_WINDOW)
    return "frista.exe" in r.stdout.lower()


def prewarm_frista() -> str:
    """Buka Frista sampai jendela login muncul lalu kecilkan (minimize), tanpa mengetik apa pun.

    Dipanggil halaman saat pasien masuk menu BPJS, sehingga saat pasien memilih verifikasi wajah,
    jendela login sudah siap. Tidak melakukan apa pun bila ada proses verifikasi, atau Frista sudah berjalan.
    """
    global _prewarm_at
    if _run_lock.locked():
        return "sibuk"
    if not _prewarm_lock.acquire(blocking=False):
        return "sedang disiapkan"
    try:
        login = title_spec(CFG["frista_login_title"])
        if _prewarm_at and window_exists(login):
            return "sudah siap"
        if frista_running():
            return "dilewati: Frista sudah berjalan"
        t0 = time.time()
        launch(CFG["frista_path"])
        if not wait_until(lambda: window_exists(login), CFG["timeout_sec"], 0.05):
            log.warning("prewarm: jendela login Frista tidak muncul.")
            kill_process("frista.exe")
            return "gagal"
        autoit.win_set_state(login, 6)                      # SW_MINIMIZE: jangan menutupi halaman anjungan
        wait_until(lambda: control_exists(login, "TkChild4") and control_exists(login, "TkChild3"), 10)
        _prewarm_at = time.time()
        log.info("prewarm: Frista siap di latar (%.1f dtk).", _prewarm_at - t0)
        stamp = _prewarm_at

        def jaga():
            """Frista kadang membuka lagi jendelanya sendiri (Tk selesai memuat, atau mengambil fokus).
            Selama disiapkan di latar, kecilkan lagi segera; tutup bila tak terpakai terlalu lama."""
            global _prewarm_at
            akhir = time.time() + PREWARM_TTL_SEC
            while _prewarm_at == stamp and time.time() < akhir:
                if _run_lock.locked():
                    return                                   # verifikasi dimulai: makro yang mengambil alih
                try:
                    if not window_exists(login):
                        _prewarm_at = 0.0                   # Frista ditutup pihak lain
                        return
                    if not (autoit.win_get_state(login) & 16):
                        autoit.win_set_state(login, 6)
                        log.info("prewarm: jendela Frista muncul sendiri, dikecilkan lagi.")
                except Exception:
                    pass
                time.sleep(0.3)
            if _prewarm_at == stamp and not _run_lock.locked():
                log.info("prewarm: tak terpakai %d dtk, Frista ditutup.", PREWARM_TTL_SEC)
                _prewarm_at = 0.0
                kill_process("frista.exe")
        threading.Thread(target=jaga, daemon=True).start()
        return "siap"
    except Exception as e:  # noqa: BLE001
        log.warning("prewarm gagal: %s", e)
        return "gagal"
    finally:
        _prewarm_lock.release()


# --------------------------------------------------------------------------- #
# Makro Aplikasi Sidik Jari
# --------------------------------------------------------------------------- #
_UIA_RADIO_PS = r"""
$ProgressPreference = 'SilentlyContinue'
$ErrorActionPreference = 'Stop'
try {
  Add-Type -AssemblyName UIAutomationClient,UIAutomationTypes
  $AE = [System.Windows.Automation.AutomationElement]
  $cond = New-Object System.Windows.Automation.PropertyCondition($AE::ControlTypeProperty, [System.Windows.Automation.ControlType]::RadioButton)
  $limit = (Get-Date).AddSeconds(12); $soft = (Get-Date).AddSeconds(6); $last = 'radio belum muncul'
  while ((Get-Date) -lt $limit) {
    $ap = Get-Process -Name 'After' -ErrorAction SilentlyContinue | Select-Object -First 1
    if (-not $ap) { $last = 'proses After tidak berjalan'; Start-Sleep -Milliseconds 400; continue }
    $pc = New-Object System.Windows.Automation.PropertyCondition($AE::ProcessIdProperty, [int]$ap.Id)
    $w = $null; $all = @()
    foreach ($top in $AE::RootElement.FindAll([System.Windows.Automation.TreeScope]::Children, $pc)) {
      $found = $top.FindAll([System.Windows.Automation.TreeScope]::Descendants, $cond)
      if ($found.Count -gt 0) { $w = $top; $all = $found; break }
    }
    foreach ($e in $all) {
      if ($e.Current.Name -match $Pattern -and ($soft -lt (Get-Date) -or -not $e.Current.IsOffscreen) -and $e.Current.IsEnabled) {
        $p = $e.GetCurrentPattern([System.Windows.Automation.SelectionItemPattern]::Pattern)
        if ($Mode -eq 'xy') { $b = $e.Current.BoundingRectangle; Write-Output ('XY ' + [int]($b.X + $b.Width / 2) + ' ' + [int]($b.Y + $b.Height / 2) + ' ' + $e.Current.Name); exit 0 }
        if ($Mode -eq 'cek') { if ($p.Current.IsSelected) { $tb = $w.FindFirst([System.Windows.Automation.TreeScope]::Descendants, (New-Object System.Windows.Automation.PropertyCondition($AE::AutomationIdProperty, 'au'))); if ($tb) { try { $tb.SetFocus() } catch {} }; Write-Output ('terpilih: ' + $e.Current.Name); exit 0 } else { Write-Output ('belum terpilih: ' + $e.Current.Name); exit 4 } }
        for ($i = 0; $i -lt 3; $i++) {
          $p.Select(); Start-Sleep -Milliseconds 250
          if ($p.Current.IsSelected) {
            $tb = $w.FindFirst([System.Windows.Automation.TreeScope]::Descendants, (New-Object System.Windows.Automation.PropertyCondition($AE::AutomationIdProperty, 'au')))
            if ($tb) { try { $tb.SetFocus() } catch {} }
            Write-Output ('dipilih: ' + $e.Current.Name); exit 0
          }
        }
        $last = 'Select() tidak berefek pada: ' + $e.Current.Name
      } else { $last = 'radio ada tetapi belum tampil/aktif; ditemukan: ' + (($all | ForEach-Object { $_.Current.Name + '(offscreen=' + $_.Current.IsOffscreen + ')' }) -join ' | ') }
    }
    Start-Sleep -Milliseconds 400
  }
  Write-Output $last; exit 2
} catch { Write-Output ('GALAT: ' + $_.Exception.Message); exit 3 }
"""


def pilih_radio_uia(pattern: str, mode: str = 'pilih') -> tuple[bool, str]:
    """Pilih radio button (aplikasi WPF) lewat UI Automation. Tanpa mouse, jadi aman saat input dikunci."""
    head = "$Mode = '%s'; $Pattern = '%s'\n" % (mode, pattern.replace("'", "''"))
    enc = base64.b64encode((head + _UIA_RADIO_PS).encode("utf-16-le")).decode()
    r = subprocess.run(
        ["powershell", "-NoProfile", "-NonInteractive", "-ExecutionPolicy", "Bypass", "-EncodedCommand", enc],
        capture_output=True, text=True, timeout=40, creationflags=0x08000000,  # CREATE_NO_WINDOW
    )
    out = r.stdout.strip()
    if not out and r.stderr:
        m = re.findall(r'<S S="Error">(.*?)</S>', r.stderr, re.S)
        out = ("stderr: " + " ".join(m).replace("_x000D__x000A_", " ")) if m else ("stderr: " + r.stderr[-200:])
    return r.returncode == 0, "rc=%d %s" % (r.returncode, out[:400])


def pilih_jenis_nomor_finger(win: str, noka: str) -> None:
    """13 digit = nomor kartu BPJS, 16 digit = NIK: pilih radio yang sesuai di aplikasi sidik jari."""
    if not CFG["finger_select_radio"]:
        return
    nik = len(noka) == 16
    pola = CFG["finger_radio_nik"] if nik else CFG["finger_radio_bpjs"]
    jenis = "NIK" if nik else "BPJS"
    try:
        ok, info = pilih_radio_uia(pola, "xy")
        if ok and info.split("XY ", 1)[-1].split()[:2]:
            x, y = [int(v) for v in info.split("XY ", 1)[1].split()[:2]]
            lama = autoit.mouse_get_pos()
            try:
                # Select() lewat UIA hanya mengubah tampilan; batas karakter kolom (13/16) baru berganti oleh klik asli
                autoit.mouse_click("left", x, y, 1, 0)
            finally:
                autoit.mouse_move(lama[0], lama[1], 0)
            time.sleep(0.5)
            ok, info = pilih_radio_uia(pola, "cek")
            if not ok:   # cadangan: pilih lewat UIA
                ok, info = pilih_radio_uia(pola, "pilih")
        (log.info if ok else log.warning)("radio sidik jari (%s): %s", jenis, info)
    except Exception as e:  # noqa: BLE001
        log.warning("Gagal memilih radio sidik jari (%s): %s", jenis, e)


def macro_finger(noka: str | None) -> None:
    T = CFG["timeout_sec"]
    win = "[TITLE:" + CFG["finger_title"] + "]"

    global _prewarm_at
    set_state("starting", "finger", "Membuka aplikasi sidik jari")
    if _prewarm_lock.locked():                                   # pasien memilih sidik jari: batalkan Frista di latar
        wait_until(lambda: not _prewarm_lock.locked(), T, 0.2)
    if _prewarm_at:
        _prewarm_at = 0.0
        kill_process("frista.exe")                               # jangan sampai Frista menutupi aplikasi sidik jari
        log.info("Frista di latar ditutup: pasien memakai sidik jari.")
    kill_process("After.exe")
    launch(CFG["finger_path"])

    if not wait_until(lambda: window_exists(win), T):
        raise MacroError("Jendela aplikasi sidik jari tidak muncul.")
    time.sleep(0.5)  # beri waktu WPF menggambar kolom login

    set_state("logging_in", "finger", "Login otomatis")
    if CFG["dry_run"]:
        log.info("[dry_run] jendela sidik jari ditemukan; tidak mengetik.")
        set_state("ready", "finger", "dry_run: tidak ada yang diketik")
        return

    autoit.win_activate(win)
    autoit.win_wait_active(win, 5)
    block_input(True)
    try:
        send_raw(win, "", CFG["username"]); pause()        # kolom username sudah terfokus
        send_keys(win, "", "{TAB}"); pause()
        send_raw(win, "", CFG["password"]); pause()
        send_keys(win, "", "{TAB}"); pause()
        send_keys(win, "", "{SPACE}")                      # tombol Login
        if noka and CFG["finger_send_noka"]:
            time.sleep(CFG["finger_login_wait_sec"])
            block_input(False)                             # klik radio butuh mouse
            autoit.win_activate(win)
            autoit.win_wait_active(win, 5)
            pilih_jenis_nomor_finger(win, noka)
            autoit.win_activate(win)
            autoit.win_wait_active(win, 5)
            block_input(True)
            send_raw(win, "", noka)
    finally:
        block_input(False)
    set_state("ready", "finger", "Selesai")
    if noka:
        watch_verification("finger")


# --------------------------------------------------------------------------- #
# Pemantau jendela: mendeteksi "verifikasi selesai" dari judul/teks jendela aplikasi
# --------------------------------------------------------------------------- #
_k32 = ctypes.windll.kernel32
_u32 = ctypes.windll.user32
_WNDENUMPROC = ctypes.WINFUNCTYPE(ctypes.c_bool, ctypes.c_void_p, ctypes.c_void_p)
_u32.SendMessageTimeoutW.argtypes = [ctypes.c_void_p, ctypes.c_uint, ctypes.c_size_t, ctypes.c_void_p,
                                     ctypes.c_uint, ctypes.c_uint, ctypes.POINTER(ctypes.c_size_t)]
_u32.SendMessageTimeoutW.restype = ctypes.c_void_p
_IMAGES = {"frista": "frista.exe", "finger": "after.exe"}


def _process_image(pid: int) -> str:
    h = _k32.OpenProcess(0x1000, False, pid)            # PROCESS_QUERY_LIMITED_INFORMATION
    if not h:
        return ""
    try:
        buf = ctypes.create_unicode_buffer(520)
        size = ctypes.c_ulong(520)
        if _k32.QueryFullProcessImageNameW(h, 0, buf, ctypes.byref(size)):
            return os.path.basename(buf.value).lower()
        return ""
    finally:
        _k32.CloseHandle(h)


def list_windows(app_key: str) -> list[dict]:
    """Jendela terlihat milik proses aplikasi: judul dan teks (termasuk teks kontrol anak, bila ada)."""
    image = _IMAGES[app_key]
    found: list[dict] = []

    def cb(hwnd, _lp):
        if not _u32.IsWindowVisible(hwnd):
            return True
        pid = ctypes.c_ulong()
        _u32.GetWindowThreadProcessId(hwnd, ctypes.byref(pid))
        if _process_image(pid.value) != image:
            return True
        n = _u32.GetWindowTextLengthW(hwnd)
        buf = ctypes.create_unicode_buffer(n + 1)
        _u32.GetWindowTextW(hwnd, buf, n + 1)
        parts: list[str] = []

        def child_cb(ch, _l):
            tb = ctypes.create_unicode_buffer(512)
            res = ctypes.c_size_t()
            # WM_GETTEXT lintas proses; batas waktu pendek agar tidak macet bila aplikasi sedang sibuk
            if _u32.SendMessageTimeoutW(ch, 0x000D, 512, tb, 0x0002, 200, ctypes.byref(res)) and tb.value.strip():
                parts.append(tb.value.strip())
            return True

        try:
            _u32.EnumChildWindows(hwnd, _WNDENUMPROC(child_cb), 0)
        except Exception:
            pass
        text = "\n".join(parts)
        found.append({"title": buf.value, "text": text.strip()})
        return True

    _u32.EnumWindows(_WNDENUMPROC(cb), 0)
    return found


# Aplikasi WPF (aplikasi sidik jari) tidak memakai kontrol Windows biasa, jadi teksnya dibaca lewat
# UI Automation memakai PowerShell bawaan Windows (tanpa pustaka tambahan).
_UIA_PS = r"""
[Console]::OutputEncoding = [Text.Encoding]::UTF8
$p = Get-Process -Name '__PROC__' -ErrorAction SilentlyContinue | Select-Object -First 1
if (-not $p) { exit 0 }
Add-Type -AssemblyName UIAutomationClient, UIAutomationTypes
$ae = [System.Windows.Automation.AutomationElement]
$cond = New-Object System.Windows.Automation.PropertyCondition($ae::ProcessIdProperty, [int]$p.Id)
foreach ($w in $ae::RootElement.FindAll('Children', $cond)) {
  foreach ($e in $w.FindAll('Descendants', [System.Windows.Automation.Condition]::TrueCondition)) {
    $t = $e.Current.ControlType.ProgrammaticName -replace 'ControlType\.', ''
    $n = ($e.Current.Name -replace '\s+', ' ').Trim()
    if ($n) { "$t|$n" }
    $vp = $null
    if ($e.TryGetCurrentPattern([System.Windows.Automation.ValuePattern]::Pattern, [ref]$vp)) {
      $v = ($vp.Current.Value -replace '\s+', ' ').Trim()
      if ($v) { "Isi|$v" }
    }
  }
}
"""


def uia_lines(proc_name: str) -> list[str]:
    """Teks yang terlihat pada jendela aplikasi (nama dan isi kontrol), baris 'Jenis|teks'."""
    script = _UIA_PS.replace("__PROC__", proc_name)
    encoded = base64.b64encode(script.encode("utf-16-le")).decode("ascii")
    r = subprocess.run(["powershell", "-NoProfile", "-NonInteractive", "-EncodedCommand", encoded],
                       capture_output=True, timeout=15, creationflags=CREATE_NO_WINDOW)
    out = r.stdout.decode("utf-8", errors="replace")
    return [ln.strip()[:300] for ln in out.splitlines() if ln.strip()]


def process_running(image: str) -> bool:
    r = subprocess.run(["tasklist", "/FI", f"IMAGENAME eq {image}", "/NH", "/FO", "CSV"],
                       capture_output=True, text=True, creationflags=CREATE_NO_WINDOW)
    return image.lower() in r.stdout.lower()


def _snapshot_lines(wins: list[dict], app_key: str = "") -> set[str]:
    lines = {f"{w['title']} | {' / '.join(w['text'].split())}"[:300] for w in wins}
    if app_key == "finger" and CFG["finger_uia"]:
        try:
            lines |= {"UIA | " + x for x in uia_lines("After")}
        except Exception as e:  # noqa: BLE001
            log.warning("UIA gagal dibaca: %s", e)
    return lines


def watch_verification(app_key: str) -> None:
    """Pantau jendela aplikasi sampai pola 'selesai' muncul, aplikasi ditutup, atau waktu habis."""
    patterns = success_patterns(app_key)
    learn = bool(CFG["learn"])
    detect_closed = bool(CFG["detect_app_closed"])
    if not patterns and not learn and not detect_closed:
        return
    image = _IMAGES[app_key]
    started = _state["since"]
    base = _snapshot_lines(list_windows(app_key), app_key)
    seen = set(base)
    if learn:
        for line in sorted(base):
            log.info("[belajar] %s awal: %s", app_key, line)

    def loop():
        end = time.time() + 600
        gone = 0
        was_running = False
        while time.time() < end:
            time.sleep(float(CFG["verify_poll_sec"]))
            with _state_lock:
                if _state["since"] != started or _state["state"] != "ready":
                    return                              # makro baru / aplikasi ditutup
            if detect_closed:
                try:
                    running = process_running(image)
                except Exception:
                    running = True
                if running:
                    was_running, gone = True, 0
                elif was_running:
                    gone += 1
                    if gone >= 2:                       # hilang 2 kali berturut-turut: bukan sekadar jeda
                        with _state_lock:
                            if _state["since"] == started and _state["state"] == "ready":
                                _state.update(verified=True, message="Aplikasi menutup sendiri")
                        log.info("aplikasi %s menutup sendiri: verifikasi dianggap selesai", app_key)
                        return
            try:
                lines = _snapshot_lines(list_windows(app_key), app_key)
            except Exception:
                continue
            if learn:
                for line in sorted(lines - seen):
                    log.info("[belajar] %s baru: %s", app_key, line)
                for line in sorted(seen - lines):
                    log.info("[belajar] %s hilang: %s", app_key, line)
            seen.clear(); seen.update(lines)
            for line in lines - base:                   # hanya yang BARU sejak aplikasi siap
                if any(p.search(line) for p in patterns):
                    with _state_lock:
                        if _state["since"] == started:
                            _state.update(verified=True, message="Verifikasi selesai terdeteksi")
                    log.info("verifikasi selesai terdeteksi (%s)", app_key)
                    return
        log.info("pemantau %s berhenti (batas waktu)", app_key)

    threading.Thread(target=loop, daemon=True).start()


# --- Klik otomatis tombol Frista (Ambil Foto -> Verifikasi Wajah) ---------------------------------
# Pesan Frista yang berarti peserta SUDAH terverifikasi (dipakai selain pola di config.json):
#   "berhasil verifikasi wajah"  = verifikasi baru saja berhasil
#   "telah terdaftar hari ini"   = peserta sudah terverifikasi sebelumnya hari ini
_BUILTIN_OK = {"frista": [r"berhasil\W+verifikasi", r"telah\W+terdaftar\W+hari\W+ini", r"sudah\W+terdaftar\W+hari\W+ini"]}
# Pesan yang berarti sesi Frista sudah kosong (nomor hilang): klik otomatis harus berhenti, bukan mengulang.
_RE_SESI_HILANG = re.compile(r"nik\W+harus|harus\W+angka|nomor\W+(?:bpjs\W+)?(?:harus|tidak)", re.I)


def success_patterns(app_key: str) -> list:
    pats = list(CFG.get(f"{app_key}_success_patterns", [])) + _BUILTIN_OK.get(app_key, [])
    return [re.compile(p, re.I) for p in dict.fromkeys(pats) if p]


_RE_FOTO = re.compile(r"ambil\s*foto", re.I)
_RE_VERIF = re.compile(r"verifikasi\s*wajah", re.I)
_RE_BATAL = re.compile(r"batal", re.I)


class _Rect(ctypes.Structure):
    _fields_ = [("l", ctypes.c_long), ("t", ctypes.c_long), ("r", ctypes.c_long), ("b", ctypes.c_long)]


def frista_main_hwnd() -> int | None:
    """Handle jendela utama Frista (judul diawali frista_main_title, milik frista.exe)."""
    prefix = CFG["frista_main_title"].lower()
    image = _IMAGES["frista"]
    hit: list[int] = []

    def cb(hwnd, _lp):
        if not _u32.IsWindowVisible(hwnd):
            return True
        pid = ctypes.c_ulong()
        _u32.GetWindowThreadProcessId(hwnd, ctypes.byref(pid))
        if _process_image(pid.value) != image:
            return True
        n = _u32.GetWindowTextLengthW(hwnd)
        buf = ctypes.create_unicode_buffer(n + 1)
        _u32.GetWindowTextW(hwnd, buf, n + 1)
        if buf.value.lower().startswith(prefix):
            hit.append(hwnd)
        return True

    _u32.EnumWindows(_WNDENUMPROC(cb), 0)
    return hit[0] if hit else None


def visible_buttons(hwnd: int) -> list[dict]:
    """Tombol (kelas Button) yang terlihat pada jendela, berurutan dari atas ke bawah."""
    out: list[dict] = []

    def cb(ch, _l):
        if not _u32.IsWindowVisible(ch):
            return True
        cn = ctypes.create_unicode_buffer(64)
        _u32.GetClassNameW(ch, cn, 64)
        if cn.value.lower() != "button":
            return True
        tb = ctypes.create_unicode_buffer(256)
        res = ctypes.c_size_t()
        _u32.SendMessageTimeoutW(ch, 0x000D, 256, tb, 0x0002, 200, ctypes.byref(res))
        rc = _Rect()
        _u32.GetWindowRect(ch, ctypes.byref(rc))
        out.append({"hwnd": ch, "text": tb.value.strip(), "top": rc.t})
        return True

    _u32.EnumChildWindows(hwnd, _WNDENUMPROC(cb), 0)
    for b in out:
        try:
            b["color"] = button_color(b["hwnd"])
        except Exception:
            b["color"] = None
        b["kind"] = button_kind(b)
    return sorted(out, key=lambda b: b["top"])


def click_button(hwnd: int, window_hwnd: int | None = None) -> None:
    """Klik tombol Tk dengan klik mouse sungguhan di tengah tombol, lalu kembalikan posisi kursor.

    Pesan jendela (BM_CLICK, WM_LBUTTONDOWN) tidak ditanggapi tombol Tk, jadi klik asli dipakai.
    Jendela Frista diaktifkan dulu agar tidak tertutup halaman anjungan.
    """
    rc = _Rect()
    _u32.GetWindowRect(hwnd, ctypes.byref(rc))
    cx, cy = (rc.l + rc.r) // 2, (rc.t + rc.b) // 2
    if window_hwnd:
        _u32.SetForegroundWindow(window_hwnd)
        time.sleep(0.15)
    old = autoit.mouse_get_pos()
    try:
        autoit.mouse_click("left", cx, cy, 1, 0)
    finally:
        autoit.mouse_move(old[0], old[1], 0)


def button_color(hwnd: int) -> tuple[int, int, int] | None:
    """Warna latar tombol (warna paling dominan), dibaca lewat PrintWindow."""
    rc = _Rect()
    _u32.GetWindowRect(hwnd, ctypes.byref(rc))
    w, h = rc.r - rc.l, rc.b - rc.t
    if w < 12 or h < 12:
        return None
    gdi = ctypes.windll.gdi32
    sdc = _u32.GetDC(0)
    mdc = gdi.CreateCompatibleDC(sdc)
    bmp = gdi.CreateCompatibleBitmap(sdc, w, h)
    old = gdi.SelectObject(mdc, bmp)
    try:
        if not _u32.PrintWindow(hwnd, mdc, 2):
            return None
        bi = (ctypes.c_uint32 * 10)(40, w, (-h) & 0xFFFFFFFF, 0, 0, 0, 0, 0, 0, 0)
        bi[3] = (32 << 16) | 1
        buf = ctypes.create_string_buffer(w * h * 4)
        gdi.GetDIBits(mdc, bmp, 0, h, buf, bi, 0)
        # Warna dominan (latar tombol); tulisan dan tepi bevel jumlahnya sedikit sehingga tidak menang.
        px = array.array("I")
        px.frombytes(buf.raw)
        v = collections.Counter(px[::5]).most_common(1)[0][0]
        return (v >> 16) & 255, (v >> 8) & 255, v & 255                # R, G, B
    finally:
        gdi.SelectObject(mdc, old)
        gdi.DeleteObject(bmp)
        gdi.DeleteDC(mdc)
        _u32.ReleaseDC(0, sdc)


def button_kind(b: dict) -> str | None:
    """'foto' (Ambil Foto), 'verif' (Verifikasi Wajah), 'batal' (Batal), atau None bila tak dikenali.

    Dari teks tombol bila terbaca. Teks tombol Tk sering tak terbaca, jadi cadangannya warna latar tombol:
    biru = Ambil Foto, hijau = Verifikasi Wajah, merah = Batal. Tebakan dari jumlah tombol TIDAK dipakai,
    karena satu tombol di layar bisa saja "Batal" (layar isian nomor kosong).
    """
    t = b["text"]
    if _RE_BATAL.search(t):
        return "batal"
    if _RE_FOTO.search(t):
        return "foto"
    if _RE_VERIF.search(t):
        return "verif"
    c = b.get("color")
    if c is None:
        return None
    r, g, bl = c
    if r > 190 and g < 90 and bl < 90:
        return "batal"
    if g > 90 and r < 90 and bl < 90:
        return "verif"
    if bl > 190 and r < 130 and g < 190:
        return "foto"
    return None


def pick_frista_button(buttons: list[dict], stage: str) -> dict | None:
    """stage 'foto' atau 'verif'. 'Batal' tidak pernah dikembalikan di sini."""
    return next((b for b in buttons if b.get("kind") == stage), None)


def noka_filled(main_hwnd: int) -> bool:
    """True bila kolom nomor BPJS/NIK di Frista berisi angka (ada piksel gelap), False bila kosong.

    Dibaca dari tampilannya (teks kolom Tk tidak terbaca lewat WM_GETTEXT). Bila kolom tak bisa ditemukan
    atau dibaca, dianggap terisi supaya tidak menghentikan alur tanpa alasan.
    """
    try:
        h = autoit.control_get_handle(main_hwnd, CFG["frista_noka_control"])
        ctrl = (int(h, 16) if isinstance(h, str) and h.lower().startswith("0x") else int(h)) if h else 0
    except Exception as e:  # noqa: BLE001
        log.warning("kolom nomor Frista tak ditemukan (%s); pemeriksaan isian dilewati", e)
        return True
    if not ctrl:
        return True
    rc = _Rect()
    _u32.GetWindowRect(ctrl, ctypes.byref(rc))
    w, hh = rc.r - rc.l, rc.b - rc.t
    if w < 20 or hh < 10:
        return True
    gdi = ctypes.windll.gdi32
    sdc = _u32.GetDC(0)
    mdc = gdi.CreateCompatibleDC(sdc)
    bmp = gdi.CreateCompatibleBitmap(sdc, w, hh)
    old = gdi.SelectObject(mdc, bmp)
    try:
        if not _u32.PrintWindow(ctrl, mdc, 2):
            return True
        bi = (ctypes.c_uint32 * 10)(40, w, (-hh) & 0xFFFFFFFF, 0, 0, 0, 0, 0, 0, 0)
        bi[3] = (32 << 16) | 1
        buf = ctypes.create_string_buffer(w * hh * 4)
        gdi.GetDIBits(mdc, bmp, 0, hh, buf, bi, 0)
        px = array.array("I")
        px.frombytes(buf.raw)
        dark = sum(1 for v in px[::2] if (v & 255) < 110 and ((v >> 8) & 255) < 110 and ((v >> 16) & 255) < 110)
        return dark >= 40
    finally:
        gdi.SelectObject(mdc, old)
        gdi.DeleteObject(bmp)
        gdi.DeleteDC(mdc)
        _u32.ReleaseDC(0, sdc)


def blue_box_present(hwnd: int) -> bool:
    """True bila kotak biru deteksi wajah Frista terlihat (garis biru murni 0,0,255 pada layar).

    Frista menggambar kotak itu hanya bila wajah terdeteksi dan sesuai aturannya, jadi dipakai sebagai
    tanda "wajah sudah pas, siap ambil foto". Isi jendela dibaca lewat PrintWindow (cadangan: BitBlt).
    """
    rc = _Rect()
    _u32.GetWindowRect(hwnd, ctypes.byref(rc))
    w, h = rc.r - rc.l, rc.b - rc.t
    if w <= 0 or h <= 0:
        return False
    gdi = ctypes.windll.gdi32
    sdc = _u32.GetDC(0)
    mdc = gdi.CreateCompatibleDC(sdc)
    bmp = gdi.CreateCompatibleBitmap(sdc, w, h)
    old = gdi.SelectObject(mdc, bmp)
    try:
        # PrintWindow membaca isi jendela itu sendiri (tidak ikut jendela lain yang menutupi); 2 = PW_RENDERFULLCONTENT.
        if not _u32.PrintWindow(hwnd, mdc, 2):
            gdi.BitBlt(mdc, 0, 0, w, h, sdc, rc.l, rc.t, 0x00CC0020)  # cadangan: salin dari layar
        bi = (ctypes.c_uint32 * 10)(40, w, (-h) & 0xFFFFFFFF, 0, 0, 0, 0, 0, 0, 0)
        bi[3] = (32 << 16) | 1                                         # planes=1, bitcount=32
        buf = ctypes.create_string_buffer(w * h * 4)
        gdi.GetDIBits(mdc, bmp, 0, h, buf, bi, 0)
        # Hitung per piksel (sejajar 4 byte): biru murni = B 255, G 0, R 0, alfa 0 atau 255. Menghitung pola
        # byte biasa salah, karena alfa 255 diikuti piksel hitam juga tampak seperti "FF 00 00".
        px = array.array("I")
        px.frombytes(buf.raw)
        blue = px.count(0x000000FF) + px.count(0xFF0000FF)
        return blue >= int(CFG["frista_blue_min_pixels"])
    finally:
        gdi.SelectObject(mdc, old)
        gdi.DeleteObject(bmp)
        gdi.DeleteDC(mdc)
        _u32.ReleaseDC(0, sdc)


def frista_dialogs(main_hwnd: int) -> list[dict]:
    """Kotak pesan Frista (jendela lain milik frista.exe selain jendela utama): judul, teks, tombol pertama."""
    image = _IMAGES["frista"]
    out: list[dict] = []

    def cb(hwnd, _lp):
        if hwnd == main_hwnd or not _u32.IsWindowVisible(hwnd):
            return True
        pid = ctypes.c_ulong()
        _u32.GetWindowThreadProcessId(hwnd, ctypes.byref(pid))
        if _process_image(pid.value) != image:
            return True
        n = _u32.GetWindowTextLengthW(hwnd)
        tb = ctypes.create_unicode_buffer(n + 1)
        _u32.GetWindowTextW(hwnd, tb, n + 1)
        parts: list[str] = []
        buttons: list[int] = []

        def child_cb(ch, _l):
            cn = ctypes.create_unicode_buffer(64)
            _u32.GetClassNameW(ch, cn, 64)
            if cn.value.lower() == "button":
                buttons.append(ch)
                return True
            t2 = ctypes.create_unicode_buffer(512)
            res = ctypes.c_size_t()
            if _u32.SendMessageTimeoutW(ch, 0x000D, 512, t2, 0x0002, 200, ctypes.byref(res)) and t2.value.strip():
                parts.append(t2.value.strip())
            return True

        _u32.EnumChildWindows(hwnd, _WNDENUMPROC(child_cb), 0)
        out.append({"hwnd": hwnd, "title": tb.value, "text": " / ".join(parts), "button": buttons[0] if buttons else None})
        return True

    _u32.EnumWindows(_WNDENUMPROC(cb), 0)
    return out


def auto_click_frista(started) -> None:
    """Alur otomatis Frista sampai verifikasi berhasil:

    1. Tunggu kotak biru (wajah pas), baru klik "Ambil Foto".
    2. Klik "Verifikasi Wajah".
    3. Bila gagal / wajah tidak dikenali (kotak pesan selain tanda sukses): tutup kotak pesan, kembali ke
       pengambilan foto, ulangi dari langkah 1 sampai berhasil atau waktu habis.
    Sukses = kotak pesan berpola sukses, ATAU Frista kembali ke layar isian nomor kosong (hanya tombol Batal)
    setelah "Verifikasi Wajah" diklik tanpa ada kegagalan. Kotak pesan sukses tidak pernah ditutup di sini.
    "Batal" hanya diklik untuk kembali ke pengambilan foto setelah verifikasi gagal.
    """
    patterns = success_patterns("frista")
    re_ok = re.compile(r"berhasil", re.I)
    re_bad = re.compile(r"tidak\s+berhasil|belum\s+berhasil|gagal|tidak\s+dikenal|tidak\s+cocok", re.I)

    def mark_verified(msg: str) -> None:
        with _state_lock:
            if _state["since"] == started and _state["state"] == "ready":
                _state.update(verified=True, message=msg)
        log.info("verifikasi selesai terdeteksi (%s)", msg)

    def still_current() -> bool:
        with _state_lock:
            return _state["since"] == started and _state["state"] == "ready" and not _state["verified"]

    def loop():
        end = time.time() + float(CFG["frista_auto_max_sec"])
        time.sleep(float(CFG["frista_photo_delay_sec"]))
        last_foto = last_verif = 0.0
        blue_hits = 0
        failed = False
        attempts = 0
        dlg_seen: dict[int, tuple[str, int]] = {}            # hwnd -> (teks, berapa kali terbaca sama)
        reset_hits = 0
        while time.time() < end and still_current():
            try:
                hwnd = frista_main_hwnd()
                if hwnd is None:
                    return                                   # Frista sudah menutup
                now = time.time()
                dialogs = frista_dialogs(hwnd)
                handled = False
                for d in dialogs:
                    joined = f"{d['title']} | {d['text']}"
                    if any(p.search(joined) for p in patterns) or (re_ok.search(joined) and not re_bad.search(joined)):
                        mark_verified("Kotak pesan sukses terdeteksi: " + (d["text"][:60] or d["title"]))
                        return
                    if _RE_SESI_HILANG.search(joined) and d["text"].strip():
                        # Frista sudah kosong (nomor hilang): jangan klik lagi. Tutup pesannya lalu berhenti.
                        log.warning("Frista meminta nomor lagi (%s): klik otomatis dihentikan.", d["text"][:60])
                        if d["button"]:
                            _u32.PostMessageW(d["button"], 0x00F5, 0, 0)
                        return
                    # Kotak pesan baru bisa terbaca kosong sesaat: tunggu teksnya ada dan sama 2 kali berturut-turut.
                    prev = dlg_seen.get(d["hwnd"])
                    cnt = prev[1] + 1 if prev and prev[0] == joined else 1
                    dlg_seen[d["hwnd"]] = (joined, cnt)
                    handled = True
                    if d["text"].strip() and cnt >= 2:
                        log.info("Verifikasi belum berhasil (%s); kembali ke pengambilan foto.", d["text"][:80])
                        if d["button"]:
                            _u32.PostMessageW(d["button"], 0x00F5, 0, 0)  # BM_CLICK pada tombol kotak pesan
                        failed, last_verif, blue_hits, reset_hits = True, 0.0, 0, 0
                        with _state_lock:
                            _state["fails"] = int(_state.get("fails", 0)) + 1   # dibaca halaman untuk menampilkan petunjuk
                        dlg_seen.pop(d["hwnd"], None)
                        time.sleep(1.0)
                    break
                if not handled:
                    btns = visible_buttons(hwnd)
                    verif = pick_frista_button(btns, "verif")
                    foto = pick_frista_button(btns, "foto")
                    kinds = [b["kind"] for b in btns]
                    if verif:
                        reset_hits = 0
                        if failed:
                            # Masih di layar verifikasi setelah gagal: "Batal" mengembalikan ke ambil foto.
                            batal = next((b for b in btns if b["kind"] == "batal"), None)
                            if batal:
                                click_button(batal["hwnd"], hwnd)
                                log.info("klik otomatis: Batal (ulang pengambilan foto)")
                                failed = False
                                time.sleep(1.0)
                        elif now - last_verif >= float(CFG["frista_verif_wait_sec"]):
                            if not noka_filled(hwnd):
                                log.warning("Kolom nomor Frista kosong: klik otomatis dihentikan.")
                                return
                            click_button(verif["hwnd"], hwnd)
                            last_verif = now
                            attempts += 1
                            log.info("klik otomatis: Verifikasi Wajah (percobaan %d)", attempts)
                    elif foto:
                        reset_hits = 0
                        failed = False
                        if CFG["frista_require_blue"]:
                            try:
                                blue_hits = blue_hits + 1 if blue_box_present(hwnd) else 0
                            except Exception as e:  # noqa: BLE001
                                log.warning("kotak biru tak terbaca (%s); klik tanpa menunggu kotak", e)
                                blue_hits = 2
                        else:
                            blue_hits = 2
                        # Stabil 2 pembacaan berturut-turut agar kedipan tidak memicu foto.
                        if blue_hits >= 2 and now - last_foto >= float(CFG["frista_photo_retry_sec"]):
                            if not noka_filled(hwnd):
                                log.warning("Kolom nomor Frista kosong: klik otomatis dihentikan.")
                                return
                            click_button(foto["hwnd"], hwnd)
                            last_foto, blue_hits = now, 0
                            log.info("klik otomatis: Ambil Foto (wajah pas di kotak; tombol rgb=%s)", foto.get("color"))
                    elif attempts and not failed and kinds == ["batal"]:
                        # Hanya tombol Batal = layar isian nomor kosong: Frista sudah mereset dirinya setelah
                        # verifikasi berhasil (kotak pesan sukses mungkin tertutup lebih dulu).
                        reset_hits += 1
                        if reset_hits >= 2:
                            mark_verified("Frista kembali ke layar awal setelah verifikasi")
                            return
                    else:
                        reset_hits = 0
                        if CFG["learn"] and btns:
                            log.info("[belajar] tombol Frista: %s", [(x["text"], x["kind"], x.get("color")) for x in btns])
            except Exception as e:  # noqa: BLE001
                log.warning("klik otomatis Frista gagal: %s", e)
            time.sleep(0.5)
        log.info("klik otomatis Frista berhenti (selesai atau batas waktu)")

    threading.Thread(target=loop, daemon=True).start()


def run_in_background(name: str, fn, noka: str) -> None:
    def worker():
        try:
            fn(noka)
        except MacroError as e:
            log.error("%s: %s", name, e)
            set_state("error", name, str(e))
        except Exception as e:  # noqa: BLE001
            log.exception("%s: kesalahan tak terduga", name)
            set_state("error", name, f"Kesalahan tak terduga: {e}")
        finally:
            block_input(False)
            _run_lock.release()

    threading.Thread(target=worker, daemon=True).start()


# --------------------------------------------------------------------------- #
# Server HTTP
# --------------------------------------------------------------------------- #
app = Flask(__name__)
LOCAL_ORIGIN = r"^https?://(localhost|127\.0\.0\.1)(:\d+)?$"


def origin_allowed(origin: str) -> bool:
    return bool(re.match(LOCAL_ORIGIN, origin)) or origin in CFG["allowed_origins"]


CORS(app, origins=[LOCAL_ORIGIN] + list(CFG["allowed_origins"]))


@app.before_request
def guard_origin():
    """Tolak panggilan dari situs lain: CORS saja tidak mencegah permintaan GET dieksekusi."""
    origin = request.headers.get("Origin")
    if origin and not origin_allowed(origin):
        log.warning("Ditolak: Origin %s", origin)
        return jsonify(status="error", message="Origin tidak diizinkan."), 403


def start_macro(name: str, fn):
    noka = (request.args.get("no_peserta") or "").strip()
    # 13 digit = nomor kartu BPJS, 16 digit = NIK KTP (kolom nomor di Frista menerima keduanya).
    if not re.fullmatch(r"\d{13}|\d{16}", noka):
        return jsonify(status="error", message="Parameter no_peserta harus 13 digit (BPJS) atau 16 digit (NIK)."), 400
    if not _run_lock.acquire(blocking=False):
        return jsonify(status="busy", message="Masih ada proses verifikasi yang berjalan."), 409
    set_state("starting", name, "Memulai")
    run_in_background(name, fn, noka)
    return jsonify(status="running", message="Process started successfully"), 200


@app.get("/run_exe")
def run_exe():
    return start_macro("frista", macro_frista)


@app.get("/siapkan_frista")
def siapkan_frista():
    """Siapkan Frista di latar (jendela login terbuka dan diperkecil) agar verifikasi wajah lebih cepat."""
    if _run_lock.locked():
        return jsonify(status="busy"), 200
    threading.Thread(target=prewarm_frista, daemon=True).start()
    return jsonify(status="preparing"), 200


@app.get("/run_finger_exe")
def run_finger_exe():
    return start_macro("finger", macro_finger)


def stop_app(image: str, key: str):
    """Tutup aplikasi (juga bila makro masih berjalan: petugas boleh menutup paksa)."""
    global _prewarm_at
    block_input(False)
    ok = kill_process(image)
    if image == "frista.exe":
        _prewarm_at = 0.0
    set_state("idle", None, "")
    if ok:
        return jsonify(status="stopped", message=f"Process {image} has been terminated."), 200
    return f"{image} not found.", 404


@app.get("/stop_exe")
def stop_exe():
    return stop_app("frista.exe", "frista")


@app.get("/stop_finger_exe")
def stop_finger_exe():
    return stop_app("After.exe", "finger")


@app.get("/status")
def status():
    with _state_lock:
        return jsonify(_state | {"busy": _run_lock.locked()})


@app.get("/uji_login")
def uji_login():
    """Uji akun asli dengan SATU kali percobaan login, tanpa mengisi nomor peserta.

    Frista: berhasil bila jendela utama muncul (tanda login diterima). Aplikasi sidik jari
    (?app=finger): tidak bisa diperiksa otomatis, jadi jendelanya dibiarkan terbuka 10 detik
    agar petugas melihat hasilnya. Username/password tidak pernah dikembalikan atau dicatat.
    """
    which = request.args.get("app", "frista")
    if which not in ("frista", "finger"):
        return jsonify(ok=False, message="Parameter app harus frista atau finger."), 400
    if CFG["dry_run"]:
        return jsonify(ok=False, message="dry_run masih menyala di config.json; matikan dulu agar login sungguhan diuji."), 400
    if not CFG["username"] or not CFG["password"]:
        return jsonify(ok=False, message="username/password di config.json masih kosong."), 400
    if not _run_lock.acquire(blocking=False):
        return jsonify(ok=False, message="Masih ada proses verifikasi yang berjalan."), 409
    try:
        if which == "frista":
            macro_frista(None)
            kill_process("frista.exe")
            msg = "Login Frista berhasil: jendela utama Frista muncul."
        else:
            macro_finger(None)
            time.sleep(10)
            kill_process("After.exe")
            msg = ("Perintah login dikirim ke aplikasi sidik jari. Hasilnya tidak bisa diperiksa otomatis; "
                   "jendelanya dibuka 10 detik, periksa apakah sudah masuk.")
        set_state("idle", None, "")
        return jsonify(ok=True, message=msg)
    except MacroError as e:
        log.error("uji_login: %s", e)
        kill_process("frista.exe" if which == "frista" else "After.exe")
        set_state("idle", None, "")
        return jsonify(ok=False, message=str(e))
    except Exception as e:  # noqa: BLE001
        log.exception("uji_login: kesalahan tak terduga")
        set_state("idle", None, "")
        return jsonify(ok=False, message=f"Kesalahan tak terduga: {e}"), 500
    finally:
        block_input(False)
        _run_lock.release()


@app.get("/jendela")
def jendela():
    """Isi jendela aplikasi saat ini, untuk menyelidiki teks yang muncul. Hanya dari komputer ini."""
    which = request.args.get("app", "frista")
    if which not in _IMAGES:
        return jsonify(ok=False, message="Parameter app harus frista atau finger."), 400
    extra = {}
    if which == "finger" and CFG["finger_uia"]:
        try:
            extra["uia"] = uia_lines("After")
        except Exception as e:  # noqa: BLE001
            extra["uia_error"] = str(e)
    return jsonify(app=which, windows=list_windows(which), **extra)


@app.get("/health")
def health():
    return jsonify(ok=True, app=APP_NAME, version=VERSION)


def banner() -> None:
    print(f"""
    =====================================================
      {APP_NAME} v{VERSION}
      Server: http://{CFG['host']}:{CFG['port']}
      Frista : {CFG['frista_path']}
      Sidik  : {CFG['finger_path']}
      Mode uji (dry_run): {CFG['dry_run']}   Mode belajar: {CFG['learn']}
      Tekan Ctrl+C atau tutup jendela ini untuk berhenti.
    =====================================================
    """)


def main() -> None:
    if not CFG["username"] or not CFG["password"]:
        if not CFG["dry_run"]:
            log.warning("username/password di config.json masih kosong; login otomatis akan gagal.")
    banner()
    try:
        app.run(host=CFG["host"], port=int(CFG["port"]), debug=False, threaded=True)
    except OSError as e:
        log.error("Tidak bisa memakai port %s (mungkin sudah ada program yang berjalan): %s", CFG["port"], e)
        input("Tekan Enter untuk keluar...")


if __name__ == "__main__":
    main()
