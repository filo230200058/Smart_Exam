import cv2
import os
import csv
import time
import argparse
import requests
from datetime import datetime
from collections import deque
from ultralytics import YOLO

# =========================
# 0) ARGUMENTS
# =========================
parser = argparse.ArgumentParser(description='AI Proctoring Simple')
parser.add_argument('--student_id', type=int, default=1, help='Student ID')
parser.add_argument('--exam_id', type=int, default=1, help='Exam ID')
args = parser.parse_args()

STUDENT_ID = args.student_id
EXAM_ID = args.exam_id

# Notify Laravel that AI has started
try:
    response = requests.post("http://127.0.0.1:8000/api/ai/session/start", data={
        'student_id': STUDENT_ID,
        'exam_id': EXAM_ID
    })
    if response.status_code == 200:
        print("🌐 AI Session started notification sent to Laravel.")
    else:
        print(f"❌ Failed to send start notification. Status: {response.status_code}")
except Exception as e:
    print(f"❌ Error notifying Laravel: {e}")

MODEL = r"runs\classify\train2\weights\best.pt"
model = YOLO(MODEL)

# ----------------------------
# Create folders for evidence/logs
# ----------------------------
os.makedirs("evidence", exist_ok=True)
os.makedirs("logs", exist_ok=True)

log_file = r"logs\alerts.csv"

# Create CSV file if not exists
if not os.path.exists(log_file):
    with open(log_file, "w", newline="", encoding="utf-8") as f:
        writer = csv.writer(f)
        writer.writerow(["timestamp", "pred_label", "pred_conf", "decision", "image_path"])

# ----------------------------
# Camera
# ----------------------------
cap = None
for idx in [0, 1, 2, 3, 4, 5]:
    c = cv2.VideoCapture(idx)
    if c.isOpened():
        cap = c
        print("✅ Camera index:", idx)
        break

if cap is None:
    raise RuntimeError("❌ No camera found. Try another index.")

# ----------------------------
# Decision history
# ----------------------------
history = deque(maxlen=15)

# منع تكرار حفظ الصور كل frame
last_alert_time = 0
alert_interval = 3  # seconds

while True:
    ret, frame = cap.read()
    if not ret:
        break

    # prediction on current frame
    res = model.predict(frame, imgsz=224, verbose=False)[0]
    cls = int(res.probs.top1)
    conf = float(res.probs.top1conf)
    label = model.names[cls]

    # save current prediction into history
    history.append((label, conf))

    # temporal voting
    cheat_votes = sum(1 for l, c in history if l == "cheating" and c >= 0.60)
    decision = "CHEATING" if cheat_votes >= 8 else "NORMAL"

    # ----------------------------
    # Evidence logging
    # ----------------------------
    current_time = time.time()

    if decision == "CHEATING" and (current_time - last_alert_time >= alert_interval):
        timestamp = datetime.now().strftime("%Y-%m-%d_%H-%M-%S")
        image_path = rf"evidence\cheating_{timestamp}.jpg"

        # save current frame as evidence
        cv2.imwrite(image_path, frame)

        # save alert row in csv
        with open(log_file, "a", newline="", encoding="utf-8") as f:
            writer = csv.writer(f)
            writer.writerow([timestamp, label, f"{conf:.2f}", decision, image_path])

        print(f"⚠ Alert saved: {image_path}")
        last_alert_time = current_time

        # Send to Laravel API
        url = "http://127.0.0.1:8000/api/ai/alerts"
        payload = {
            'student_id': STUDENT_ID,
            'exam_id': EXAM_ID,
            'violation_type': f"Cheating detected by YOLO ({label})",
            'confidence_score': round(conf * 100, 2),
        }
        
        try:
            with open(image_path, 'rb') as img_file:
                files = {'screenshot': img_file}
                response = requests.post(url, data=payload, files=files)
                if response.status_code == 201:
                    print("🌐 Alert sent to Laravel successfully!")
                else:
                    print(f"❌ Failed to send alert to Laravel. Status: {response.status_code}")
                    print(response.text)
        except Exception as e:
            print(f"❌ Error sending alert to Laravel: {e}")

    # ----------------------------
    # Draw info on screen
    # ----------------------------
    cv2.putText(frame, f"Pred: {label} ({conf:.2f})", (20, 40),
                cv2.FONT_HERSHEY_SIMPLEX, 1, (255, 255, 255), 2)

    cv2.putText(frame, f"Votes: {cheat_votes}/15", (20, 85),
                cv2.FONT_HERSHEY_SIMPLEX, 1, (255, 255, 255), 2)

    color = (0, 0, 255) if decision == "CHEATING" else (0, 255, 0)
    cv2.putText(frame, f"Decision: {decision}", (20, 130),
                cv2.FONT_HERSHEY_SIMPLEX, 1, color, 2)

    cv2.imshow("Online Exam Proctoring", frame)

    if cv2.waitKey(1) & 0xFF == ord('q'):
        break

cap.release()
cv2.destroyAllWindows()