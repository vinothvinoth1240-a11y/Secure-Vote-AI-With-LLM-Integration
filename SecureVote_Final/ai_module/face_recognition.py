"""
Face Recognition Module
AI Voting System
Algorithm: Haar Cascade + LBPH (Local Binary Pattern Histogram)
"""

import cv2
import numpy as np
import os
import sys
import json
import base64
from pathlib import Path

# ── Paths ──────────────────────────────────────────────────────
BASE_DIR      = Path(__file__).parent
MODEL_DIR     = BASE_DIR / 'models'
DATASET_DIR   = BASE_DIR / 'dataset'
CASCADE_PATH  = cv2.data.haarcascades + 'haarcascade_frontalface_default.xml'
MODEL_PATH    = str(MODEL_DIR / 'face_model.yml')

MODEL_DIR.mkdir(exist_ok=True)
DATASET_DIR.mkdir(exist_ok=True)

# ── Load Haar Cascade ──────────────────────────────────────────
face_cascade = cv2.CascadeClassifier(CASCADE_PATH)

# ── Load LBPH Recognizer ───────────────────────────────────────
recognizer = cv2.face.LBPHFaceRecognizer_create(
    radius=1, neighbors=8, grid_x=8, grid_y=8
)

CONFIDENCE_THRESHOLD = 60.0   # lower = stricter


def detect_faces(frame: np.ndarray):
    """Detect faces in a frame and return (gray, faces_list)."""
    gray   = cv2.cvtColor(frame, cv2.COLOR_BGR2GRAY)
    faces  = face_cascade.detectMultiScale(
        gray,
        scaleFactor=1.1,
        minNeighbors=5,
        minSize=(60, 60),
        flags=cv2.CASCADE_SCALE_IMAGE
    )
    return gray, faces


def register_voter_face(voter_id: str, num_samples: int = 20) -> dict:
    """
    Capture face samples from webcam and save to dataset folder.
    Called during voter registration.
    """
    print(f"[FACE] Starting registration for voter: {voter_id}")
    voter_dir = DATASET_DIR / voter_id
    voter_dir.mkdir(exist_ok=True)

    cap     = cv2.VideoCapture(0)
    count   = 0
    samples = []

    print(f"[FACE] Capturing {num_samples} face samples... Look at camera.")

    while count < num_samples:
        ret, frame = cap.read()
        if not ret:
            break

        gray, faces = detect_faces(frame)

        for (x, y, w, h) in faces:
            face_roi = gray[y:y+h, x:x+w]
            face_roi = cv2.resize(face_roi, (200, 200))

            img_path = voter_dir / f"face_{count:03d}.jpg"
            cv2.imwrite(str(img_path), face_roi)
            samples.append(face_roi)
            count += 1

            # Draw rectangle
            cv2.rectangle(frame, (x, y), (x+w, y+h), (0, 245, 255), 2)
            cv2.putText(frame, f"Capture: {count}/{num_samples}",
                        (10, 30), cv2.FONT_HERSHEY_SIMPLEX, 0.8, (0, 245, 255), 2)

        cv2.imshow('Face Registration – Press Q to stop', frame)
        if cv2.waitKey(1) & 0xFF == ord('q'):
            break

    cap.release()
    cv2.destroyAllWindows()
    print(f"[FACE] Registered {count} face samples for voter {voter_id}")
    return {'success': True, 'samples': count, 'voter_id': voter_id}


def train_model() -> dict:
    """
    Train LBPH model on all registered voter faces.
    Returns training summary.
    """
    print("[FACE] Training LBPH model...")
    faces, labels = [], []
    voter_map = {}
    label_index = 0

    for voter_dir in DATASET_DIR.iterdir():
        if not voter_dir.is_dir():
            continue
        voter_id = voter_dir.name
        voter_map[label_index] = voter_id
        for img_path in voter_dir.glob("*.jpg"):
            img = cv2.imread(str(img_path), cv2.IMREAD_GRAYSCALE)
            if img is not None:
                faces.append(cv2.resize(img, (200, 200)))
                labels.append(label_index)
        label_index += 1

    if not faces:
        return {'success': False, 'message': 'No face data found. Register voters first.'}

    recognizer.train(faces, np.array(labels))
    recognizer.write(MODEL_PATH)

    # Save voter_map
    import json
    map_path = MODEL_DIR / 'voter_map.json'
    with open(map_path, 'w') as f:
        json.dump(voter_map, f)

    print(f"[FACE] Model trained on {len(faces)} images ({label_index} voters)")
    return {'success': True, 'images': len(faces), 'voters': label_index}


def load_model_and_map():
    """Load trained model and voter label map."""
    if not Path(MODEL_PATH).exists():
        return False, {}
    recognizer.read(MODEL_PATH)
    map_path = MODEL_DIR / 'voter_map.json'
    voter_map = {}
    if map_path.exists():
        import json
        with open(map_path) as f:
            voter_map = {int(k): v for k, v in json.load(f).items()}
    return True, voter_map


def recognize_face(voter_id: str) -> dict:
    """
    Verify a voter's face using the trained LBPH model.
    Returns recognition result with confidence score.
    """
    model_loaded, voter_map = load_model_and_map()
    if not model_loaded:
        return {'success': False, 'message': 'Model not trained. Run train_model() first.'}

    cap     = cv2.VideoCapture(0)
    result  = {'success': False, 'confidence': 0.0, 'attempts': 0}
    MAX_ATTEMPTS = 30

    print(f"[FACE] Recognizing face for voter: {voter_id}")

    while result['attempts'] < MAX_ATTEMPTS:
        ret, frame = cap.read()
        if not ret:
            break

        gray, faces = detect_faces(frame)
        result['attempts'] += 1

        for (x, y, w, h) in faces:
            face_roi   = cv2.resize(gray[y:y+h, x:x+w], (200, 200))
            label, conf = recognizer.predict(face_roi)
            confidence_pct = max(0, 100 - conf)
            recognized_id  = voter_map.get(label, 'Unknown')

            color = (0, 255, 136) if (confidence_pct > (100 - CONFIDENCE_THRESHOLD) and recognized_id == voter_id) else (255, 51, 102)
            cv2.rectangle(frame, (x, y), (x+w, y+h), color, 2)
            cv2.putText(frame, f"ID: {recognized_id} | Conf: {confidence_pct:.1f}%",
                        (x, y-10), cv2.FONT_HERSHEY_SIMPLEX, 0.6, color, 2)

            if confidence_pct > (100 - CONFIDENCE_THRESHOLD) and recognized_id == voter_id:
                result = {
                    'success': True,
                    'voter_id': recognized_id,
                    'confidence': round(confidence_pct, 2),
                    'label': label,
                    'method': 'LBPH',
                    'algorithm': 'Haar Cascade + LBPH'
                }
                cap.release()
                cv2.destroyAllWindows()
                print(f"[FACE] ✅ Face VERIFIED | Confidence: {confidence_pct:.1f}%")
                return result

        cv2.imshow('Face Verification', frame)
        if cv2.waitKey(1) & 0xFF == ord('q'):
            break

    cap.release()
    cv2.destroyAllWindows()
    print(f"[FACE] ❌ Face NOT recognized after {result['attempts']} attempts")
    return result


def recognize_from_image(image_b64: str, voter_id: str) -> dict:
    """
    Recognize face from base64 image (for web API integration).
    Used when image is sent from browser canvas.
    """
    model_loaded, voter_map = load_model_and_map()
    if not model_loaded:
        return {'success': False, 'message': 'Model not trained.'}

    # Decode base64
    img_data = base64.b64decode(image_b64.split(',')[-1])
    nparr    = np.frombuffer(img_data, np.uint8)
    frame    = cv2.imdecode(nparr, cv2.IMREAD_COLOR)

    if frame is None:
        return {'success': False, 'message': 'Invalid image data.'}

    gray, faces = detect_faces(frame)

    if len(faces) == 0:
        return {'success': False, 'message': 'No face detected in image.'}

    x, y, w, h    = faces[0]
    face_roi       = cv2.resize(gray[y:y+h, x:x+w], (200, 200))
    label, conf    = recognizer.predict(face_roi)
    confidence_pct = max(0, 100 - conf)
    recognized_id  = voter_map.get(label, 'Unknown')

    if confidence_pct > (100 - CONFIDENCE_THRESHOLD) and recognized_id == voter_id:
        return {
            'success': True,
            'voter_id': recognized_id,
            'confidence': round(confidence_pct, 2),
            'method': 'LBPH',
        }
    return {'success': False, 'confidence': round(confidence_pct, 2), 'recognized': recognized_id}


# ── CLI Entry Point ────────────────────────────────────────────
if __name__ == '__main__':
    if len(sys.argv) < 2:
        print("Usage: python face_recognition.py [register|train|verify] [voter_id]")
        sys.exit(1)

    cmd = sys.argv[1]

    if cmd == 'register':
        voter_id = sys.argv[2] if len(sys.argv) > 2 else 'test_voter'
        r = register_voter_face(voter_id)
        print(json.dumps(r))

    elif cmd == 'train':
        r = train_model()
        print(json.dumps(r))

    elif cmd == 'verify':
        voter_id = sys.argv[2] if len(sys.argv) > 2 else 'test_voter'
        r = recognize_face(voter_id)
        print(json.dumps(r))

    elif cmd == 'api':
        # Called from PHP via exec() with JSON input
        data     = json.loads(sys.argv[2])
        voter_id = data.get('voter_id', '')
        img_b64  = data.get('image', '')
        r = recognize_from_image(img_b64, voter_id)
        print(json.dumps(r))
