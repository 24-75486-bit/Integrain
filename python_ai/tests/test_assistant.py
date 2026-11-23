import unittest
from types import SimpleNamespace
from unittest.mock import patch

from docx import Document
from fastapi.testclient import TestClient

from app.main import app
from app.config.settings import settings
from app.services.ai_service import answer_chat
from app.services.resume_service import generate_resume


class AssistantTests(unittest.TestCase):
    def setUp(self):
        self.client = TestClient(app)
        self.headers = {"X-Integrain-Service-Key": settings.service_key}

    def test_service_key_is_required(self):
        response = self.client.post("/api/chat", json={"message": "rice?"})
        self.assertEqual(response.status_code, 401)

    def test_product_answer_uses_only_supplied_catalogue(self):
        result = answer_chat({
            "message": "Magkano ang jasmine rice?",
            "context": {"products": [{"product_name": "Jasmine Rice", "unit_price": "55.00", "unit": "kg", "availability": "Available"}]},
        })
        self.assertIn("Jasmine Rice", result["answer"])
        self.assertIn("55.00", result["answer"])
        unknown = answer_chat({"message": "How much is rice?", "context": {"products": []}})
        self.assertIn("can't currently confirm", unknown["answer"])

    def test_llm_answers_general_questions_and_keeps_shop_privacy_rules(self):
        completion = SimpleNamespace(choices=[SimpleNamespace(message=SimpleNamespace(content='{"answer":"Rice cultivation starts with preparing the field and planting rice seedlings.","draft":{},"resume_stage":"idle","selected_opening_id":null,"resume_confirmed":false}'))])
        with patch("app.services.ai_service.settings") as mock_settings, patch("app.services.ai_service.OpenAI") as mock_client_class:
            mock_settings.openai_api_key = "test-key"
            mock_settings.openai_model = "gpt-5.4-mini"
            mock_client = mock_client_class.return_value
            mock_client.chat.completions.create.return_value = completion
            result = answer_chat({"message": "How does rice cultivation work?", "context": {}, "history": [], "draft": {}, "resume_stage": "idle"})
            prompt = mock_client.chat.completions.create.call_args.kwargs["messages"][0]["content"]

        self.assertIn("Rice cultivation starts", result["answer"])
        self.assertIn("Do not reflexively redirect ordinary general questions", prompt)
        self.assertIn("Never reveal or confirm private/confidential information", prompt)
        self.assertIn("SHOP_CONTEXT is the only source of truth", prompt)

    def test_vacancies_are_only_reported_from_openings(self):
        no_jobs = answer_chat({"message": "May trabaho ba?", "context": {"vacancies": []}})
        self.assertIn("no confirmed", no_jobs["answer"])
        jobs = answer_chat({"message": "Do you have jobs?", "context": {"vacancies": [{"opening_id": 4, "title": "Cashier"}]}})
        self.assertIn("Cashier", jobs["answer"])

    def test_apply_consent_and_position_selection(self):
        context = {"vacancies": [{"opening_id": 3, "title": "Cashier"}, {"opening_id": 4, "title": "Delivery staff"}]}
        consent = answer_chat({"message": "Yes, I want to apply", "context": context})
        self.assertEqual(consent["resume_stage"], "select_job")
        selected = answer_chat({"message": "Cashier", "context": context, "resume_stage": consent["resume_stage"], "draft": consent["draft"]})
        self.assertEqual(selected["selected_opening_id"], 3)
        self.assertEqual(selected["resume_stage"], "personal")

    def test_resume_flow_and_docx_generation(self):
        context = {"vacancies": [{"opening_id": 4, "title": "Cashier"}]}
        flow = {"message": "yes", "context": context, "resume_stage": "idle", "draft": {}}
        selected = answer_chat(flow)
        self.assertEqual(selected["resume_stage"], "personal")
        draft = selected["draft"]
        personal = answer_chat({"message": "Juan dela Cruz, 09171234567, juan@example.com", "context": context, "resume_stage": "personal", "draft": draft})
        draft, stage = personal["draft"], personal["resume_stage"]
        for answer in ["Customer service and retail work", "Batangas State University, Senior High School, STEM, 2024", "no experience", "Communication, cash handling", "skip"]:
            result = answer_chat({"message": answer, "context": context, "resume_stage": stage, "draft": draft})
            draft, stage = result["draft"], result["resume_stage"]
        self.assertEqual(stage, "confirm")
        confirmed = answer_chat({"message": "yes", "context": context, "resume_stage": stage, "draft": draft})
        self.assertTrue(confirmed["resume_confirmed"])
        document_bytes = generate_resume(draft)
        self.assertTrue(document_bytes.startswith(b"PK\x03\x04"))
        from io import BytesIO
        document = Document(BytesIO(document_bytes))
        body = "\n".join(paragraph.text for paragraph in document.paragraphs)
        self.assertIn("Juan dela Cruz", body)
        self.assertIn("Communication", body)


if __name__ == "__main__":
    unittest.main()
