"""
Face Training Script
AI Voting System
Run this after collecting voter face samples to train the LBPH model.
Usage: python train_faces.py
"""

import face_recognition as fr_module
import json
import sys

if __name__ == '__main__':
    print("=" * 50)
    print(" AI VOTING SYSTEM – FACE MODEL TRAINER")
    print("=" * 50)
    print()

    result = fr_module.train_model()
    print(json.dumps(result, indent=2))

    if result['success']:
        print(f"\n✅ Model trained successfully!")
        print(f"   Voters enrolled: {result['voters']}")
        print(f"   Training images: {result['images']}")
        print(f"   Model saved to:  ai_module/models/face_model.yml")
    else:
        print(f"\n❌ Training failed: {result['message']}")
        sys.exit(1)
