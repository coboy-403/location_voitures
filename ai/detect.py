from ultralytics import YOLO

model = YOLO("yolov8n.pt")


def detect_objects(image_path):

    results = model(image_path)

    detections = []

    for result in results:
        for box in result.boxes:
            detections.append({
                "class": model.names[int(box.cls)],
                "confidence": float(box.conf)
            })

    return detections