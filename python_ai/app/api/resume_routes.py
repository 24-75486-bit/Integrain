from fastapi import APIRouter, Response

from app.schemas.resume_schema import ResumeRequest
from app.services.resume_service import generate_resume

router = APIRouter(prefix="/api/resumes", tags=["resumes"])


@router.post("/generate")
def create_resume(request: ResumeRequest):
    content = generate_resume(request.resume)
    return Response(content=content, media_type="application/vnd.openxmlformats-officedocument.wordprocessingml.document", headers={"Content-Disposition": "attachment; filename=integrain-resume.docx"})
