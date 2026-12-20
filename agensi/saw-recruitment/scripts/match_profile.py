#!/usr/bin/env python3
"""Offline explainable matching score (saw-matching-v2).

Usage:
    python3 scripts/match_profile.py --profile profile.json --job job.json

Reads two JSON files (format: references/scoring-method.md), prints the
report as JSON on stdout. Python 3.8+ standard library only. No network
access, no file written.
"""

import argparse
import json
import math
import re
import sys
import unicodedata
from datetime import date
from pathlib import Path

WEIGHTS = {"skills": 40, "experience": 25, "location": 15, "availability": 10, "salary": 10}
IMPLIED_CREDIT = 0.5
AVAILABILITY_SCORES = {
    "immediate": 100,
    "1_month": 85,
    "2_months": 70,
    "3_months": 50,
    "not_available": 10,
}

TAXONOMY_FILE = Path(__file__).resolve().parent / "skills_taxonomy.json"


def php_round(value):
    """Round half away from zero, like PHP (Python rounds half to even)."""
    return int(math.floor(abs(value) + 0.5)) * (1 if value >= 0 else -1)


def ascii_lower(text):
    text = unicodedata.normalize("NFKD", str(text))
    return "".join(c for c in text if not unicodedata.combining(c)).lower()


def skill_key(name):
    """Lowercase, no accents, only a-z 0-9 # + kept: 'Tailwind CSS' -> 'tailwindcss'."""
    return re.sub(r"[^a-z0-9#+]", "", ascii_lower(name))


class Taxonomy:
    def __init__(self, data):
        self.aliases = data.get("aliases", {})  # key -> canonical name
        self.implies = {}  # key -> list of keys
        for skill, targets in data.get("implies", {}).items():
            self.implies[skill_key(self.canonical(skill))] = [skill_key(self.canonical(t)) for t in targets]

    def canonical(self, name):
        name = re.sub(r"\s+", " ", str(name)).strip()
        return self.aliases.get(skill_key(name), name)

    def key(self, name):
        return skill_key(self.canonical(name))

    def implied_by(self, keys):
        """Keys implied (transitively) by the given keys -> originating key."""
        implied = {}
        queue = [(k, k) for k in keys]
        while queue:
            key, origin = queue.pop(0)
            for target in self.implies.get(key, []):
                if target not in implied and target not in keys:
                    implied[target] = origin
                    queue.append((target, origin))
        return implied


def evaluated(score, explanation, **extra):
    return dict(score=score, explanation=explanation, **extra)


def not_evaluated(explanation, **extra):
    return dict(score=None, explanation=explanation, **extra)


def fmt_years(years):
    return str(int(years)) if years == int(years) else str(years)


def experience_years(profile, today=None):
    if profile.get("experience_years") is not None:
        return round(float(profile["experience_years"]), 1)

    today = today or date.today()

    def parse(value):
        parts = [int(p) for p in str(value).split("-")[:3]]
        return date(parts[0], parts[1] if len(parts) > 1 else 1, parts[2] if len(parts) > 2 else 1)

    periods = []
    for item in profile.get("experiences", []) or []:
        if not item.get("start"):
            continue
        start = parse(item["start"])
        if start > today:
            continue
        end = today if not item.get("end") else min(parse(item["end"]), today)
        if end > start:
            periods.append((start, end))

    periods.sort()
    days, current = 0, None
    for start, end in periods:
        if current and start <= current[1]:
            current = (current[0], max(end, current[1]))
            continue
        if current:
            days += (current[1] - current[0]).days
        current = (start, end)
    if current:
        days += (current[1] - current[0]).days

    return round(days / 365.25, 1)


def evaluate_skills(profile, job, tax):
    own = {}
    for name in profile.get("skills", []) or []:
        own.setdefault(tax.key(name), tax.canonical(name))
    implied = tax.implied_by(list(own))

    job_skills = []
    seen = set()
    for group, names in (("required", job.get("required_skills") or []), ("optional", job.get("optional_skills") or [])):
        for name in names:
            key = tax.key(name)
            if key and key not in seen:
                seen.add(key)
                job_skills.append((key, tax.canonical(name), group))

    if not job_skills:
        return not_evaluated("The offer lists no skills.")

    matched, deduced, missing = [], [], {"required": [], "optional": []}
    credit = {"required": [0.0, 0], "optional": [0.0, 0]}
    for key, name, group in job_skills:
        credit[group][1] += 1
        if key in own:
            matched.append(name)
            credit[group][0] += 1
        elif key in implied:
            deduced.append({"skill": name, "via": own[implied[key]]})
            credit[group][0] += IMPLIED_CREDIT
        else:
            missing[group].append(name)

    (req_got, req_total), (opt_got, opt_total) = credit["required"], credit["optional"]
    if req_total and opt_total:
        score = 70 * req_got / req_total + 30 * opt_got / opt_total
    elif req_total:
        score = 100 * req_got / req_total
    else:
        score = 100 * opt_got / opt_total

    return evaluated(
        php_round(score),
        "%d of %d skills requested." % (len(matched) + len(deduced), req_total + opt_total),
        matched=matched,
        implied=deduced,
        missing_required=missing["required"],
        missing_optional=missing["optional"],
    )


def evaluate_experience(profile, job):
    years = experience_years(profile)
    minimum, maximum = job.get("experience_years_min"), job.get("experience_years_max")
    if minimum is None and maximum is None:
        return not_evaluated("The offer sets no minimum experience (profile: %s year(s))." % fmt_years(years), years=years)

    minimum = minimum or 0
    score = 100 if minimum == 0 or years >= minimum else php_round(100 * years / minimum)
    required = "%s-%s" % (minimum, maximum) if maximum is not None and maximum > minimum else str(minimum)
    return evaluated(score, "%s year(s) of experience for %s required." % (fmt_years(years), required), years=years)


def same_text(a, b):
    return ascii_lower(str(a).strip()) == ascii_lower(str(b).strip())


def evaluate_location(profile, job):
    if job.get("remote"):
        return evaluated(100, "Full remote position.")
    if not job.get("city"):
        return not_evaluated("The offer states no city.")
    if profile.get("city") and same_text(profile["city"], job["city"]):
        return evaluated(100, "Candidate based in %s." % job["city"])
    if profile.get("open_to_relocation"):
        return evaluated(70, "Candidate open to relocating to %s." % job["city"])
    if not profile.get("city") and not profile.get("country"):
        return not_evaluated("Candidate location unknown.")
    if profile.get("country") and job.get("country") and same_text(profile["country"], job["country"]):
        return evaluated(50, "Same country, different city from %s." % job["city"])
    return evaluated(0, "Candidate outside %s." % (job.get("country") or "the offer's country"))


def evaluate_availability(profile):
    availability = profile.get("availability")
    if availability not in AVAILABILITY_SCORES:
        return not_evaluated("Availability not stated.")
    return evaluated(AVAILABILITY_SCORES[availability], "Availability: %s." % availability)


def evaluate_salary(profile, job):
    cand, offer = profile.get("salary") or {}, job.get("salary") or {}
    if not cand.get("min") and not cand.get("max"):
        return not_evaluated("No salary expectation stated.")
    if not offer.get("min") and not offer.get("max"):
        return not_evaluated("The offer states no salary.")
    if (str(cand.get("currency") or "MAD").upper() != str(offer.get("currency") or "MAD").upper()
            or (cand.get("period") or "monthly") != (offer.get("period") or "monthly")):
        return not_evaluated("Salaries in different currencies or periods.")

    cand_min = float(cand.get("min") or cand.get("max"))
    offer_max = float(offer.get("max") or offer.get("min"))
    if cand_min <= offer_max:
        return evaluated(100, "Expectation within the offer's range.")

    gap = (cand_min - offer_max) / max(1.0, offer_max)
    score = max(0, php_round(100 - gap * 200))
    note = " (negotiable)" if cand.get("negotiable") else ""
    return evaluated(score, "Expectation %d%% above the offer's maximum%s." % (php_round(gap * 100), note))


def compute(profile, job, taxonomy):
    criteria = {
        "skills": evaluate_skills(profile, job, taxonomy),
        "experience": evaluate_experience(profile, job),
        "location": evaluate_location(profile, job),
        "availability": evaluate_availability(profile),
        "salary": evaluate_salary(profile, job),
    }
    weighted = weights = 0
    for key, criterion in criteria.items():
        criterion["weight"] = WEIGHTS[key]
        if criterion["score"] is not None:
            weighted += criterion["score"] * WEIGHTS[key]
            weights += WEIGHTS[key]

    return {
        "method": "saw-matching-v2",
        "score": php_round(weighted / weights) if weights else 0,
        "criteria": criteria,
        "not_evaluated": [k for k, c in criteria.items() if c["score"] is None],
        "notice": "Reading aid computed from declared information. It does not rank or rule out anyone.",
    }


def load_json(path):
    with open(path, encoding="utf-8") as handle:
        data = json.load(handle)
    if not isinstance(data, dict):
        raise ValueError("%s must contain a JSON object" % path)
    return data


def main(argv=None):
    parser = argparse.ArgumentParser(description="Explainable CV / job matching score (offline).")
    parser.add_argument("--profile", required=True, help="profile JSON file")
    parser.add_argument("--job", required=True, help="job JSON file")
    parser.add_argument("--taxonomy", default=str(TAXONOMY_FILE), help="skills taxonomy JSON file")
    args = parser.parse_args(argv)

    try:
        taxonomy = Taxonomy(load_json(args.taxonomy))
        report = compute(load_json(args.profile), load_json(args.job), taxonomy)
    except (OSError, ValueError) as error:
        print("error: %s" % error, file=sys.stderr)
        return 1

    json.dump(report, sys.stdout, ensure_ascii=False, indent=2)
    print()
    return 0


if __name__ == "__main__":
    sys.exit(main())
