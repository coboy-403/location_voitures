from ultralytics import YOLO

print("Chargement du modèle...")

model = YOLO("yolov8n.pt")

print("YOLO Loaded Successfully!")