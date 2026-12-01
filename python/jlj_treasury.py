"""JLJ Treasury — Zero-Dependency Python 3 Client SDK (v1.0.0) by JLJ Lab."""

import json
import urllib.request
from typing import Any, Dict, List, Optional


class JljTreasuryClient:
    def __init__(
        self,
        api_key: Optional[str] = None,
        base_url: str = "https://treasury-api.specgrid-api.workers.dev",
        sandbox_demo: Optional[bool] = None,
    ) -> None:
        self.base_url = base_url.rstrip("/")
        self.api_key = api_key
        self.sandbox_demo = (api_key is None) if sandbox_demo is None else sandbox_demo

    def _post(self, route: str, payload: Dict[str, Any]) -> Dict[str, Any]:
        headers = {"Content-Type": "application/json", "User-Agent": "jlj-treasury-python/1.0.0"}
        if self.api_key:
            headers["Authorization"] = f"Bearer {self.api_key}"
        elif self.sandbox_demo:
            headers["X-JLJ-Sandbox"] = "demo"

        req = urllib.request.Request(
            f"{self.base_url}{route}",
            data=json.dumps(payload).encode("utf-8"),
            headers=headers,
            method="POST",
        )
        with urllib.request.urlopen(req, timeout=20) as resp:
            return json.loads(resp.read().decode("utf-8"))

    def parse_norma43(self, content: str) -> Dict[str, Any]:
        return self._post("/api/v1/norma43/parse", {"content": content})

    def validate_creditor_id(self, creditor_id: str) -> Dict[str, Any]:
        return self._post("/api/v1/sepa/creditor-id", {"mode": "validate", "creditorId": creditor_id})

    def generate_creditor_id(self, country_code: str, national_id: str, business_code: str = "000") -> Dict[str, Any]:
        return self._post(
            "/api/v1/sepa/creditor-id",
            {"mode": "generate", "countryCode": country_code, "nationalId": national_id, "businessCode": business_code},
        )

    def generate_pain001(self, payload: Dict[str, Any]) -> Dict[str, Any]:
        return self._post("/api/v1/sepa/pain001", payload)

    def generate_pain008(self, payload: Dict[str, Any]) -> Dict[str, Any]:
        return self._post("/api/v1/sepa/pain008", payload)

    def parse_camt053(self, xml: str) -> Dict[str, Any]:
        return self._post("/api/v1/camt053/parse", {"xml": xml})

    def reconcile_invoices(
        self,
        movements: List[Dict[str, Any]],
        open_invoices: List[Dict[str, Any]],
        tolerance_cents: int = 0,
        min_confidence_score: int = 50,
    ) -> Dict[str, Any]:
        return self._post(
            "/api/v1/reconcile",
            {
                "movements": movements,
                "openInvoices": open_invoices,
                "toleranceCents": tolerance_cents,
                "minConfidenceScore": min_confidence_score,
            },
        )
