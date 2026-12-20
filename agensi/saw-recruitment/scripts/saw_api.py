#!/usr/bin/env python3
"""Optional client for the Saw Cvthèque API (references/api.md).

Network access happens only here, and only when both SAW_API_URL and
SAW_API_TOKEN are set in the environment. The token is never printed.

    python3 scripts/saw_api.py jobs [--q KEYWORDS] [--city CITY] [--remote] [--limit N]
    python3 scripts/saw_api.py job ID
    python3 scripts/saw_api.py match --profile profile.json (--job-id ID | --job job.json)
    python3 scripts/saw_api.py normalize SKILL [SKILL ...]

Python 3.8+ standard library only. Prints the JSON response on stdout.
"""

import argparse
import json
import os
import sys
import urllib.error
import urllib.parse
import urllib.request

# Only these profile fields leave the machine: professional data, no identity.
PROFILE_FIELDS = ("skills", "experience_years", "city", "country", "open_to_relocation", "availability", "salary")
SALARY_FIELDS = ("min", "max", "currency", "period", "negotiable")
JOB_FIELDS = (
    "title", "required_skills", "optional_skills", "experience_years_min", "experience_years_max",
    "city", "country", "remote", "salary",
)
TIMEOUT_SECONDS = 20


class ApiError(Exception):
    pass


def config():
    url = os.environ.get("SAW_API_URL", "").strip().rstrip("/")
    token = os.environ.get("SAW_API_TOKEN", "").strip()
    if not url or not token:
        raise ApiError("SAW_API_URL and SAW_API_TOKEN must be set (see references/api.md). The skill works offline without them.")

    parsed = urllib.parse.urlparse(url)
    local = parsed.hostname in ("localhost", "127.0.0.1")
    if parsed.scheme != "https" and not (parsed.scheme == "http" and local):
        raise ApiError("SAW_API_URL must use https (http is accepted for localhost only).")
    return url, token


def request(method, path, query=None, body=None):
    url, token = config()
    full_url = url + path
    if query:
        full_url += "?" + urllib.parse.urlencode({k: v for k, v in query.items() if v not in (None, "", False)})

    data = json.dumps(body).encode("utf-8") if body is not None else None
    req = urllib.request.Request(full_url, data=data, method=method, headers={
        "Authorization": "Bearer " + token,
        "Accept": "application/json",
        "Content-Type": "application/json",
        "User-Agent": "saw-recruitment-skill/1.0",
    })
    try:
        with urllib.request.urlopen(req, timeout=TIMEOUT_SECONDS) as response:
            return json.loads(response.read().decode("utf-8"))
    except urllib.error.HTTPError as error:
        detail = error.read().decode("utf-8", "replace")[:500]
        raise ApiError("HTTP %d: %s" % (error.code, detail))
    except urllib.error.URLError as error:
        raise ApiError("API unreachable: %s" % error.reason)


def professional_profile(profile):
    """Keep only the fields the API needs; everything else stays local."""
    result = {k: profile[k] for k in PROFILE_FIELDS if profile.get(k) is not None}
    if isinstance(result.get("salary"), dict):
        result["salary"] = {k: v for k, v in result["salary"].items() if k in SALARY_FIELDS}
    result["skills"] = [str(s) for s in profile.get("skills", [])]
    return result


def load_json(path):
    with open(path, encoding="utf-8") as handle:
        data = json.load(handle)
    if not isinstance(data, dict):
        raise ApiError("%s must contain a JSON object" % path)
    return data


def main(argv=None):
    parser = argparse.ArgumentParser(description="Saw Cvthèque API client (optional).")
    sub = parser.add_subparsers(dest="command", required=True)

    jobs = sub.add_parser("jobs", help="search published job offers")
    jobs.add_argument("--q", help="keywords")
    jobs.add_argument("--city")
    jobs.add_argument("--remote", action="store_true")
    jobs.add_argument("--limit", type=int, default=10)

    job = sub.add_parser("job", help="show one published offer")
    job.add_argument("id", type=int)

    match = sub.add_parser("match", help="score a profile with the platform")
    match.add_argument("--profile", required=True)
    target = match.add_mutually_exclusive_group(required=True)
    target.add_argument("--job-id", type=int)
    target.add_argument("--job")

    normalize = sub.add_parser("normalize", help="normalize skill names")
    normalize.add_argument("skills", nargs="+")

    args = parser.parse_args(argv)

    try:
        if args.command == "jobs":
            result = request("GET", "/jobs", {"q": args.q, "city": args.city, "remote": 1 if args.remote else None, "limit": args.limit})
        elif args.command == "job":
            result = request("GET", "/jobs/%d" % args.id)
        elif args.command == "match":
            body = {"profile": professional_profile(load_json(args.profile))}
            if args.job_id is not None:
                body["job_id"] = args.job_id
            else:
                job_data = load_json(args.job)
                body["job"] = {k: job_data[k] for k in JOB_FIELDS if job_data.get(k) is not None}
            result = request("POST", "/match", body=body)
        else:
            result = request("POST", "/skills/normalize", body={"skills": args.skills})
    except (ApiError, OSError, ValueError) as error:
        print("error: %s" % error, file=sys.stderr)
        return 1

    json.dump(result, sys.stdout, ensure_ascii=False, indent=2)
    print()
    return 0


if __name__ == "__main__":
    sys.exit(main())
