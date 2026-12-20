# Saw Recruitment skill

Explainable CV / job matching for AI coding agents (Claude Code, Codex, Cursor and others). See `SKILL.md` for the instructions the agent follows.

## Contents

| Path | Role |
|---|---|
| `SKILL.md` | Skill instructions and triggers |
| `references/scoring-method.md` | Criteria, weights and formulas (Saw Cvthèque method v2) |
| `references/skills-taxonomy.md` | Skill aliases and implications |
| `references/report-template.md` | Matching report structure |
| `references/api.md` | Optional Saw Cvthèque API |
| `scripts/match_profile.py` | Offline scorer, Python 3.8+ standard library |
| `scripts/saw_api.py` | Optional API client, Python 3.8+ standard library |
| `scripts/skills_taxonomy.json` | Taxonomy used by the scorer |
| `examples/` | Sample profile and job |

## Network and data

- Offline by default: `match_profile.py` reads two local JSON files and prints a report; it makes no network call and writes no file.
- `saw_api.py` contacts only the URL in `SAW_API_URL`, with the token in `SAW_API_TOKEN`, and only when both are set. It sends search criteria, offer ids and the professional fields of a profile (skills, experience, city, country, relocation, availability, salary), never identity or contact data.
- No package to install, no secret in the files.

## Quick test

```bash
python3 scripts/match_profile.py --profile examples/profile.json --job examples/job.json
```
