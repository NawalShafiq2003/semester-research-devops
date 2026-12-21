# semester-research-devops — Covertype Research Platform

End-to-end, reproducible DevOps pipeline for the semester research project (Forest Cover Type classification):
**PHP backend + Flask ML service + Next.js frontend → Docker Compose → GitHub Actions (3 pipelines) → AWS EC2 → Ansible → IEEE LaTeX paper.**

> Author: Nawal · Air University, Islamabad · BSSE Semester VII (Fall 2026) · DevOps Capstone

## 1. Research Contribution & Dataset
| | |
|---|---|
| Title | Forest Cover Type Classification as a Reproducible Multi-Technology System |
| Problem | Predict one of 7 forest cover types from 12 raw terrain inputs |
| Baseline paper | Blackard & Dean (1999), *Comp. & Electronics in Agriculture* 24(3) — **TODO: replace with your approved baseline if different** |
| Novel contribution | Random Forest (100 trees, depth 11, leaf ≥ 15) vs Logistic Regression baseline, with the forest exported to JSON and executed natively in PHP (bit-exact with scikit-learn) **TODO: align wording with your approved proposal** |
| Dataset | UCI Covertype, full file `dataset/covtype.csv` (581,012 rows, 75 MB) + stratified 20k catalog sample — see `dataset/README.md` |
| Preprocessing | soils 7/8/15/36 removed (406 rows), one-hot collapsed to ids, recovered StandardScaler, engineered `Distance_To_Hydrology`, `Hillshade_Mean` → 50 model inputs (`research/scaler_recovery.md`) |

**Results (reproduced with `python ml-service/train.py`, test set = 116,122 rows)**

| Model | Accuracy | Precision | Recall | F1 | ROC-AUC |
|---|---|---|---|---|---|
| Logistic Regression | 72.54% | 71.34% | 72.54% | 71.60% | 93.66% |
| Random Forest | 76.11% | 75.35% | 76.11% | 74.90% | 95.89% |

Original lab run (`research/`): RF 76.00% / LR 72.54%. Train-vs-test gap for RF: 0.30 points (no overfitting).

## 2. Architecture
```
Browser ──► Next.js :3000 ──► PHP 8.3 API :8080 ──► SQLite volume (users, history)
                                   │  native Random Forest (models/forest.json)
                                   └──────────────► Flask :5000 (internal) = scikit-learn reference for parity
```
| Endpoint | Auth | Purpose |
|---|---|---|
| `GET /api/health`, `/api/model-info` | – | liveness, model + metrics |
| `POST /api/register`, `/api/login` | – | bearer token |
| `GET /api/records`, `/api/records/{id}` | – | dataset catalog (paginated) |
| `POST /api/predict` | ✔ | 12 raw inputs → native PHP Random Forest → stored |
| `POST /api/predict/reference` | ✔ | same input through Python scikit-learn (parity check) |
| `GET /api/predictions` | ✔ | caller's history |

Inputs: `Elevation, Aspect, Slope, Horizontal_Distance_To_Hydrology, Vertical_Distance_To_Hydrology, Horizontal_Distance_To_Roadways, Hillshade_9am, Hillshade_Noon, Hillshade_3pm, Horizontal_Distance_To_Fire_Points, Wilderness_Area (1-4), Soil_Type`.

## 3. Local & Docker Compose Guide
```bash
cp .env.example .env
docker compose up -d --build        # one command: builds + starts all 3 services
docker compose ps                   # evidence for Module 2
open http://localhost:3000          # UI;  API on http://localhost:8080/api/health
IMAGE_TAG=v1.0.0 ./scripts/tag-latest.sh   # adds :latest next to :v1.0.0
tests/e2e/e2e.sh                    # 19 end-to-end assertions
docker compose down -v
```
Without Docker: `cd backend-php && composer install && composer test` · `cd frontend && npm ci && npm test && npm run build` · `pip install -r ml-service/requirements.txt && pytest ml-service/tests`.\nRetrain + re-export the PHP model: `python ml-service/train.py && python ml-service/export_model_json.py` (commit `ml-service/models/` and `backend-php/models/`; refresh golden test data if the model changes).
**First time only:** run `composer install` in `backend-php/` and commit the generated `composer.lock`.

## 4. CI/CD
| Workflow | Trigger | Does |
|---|---|---|
| `backend-ci.yml` | `backend-php/**` only | Composer install → `php -l` → PHPStan → PHPUnit → artifact |
| `frontend-ci.yml` | `frontend/**` only | `npm ci` → ESLint → tsc → Vitest → `next build` → artifact |
| `integration-e2e.yml` | push to main/develop, PRs | Python model tests → `docker compose up -d --build` → `tests/e2e/e2e.sh` → **deploy job runs only if E2E passes** |

Branching: `main` (protected, deploys), `develop`, `feature/*`. Screenshots of the three green runs go in `docs/screenshots/`.

## 5. AWS EC2 & Ansible
See `docs/AWS_EC2_GUIDE.md` (step-by-step) and `docs/EVIDENCE_CHECKLIST.md` (what screenshots to capture).
```bash
# on the EC2 host, repo cloned, stack running:
pip install ansible-core && ansible-galaxy collection install -r ansible/requirements.yml
cd ansible && ansible-playbook install_monitoring.yml     # 1st run: changed; 2nd run: changed=0 (idempotent)
```
Repo secrets for auto-deploy: `EC2_HOST`, `EC2_USER`, `EC2_SSH_KEY`.

## 6. Research Manuscript
`paper/main.tex` (IEEEtran) → compiled `paper/Journal_Manuscript.pdf`. Upload `paper/` to Overleaf (main file `main.tex`). Replace every red `[TODO …]`, then recompile and re-commit the PDF. Target journal/template: **TODO: state it here**.

## Repository layout
```
backend-php/  ml-service/  frontend/  dataset/  ansible/  paper/  research/  tests/e2e/  scripts/  docs/
.github/workflows/{backend-ci,frontend-ci,integration-e2e}.yml   compose.yaml   .env.example
```

`research/` holds the original lab provenance (comparison chart, report, recovered-scaler evidence, deployment-section draft).
