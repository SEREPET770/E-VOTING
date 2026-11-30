# uji_beban_selenium.py
"""
Simulasi beberapa user login + vote bersamaan memakai Selenium.
Realistis untuk puluhan concurrent user, BUKAN untuk 2500
(lihat uji_beban_locust.py untuk skala 2500).
"""

import time
import csv
from concurrent.futures import ThreadPoolExecutor, as_completed
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.chrome.options import Options
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

BASE_URL = "http://localhost:8000"
LOGIN_URL = f"{BASE_URL}/login"
VOTE_URL = f"{BASE_URL}/vote"              # sesuaikan rute halaman vote
JUMLAH_USER_SIMULTAN = 30                  # naikkan bertahap, ukur dampaknya
KANDIDAT_SELECTOR = "button[data-candidate-id='1']"  # sesuaikan


def buat_driver():
    opts = Options()
    opts.add_argument("--headless=new")
    opts.add_argument("--window-size=1024,768")
    return webdriver.Chrome(options=opts)


def simulasi_satu_user(user_index, nia, password):
    driver = buat_driver()
    t0 = time.time()
    try:
        driver.get(LOGIN_URL)
        wait = WebDriverWait(driver, 15)
        wait.until(EC.presence_of_element_located((By.NAME, "identifier"))).send_keys(nia)
        driver.find_element(By.NAME, "password").send_keys(password)
        driver.find_element(By.CSS_SELECTOR, "button[type='submit']").click()

        wait.until(EC.url_changes(LOGIN_URL))

        driver.get(VOTE_URL)
        tombol = wait.until(EC.element_to_be_clickable((By.CSS_SELECTOR, KANDIDAT_SELECTOR)))
        tombol.click()

        waktu_total = round(time.time() - t0, 2)
        return {"user": user_index, "status": "SUKSES", "waktu_detik": waktu_total}
    except Exception as e:
        return {"user": user_index, "status": f"GAGAL: {e}", "waktu_detik": round(time.time() - t0, 2)}
    finally:
        driver.quit()


def main():
    # Dalam praktiknya tiap "user" butuh akun berbeda —
    # siapkan daftar akun dummy di sini (jangan pakai 1 akun untuk semua,
    # karena sistem voting biasanya membatasi 1 suara/akun).
    akun_list = [(f"DEMO-{i:04d}", "password_demo") for i in range(JUMLAH_USER_SIMULTAN)]

    hasil = []
    with ThreadPoolExecutor(max_workers=JUMLAH_USER_SIMULTAN) as executor:
        futures = [
            executor.submit(simulasi_satu_user, i, nia, pwd)
            for i, (nia, pwd) in enumerate(akun_list, start=1)
        ]
        for f in as_completed(futures):
            r = f.result()
            print(r)
            hasil.append(r)

    with open("hasil_beban_selenium.csv", "w", newline="", encoding="utf-8") as f:
        writer = csv.DictWriter(f, fieldnames=["user", "status", "waktu_detik"])
        writer.writeheader()
        writer.writerows(hasil)


if __name__ == "__main__":
    main()
