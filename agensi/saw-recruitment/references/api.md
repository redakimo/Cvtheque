# Saw Cvthèque API (optional)

Used only by `scripts/saw_api.py`, and only when `SAW_API_URL` and `SAW_API_TOKEN` are set. The token is created by the user in Saw Cvthèque (menu « Jetons API »). It grants the `skill:use` ability only: published offers and score computation, **no access** to profiles, applications or any personal data on the platform. Tokens expire after one year and can be revoked at any time. Limit: 60 requests per minute.

All requests send `Authorization: Bearer $SAW_API_TOKEN` and `Accept: application/json`. `SAW_API_URL` must use HTTPS (plain HTTP is accepted for `localhost` only).

| Method and path | Purpose | Data sent |
|---|---|---|
| `GET /jobs?q=&city=&remote=&limit=` | Published offers (max 20) | Search criteria |
| `GET /jobs/{id}` | One published offer, with description | Offer id |
| `POST /match` | Score a profile against a published offer (`job_id`) or a described one (`job`) | Professional profile fields only (see below) |
| `POST /skills/normalize` | Normalize skill names (`skills`) or find skills in a text (`text`) | Skill names, or an offer text |

Profile fields sent to `/match`: `skills`, `experience_years`, `city`, `country`, `open_to_relocation`, `availability`, `salary` (`min`, `max`, `currency`, `period`, `negotiable`). `saw_api.py` removes every other field before sending. The platform computes the score in memory and stores nothing.

Do not send CV text to `/skills/normalize`: send skill names, or the text of a job offer.

Response of `/match`:

```json
{
  "version": "1.0",
  "method": "saw-matching-v2",
  "job": {"id": 42, "title": "…", "url": "…"},
  "report": {
    "score": 78,
    "criteria": {
      "skills": {"label": "Compétences", "score": 85, "weight": 40, "explanation": "…", "matched_skills": ["Laravel"], "implied_skills": ["PHP (déduite de Laravel, compte pour moitié)"], "missing_required_skills": ["React"]},
      "experience": {"label": "Expérience", "score": 100, "weight": 25, "explanation": "…"}
    }
  },
  "notice": "…"
}
```

Explanations are in French (platform language).
