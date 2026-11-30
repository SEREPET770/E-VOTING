# cek_error_login.py
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.chrome.options import Options
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
import time

opts = Options()
opts.add_argument("--headless=new")
driver = webdriver.Chrome(options=opts)

driver.get("http://localhost:8000/login")
wait = WebDriverWait(driver, 10)
wait.until(EC.presence_of_element_located((By.NAME, "identifier"))).send_keys("NIA_SALAH_SENGAJA")
driver.find_element(By.NAME, "password").send_keys("password_salah_sengaja")
driver.find_element(By.CSS_SELECTOR, "button[type='submit']").click()

time.sleep(3)  # tunggu wajar, tanpa nebak selector dulu

print("URL setelah submit:", driver.current_url)
print("\n=== Teks body halaman (untuk cari pesan error) ===")
print(driver.find_element(By.TAG_NAME, "body").text[:1500])

driver.save_screenshot("screenshot_setelah_gagal_login.png")
driver.quit()