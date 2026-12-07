# Location Voitures

A web-based car-rental management application with separate client and administrator areas. It provides vehicle browsing and reservation workflows, rental administration, and an optional AI-assisted comparison of vehicle photos taken at handover and return.

> The application is configured for local development with XAMPP. The database schema and the trained AI weights required by the damage-analysis service are not included in this repository; see the setup notes below.

## Features

### Client area

- Create an account and sign in.
- Browse available vehicles and submit reservations.
- View reservations, rentals, payment records, and profile details.
- Access client dashboard pages and account actions.

### Administrator area

- Manage vehicles and vehicle categories.
- Manage clients, users, and reservations.
- Track rentals, payments, insurance, maintenance, and reported damage.
- Review vehicle photos and AI analysis records.

### AI-assisted vehicle photo comparison

The optional Python service accepts a pair of images (departure and return). It uses a YOLO model to detect damage and the Structural Similarity Index (SSIM) to compare the images. Results include detected damage classes, newly detected classes, a similarity score, and a percentage difference. Treat these results as assistance for review, not as a substitute for a human inspection.

## Programming languages

The repository contains source code in:

- **PHP** — backend API, controllers, and data models
- **JavaScript** — frontend interactions and API requests
- **HTML** — public, client, and administrator pages
- **CSS** — page layouts, components, and responsive styles
- **Python** — the optional Flask-based vehicle damage-analysis service

The application uses **MySQL/MariaDB** for data storage; SQL is the database layer rather than a source language currently represented by schema files in this repository.
## Technology

- **Frontend:** HTML, CSS, and vanilla JavaScript
- **Backend:** PHP with a REST-style JSON API
- **Database:** MySQL or MariaDB through PHP PDO
- **AI service:** Python, Flask, Ultralytics YOLO, OpenCV, NumPy, and scikit-image
- **Local environment:** Apache and MySQL through XAMPP

## Project structure

```text
location_voitures/
├── ai/                  # Flask analysis service, model files, and image dataset
│   ├── app.py
│   ├── requirements.txt
│   └── dataset/
├── backend/
│   ├── api/             # PHP API entry points
│   ├── config/          # Database and application configuration
│   ├── controllers/     # Application and AI-analysis logic
│   ├── models/          # Database models
│   └── uploads/         # Uploaded vehicle and inspection photos
└── frontend/
    ├── admin/           # Administrator screens
    ├── client/          # Client screens
    ├── auth/            # Sign-in and registration pages
    └── public/          # Public landing page
```

## Requirements

- Windows with [XAMPP](https://www.apachefriends.org/) or another Apache, PHP, and MySQL/MariaDB environment.
- PHP with PDO MySQL and cURL enabled.
- Python 3 and pip for the optional AI service.
- A compatible MySQL/MariaDB schema for the application.
- The trained YOLO weights file at `ai/runs/detect/car_damage/weights/best.pt` to run the Flask service. This file is not included in the repository. The `ai/yolov8n.pt` file is a separate YOLO model and does not replace the custom weights expected by `ai/app.py`.

## Local setup

1. Clone or copy this project into your web server's document root. With the default XAMPP setup, use `C:\xampp\htdocs\location_voitures`.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Create a MySQL/MariaDB database named `location_voitures` and import a compatible schema. **A schema or migration script is not currently included**, so the database tables must be supplied separately before the API can work.
4. Set the database host, port, database name, username, and password in `backend/config/database.php`. Do not use development credentials in a public deployment.
5. Open the public page at `http://localhost/location_voitures/frontend/public/accueil.html`. The frontend currently uses the `http://localhost/location_voitures` base path; update its API URL configuration if you install the project under another path or host.
6. Register a client account through the registration page. Provision administrator access through your database setup process.

### Start the AI service (optional)

From a terminal, change into the `ai` directory and install the Python dependencies:

```bash
cd ai
python -m venv .venv
```

Activate the virtual environment, then run:

```bash
python -m pip install -r requirements.txt
python app.py
```

On Windows PowerShell, activate it with:

```powershell
.\.venv\Scripts\Activate.ps1
```

The development service listens on `http://127.0.0.1:5000`. The PHP AI-analysis controller sends departure and return images to its `/analyse` endpoint. Keep the Flask service running when using AI analysis. `ai/app.py` currently starts Flask with debug mode enabled; use a production WSGI server and review the service configuration before exposing it beyond local development.

## Configuration notes

- The PHP backend expects a database named `location_voitures` by default; database connection settings live in `backend/config/database.php`.
- The frontend contains local API URLs that assume the project is available at `/location_voitures` on `localhost`.
- The AI endpoint expects multipart form fields named `depart` and `retour`.
- The custom model path is configured in `ai/app.py`. Provide a compatible trained model at that path before starting the service.
- Uploaded images are stored under `backend/uploads/`; ensure the web server can write to the relevant directories and apply appropriate access controls for real user data.

## Repository status and limitations

- No database creation script, migration, or schema dump is present in the repository.
- The trained custom YOLO model expected by the analysis service is not tracked. Training outputs are excluded from Git; obtain or train the compatible weights separately.
- The AI service is an optional local component; the PHP app expects it at `127.0.0.1:5000` for AI analyses.
- No license file is currently provided. Add a license before redistributing the project if you intend to grant reuse rights.

## Contributing

For a change, include a short description of the behavior affected and the steps used to verify it. Avoid committing credentials, local virtual environments, generated training runs, or private user data.
