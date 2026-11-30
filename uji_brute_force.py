# uji_brute_force.py
"""
Skrip pengujian keamanan: menguji mekanisme pertahanan login
(rate limiting / lockout / captcha) pada CSSMoRA E-Voting.

PENTING:
- Jalankan HANYA terhadap environment milik sendiri (localhost/dev/staging
  yang Anda punya izin mengujinya).
- Gunakan akun demo, BUKAN akun pemilih/admin sungguhan.
"""

import time
import csv
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.chrome.options import Options
from selenium.common.exceptions import NoSuchElementException, TimeoutException
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

# ====== KONFIGURASI (sesuaikan) ======
BASE_URL = "http://localhost:8000"          # ganti sesuai environment Anda
LOGIN_URL = f"{BASE_URL}/login"
LOGIN_FIELD_NIA = "identifier"                     # name/id attribute field NIA
LOGIN_FIELD_PASSWORD = "password"           # name/id attribute field password
SUBMIT_BUTTON_SELECTOR = "button[type='submit']"

TARGET_NIA = "DEMO-NIA-ANDA"                # NIA akun demo
WRONG_PASSWORDS = [
    "password", "123456", "demo123", "qwerty",
    "admin123", "12345678", TARGET_NIA, "cssmora123",
]
CORRECT_PASSWORD = "PASSWORD_DEMO_ASLI"     # dipakai di percobaan terakhir
DELAY_BETWEEN_ATTEMPTS = 1.0                # jeda antar percobaan (detik)
HEADLESS = True
RESULT_CSV = "hasil_brute_force.csv"


def buat_driver():
    opts = Options()
    if HEADLESS:
        opts.add_argument("--headless=new")
    opts.add_argument("--window-size=1280,800")
    return webdriver.Chrome(options=opts)


def ambil_teks_body_aman(driver):
    """Ambil teks body dengan aman, tahan terhadap StaleElementReferenceException
    yang terjadi kalau halaman sedang redirect/reload."""
    for _ in range(3):
        try:
            return driver.find_element(By.TAG_NAME, "body").text.lower()
        except StaleElementReferenceException:
            time.sleep(0.3)
    return ""


def coba_login(driver, nia, password, percobaan_ke):
    driver.get(LOGIN_URL)
    wait = WebDriverWait(driver, 10)

    try:
        field_nia = wait.until(
            EC.presence_of_element_located((By.NAME, LOGIN_FIELD_NIA))
        )
        field_password = driver.find_element(By.NAME, LOGIN_FIELD_PASSWORD)
    except TimeoutException:
        return {"percobaan": percobaan_ke, "status": "ERROR: form tidak ditemukan"}

    field_nia.clear()
    field_nia.send_keys(nia)
    field_password.clear()
    field_password.send_keys(password)

    t0 = time.time()
    driver.find_element(By.CSS_SELECTOR, SUBMIT_BUTTON_SELECTOR).click()

    def kondisi_selesai(d):
        if d.current_url != LOGIN_URL:
            return True
        body = ambil_teks_body_aman(d)
        return "auth.failed" in body or "auth.throttle" in body or any(
            kw in body for kw in ["terlalu banyak", "too many", "coba lagi dalam", "captcha", "locked", "diblokir"]
        )

    try:
        WebDriverWait(driver, 5).until(kondisi_selesai)
    except TimeoutException:
        pass
    waktu_respon = round(time.time() - t0, 2)

    url_sekarang = driver.current_url
    body_text = ambil_teks_body_aman(driver)

    if url_sekarang != LOGIN_URL:
        status = "LOGIN BERHASIL"
    elif "auth.throttle" in body_text or any(
        kw in body_text for kw in ["terlalu banyak", "too many", "coba lagi dalam", "captcha", "locked", "diblokir"]
    ):
        status = "TERDETEKSI LOCKOUT/RATE-LIMIT"
    elif "auth.failed" in body_text:
        status = "GAGAL (kredensial salah)"
    else:
        status = f"TIDAK DIKENALI (cek manual) - body: {body_text[:200]}"

    return {
        "percobaan": percobaan_ke,
        "nia": nia,
        "password_dicoba": password,
        "status": status,
        "waktu_respon_detik": waktu_respon,
        "url_akhir": url_sekarang,
    }


def main():
    driver = buat_driver()
    hasil_semua = []

    try:
        for i, pwd in enumerate(WRONG_PASSWORDS, start=1):
            hasil = coba_login(driver, TARGET_NIA, pwd, i)
            hasil_semua.append(hasil)
            print(f"[{i}/{len(WRONG_PASSWORDS)}] {hasil['status']} "
                  f"(respon {hasil['waktu_respon_detik']}s)")

            if "LOCKOUT" in hasil["status"]:
                print(">> Sistem mendeteksi lockout/rate-limit. Pengujian defensif BERHASIL.")
                break

            time.sleep(DELAY_BETWEEN_ATTEMPTS)

        # percobaan terakhir dengan password benar, untuk cek apakah
        # akun ikut terkunci meski passwordnya benar (false lockout)
        print("\nMenguji login dengan password BENAR setelah rentetan percobaan gagal...")
        hasil_final = coba_login(driver, TARGET_NIA, CORRECT_PASSWORD, "final")
        hasil_semua.append(hasil_final)
        print(f"Hasil akhir: {hasil_final['status']}")

    finally:
        driver.quit()

    with open(RESULT_CSV, "w", newline="", encoding="utf-8") as f:
        writer = csv.DictWriter(f, fieldnames=hasil_semua[0].keys())
        writer.writeheader()
        writer.writerows(hasil_semua)
    print(f"\nLaporan disimpan ke {RESULT_CSV}")


if __name__ == "__main__":
    main()
