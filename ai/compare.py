import cv2
from skimage.metrics import structural_similarity as ssim


def compare_images(image1, image2):

    img1 = cv2.imread(image1)
    img2 = cv2.imread(image2)

    img1 = cv2.resize(img1, (640, 640))
    img2 = cv2.resize(img2, (640, 640))

    gray1 = cv2.cvtColor(img1, cv2.COLOR_BGR2GRAY)
    gray2 = cv2.cvtColor(img2, cv2.COLOR_BGR2GRAY)

    score, diff = ssim(gray1, gray2, full=True)

    return score