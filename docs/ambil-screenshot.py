"""Ambil ulang tangkapan layar anjungan untuk README/PANDUAN (Chrome tanpa tampilan + server Laravel uji).

Jalankan dari folder repo:  python docs/ambil-screenshot.py
Tidak menyentuh program JEC Biometrik asli: panggilan ke 127.0.0.1:5000 diganti data tiruan di halaman.
Butuh: php, Google Chrome, paket websocket-client.
"""
import base64, json, os, shutil, socket, subprocess, sys, tempfile, time, urllib.request

import websocket

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, "docs", "screenshots")
CHROME = next(p for p in (r"C:\Program Files\Google\Chrome\Application\chrome.exe",
                          r"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe") if os.path.exists(p))
PORT_WEB, PORT_DBG = 8793, 9333

STUB = r"""
(() => {
  const real = window.fetch.bind(window);
  window.__st = {state: 'idle', app: null, message: '', verified: false, fails: 0, busy: false};
  window.fetch = (u, o) => {
    u = String(u);
    if (u.includes('127.0.0.1:5000')) {
      const j = (x) => Promise.resolve(new Response(JSON.stringify(x), {status: 200, headers: {'Content-Type': 'application/json'}}));
      if (u.includes('/health')) return j({app: 'JEC Biometrik', ok: true, version: '1.5.8'});
      if (u.includes('/status')) return j(window.__st);
      if (u.includes('/run_')) { window.__st = Object.assign(window.__st, {state: 'logging_in', app: u.includes('finger') ? 'finger' : 'frista', message: 'Login otomatis'}); return j({ok: true}); }
      return j({ok: true});
    }
    return real(u, o);
  };
})();
"""


def tunggu_port(port, timeout=30):
    t0 = time.time()
    while time.time() - t0 < timeout:
        with socket.socket() as s:
            if s.connect_ex(("127.0.0.1", port)) == 0:
                return
        time.sleep(0.4)
    raise RuntimeError(f"port {port} tidak terbuka")


class Cdp:
    def __init__(self, port):
        tabs = json.load(urllib.request.urlopen(f"http://127.0.0.1:{port}/json"))
        self.ws = websocket.create_connection(next(t for t in tabs if t["type"] == "page")["webSocketDebuggerUrl"], timeout=30)
        self.i = 0

    def send(self, method, **params):
        self.i += 1
        self.ws.send(json.dumps({"id": self.i, "method": method, "params": params}))
        while True:
            m = json.loads(self.ws.recv())
            if m.get("id") == self.i:
                if "error" in m:
                    raise RuntimeError(m["error"])
                return m.get("result", {})

    def js(self, code):
        r = self.send("Runtime.evaluate", expression=code, awaitPromise=True, returnByValue=True)
        return r.get("result", {}).get("value")

    def foto(self, nama, jeda=0.9):
        time.sleep(jeda)
        data = self.send("Page.captureScreenshot", format="jpeg", quality=85)["data"]
        with open(os.path.join(OUT, nama), "wb") as f:
            f.write(base64.b64decode(data))
        print("tersimpan:", nama)


def main():
    os.makedirs(OUT, exist_ok=True)
    prof = tempfile.mkdtemp(prefix="shot-")
    web = subprocess.Popen(["php", "artisan", "serve", "--host=127.0.0.1", f"--port={PORT_WEB}"],
                           cwd=os.path.join(ROOT, "biometrik"), stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    chrome = None
    try:
        tunggu_port(PORT_WEB)
        chrome = subprocess.Popen([CHROME, "--headless=new", f"--remote-debugging-port={PORT_DBG}", f"--user-data-dir={prof}",
                                   "--window-size=1920,1080", "--hide-scrollbars", "--no-first-run", "about:blank"],
                                  stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        tunggu_port(PORT_DBG)
        c = Cdp(PORT_DBG)
        c.send("Page.enable")
        c.send("Emulation.setDeviceMetricsOverride", width=1920, height=1080, deviceScaleFactor=1, mobile=False)
        c.send("Page.addScriptToEvaluateOnNewDocument", source=STUB)
        c.send("Page.navigate", url=f"http://127.0.0.1:{PORT_WEB}/biometrik")
        time.sleep(2.5)

        # 1. menu depan
        c.foto("0-menu-depan.jpg")

        # 2. layar nomor BPJS/NIK
        c.js("document.querySelector('[data-go=bpjs]').click()")
        time.sleep(0.5)
        c.js("(async()=>{const k=[...document.querySelectorAll('#keypad [data-k],#keypad button')];"
             "for(const d of '3202123008880'){const b=k.find(x=>(x.dataset.k||x.textContent.trim())===d);b&&b.click();}})()")
        c.foto("1-nomor.jpg")

        # 3. menunggu aplikasi siap
        c.js("document.querySelector('[data-action=frista]').click()")
        time.sleep(1.2)
        c.foto("2-menunggu.jpg")

        # 4. berhasil (ditangkap sebelum halaman pindah otomatis ke pendaftaran)
        c.js("window.__st=Object.assign(window.__st,{state:'ready',message:'Selesai',verified:true})")
        for _ in range(60):
            if c.js("document.getElementById('sep') && getComputedStyle(document.getElementById('sep')).display!=='none'"):
                break
            time.sleep(0.1)
        c.foto("3-berhasil.jpg", jeda=0.2)

        # 5. halaman pendaftaran yang terbuka otomatis
        time.sleep(4.5)
        c.foto("4-pendaftaran.jpg", jeda=1.5)

        # 6. layar NIK pasien baru
        c.send("Page.navigate", url=f"http://127.0.0.1:{PORT_WEB}/biometrik")
        time.sleep(2.5)
        c.js("document.querySelector('[data-go=nik]').click()")
        time.sleep(0.5)
        c.js("[...document.querySelectorAll('.nkey')].length")
        c.js("(()=>{const k=[...document.querySelectorAll('.nkey')];for(const d of '3202123008880008'){const b=k.find(x=>(x.dataset.k||x.textContent.trim())===d);b&&b.click();}})()")
        c.foto("5-pasien-baru-nik.jpg")
    finally:
        for p in (chrome, web):
            if p:
                p.kill()
        time.sleep(1)
        shutil.rmtree(prof, ignore_errors=True)


if __name__ == "__main__":
    sys.exit(main())
