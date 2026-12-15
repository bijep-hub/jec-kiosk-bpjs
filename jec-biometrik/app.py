"""
JEC Biometrik - jembatan antara halaman web pendaftaran dan aplikasi verifikasi
biometrik BPJS (Frista dan Aplikasi Sidik Jari) pada komputer yang sama.

Berjalan sebagai server lokal (default http://127.0.0.1:5000). Web memanggil
endpoint-nya; program membuka aplikasi BPJS, login otomatis, dan mengisi nomor peserta.

Endpoint (kompatibel dengan versi sebelumnya):
    GET /run_exe?no_peserta=NOKA          buka Frista (wajah)
    GET /run_finger_exe?no_peserta=NOKA   buka aplikasi sidik jari
    GET /stop_exe                         tutup Frista
    GET /stop_finger_exe                  tutup aplikasi sidik jari
Tambahan:
    GET /status                           keadaan makro (idle/starting/logging_in/ready/error)
    GET /health                           cek program hidup
    GET /uji_login[?app=finger]           uji akun: buka aplikasi, login dengan config.json, laporkan hasilnya
"""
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
VERSION = "1.1.0"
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
    "block_input": True,
    # true = buka aplikasi dan cari jendelanya, tapi TIDAK mengetik apa pun (untuk uji).
    "dry_run": False,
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
_state = {"state": "idle", "app": None, "message": "", "since": time.time()}
_run_lock = threading.Lock()


def set_state(state: str, app: str | None = None, message: str = "") -> None:
    with _state_lock:
        if app is not None or state == "idle":
            _state["app"] = app
        _state.update(state=state, message=message, since=time.time())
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

    set_state("starting", "frista", "Membuka Frista")
    kill_process("frista.exe")
    launch(CFG["frista_path"])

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


# --------------------------------------------------------------------------- #
# Makro Aplikasi Sidik Jari
# --------------------------------------------------------------------------- #
def macro_finger(noka: str | None) -> None:
    T = CFG["timeout_sec"]
    win = "[TITLE:" + CFG["finger_title"] + "]"

    set_state("starting", "finger", "Membuka aplikasi sidik jari")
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
            send_raw(win, "", noka)
    finally:
        block_input(False)
    set_state("ready", "finger", "Selesai")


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
    if not re.fullmatch(r"\d{13}", noka):
        return jsonify(status="error", message="Parameter no_peserta harus 13 digit angka."), 400
    if not _run_lock.acquire(blocking=False):
        return jsonify(status="busy", message="Masih ada proses verifikasi yang berjalan."), 409
    set_state("starting", name, "Memulai")
    run_in_background(name, fn, noka)
    return jsonify(status="running", message="Process started successfully"), 200


@app.get("/run_exe")
def run_exe():
    return start_macro("frista", macro_frista)


@app.get("/run_finger_exe")
def run_finger_exe():
    return start_macro("finger", macro_finger)


def stop_app(image: str, key: str):
    """Tutup aplikasi (juga bila makro masih berjalan: petugas boleh menutup paksa)."""
    block_input(False)
    ok = kill_process(image)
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
      Mode uji (dry_run): {CFG['dry_run']}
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
