from ultralytics import YOLO
import cv2
from skimage.metrics import structural_similarity as ssim


MODEL_PATH = "runs/detect/car_damage/weights/best.pt"

DEPART_IMAGE = "test/depart.png"
RETOUR_IMAGE = "test/retour.png"


def detect_damage(model, image_path):
    results = model.predict(
        source=image_path,
        conf=0.25,
        verbose=False
    )

    damages = []

    for result in results:
        for box in result.boxes:
            class_id = int(box.cls[0])
            confidence = float(box.conf[0])

            class_name = model.names[class_id]

            damages.append({
                "class": class_name,
                "confidence": round(confidence, 3)
            })

    return damages


def compare_ssim(image1_path, image2_path):

    img1 = cv2.imread(image1_path)
    img2 = cv2.imread(image2_path)

    if img1 is None:
        raise FileNotFoundError(
            f"Image introuvable: {image1_path}"
        )

    if img2 is None:
        raise FileNotFoundError(
            f"Image introuvable: {image2_path}"
        )

    img1 = cv2.resize(img1, (640, 640))
    img2 = cv2.resize(img2, (640, 640))

    gray1 = cv2.cvtColor(img1, cv2.COLOR_BGR2GRAY)
    gray2 = cv2.cvtColor(img2, cv2.COLOR_BGR2GRAY)

    score, _ = ssim(
        gray1,
        gray2,
        full=True
    )

    return float(score)


def main():

    print("Chargement du modèle...")

    model = YOLO(MODEL_PATH)

    print("\nAnalyse départ...")
    depart_damage = detect_damage(
        model,
        DEPART_IMAGE
    )

    print("Analyse retour...")
    retour_damage = detect_damage(
        model,
        RETOUR_IMAGE
    )

    print("\nComparaison SSIM...")

    ssim_score = compare_ssim(
        DEPART_IMAGE,
        RETOUR_IMAGE
    )

    score_difference = round(
        (1 - ssim_score) * 100,
        2
    )

    depart_classes = {
        damage["class"]
        for damage in depart_damage
    }

    retour_classes = {
        damage["class"]
        for damage in retour_damage
    }

    nouveaux_dommages = sorted(
        retour_classes - depart_classes
    )

    anciens_dommages = sorted(
        retour_classes & depart_classes
    )

    print("\n================================")
    print("       RAPPORT ANALYSE IA")
    print("================================")

    print("\nDommages départ:")
    if depart_damage:
        for damage in depart_damage:
            print(
                f"- {damage['class']} "
                f"({damage['confidence']})"
            )
    else:
        print("- Aucun")

    print("\nDommages retour:")
    if retour_damage:
        for damage in retour_damage:
            print(
                f"- {damage['class']} "
                f"({damage['confidence']})"
            )
    else:
        print("- Aucun")

    print("\nNouveaux dommages:")
    if nouveaux_dommages:
        for damage in nouveaux_dommages:
            print(f"- {damage}")
    else:
        print("- Aucun")

    print("\nDommages déjà présents:")
    if anciens_dommages:
        for damage in anciens_dommages:
            print(f"- {damage}")
    else:
        print("- Aucun")

    print(
        f"\nSSIM Score: "
        f"{ssim_score:.4f}"
    )

    print(
        f"Score différence: "
        f"{score_difference}%"
    )

    print("\n================================")


if __name__ == "__main__":
    main()