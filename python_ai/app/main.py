import hmac

from fastapi import Depends, FastAPI, Header, HTTPException

from app.api.chat_routes import router as chat_router
from app.api.resume_routes import router as resume_router
from app.config.settings import settings

app = FastAPI(title="Integrain Customer Assistant", version="1.0.0")


def require_service_key(value: str | None = Header(default=None, alias="X-Integrain-Service-Key")) -> None:
    if not settings.service_key or value is None or not hmac.compare_digest(value, settings.service_key):
        raise HTTPException(status_code=401, detail="Unauthorized")


app.include_router(chat_router, dependencies=[Depends(require_service_key)])
app.include_router(resume_router, dependencies=[Depends(require_service_key)])


@app.get("/health")
def health():
    return {"status": "ok"}
