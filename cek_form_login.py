# cek_form_login.py
from selenium import webdriver
from selenium.webdriver.chrome.options import Options

opts = Options()
opts.add_argument("--headless=new")
driver = webdriver.Chrome(options=opts)
driver.get("http://localhost:8000/login")

print("=== JUDUL HALAMAN ===")
print(driver.title)
print("\n=== SEMUA ELEMEN <input> ===")
for el in driver.find_elements("tag name", "input"):
    print(f"name={el.get_attribute('name')!r}, id={el.get_attribute('id')!r}, "
          f"type={el.get_attribute('type')!r}, placeholder={el.get_attribute('placeholder')!r}")

driver.save_screenshot("screenshot_login.png")
print("\nScreenshot disimpan ke screenshot_login.png")
driver.quit()