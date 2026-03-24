"""
Utility Functions
AI Voting System
"""

import cv2
import numpy as np
import base64
import hashlib
import os
import json
from pathlib import Path
from datetime import datetime


def encode_image_to_base64(image_path: str) -> str:
    """Convert image file to base64 string."""
    with open(image_path, 'rb') as f:
        return base64.b64encode(f.read()).decode('utf-8')


def decode_base64_to_image(b64_str: str) -> np.ndarray:
    """Decode base64 string to OpenCV image array."""
    b64_data = b64_str.split(',')[-1]
    img_data = base64.b64decode(b64_data)
    nparr    = np.frombuffer(img_data, np.uint8)
    return cv2.imdecode(nparr, cv2.IMREAD_COLOR)


def preprocess_face_image(image: np.ndarray, target_size=(200, 200)) -> np.ndarray:
    """Preprocess face image for recognition: grayscale + resize + histogram equalization."""
    if len(image.shape) == 3:
        gray = cv2.cvtColor(image, cv2.COLOR_BGR2GRAY)
    else:
        gray = image
    resized = cv2.resize(gray, target_size)
    equalized = cv2.equalizeHist(resized)
    return equalized


def calculate_image_hash(image_path: str) -> str:
    """Calculate SHA-256 hash of an image file."""
    with open(image_path, 'rb') as f:
        return hashlib.sha256(f.read()).hexdigest()


def apply_gabor_filter(image: np.ndarray) -> np.ndarray:
    """Apply Gabor filter for fingerprint ridge enhancement."""
    ksize = 31
    sigma = 4.0
    theta = np.pi / 4
    lambd = 10.0
    gamma = 0.5
    psi   = 0
    kernel = cv2.getGaborKernel((ksize, ksize), sigma, theta, lambd, gamma, psi, ktype=cv2.CV_32F)
    return cv2.filter2D(image, cv2.CV_8UC3, kernel)


def draw_face_landmarks(frame: np.ndarray, faces, color=(0, 245, 255)):
    """Draw face detection rectangles and landmarks on frame."""
    for (x, y, w, h) in faces:
        cv2.rectangle(frame, (x, y), (x+w, y+h), color, 2)
        # Corner brackets
        length = 20
        thick  = 3
        cv2.line(frame, (x, y), (x+length, y), color, thick)
        cv2.line(frame, (x, y), (x, y+length), color, thick)
        cv2.line(frame, (x+w-length, y), (x+w, y), color, thick)
        cv2.line(frame, (x+w, y), (x+w, y+length), color, thick)
        cv2.line(frame, (x, y+h-length), (x, y+h), color, thick)
        cv2.line(frame, (x, y+h), (x+length, y+h), color, thick)
        cv2.line(frame, (x+w-length, y+h), (x+w, y+h), color, thick)
        cv2.line(frame, (x+w, y+h-length), (x+w, y+h), color, thick)
    return frame


def log_event(event_type: str, voter_id: str, details: dict, log_dir='logs'):
    """Log authentication/voting events for audit trail."""
    os.makedirs(log_dir, exist_ok=True)
    log_entry = {
        'timestamp': datetime.now().isoformat(),
        'event_type': event_type,
        'voter_id': voter_id,
        'details': details
    }
    log_file = os.path.join(log_dir, 'audit_log.jsonl')
    with open(log_file, 'a') as f:
        f.write(json.dumps(log_entry) + '\n')
    return log_entry


def get_camera_info(camera_index=0) -> dict:
    """Get webcam information."""
    cap = cv2.VideoCapture(camera_index)
    if not cap.isOpened():
        return {'available': False}
    info = {
        'available': True,
        'width':  int(cap.get(cv2.CAP_PROP_FRAME_WIDTH)),
        'height': int(cap.get(cv2.CAP_PROP_FRAME_HEIGHT)),
        'fps':    cap.get(cv2.CAP_PROP_FPS),
    }
    cap.release()
    return info


def is_liveness_detected(frames: list) -> bool:
    """
    Basic liveness detection by checking motion between frames.
    Prevents photo/screen spoofing.
    """
    if len(frames) < 3:
        return True  # Not enough frames to check
    diffs = []
    for i in range(1, len(frames)):
        gray1 = cv2.cvtColor(frames[i-1], cv2.COLOR_BGR2GRAY)
        gray2 = cv2.cvtColor(frames[i],   cv2.COLOR_BGR2GRAY)
        diff  = cv2.absdiff(gray1, gray2)
        diffs.append(np.mean(diff))
    avg_motion = np.mean(diffs)
    return avg_motion > 1.0   # Threshold for liveness
