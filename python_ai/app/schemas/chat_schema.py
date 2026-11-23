from typing import Any

from pydantic import BaseModel, Field


class ChatRequest(BaseModel):
    message: str = Field(min_length=1, max_length=2000)
    history: list[dict[str, str]] = Field(default_factory=list, max_length=30)
    context: dict[str, Any] = Field(default_factory=dict)
    draft: dict[str, Any] = Field(default_factory=dict)
    resume_stage: str = "idle"


class ChatResponse(BaseModel):
    answer: str
    draft: dict[str, Any] = Field(default_factory=dict)
    resume_stage: str = "idle"
    selected_opening_id: int | None = None
    resume_confirmed: bool = False
