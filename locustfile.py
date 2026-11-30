from locust import HttpUser, task, between
import itertools

_counter = itertools.count(1)


class PenggunaEVoting(HttpUser):
    wait_time = between(1, 3)

    def on_start(self):
        self.nia = f"DEMO-{next(_counter):04d}"
        self.password = "password_demo"
        self.login()

    def login(self):
        resp = self.client.get("/login")
        token = self._ambil_csrf(resp.text)
        self.client.post("/login", data={
            "identifier": self.nia,
            "password": self.password,
            "_token": token,
        })

    def _ambil_csrf(self, html):
        import re
        m = re.search(r'name="_token" value="([^"]+)"', html)
        return m.group(1) if m else ""

    @task
    def lihat_daftar_kandidat(self):
        self.client.get("/vote")

    @task
    def submit_vote(self):
        resp = self.client.get("/vote")
        token = self._ambil_csrf(resp.text)
        self.client.post("/vote", data={"candidate_id": 1, "_token": token})
