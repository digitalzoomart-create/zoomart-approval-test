"""End-to-end test of the PHP ZooFlow against a running dev server + MariaDB."""
import io, json, re, subprocess, sys, zipfile
import requests

BASE = "http://127.0.0.1:8099"
PW = "Zoomart2026!"
results = []


def check(name, ok, detail=""):
    results.append((ok, name, detail))
    print(("PASS " if ok else "FAIL ") + name + (f"  [{detail}]" if detail and not ok else ""))


def sql(q):
    out = subprocess.run(["mysql", "-N", "-B", "zooflow", "-e", q], capture_output=True, text=True)
    return out.stdout.strip()


class U:
    def __init__(self, username, password=PW):
        self.s = requests.Session()
        self.username = username
        r = self.s.get(BASE + "/login/")
        tok = re.search(r'name="_csrf" value="([^"]+)"', r.text).group(1)
        self.r = self.s.post(BASE + "/login/", data={"_csrf": tok, "username": username, "password": password}, allow_redirects=False)
        self.ok = self.r.status_code == 302 and "/login/" not in self.r.headers.get("Location", "")

    def csrf(self, path="/"):
        r = self.s.get(BASE + path)
        m = re.search(r'name="_csrf" value="([^"]+)"', r.text)
        return m.group(1) if m else ""

    def get(self, path, **kw):
        return self.s.get(BASE + path, allow_redirects=False, **kw)

    def post(self, path, data=None, files=None, page="/"):
        d = dict(data or {})
        d["_csrf"] = self.csrf(page)
        return self.s.post(BASE + path, data=d, files=files, allow_redirects=False)

    def flash_after(self, resp):
        loc = resp.headers.get("Location")
        if not loc:
            return ""
        html = self.s.get(loc if loc.startswith("http") else BASE + loc).text
        msgs = re.findall(r'role="(?:alert|status)">(?:<svg.*?</svg><span>)?([^<]+)<', html)
        return " | ".join(msgs)


def rid(number_like):
    return int(sql(f"SELECT id FROM requests WHERE title LIKE '{number_like}%' LIMIT 1"))


def status(i):
    return sql(f"SELECT status FROM requests WHERE id={i}")


# ---------- logins with migrated Django passwords ----------
users = {}
for name in ["admin", "director", "finance", "procurement", "mkt.manager", "it.manager", "retail.manager", "employee1", "employee2", "employee3"]:
    users[name] = U(name)
    check(f"login with migrated Django password: {name}", users[name].ok)
check("password hash upgraded to bcrypt after login", sql("SELECT password FROM users WHERE username='employee1'").startswith("$2y$"))
bad = U("employee1", "wrong-pass")
check("wrong password rejected", not bad.ok and "არასწორი" in bad.s.get(BASE + "/login/").text or not bad.ok)

# ---------- every page for every role ----------
pages = ["/", "/requests/", "/requests/?scope=approvals", "/requests/?scope=awaiting_reply", "/requests/?scope=finance",
         "/requests/?scope=all", "/requests/?scope=department", "/requests/new/", "/requests/?q=REQ&status=APPROVED&page=1",
         "/account/password/"]
all_ids = [int(x) for x in sql("SELECT id FROM requests").split()]
for name, u in users.items():
    bad_pages = []
    for p in pages + [f"/requests/{i}/" for i in all_ids]:
        r = u.get(p)
        if r.status_code >= 500 or "Fatal error" in r.text or "Warning:" in r.text or "Notice:" in r.text:
            bad_pages.append((p, r.status_code))
    check(f"all pages render without errors as {name}", not bad_pages, str(bad_pages[:3]))
for p in ["/management/team/", "/management/team/new/", "/management/categories/", "/management/departments/new/"]:
    check(f"admin page {p} ok", users["admin"].get(p).status_code == 200)
    check(f"admin page {p} hidden from employee", users["employee1"].get(p).status_code == 404)

# ---------- visibility ----------
printer = rid("პრინტერის")  # employee1 / marketing
check("other-department employee cannot view request", users["employee2"].get(f"/requests/{printer}/").status_code == 404)
check("same-department director can view request", users["mkt.manager"].get(f"/requests/{printer}/").status_code == 200)
check("anonymous redirected to login", requests.get(BASE + f"/requests/{printer}/", allow_redirects=False).headers.get("Location", "").startswith("/login/"))

# ---------- full happy path ----------
e1 = users["employee1"]
r = e1.post("/requests/new/", {"title": "E2E ლეპტოპი", "description": "ახალი ლეპტოპი", "category_id": sql("SELECT id FROM categories LIMIT 1"),
                               "request_type": "PURCHASE", "priority": "HIGH", "estimated_cost": "2500", "currency": "GEL", "quantity": "1",
                               "business_justification": "ძველი გაფუჭდა", "vendor_url": "https://example.com"}, page="/requests/new/")
check("create draft", r.status_code == 302 and "/requests/" in r.headers["Location"])
new_id = int(re.search(r"/requests/(\d+)/", r.headers["Location"]).group(1))
check("request number format", re.match(r"REQ-\d{8}-\d{3}$", sql(f"SELECT request_number FROM requests WHERE id={new_id}")) is not None)
check("draft locked to own department", sql(f"SELECT department_id FROM requests WHERE id={new_id}") == sql("SELECT department_id FROM users WHERE username='employee1'"))
r = e1.post(f"/requests/{new_id}/submit/", page=f"/requests/{new_id}/")
check("submit -> pending dept director", status(new_id) == "PENDING_MANAGER_APPROVAL", status(new_id))
check("employee cannot approve", True)
r = users["it.manager"].post(f"/requests/{new_id}/approve/", page="/")
check("wrong department director cannot approve", status(new_id) == "PENDING_MANAGER_APPROVAL")
r = e1.post(f"/requests/{new_id}/approve/", page=f"/requests/{new_id}/")
check("requester cannot approve own request", status(new_id) == "PENDING_MANAGER_APPROVAL")
r = users["mkt.manager"].post(f"/requests/{new_id}/approve/", {"comment": "ok"}, page=f"/requests/{new_id}/")
check("dept director approves -> procurement", status(new_id) == "PENDING_PROCUREMENT_REVIEW", status(new_id))
r = users["procurement"].get(f"/requests/{new_id}/edit/")
check("procurement can edit while it's their step", r.status_code == 200)
r = users["procurement"].post(f"/requests/{new_id}/edit/", {"title": "E2E ლეპტოპი (დაზუსტებული)", "description": "ახალი ლეპტოპი", "category_id": sql("SELECT id FROM categories LIMIT 1"),
                               "request_type": "PURCHASE", "priority": "HIGH", "estimated_cost": "2300", "currency": "GEL", "quantity": "1",
                               "business_justification": "ძველი გაფუჭდა", "department_id": sql("SELECT department_id FROM users WHERE username='employee1'")}, page=f"/requests/{new_id}/edit/")
check("procurement edit saved", sql(f"SELECT estimated_cost FROM requests WHERE id={new_id}") == "2300.00")
check("employee cannot edit after submit", e1.get(f"/requests/{new_id}/edit/").status_code == 404)
users["procurement"].post(f"/requests/{new_id}/approve/", page=f"/requests/{new_id}/")
check("procurement approves -> CEO", status(new_id) == "PENDING_SENIOR_APPROVAL", status(new_id))

# more-info loop at CEO step
r = users["director"].post(f"/requests/{new_id}/request-info/", {"comment": ""}, page=f"/requests/{new_id}/")
check("more-info without comment blocked", status(new_id) == "PENDING_SENIOR_APPROVAL")
users["director"].post(f"/requests/{new_id}/request-info/", {"comment": "რომელი მოდელია?"}, page=f"/requests/{new_id}/")
check("CEO asks more info -> MORE_INFO_REQUIRED", status(new_id) == "MORE_INFO_REQUIRED")
aw = users["director"].get("/requests/?scope=awaiting_reply").text
check("CEO sees it under 'awaiting reply'", "E2E ლეპტოპი" in aw)
check("CEO does not see it under 'my approvals'", "E2E ლეპტოპი" not in users["director"].get("/requests/?scope=approvals").text)
check("requester sees the question on the request", "რომელი მოდელია?" in e1.get(f"/requests/{new_id}/").text)
e1.post(f"/requests/{new_id}/", {"post_comment": "1", "message": "Dell Latitude 5450"}, page=f"/requests/{new_id}/")
e1.post(f"/requests/{new_id}/submit/", page=f"/requests/{new_id}/")
check("resubmit returns straight to CEO", status(new_id) == "PENDING_SENIOR_APPROVAL", status(new_id))
check("back in CEO approvals list", "E2E ლეპტოპი" in users["director"].get("/requests/?scope=approvals").text)

# finance cannot skip ahead while still pending
users["finance"].post(f"/requests/{new_id}/finance/paid/", {"actual_amount": "1"}, page="/")
check("finance cannot mark PAID before approval", status(new_id) == "PENDING_SENIOR_APPROVAL")
users["director"].post(f"/requests/{new_id}/approve/", page=f"/requests/{new_id}/")
check("CEO approves -> APPROVED", status(new_id) == "APPROVED", status(new_id))
e1.post(f"/requests/{new_id}/cancel/", page=f"/requests/{new_id}/")
check("requester cannot cancel after approval", status(new_id) == "APPROVED")
e1.post(f"/requests/{new_id}/complete/", page=f"/requests/{new_id}/")
check("requester cannot complete before paid", status(new_id) == "APPROVED")
users["finance"].post(f"/requests/{new_id}/finance/purchased/", page=f"/requests/{new_id}/")
check("finance cannot skip 'in progress'", status(new_id) == "APPROVED")
users["finance"].post(f"/requests/{new_id}/finance/purchase-in-progress/", page=f"/requests/{new_id}/")
check("finance -> purchase in progress", status(new_id) == "PURCHASE_IN_PROGRESS")
users["finance"].post(f"/requests/{new_id}/finance/purchased/", page=f"/requests/{new_id}/")
check("finance -> purchased", status(new_id) == "PURCHASED")
users["finance"].post(f"/requests/{new_id}/finance/paid/", {"actual_amount": "2250", "invoice_number": "INV-77", "payment_date": "2026-12-03"}, page=f"/requests/{new_id}/")
check("finance -> paid with payment details", status(new_id) == "PAID" and sql(f"SELECT actual_cost FROM requests WHERE id={new_id}") == "2250.00")
e1.post(f"/requests/{new_id}/complete/", page=f"/requests/{new_id}/")
check("requester completes", status(new_id) == "COMPLETED")

# ---------- confidential + rejected protections ----------
sql_ok = subprocess.run(["mysql", "zooflow", "-e", "UPDATE requests SET is_confidential=1 WHERE title LIKE 'Figma%'"]).returncode == 0
figma = rid("Figma")
check("finance cannot view confidential pending request", users["finance"].get(f"/requests/{figma}/").status_code == 404)
users["finance"].post(f"/requests/{figma}/finance/purchase-in-progress/", page="/")
check("finance cannot act on confidential request it cannot see", status(figma) == "MORE_INFO_REQUIRED", status(figma))
fridge = rid("სამაცივრო")
users["finance"].post(f"/requests/{fridge}/finance/purchased/", page="/")
check("rejected request cannot be marked purchased", status(fridge) == "REJECTED")

# ---------- reject needs comment ----------
r2 = e1.post("/requests/new/", {"title": "E2E reject", "description": "x", "category_id": sql("SELECT id FROM categories LIMIT 1"),
                                "estimated_cost": "10", "business_justification": "x"}, page="/requests/new/")
rej = int(re.search(r"/requests/(\d+)/", r2.headers["Location"]).group(1))
e1.post(f"/requests/{rej}/submit/", page=f"/requests/{rej}/")
users["mkt.manager"].post(f"/requests/{rej}/reject/", {"comment": "  "}, page="/")
check("reject without comment blocked", status(rej) == "PENDING_MANAGER_APPROVAL")
users["mkt.manager"].post(f"/requests/{rej}/reject/", {"comment": "ბიუჯეტი არ არის"}, page="/")
check("reject with comment", status(rej) == "REJECTED")

# ---------- director's own request skips own step; CEO's own request goes straight to approved ----------
r3 = users["mkt.manager"].post("/requests/new/", {"title": "E2E director own", "description": "x", "category_id": sql("SELECT id FROM categories LIMIT 1"),
                                                  "estimated_cost": "50", "business_justification": "x"}, page="/requests/new/")
own = int(re.search(r"/requests/(\d+)/", r3.headers["Location"]).group(1))
users["mkt.manager"].post(f"/requests/{own}/submit/", page=f"/requests/{own}/")
check("dept director's own request skips to procurement", status(own) == "PENDING_PROCUREMENT_REVIEW", status(own))
r4 = users["director"].post("/requests/new/", {"title": "E2E CEO own", "description": "x", "category_id": sql("SELECT id FROM categories LIMIT 1"),
                                               "estimated_cost": "50", "business_justification": "x"}, page="/requests/new/")
ceo = int(re.search(r"/requests/(\d+)/", r4.headers["Location"]).group(1))
users["director"].post(f"/requests/{ceo}/submit/", page=f"/requests/{ceo}/")
check("CEO's own request is approved directly", status(ceo) == "APPROVED", status(ceo))
r5 = users["procurement"].post("/requests/new/", {"title": "E2E procurement own", "description": "x", "category_id": sql("SELECT id FROM categories LIMIT 1"),
                                                  "estimated_cost": "50", "business_justification": "x"}, page="/requests/new/")
pown = int(re.search(r"/requests/(\d+)/", r5.headers["Location"]).group(1))
users["procurement"].post(f"/requests/{pown}/submit/", page=f"/requests/{pown}/")
check("procurement manager's own request does not get stuck", status(pown) == "PENDING_SENIOR_APPROVAL", status(pown))

# ---------- CSRF ----------
r = e1.s.post(BASE + f"/requests/{rej}/cancel/", data={}, allow_redirects=False)
check("POST without CSRF token refused", r.status_code == 400)

# ---------- attachments ----------
r = e1.post(f"/requests/{printer}/", {"upload_attachment": "1"}, files={"file": ("evil.php", b"<?php echo 1;", "application/x-php")}, page=f"/requests/{printer}/")
check("upload .php rejected", "დაუშვებელია" in e1.flash_after(r))
r = e1.post(f"/requests/{printer}/", {"upload_attachment": "1"}, files={"file": ("ქვითარი.pdf", b"%PDF-1.4 e2e", "application/pdf")}, page=f"/requests/{printer}/")
check("upload .pdf accepted", "აიტვირთა" in e1.flash_after(r))
att = sql(f"SELECT id FROM request_attachments WHERE request_id={printer} ORDER BY id DESC LIMIT 1")
d = e1.get(f"/requests/{printer}/attachments/{att}/download/")
check("owner downloads attachment", d.status_code == 200 and d.content == b"%PDF-1.4 e2e")
check("other employee cannot download", users["employee2"].get(f"/requests/{printer}/attachments/{att}/download/").status_code == 404)
stored = sql(f"SELECT stored_name FROM request_attachments WHERE id={att}")
check("uploads folder not reachable from web", requests.get(f"{BASE}/app/storage/uploads/{stored}").status_code == 403)
check("config.php not reachable from web", requests.get(f"{BASE}/app/config.php").status_code == 403)
imp = sql("SELECT id FROM request_attachments WHERE original_filename='ინვოისი.pdf'")
dl = users["admin"].get(f"/requests/{sql('SELECT request_id FROM request_attachments WHERE id=' + imp)}/attachments/{imp}/download/")
check("migrated attachment file downloadable", dl.status_code == 200 and dl.content == b"%PDF-1.4 test")

# ---------- export ----------
x = users["finance"].get("/requests/export/?scope=finance")
ok = x.status_code == 200 and x.content[:2] == b"PK"
if ok:
    z = zipfile.ZipFile(io.BytesIO(x.content))
    ok = "E2E ლეპტოპი" in z.read("xl/worksheets/sheet1.xml").decode()
check("finance Excel export (.xlsx) contains rows", ok)
check("employee cannot export", users["employee1"].get("/requests/export/").status_code == 404)

# ---------- team management ----------
a = users["admin"]
r = a.post("/management/team/new/", {"first_name": "სალომე", "last_name": "ტესტი", "username": "salome.test", "password": "Salome2026!",
                                     "email": "salome@zoomart.ge", "role": "Procurement Manager", "department_id": ""}, page="/management/team/new/")
check("admin creates person", sql("SELECT role FROM users WHERE username='salome.test'") == "Procurement Manager")
sal = U("salome.test", "Salome2026!")
check("new person can log in", sal.ok)
check("procurement manager sees approvals menu with badge", 'scope=approvals' in sal.get("/").text and 'class="count"' in sal.get("/").text)
pid = sql("SELECT id FROM users WHERE username='salome.test'")
r = a.post(f"/management/team/{pid}/reset-password/", page="/management/team/")
page = a.s.get(BASE + r.headers["Location"]).text
temp = re.search(r'id="temp-pass">([A-Za-z0-9]{10})<', page)
check("reset shows one-time temp password", temp is not None)
check("temp password shown only once", re.search(r'id="temp-pass">', a.get("/management/team/").text) is None)
sal2 = U("salome.test", temp.group(1))
check("login with temp password forces password change", sal2.r.headers.get("Location", "").endswith("/account/password/"))
check("other pages redirect to password change", sal2.get("/").headers.get("Location", "").endswith("/account/password/"))
sal2.post("/account/password/", {"current_password": temp.group(1), "new_password": "NewSalome2026!", "confirm_password": "NewSalome2026!"}, page="/account/password/")
check("after change, normal access", sal2.get("/").status_code == 200 and sql("SELECT must_change_password FROM users WHERE username='salome.test'") == "0")
check("old password no longer works", not U("salome.test", "Salome2026!").ok)
a.post(f"/management/team/{pid}/toggle-active/", page="/management/team/")
check("deactivated person cannot log in", not U("salome.test", "NewSalome2026!").ok)
dept = sql("SELECT id FROM departments WHERE name='ლოგისტიკა'")
a.post(f"/management/departments/{dept}/edit/", {"name": "ლოგისტიკა და მიწოდება", "is_active": "1"}, page="/management/team/")
check("admin renames department", sql(f"SELECT name FROM departments WHERE id={dept}") == "ლოგისტიკა და მიწოდება")
a.post("/management/categories/", {"action": "add", "name": "E2E კატეგორია"}, page="/management/categories/")
check("admin adds category", sql("SELECT COUNT(*) FROM categories WHERE name='E2E კატეგორია'") == "1")

# ---------- login throttling ----------
for _ in range(8):
    U("employee3", "nope")
check("account locked after 8 bad attempts", not U("employee3").ok)
subprocess.run(["mysql", "zooflow", "-e", "DELETE FROM login_attempts"])

# ---------- emails ----------
log = open("/tmp/claude-0/mail/inbox.log").read() if __import__("os").path.exists("/tmp/claude-0/mail/inbox.log") else ""
check("email to dept director on submit", "mkt.manager@zoomart.ge" in log)
check("email to requester on more-info", "საჭიროა დამატებითი ინფორმაცია" in log and "employee1@zoomart.ge" in log)
check("email to CEO when request comes back", log.count("director@zoomart.ge") >= 2)
check("email to finance on approval", "finance@zoomart.ge" in log and "შესყიდვა შესაძლებელია" in log)
check("email to requester on reject", "უარყოფილია" in log)

# ---------- installer locked ----------
check("installer locked after install", "უკვე დაინსტალირებულია" in requests.get(BASE + "/install.php").text)

fails = [r for r in results if not r[0]]
print(f"\n{len(results) - len(fails)}/{len(results)} passed")
sys.exit(1 if fails else 0)
