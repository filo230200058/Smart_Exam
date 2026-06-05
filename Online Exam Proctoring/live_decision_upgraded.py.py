import cv2
import os
import csv
import time
import numpy as np
import mediapipe as mp
import argparse
import requests
from datetime import datetime
from ultralytics import YOLO

# =========================
# 0) ARGUMENTS
# =========================
parser = argparse.ArgumentParser(description='AI Proctoring')
parser.add_argument('--student_id', type=int, default=1, help='Student ID')
parser.add_argument('--exam_id', type=int, default=1, help='Exam ID')
args = parser.parse_args()

STUDENT_ID = args.student_id
EXAM_ID = args.exam_id

# =========================
# 1) MODEL PATH
# =========================
MODEL_PATH = r"runs\classify\train2\weights\best.pt"
model = YOLO(MODEL_PATH)

# =========================
# 2) SETTINGS
# =========================
ABSENT_SECONDS = 2.0
LOOKING_AWAY_SECONDS = 2.0

#ALERT_COOLDOWN = 2.0
INFERENCE_EVERY_N_FRAMES = 5

USE_YOLO_CHEATING_RULE = False
YOLO_CONF_THRESHOLD = 0.85
YOLO_CHEATING_SECONDS = 2.0


HEAD_YAW_THRESHOLD = 12

EYE_LEFT_THRESHOLD = 0.40
EYE_RIGHT_THRESHOLD = 0.60

# =========================
# 3) CAMERA SOURCE SETTINGS
# =========================
# "pc" أو "droidcam"
CAMERA_SOURCE = "pc"

# PC Camera

CAMERA_INDEX = 0

# DroidCam
DROIDCAM_IP = "192.168.19.26"
DROIDCAM_PORT = "4747"
DROIDCAM_URL = f"http://{DROIDCAM_IP}:{DROIDCAM_PORT}/video"

# =========================
# 4) LOGGING FOLDERS
# =========================
LOG_DIR = "evidence_logs"
SNAPSHOT_DIR = os.path.join(LOG_DIR, "snapshots")
CSV_PATH = os.path.join(LOG_DIR, "alerts.csv")

os.makedirs(SNAPSHOT_DIR, exist_ok=True)

if not os.path.exists(CSV_PATH):
    with open(CSV_PATH, "w", newline="", encoding="utf-8") as f:
        writer = csv.writer(f)
        writer.writerow([
            "timestamp",
            "decision",
            "reason",
            "camera_source",
            "head_direction",
            "head_yaw",
            "eye_gaze",
            "eye_ratio",
            "looking_away_time",
            "absent_time",
            "yolo_label",
            "yolo_confidence",
            "snapshot_path"
        ])

# =========================
# 5) CAMERA SETUP
# =========================
if CAMERA_SOURCE == "pc":
    print(f"Opening PC Camera index: {CAMERA_INDEX}")
    cap = cv2.VideoCapture(CAMERA_INDEX)

    if not cap.isOpened():
        raise RuntimeError("❌ PC camera not working. جرّب CAMERA_INDEX = 1 أو 2")

    print(f"✅ PC camera connected successfully at index {CAMERA_INDEX}.")

elif CAMERA_SOURCE == "droidcam":
    print(f"Connecting to DroidCam: {DROIDCAM_URL}")
    cap = cv2.VideoCapture(DROIDCAM_URL)

    if not cap.isOpened():
        raise RuntimeError("❌ DroidCam not working. اتأكد من IP والـ Wi-Fi.")

    print("✅ DroidCam connected successfully.")

else:
    raise ValueError("❌ CAMERA_SOURCE لازم تكون 'pc' أو 'droidcam'")

# =========================
# 6) MEDIAPIPE FACE MESH
# =========================
from mediapipe.solutions import face_mesh as mp_face_mesh

face_mesh = mp_face_mesh.FaceMesh(
    static_image_mode=False,
    max_num_faces=1,
    refine_landmarks=True,
    min_detection_confidence=0.5,
    min_tracking_confidence=0.5
)

# =========================
# 7) STATES
# =========================
last_alert_time = 0
frame_count = 0

absent_start_time = None
looking_away_start_time = None
yolo_cheating_start_time = None

decision = "NORMAL"
reason = "Student is present and looking forward"

last_yolo_label = "normal"
last_yolo_conf = 0.0

head_direction = "CENTER"
eye_gaze = "CENTER"
eye_ratio = 0.50
yaw = 0.0

# =========================
# 8) FUNCTIONS
# =========================
def save_alert(
    frame,
    decision,
    reason,
    camera_source,
    head_direction,
    yaw,
    eye_gaze,
    eye_ratio,
    looking_away_time,
    absent_time,
    yolo_label,
    yolo_conf
):
    timestamp = datetime.now().strftime("%Y-%m-%d_%H-%M-%S")

    snapshot_name = f"{decision.lower()}_{timestamp}.jpg"
    snapshot_path = os.path.join(SNAPSHOT_DIR, snapshot_name)

    cv2.imwrite(snapshot_path, frame)

    with open(CSV_PATH, "a", newline="", encoding="utf-8") as f:
        writer = csv.writer(f)
        writer.writerow([
            timestamp,
            decision,
            reason,
            camera_source,
            head_direction,
            round(yaw, 2),
            eye_gaze,
            round(eye_ratio, 3),
            round(looking_away_time, 2),
            round(absent_time, 2),
            yolo_label,
            round(yolo_conf, 3),
            snapshot_path
        ])

    print(f"🚨 ALERT SAVED: {snapshot_path}")

    # Send to Laravel API
    url = "http://127.0.0.1:8000/api/ai/alerts"
    
    confidence = round(float(yolo_conf) * 100, 2)
    if confidence == 0:
        confidence = 100.0 # Default for rule-based alerts like absent
        
    payload = {
        'student_id': STUDENT_ID,
        'exam_id': EXAM_ID,
        'violation_type': reason,
        'confidence_score': confidence,
    }
    
    try:
        with open(snapshot_path, 'rb') as img_file:
            files = {'screenshot': img_file}
            response = requests.post(url, data=payload, files=files)
            if response.status_code == 201:
                print("🌐 Alert sent to Laravel successfully!")
            else:
                print(f"❌ Failed to send alert to Laravel. Status: {response.status_code}")
                print(response.text)
    except Exception as e:
        print(f"❌ Error sending alert to Laravel: {e}")


def get_point(face_landmarks, idx, w, h):
    lm = face_landmarks.landmark[idx]
    return np.array([lm.x * w, lm.y * h], dtype=np.float64)


def get_eye_gaze(frame, face_landmarks):
    h, w, _ = frame.shape

    # Left eye corners
    left_eye_outer = get_point(face_landmarks, 33, w, h)
    left_eye_inner = get_point(face_landmarks, 133, w, h)

    # Right eye corners
    right_eye_inner = get_point(face_landmarks, 362, w, h)
    right_eye_outer = get_point(face_landmarks, 263, w, h)

    # Iris landmarks
    left_iris_points = [get_point(face_landmarks, i, w, h) for i in [468, 469, 470, 471]]
    right_iris_points = [get_point(face_landmarks, i, w, h) for i in [473, 474, 475, 476]]

    left_iris = np.mean(left_iris_points, axis=0)
    right_iris = np.mean(right_iris_points, axis=0)

    left_min_x = min(left_eye_outer[0], left_eye_inner[0])
    left_max_x = max(left_eye_outer[0], left_eye_inner[0])

    right_min_x = min(right_eye_inner[0], right_eye_outer[0])
    right_max_x = max(right_eye_inner[0], right_eye_outer[0])

    left_width = max(left_max_x - left_min_x, 1)
    right_width = max(right_max_x - right_min_x, 1)

    left_ratio = (left_iris[0] - left_min_x) / left_width
    right_ratio = (right_iris[0] - right_min_x) / right_width

    avg_ratio = (left_ratio + right_ratio) / 2

    if avg_ratio < EYE_LEFT_THRESHOLD:
        return "LEFT", avg_ratio
    elif avg_ratio > EYE_RIGHT_THRESHOLD:
        return "RIGHT", avg_ratio
    else:
        return "CENTER", avg_ratio


def get_head_yaw(frame, face_landmarks):
    h, w, _ = frame.shape

    face_2d = []
    face_3d = []

    landmark_ids = [33, 263, 1, 61, 291, 199]

    for idx in landmark_ids:
        lm = face_landmarks.landmark[idx]
        x, y = int(lm.x * w), int(lm.y * h)

        face_2d.append([x, y])
        face_3d.append([x, y, lm.z])

    face_2d = np.array(face_2d, dtype=np.float64)
    face_3d = np.array(face_3d, dtype=np.float64)

    focal_length = w

    cam_matrix = np.array([
        [focal_length, 0, w / 2],
        [0, focal_length, h / 2],
        [0, 0, 1]
    ], dtype=np.float64)

    dist_matrix = np.zeros((4, 1), dtype=np.float64)

    success, rot_vec, trans_vec = cv2.solvePnP(
        face_3d,
        face_2d,
        cam_matrix,
        dist_matrix
    )

    if not success:
        return 0.0

    rmat, _ = cv2.Rodrigues(rot_vec)
    angles, _, _, _, _, _ = cv2.RQDecomp3x3(rmat)

    yaw_angle = angles[1] * 360
    return yaw_angle


def get_head_direction(yaw):
    if yaw > HEAD_YAW_THRESHOLD:
        return "RIGHT"
    elif yaw < -HEAD_YAW_THRESHOLD:
        return "LEFT"
    else:
        return "CENTER"


def draw_ui(
    frame,
    decision,
    reason,
    camera_source,
    head_direction,
    yaw,
    eye_gaze,
    eye_ratio,
    looking_away_time,
    absent_time,
    yolo_label,
    yolo_conf
):
    if decision == "CHEATING":
        color = (0, 0, 255)
    else:
        color = (0, 255, 0)

    font = cv2.FONT_HERSHEY_SIMPLEX

    cv2.putText(frame, f"Decision: {decision}", (30, 50), font, 1.0, color, 3)

    cv2.putText(frame, f"Reason: {reason}", (30, 90), font, 0.55, (255, 255, 255), 2)

    cv2.putText(frame, f"Camera: {camera_source}", (30, 125), font, 0.6, (255, 255, 255), 2)

    cv2.putText(frame, f"Head: {head_direction} | Yaw: {yaw:.1f}", (30, 160), font, 0.6, (255, 255, 255), 2)

    cv2.putText(frame, f"Eye: {eye_gaze} | Ratio: {eye_ratio:.2f}", (30, 195), font, 0.6, (255, 255, 255), 2)

    cv2.putText(frame, f"Looking Away: {looking_away_time:.1f}s / {LOOKING_AWAY_SECONDS}s", (30, 230), font, 0.6, (255, 255, 255), 2)

    cv2.putText(frame, f"Absent: {absent_time:.1f}s / {ABSENT_SECONDS}s", (30, 265), font, 0.6, (255, 255, 255), 2)

    cv2.putText(frame, f"YOLO: {yolo_label} | Conf: {yolo_conf:.2f}", (30, 300), font, 0.6, (255, 255, 255), 2)

    cv2.putText(frame, "Press Q to quit", (30, frame.shape[0] - 25), font, 0.6, (255, 255, 255), 2)

    return frame


# =========================
# 9) MAIN LOOP
# =========================
while True:
    ret, frame = cap.read()

    if not ret or frame is None:
        print("❌ Failed to read frame from camera.")
        break

    frame_count += 1
    current_time = time.time()

   
    frame = cv2.flip(frame, 1)

    
    if frame_count % INFERENCE_EVERY_N_FRAMES == 0:
        result = model.predict(frame, imgsz=224, verbose=False)[0]
        cls = int(result.probs.top1)
        last_yolo_conf = float(result.probs.top1conf)
        last_yolo_label = model.names[cls]

   
    rgb_frame = cv2.cvtColor(frame, cv2.COLOR_BGR2RGB)
    face_result = face_mesh.process(rgb_frame)

    if face_result.multi_face_landmarks:
        face_landmarks = face_result.multi_face_landmarks[0]

      
        absent_start_time = None

        
        yaw = get_head_yaw(frame, face_landmarks)
        head_direction = get_head_direction(yaw)

        
        eye_gaze, eye_ratio = get_eye_gaze(frame, face_landmarks)

        head_is_away = head_direction in ["LEFT", "RIGHT"]
        eye_is_away = eye_gaze in ["LEFT", "RIGHT"]

        
        looking_away = head_is_away or eye_is_away

        if looking_away:
            if looking_away_start_time is None:
                looking_away_start_time = current_time
        else:
            looking_away_start_time = None

    else:
        
        yaw = 0.0
        head_direction = "NO_FACE"
        eye_gaze = "NO_FACE"
        eye_ratio = 0.50

        if absent_start_time is None:
            absent_start_time = current_time

        looking_away_start_time = None

    absent_time = 0.0
    looking_away_time = 0.0

    if absent_start_time is not None:
        absent_time = current_time - absent_start_time

    if looking_away_start_time is not None:
        looking_away_time = current_time - looking_away_start_time

    # =========================
    # FINAL DECISION
    # =========================
    decision = "NORMAL"
    reason = "Student is present and looking forward"

    if absent_time >= ABSENT_SECONDS:
        decision = "CHEATING"
        reason = "Student absent from camera for more than 4 seconds"

    elif looking_away_time >= LOOKING_AWAY_SECONDS:
        decision = "CHEATING"
        reason = "Student looking sideways for more than 4 seconds"

    
    if USE_YOLO_CHEATING_RULE:
        if last_yolo_label.lower() == "cheating" and last_yolo_conf >= YOLO_CONF_THRESHOLD:
            if yolo_cheating_start_time is None:
                yolo_cheating_start_time = current_time

            yolo_time = current_time - yolo_cheating_start_time

            if yolo_time >= YOLO_CHEATING_SECONDS:
                decision = "CHEATING"
                reason = "YOLO cheating detected for more than 4 seconds"
        else:
            yolo_cheating_start_time = None

    # Evidence logging
    if decision == "CHEATING" and current_time - last_alert_time >= ALERT_COOLDOWN:
        save_alert(
            frame,
            decision,
            reason,
            CAMERA_SOURCE,
            head_direction,
            yaw,
            eye_gaze,
            eye_ratio,
            looking_away_time,
            absent_time,
            last_yolo_label,
            last_yolo_conf
        )
        last_alert_time = current_time

    display_frame = draw_ui(
        frame,
        decision,
        reason,
        CAMERA_SOURCE,
        head_direction,
        yaw,
        eye_gaze,
        eye_ratio,
        looking_away_time,
        absent_time,
        last_yolo_label,
        last_yolo_conf
    )

    cv2.imshow("Online Exam Proctoring - Upgraded", display_frame)

    if cv2.waitKey(1) & 0xFF == ord("q"):
        break

# =========================
# 10) CLEANUP
# =========================
cap.release()
cv2.destroyAllWindows()
print("✅ Program stopped.")