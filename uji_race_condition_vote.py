# uji_race_condition_vote.py
"""
Menguji race condition pada sistem voting: apakah 1 akun bisa tercatat
memilih LEBIH DARI 1 KALI jika mengirim banyak request vote BERSAMAAN.

PENTING: jalankan hanya di dev/demo, dengan akun yang BELUM pernah vote
sebelumnya (reset dulu kalau akun ini sudah pernah dipakai vote).
"""

import re
import time
import threading
import requests
from concurrent.futures import ThreadPoolExecutor

BASE_URL = "http://localhost:8000"
LOGIN_URL = f"{BASE_URL}/login"
VOTE_PAGE_URL = f"{BASE_URL}/vote"
VOTE_SUBMIT_URL = f"{BASE_URL}/vote"   # SESUAIKAN setelah cek route:list

IDENTIFIER = "NIA_AKUN_DEMO_BELUM_VOTE"
PASSWORD = "PASSWORD_AKUN_DEMO"
CANDIDATE_ID = 1
JUMLAH_REQUEST_BERSAMAAN = 15


def ambil_csrf(html):
    m = re.search(r'name="_token" value="([^"]+)"', html)
    return m.group(1) if m else None


def login_dan_dapatkan_session():
    session = requests.Session()
    resp = session.get(LOGIN_URL)
    token = ambil_csrf(resp.text)
    resp_login = session.post(LOGIN_URL, data={
        "nia_pbsb": IDENTIFIER,
        "password": PASSWORD,
        "_token": token,
    }, allow_redirects=False)

    if resp_login.status_code not in (302,) or "login" in resp_login.headers.get("Location", ""):
        raise RuntimeError("Login gagal — cek kredensial IDENTIFIER/PASSWORD di skrip ini.")
    return session


def kirim_vote(session, token, barrier, index):
    barrier.wait()  # semua thread berhenti di sini, dilepas BERSAMAAN
    t0 = time.time()
    resp = session.post(VOTE_SUBMIT_URL, data={
        "candidate_id": CANDIDATE_ID,
        "_token": token,
    }, allow_redirects=False)
    waktu = round(time.time() - t0, 3)
    return {
        "index": index,
        "status_code": resp.status_code,
        "waktu_detik": waktu,
        "location": resp.headers.get("Location", ""),
    }


def main():
    print("1. Login untuk mendapatkan session...")
    session = login_dan_dapatkan_session()
    print("   Login berhasil.\n")

    print("2. Mengambil CSRF token dari halaman vote...")
    resp_vote_page = session.get(VOTE_PAGE_URL)
    token = ambil_csrf(resp_vote_page.text)
    if not token:
        print("   GAGAL: token tidak ditemukan. Cek apakah halaman vote butuh login (redirect ke login?)")
        print("   URL setelah GET /vote:", resp_vote_page.url)
        return
    print("   Token didapat.\n")

    print(f"3. Mengirim {JUMLAH_REQUEST_BERSAMAAN} request POST /vote BERSAMAAN dari akun yang sama...\n")
    barrier = threading.Barrier(JUMLAH_REQUEST_BERSAMAAN)
    hasil = []
    with ThreadPoolExecutor(max_workers=JUMLAH_REQUEST_BERSAMAAN) as executor:
        futures = [
            executor.submit(kirim_vote, session, token, barrier, i)
            for i in range(JUMLAH_REQUEST_BERSAMAAN)
        ]
        for f in futures:
            hasil.append(f.result())

    for r in sorted(hasil, key=lambda x: x["index"]):
        tampak_diterima = r["status_code"] == 302 and "login" not in r["location"]
        print(f"  Request #{r['index']}: status={r['status_code']}, "
              f"waktu={r['waktu_detik']}s, diterima={'YA' if tampak_diterima else 'tidak'}")

    jumlah_diterima = sum(1 for r in hasil if r["status_code"] == 302 and "login" not in r["location"])
    print(f"\n=== RINGKASAN RESPONS SERVER ===")
    print(f"Request yang tampak 'diterima' server: {jumlah_diterima} dari {JUMLAH_REQUEST_BERSAMAAN}")
    print("\n⚠️  INI BELUM FINAL. Langkah wajib berikutnya: cek LANGSUNG ke database,")
    print("    berapa baris tercatat di tabel suara/votes untuk akun ini.")
    print("    Jalankan query SQL yang saya berikan setelah ini.")


if __name__ == "__main__":
    main()
