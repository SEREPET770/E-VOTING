# uji_keamanan_komprehensif.py
"""
Pengujian keamanan dasar untuk CSSMoRA E-Voting.
HANYA untuk dijalankan terhadap environment milik sendiri (dev/staging)
dengan akun demo. Skrip ini mendeteksi celah umum, TIDAK mengeksploitasi
atau merusak data.
"""

import time
import csv
import requests
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.chrome.options import Options
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

# ====== KONFIGURASI ======
BASE_URL = "http://localhost:8000"
LOGIN_URL = f"{BASE_URL}/login"
VOTE_URL = f"{BASE_URL}/vote"
LOGIN_FIELD_NIA = "identifier"
LOGIN_FIELD_PASSWORD = "password"
SUBMIT_SELECTOR = "button[type='submit']"

AKUN_DEMO_NIA = "DEMO-0001"       # harus sudah terdaftar
AKUN_DEMO_PASSWORD = "password_demo"

HASIL = []


def catat(kategori, nama_uji, status, detail=""):
    HASIL.append({"kategori": kategori, "uji": nama_uji, "status": status, "detail": detail})
    print(f"[{kategori}] {nama_uji}: {status} — {detail}")


def buat_driver():
    opts = Options()
    opts.add_argument("--headless=new")
    opts.add_argument("--window-size=1280,800")
    return webdriver.Chrome(options=opts)


# ============================================================
# 1. SQL INJECTION — coba payload umum di field NIA/password
# ============================================================
def uji_sql_injection():
    payload_sqli = [
        "' OR '1'='1",
        "' OR '1'='1' -- ",
        "admin'--",
        "' UNION SELECT NULL--",
    ]
    driver = buat_driver()
    try:
        for payload in payload_sqli:
            driver.get(LOGIN_URL)
            wait = WebDriverWait(driver, 10)
            wait.until(EC.presence_of_element_located((By.NAME, LOGIN_FIELD_NIA))).send_keys(payload)
            driver.find_element(By.NAME, LOGIN_FIELD_PASSWORD).send_keys(payload)
            driver.find_element(By.CSS_SELECTOR, SUBMIT_SELECTOR).click()
            time.sleep(1.5)

            url_sekarang = driver.current_url
            body = driver.find_element(By.TAG_NAME, "body").text.lower()

            if url_sekarang != LOGIN_URL:
                catat("SQL Injection", f"payload: {payload}", "RENTAN — berhasil login/bypass!",
                      "Perlu investigasi segera, kemungkinan query tidak pakai parameter binding")
            elif any(kw in body for kw in ["sqlstate", "syntax error", "mysql", "query exception"]):
                catat("SQL Injection", f"payload: {payload}", "RENTAN — error SQL bocor ke user",
                      "Error handling perlu diperbaiki, jangan tampilkan detail query ke user")
            else:
                catat("SQL Injection", f"payload: {payload}", "AMAN", "Ditolak normal, tidak ada bypass/error bocor")
    finally:
        driver.quit()


# ============================================================
# 2. XSS — coba payload di field yang kemungkinan ditampilkan lagi
#    (misal field pencarian kandidat, atau komentar jika ada)
# ============================================================
def uji_xss(url_dengan_input, selector_input, selector_submit=None):
    payload_xss = '<script>document.title="XSS_TERDETEKSI"</script>'
    driver = buat_driver()
    try:
        driver.get(url_dengan_input)
        wait = WebDriverWait(driver, 10)
        field = wait.until(EC.presence_of_element_located((By.CSS_SELECTOR, selector_input)))
        field.send_keys(payload_xss)
        if selector_submit:
            driver.find_element(By.CSS_SELECTOR, selector_submit).click()
        time.sleep(1.5)

        if driver.title == "XSS_TERDETEKSI":
            catat("XSS", url_dengan_input, "RENTAN — script tereksekusi",
                  "Input tidak di-escape sebelum ditampilkan, perbaiki dengan htmlspecialchars/Blade {{ }}")
        else:
            page_source = driver.page_source
            if "<script>document.title" in page_source:
                catat("XSS", url_dengan_input, "BERPOTENSI RENTAN",
                      "Payload tersimpan mentah di HTML meski tidak tereksekusi langsung")
            else:
                catat("XSS", url_dengan_input, "AMAN", "Payload ter-escape dengan benar")
    except Exception as e:
        catat("XSS", url_dengan_input, "TIDAK DAPAT DIUJI", f"Selector tidak ditemukan: {e}")
    finally:
        driver.quit()


# ============================================================
# 3. CSRF PROTECTION — submit form tanpa token, harus DITOLAK
# ============================================================
def uji_csrf_protection():
    session = requests.Session()
    resp_get = session.get(LOGIN_URL)

    # submit TANPA _token sama sekali
    resp_post = session.post(LOGIN_URL, data={
        LOGIN_FIELD_NIA: AKUN_DEMO_NIA,
        LOGIN_FIELD_PASSWORD: AKUN_DEMO_PASSWORD,
    }, allow_redirects=False)

    if resp_post.status_code == 419:
        catat("CSRF", "Submit tanpa token", "AMAN", "Server menolak dengan 419 Page Expired (sesuai perilaku Laravel)")
    elif resp_post.status_code in (200, 302) and "login" not in resp_post.headers.get("Location", ""):
        catat("CSRF", "Submit tanpa token", "RENTAN — request diterima tanpa token CSRF!",
              f"Status: {resp_post.status_code}, perlu cek middleware VerifyCsrfToken")
    else:
        catat("CSRF", "Submit tanpa token", "KEMUNGKINAN AMAN",
              f"Status {resp_post.status_code}, periksa manual untuk memastikan")


# ============================================================
# 4. SECURITY HEADERS
# ============================================================
def uji_security_headers():
    resp = requests.get(LOGIN_URL)
    headers = resp.headers

    cek_list = {
        "X-Frame-Options": "Mencegah clickjacking",
        "X-Content-Type-Options": "Mencegah MIME sniffing",
        "Content-Security-Policy": "Mitigasi XSS",
        "Strict-Transport-Security": "Paksa HTTPS (hanya relevan kalau pakai HTTPS)",
        "Referrer-Policy": "Kontrol informasi referrer",
    }

    for header, fungsi in cek_list.items():
        if header in headers:
            catat("Security Headers", header, "ADA", f"Nilai: {headers[header]}")
        else:
            catat("Security Headers", header, "TIDAK ADA", f"Fungsi: {fungsi}. Pertimbangkan tambahkan.")


# ============================================================
# 5. COOKIE FLAGS
# ============================================================
def uji_cookie_flags():
    resp = requests.get(LOGIN_URL)
    for cookie in resp.cookies:
        flags = []
        if not cookie.has_nonstandard_attr("HttpOnly") and "HttpOnly" not in str(cookie):
            pass  # requests tidak expose HttpOnly langsung, cek via raw header di bawah

    # cara lebih akurat: cek raw Set-Cookie header
    set_cookie_headers = resp.raw.headers.get_all("Set-Cookie") if hasattr(resp.raw.headers, "get_all") else [resp.headers.get("Set-Cookie", "")]
    for sc in set_cookie_headers:
        if not sc:
            continue
        nama_cookie = sc.split("=")[0]
        httponly = "httponly" in sc.lower()
        secure = "secure" in sc.lower()
        samesite = "samesite" in sc.lower()

        catat("Cookie Flags", nama_cookie,
              "AMAN" if (httponly and samesite) else "PERLU DIPERBAIKI",
              f"HttpOnly={httponly}, Secure={secure}, SameSite={samesite} "
              f"(Secure wajar False di localhost/HTTP, tapi WAJIB True di produksi/HTTPS)")


# ============================================================
# 6. IDOR — coba akses data dengan ID yang bukan milik sendiri
#    (sesuaikan URL pola IDOR sesuai rute aplikasi Anda, misal /hasil/{id})
# ============================================================
def uji_idor(pola_url_dengan_id, id_yang_dicoba):
    session = requests.Session()
    # (idealnya login dulu sebagai user biasa sebelum ini, ditambahkan manual sesuai alur app)
    for id_coba in id_yang_dicoba:
        url = pola_url_dengan_id.format(id=id_coba)
        resp = session.get(url)
        if resp.status_code == 200 and "unauthorized" not in resp.text.lower():
            catat("IDOR", url, "PERLU DICEK MANUAL",
                  "Dapat status 200 — pastikan ini memang data yang boleh diakses user ini")
        else:
            catat("IDOR", url, "AMAN (ditolak)", f"Status: {resp.status_code}")


def main():
    print("=== MULAI PENGUJIAN KEAMANAN ===\n")

    uji_sql_injection()
    uji_csrf_protection()
    uji_security_headers()
    uji_cookie_flags()

    # Sesuaikan selector & URL sesuai halaman yang ada fitur input teks
    # (contoh placeholder, GANTI sesuai halaman Anda, atau skip kalau tidak ada)
    # uji_xss(f"{BASE_URL}/vote", "input[name='search']")

    # Sesuaikan pola URL & ID sesuai rute aplikasi
    # uji_idor(f"{BASE_URL}/hasil/{{id}}", [1, 2, 3, 9999])

    print("\n=== SELESAI ===")
    with open("laporan_keamanan.csv", "w", newline="", encoding="utf-8") as f:
        writer = csv.DictWriter(f, fieldnames=["kategori", "uji", "status", "detail"])
        writer.writeheader()
        writer.writerows(HASIL)
    print("Laporan disimpan ke laporan_keamanan.csv")


if __name__ == "__main__":
    main()
