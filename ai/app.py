from flask import Flask, request, jsonify
from ultralytics import YOLO
import cv2
from skimage.metrics import structural_similarity as ssim
import os

app = Flask(__name__)

# =========================
# Configuration
# =========================

MODEL_PATH = "runs/detect/car_damage/weights/best.pt"

# Chargement du modèle une seule fois
print("Chargement du modèle YOLO...")

model = YOLO(MODEL_PATH)

print("YOLO chargé avec succès !")


# =========================
# YOLO Detection
# =========================

def detect_damage(image_path):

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


# =========================
# SSIM Comparison
# =========================

def compare_ssim(image1_path, image2_path):

    img1 = cv2.imread(image1_path)
    img2 = cv2.imread(image2_path)

    if img1 is None:
        raise FileNotFoundError(
            f"Image départ introuvable: {image1_path}"
        )

    if img2 is None:
        raise FileNotFoundError(
            f"Image retour introuvable: {image2_path}"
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


# =========================
# Analyse complète
# =========================

def analyse_images(depart_path, retour_path):

    # YOLO départ
    dommages_depart = detect_damage(
        depart_path
    )

    # YOLO retour
    dommages_retour = detect_damage(
        retour_path
    )

    # SSIM
    ssim_score = compare_ssim(
        depart_path,
        retour_path
    )

    # Conversion en score de différence
    score_difference = round(
        (1 - ssim_score) * 100,
        2
    )

    # Classes départ
    classes_depart = {
        damage["class"]
        for damage in dommages_depart
    }

    # Classes retour
    classes_retour = {
        damage["class"]
        for damage in dommages_retour
    }

    # Nouveaux dommages
    nouveaux_dommages = sorted(
        classes_retour - classes_depart
    )

    # Dommages déjà présents
    dommages_existants = sorted(
        classes_retour & classes_depart
    )

    return {
        "score_difference": score_difference,

        "ssim_score": round(
            ssim_score,
            4
        ),

        "dommages_depart": dommages_depart,

        "dommages_retour": dommages_retour,

        "nouveaux_dommages": nouveaux_dommages,

        "dommages_existants": dommages_existants,

        "statut_analyse": "terminee",

        "version_modele": "YOLOv8-car-damage-v1"
    }


# =========================
# HOME
# =========================

@app.route("/", methods=["GET"])
def home():

    return jsonify({
        "success": True,
        "message": "AI Server Running"
    })


# =========================
# ANALYSE
# =========================

@app.route("/analyse", methods=["POST"])
def analyse():

    try:

        # Vérifier présence des images

        if "depart" not in request.files:

            return jsonify({
                "success": False,
                "message": "Image départ obligatoire."
            }), 400

        if "retour" not in request.files:

            return jsonify({
                "success": False,
                "message": "Image retour obligatoire."
            }), 400


        depart = request.files["depart"]
        retour = request.files["retour"]


        # Dossier temporaire

        temp_dir = "temp"

        os.makedirs(
            temp_dir,
            exist_ok=True
        )


        depart_path = os.path.join(
            temp_dir,
            "depart.png"
        )

        retour_path = os.path.join(
            temp_dir,
            "retour.png"
        )


        # Sauvegarder images

        depart.save(
            depart_path
        )

        retour.save(
            retour_path
        )


        # Analyse

        resultat = analyse_images(
            depart_path,
            retour_path
        )


        return jsonify({
            "success": True,
            "message": "Analyse terminée avec succès.",
            "data": resultat
        })


    except Exception as e:

        return jsonify({
            "success": False,
            "message": str(e)
        }), 500


# =========================
# START SERVER
# =========================

if __name__ == "__main__":

    app.run(
        host="127.0.0.1",
        port=5000,
        debug=True
    )