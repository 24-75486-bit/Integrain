from io import BytesIO
from typing import Any

from docx import Document
from docx.shared import Inches, Pt, RGBColor


def _as_list(value: Any) -> list[str]:
    if isinstance(value, list):
        return [str(item).strip() for item in value if str(item).strip()]
    if isinstance(value, str) and value.strip():
        return [line.strip(" •-\t") for line in value.splitlines() if line.strip(" •-\t")]
    return []


def generate_resume(data: dict[str, Any]) -> bytes:
    document = Document()
    section = document.sections[0]
    section.top_margin = Inches(0.65)
    section.bottom_margin = Inches(0.65)
    normal = document.styles["Normal"]
    normal.font.name = "Aptos"
    normal.font.size = Pt(10)
    normal.font.color.rgb = RGBColor(45, 55, 50)
    name = str(data.get("full_name", "Applicant")).strip() or "Applicant"
    heading = document.add_heading(name, level=0)
    heading.style.font.color.rgb = RGBColor(7, 88, 59)
    contact = " | ".join(str(data.get(key, "")).strip() for key in ("contact_number", "email", "address") if str(data.get(key, "")).strip())
    if contact:
        p = document.add_paragraph(contact)
        p.paragraph_format.space_after = Pt(10)

    def add_section(title: str, value: Any) -> None:
        if not value:
            return
        document.add_heading(title, level=1)
        if isinstance(value, list):
            for row in value:
                if isinstance(row, dict):
                    parts = [str(v).strip() for v in row.values() if str(v).strip()]
                    if parts:
                        document.add_paragraph(" — ".join(parts), style="List Bullet")
                elif str(row).strip():
                    document.add_paragraph(str(row).strip(), style="List Bullet")
        elif isinstance(value, dict):
            for key, item in value.items():
                if item:
                    document.add_paragraph(f"{key.replace('_', ' ').title()}: {item}")
        else:
            document.add_paragraph(str(value).strip())

    add_section("Career Objective", data.get("career_objective"))
    add_section("Educational Background", data.get("education"))
    add_section("Work Experience", data.get("experience"))
    skills = _as_list(data.get("skills"))
    add_section("Skills", skills)
    add_section("Training and Certifications", data.get("training") or data.get("certifications"))
    add_section("References", data.get("references"))
    output = BytesIO()
    document.save(output)
    return output.getvalue()
