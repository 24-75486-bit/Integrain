# Integrain Python AI service

This FastAPI service handles assistant replies and creates editable DOCX resumes. It does not connect to MySQL. CI4 sends it a limited snapshot of public products, confirmed openings, and public store settings.

## Setup

1. Install Python 3.10 or newer.
2. From `python_ai`, create and activate a virtual environment, then install dependencies:

   ```powershell
   py -m venv .venv
   .\.venv\Scripts\Activate.ps1
   pip install -r requirements.txt
   Copy-Item .env.example .env
   ```

3. Set a long random `AI_SERVICE_API_KEY` in `python_ai/.env` and the same value as `AI_SERVICE_API_KEY` in the CI4 project's root `.env`. Set `OPENAI_API_KEY` in `python_ai/.env` to enable natural language responses. `OPENAI_MODEL` defaults to `gpt-5.4-mini` and can be changed for your account.
4. Run the database migration from the CI4 project root with `php spark migrate` after confirming the database connection and backing up the database.
5. Start the AI service from `python_ai`:

   ```powershell
   uvicorn app.main:app --host 127.0.0.1 --port 8001
   ```

6. In another terminal, start CI4 with `php spark serve` and open the configured site URL.

The AI service binds to loopback by default. Keep it behind the server boundary; do not expose port 8001 publicly. The shared service key authenticates CI4 requests. Never commit either `.env` file or API keys.

If `OPENAI_API_KEY` is empty, the service uses a limited rule-based response for store information, job openings, and guided resume collection. It will not understand arbitrary general questions conversationally without an LLM key. After adding the key, restart Uvicorn so it loads the new environment value. Never paste the key into chat or commit it. The fallback still uses only details supplied by the applicant.

Uploaded applications and temporary generated resumes are stored under CI4 `writable/`, outside the public web directory. Admin downloads are served through authorized CI4 routes.
