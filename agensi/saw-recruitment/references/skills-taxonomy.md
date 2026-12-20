# Skills taxonomy

Generated from the Saw Cvthèque platform (`php artisan agensi:build-skill`): do not edit by hand.

Skills are compared by key: lowercase, accents removed, only `a-z 0-9 # +` kept ("Tailwind CSS" = "tailwindcss"). A skill not listed here keeps the name written in the CV or offer.

## Aliases

| Canonical name | Also written (keys) |
|---|---|
| .NET | `aspnet`, `dotnet` |
| Android (Kotlin) | `kotlin` |
| Angular | `angularjs` |
| AWS | `amazonwebservices` |
| Azure | `microsoftazure` |
| C# | `csharp` |
| C++ | `cpp` |
| CI/CD | `integrationcontinue` |
| Deep Learning | `dl` |
| Elasticsearch | `elastic` |
| GCP | `googlecloud`, `googlecloudplatform` |
| Gestion de projet | `projectmanagement` |
| Go | `golang` |
| HTML/CSS | `css`, `css3`, `html`, `html5` |
| iOS (Swift) | `swift` |
| JavaScript | `ecmascript`, `js` |
| Kubernetes | `k8s` |
| Machine Learning | `apprentissageautomatique`, `ml` |
| MongoDB | `mongo` |
| Node.js | `node` |
| PostgreSQL | `postgres`, `psql` |
| React | `reactjs` |
| Ruby on Rails | `rails` |
| Scrum | `agile`, `methodeagile`, `methodesagiles` |
| Spring Boot | `spring` |
| TailwindCSS | `tailwind` |
| TypeScript | `ts` |
| Vue.js | `vue` |

## Implications

A declared skill implies these ones (transitively). An implied skill counts for half in the score and is reported as "deduced".

| Skill | Implies |
|---|---|
| Angular | TypeScript, JavaScript |
| Bootstrap | HTML/CSS |
| Deep Learning | Machine Learning |
| Django | Python |
| Flask | Python |
| Kubernetes | Docker |
| Laravel | PHP |
| MySQL | SQL |
| Next.js | React, JavaScript |
| Node.js | JavaScript |
| Oracle | SQL |
| PostgreSQL | SQL |
| PyTorch | Python, Deep Learning |
| React | JavaScript |
| React Native | React, JavaScript |
| Ruby on Rails | Ruby |
| Spring Boot | Java |
| Symfony | PHP |
| TailwindCSS | HTML/CSS |
| TensorFlow | Python, Deep Learning |
| TypeScript | JavaScript |
| Vue.js | JavaScript |

## Ambiguous names

When reading a job offer, "Go", "R", "C", ".NET" are common words: count them as skills only when the context is clearly technical (".NET", "Go developer", "R / Python").
