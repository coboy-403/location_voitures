from compare import compare_images

score = compare_images(
    "test/depart.png",
    "test/retour.png"
)

print("SSIM Score:", score)