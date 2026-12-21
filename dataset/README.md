# Dataset – UCI Forest Cover Type (Covertype)

| File | What |
|---|---|
| `covtype.csv` | **Full raw research dataset** (581,012 rows, 54 features + `Cover_Type`, 75 MB). Source: https://archive.ics.uci.edu/dataset/31/covertype |
| `covertype_sample.csv` | Stratified 20,000-row catalog sample in the compact 12-input schema (used by the PHP catalog, Docker image and CI) |
| `sample_inputs_all_classes.csv` | Five real rows with their true label (`expected_cover_type`) for demos |
| `make_sample.py` | Regenerates the sample from `covtype.csv` |

Compact schema = 10 numeric terrain values + `Wilderness_Area` (1–4) + `Soil_Type` (1–40; types 7, 8, 15, 36 removed — 406 rows — as in training) + target `Cover_Type`
(1 Spruce/Fir, 2 Lodgepole Pine, 3 Ponderosa Pine, 4 Cottonwood/Willow, 5 Aspen, 6 Douglas-fir, 7 Krummholz).
Numeric ranges: Elevation 1859–3858 m · Aspect 0–359° · Slope 0–66° · H-dist hydrology 0–1397 · V-dist hydrology −173–601 · H-dist roadways 0–7117 · Hillshade 9am/noon/3pm 0–255 · H-dist fire points 0–7173.

`covtype.csv` is below GitHub's 100 MB hard limit (GitHub shows a >50 MB warning). It is excluded from Docker build contexts via `.dockerignore`.
