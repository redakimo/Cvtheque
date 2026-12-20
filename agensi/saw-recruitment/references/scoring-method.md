# Scoring method (saw-matching-v2)

Same method as the Saw Cvthèque platform (`MatchingService`, version 2). `scripts/match_profile.py` implements it; this page explains it so that the report can justify each number.

## Criteria and weights

| Criterion | Weight |
|---|---|
| skills | 40 |
| experience | 25 |
| location | 15 |
| availability | 10 |
| salary | 10 |

Each criterion gets a score from 0 to 100, or **not evaluated** when the information is missing on either side. A criterion that is not evaluated is left out, and the weights of the others are scaled back to 100:

```
total = round( Σ(score × weight) / Σ(weight of evaluated criteria) )
```

If no criterion can be evaluated, the total is 0.

## Skills (40)

Skill names are compared by **key**: lowercase, accents removed, every character other than `a-z 0-9 # +` removed ("Tailwind CSS" = "tailwindcss"), after alias resolution (`references/skills-taxonomy.md`).

For each skill of the offer:
- declared by the candidate: credit 1 (**matched**);
- implied by a declared skill (e.g. PHP from Laravel, transitively): credit 0.5 (**deduced**);
- otherwise: **missing** (required or optional).

```
required and optional skills:  score = 70 × required credit / required count + 30 × optional credit / optional count
required only:                 score = 100 × required credit / required count
optional only:                 score = 100 × optional credit / optional count
no skill in the offer:         not evaluated
```

## Experience (25)

Years of experience: sum of the periods worked, overlapping periods counted once, an ongoing job counted up to today (rounded to 0.1 year).

- Offer without minimum or maximum: not evaluated.
- Minimum 0 or years ≥ minimum: 100.
- Otherwise: `round(100 × years / minimum)`.

## Location (15)

In this order:
1. Full remote offer: 100.
2. Offer without city: not evaluated.
3. Same city (case and accents ignored): 100.
4. Candidate open to relocation: 70.
5. Candidate without city or country: not evaluated.
6. Same country: 50.
7. Otherwise: 0.

## Availability (10)

| Availability | Score |
|---|---|
| immediate | 100 |
| 1_month | 85 |
| 2_months | 70 |
| 3_months | 50 |
| not_available | 10 |
| unknown | not evaluated |

## Salary (10)

- Candidate without expectation, or offer without salary: not evaluated.
- Different currency or period (default MAD, monthly): not evaluated.
- Candidate minimum (or maximum if no minimum) ≤ offer maximum (or minimum if no maximum): 100.
- Otherwise: `max(0, round(100 − gap × 200))` with `gap = (candidate min − offer max) / offer max` (−2 points per % above).

## JSON input

Profile (professional data only; no name or contact details):

```json
{
  "skills": ["Laravel", "Vue.js", "PostgreSQL"],
  "experience_years": 4.5,
  "city": "Casablanca",
  "country": "Maroc",
  "open_to_relocation": false,
  "availability": "1_month",
  "salary": {"min": 15000, "max": 20000, "currency": "MAD", "period": "monthly", "negotiable": true}
}
```

Instead of `experience_years`, `experiences` may list periods: `[{"start": "2021-03", "end": "2023-06"}, {"start": "2023-09", "end": null}]` (`end: null` = ongoing).

Job:

```json
{
  "title": "Full Stack Developer",
  "required_skills": ["PHP", "Laravel", "React"],
  "optional_skills": ["Docker"],
  "experience_years_min": 3,
  "experience_years_max": 5,
  "city": "Casablanca",
  "country": "Maroc",
  "remote": false,
  "salary": {"min": 12000, "max": 18000, "currency": "MAD", "period": "monthly"}
}
```

Every field except `skills` / `required_skills` is optional.
