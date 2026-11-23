# Integrain

Integrain is the CodeIgniter 4 application for the rice retailer's public storefront, staff and admin portals, and AI customer assistant. The main application uses PHP and MySQL. The separate Python service handles assistant conversations and editable DOCX resume generation.

## Run the application

1. Start MySQL through XAMPP and make sure the `integrain_db` database is imported. For an existing database, use the supplied patch only when it applies to that database version; do not recreate a database with existing data.
2. Configure the root `.env` with the local base URL and MySQL connection. Keep local credentials out of Git.
3. From the project root, run:

   ```powershell
   php spark migrate
   php spark serve
   ```

4. Open the URL printed by `spark serve`.

## Run the Python assistant

From `python_ai`, create a virtual environment, install `requirements.txt`, copy `.env.example` to `.env`, and set a matching `AI_SERVICE_API_KEY` in the Python and CI4 `.env` files. Set `OPENAI_API_KEY` in the Python `.env` to enable natural language answers. Then start the service with `uvicorn app.main:app --host 127.0.0.1 --port 8001`.

See [DOCUMENTATION.md](DOCUMENTATION.md) for the project map, setup details, feature ownership, and troubleshooting.