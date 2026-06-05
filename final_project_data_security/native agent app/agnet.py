import sys
import psutil
import time
import threading
from PyQt6.QtWidgets import *
from PyQt6.QtCore import Qt, QTimer

# ================= CONFIG =================

ALLOWED = set([
    "chrome.exe",

    # Browsers for demo
    "brave.exe",

    # Development
    "code.exe",
    "php.exe",
    "node.exe",

    # Laravel / Vue
    "cmd.exe",
    "powershell.exe",
    "windowsterminal.exe",

    # XAMPP
    "xampp-control.exe",
    "httpd.exe",
    "mysqld.exe",

    # Recording
    "obs64.exe",

    # File explorer
    "explorer.exe"
])

RESTRICTED_BROWSERS = [
    "msedge.exe", "firefox.exe", "opera.exe", "iexplore.exe", "vivaldi.exe", "tor.exe"
]

RESTRICTED_OFFICE = [
    "winword.exe", "excel.exe", "powerpnt.exe", "outlook.exe", "onenote.exe", "mspub.exe","access.exe" , "olk.exe"
]

RESTRICTED_APPS = [

    # Communication
    "telegram.exe",
    "whatsapp.exe",
    "whatsapp.root.exe",
    "signal.exe",
    "slack.exe",
    "skypeforbusiness.exe",
    
    "zoom.exe",
    "teams.exe",
    "discord.exe",
    "skype.exe",
    "webex.exe",
    "gotomeeting.exe",
    "bluejeans.exe",
    "jitsi.exe",
    "viber.exe",
    

    # Remote Access
    "anydesk.exe",
    "teamviewer.exe",

    # AI Tools
    "chatgpt.exe",
    "mscopilot.exe",
    "cursor.exe",
    "claude.exe",
    "perplexity.exe",
    "gemini.exe",
    "bard.exe",
    "groq.exe",
    "luma.exe",
    "phoenix.exe",
    "aiguru.exe",
    "aider.exe",

    # AI Development Tools
    "windsurf.exe",
    "codeium.exe",
    "tabnine.exe",
    "copilot.exe",
    "codegeex.exe",
    "aixcoder.exe",

]

RESTRICTED = set(
    RESTRICTED_BROWSERS +
    RESTRICTED_OFFICE +
    RESTRICTED_APPS
)

IGNORE = ["system", "svchost.exe", "explorer.exe", "services.exe", "lsass.exe"]

REFRESH_INTERVAL = 3000

# ==========================================

logs = []

# ================= AGENT ==================

class Agent:
    def __init__(self):
        self.running = True

    def scan(self):
        apps = []
        for p in psutil.process_iter(['pid', 'name']):
            try:
                name = p.info['name']
                if name:
                    apps.append((p.info['pid'], name.lower()))
            except:
                pass
        return apps

    def run(self):
        while self.running:
            apps = self.scan()

            for pid, app in apps:

                if app in IGNORE:
                    continue

                if app in RESTRICTED:
                    try:
                        psutil.Process(pid).terminate()
                        msg = f"🚨 KILLED {app} (Restricted App)"
                        print(msg)
                        logs.append(msg)
                    except:
                        pass

                elif app not in ALLOWED:
                    msg = f"⚠️ ALERT {app} (Unknown App)"
                    print(msg)
                    logs.append(msg)

            time.sleep(3)


# ================= UI =====================

class MonitorUI(QWidget):
    def __init__(self):
        super().__init__()
        self.setWindowTitle("Proctor Monitor Pro")
        self.setGeometry(200, 200, 1000, 700)

        layout = QVBoxLayout()

        title = QLabel("🛡️ Proctor Monitoring System")
        title.setStyleSheet("font-size:20px; font-weight:bold;")
        layout.addWidget(title)

        # Search
        self.search_input = QLineEdit()
        self.search_input.setPlaceholderText("Search process...")
        self.search_input.textChanged.connect(self.load_processes)
        layout.addWidget(self.search_input)

        # Table
        self.table = QTableWidget()
        self.table.setColumnCount(7)
        self.table.setHorizontalHeaderLabels(["PID", "Name", "Status", "Reason", "Kill", "Allow","Restricted"])
        layout.addWidget(self.table)

        # Logs
        self.log_box = QTextEdit()
        self.log_box.setReadOnly(True)
        layout.addWidget(self.log_box)

        self.setLayout(layout)

        # Timer
        self.timer = QTimer()
        self.timer.timeout.connect(self.refresh_all)
        self.timer.start(REFRESH_INTERVAL)

        self.refresh_all()

    def get_reason(self, app):
        if app in RESTRICTED_BROWSERS:
            return "Restricted Browser"
        elif app in RESTRICTED_OFFICE:
            return "Office Not Allowed"
        elif app in RESTRICTED_APPS:
            return "Communication / Cheating Tool"
        elif app not in ALLOWED and app not in IGNORE:
            return "Unknown Application"
        return "Allowed"

    def refresh_all(self):
        self.load_processes()
        self.update_logs()

    def load_processes(self):
        self.table.setRowCount(0)
        search = self.search_input.text().lower()

        for proc in psutil.process_iter(['pid', 'name']):
            try:
                name = proc.info['name']
                if not name:
                    continue

                app = name.lower()
                pid = proc.info['pid']

                if search and search not in app:
                    continue

                row = self.table.rowCount()
                self.table.insertRow(row)

                self.table.setItem(row, 0, QTableWidgetItem(str(pid)))

                name_item = QTableWidgetItem(name)
                self.table.setItem(row, 1, name_item)

                status_item = QTableWidgetItem()
                reason = self.get_reason(app)

                if app in RESTRICTED:
                    status_item.setText("BLOCKED")
                    status_item.setBackground(Qt.GlobalColor.red)

                elif app not in ALLOWED and app not in IGNORE:
                    status_item.setText("ALERT")
                    status_item.setBackground(Qt.GlobalColor.yellow)

                else:
                    status_item.setText("ALLOWED")
                    status_item.setBackground(Qt.GlobalColor.green)

                self.table.setItem(row, 2, status_item)
                self.table.setItem(row, 3, QTableWidgetItem(reason))

                # Kill
                kill_btn = QPushButton("Kill")
                kill_btn.clicked.connect(lambda _, p=pid: self.kill_process(p))
                self.table.setCellWidget(row, 4, kill_btn)

                # Allow
                allow_btn = QPushButton("Allow")
                allow_btn.clicked.connect(lambda _, a=app: self.allow_app(a))
                self.table.setCellWidget(row, 5, allow_btn)
                
                # Restrict
                restrict_btn = QPushButton("Restrict")
                restrict_btn.setStyleSheet(
                    "background-color:red;color:white;font-weight:bold;"
                )

                restrict_btn.clicked.connect(
                   lambda _, a=app, p=pid: self.restrict_app(a, p)
                )

                self.table.setCellWidget(row, 6, restrict_btn)

            except:
                pass

    def kill_process(self, pid):
        try:
            psutil.Process(pid).terminate()
            msg = f"❌ Manually killed PID {pid}"
            logs.append(msg)
            QMessageBox.information(self, "Done", msg)
        except Exception as e:
            QMessageBox.warning(self, "Error", str(e))

    def allow_app(self, app):
        ALLOWED.add(app)
        msg = f"✅ {app} added to whitelist"
        logs.append(msg)
        QMessageBox.information(self, "Allowed", msg)
    
    def restrict_app(self, app, pid):
        try:
            psutil.Process(pid).terminate()
        except:
            pass

        RESTRICTED.add(app)

        if app in ALLOWED:
            ALLOWED.remove(app)

        msg = f"🚨 {app} added to restricted list"

        logs.append(msg)

        QMessageBox.information(
            self,
            "Restricted",
            msg
        )

        self.load_processes()


    def update_logs(self):
        self.log_box.clear()
        self.log_box.append("\n".join(logs[-20:]))


# ================= MAIN ===================

if __name__ == "__main__":

    agent = Agent()
    t = threading.Thread(target=agent.run, daemon=True)
    t.start()

    app = QApplication(sys.argv)
    window = MonitorUI()
    window.show()
    sys.exit(app.exec())