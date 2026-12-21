"""Reproduce the semester research experiment end-to-end from the raw UCI file.

    python ml-service/train.py            # from repo root (needs dataset/covtype.csv)

Steps (same as the Lab 02 / Lab 13 project, see research/scaler_recovery.md):
  1. raw UCI Covertype (581,012 rows) -> 12 raw inputs (one-hot wilderness/soil collapsed to ids)
  2. drop rows with Soil_Type 7, 8, 15, 36 (rare / constant soils)
  3. stratified 80/20 split (random_state=42)
  4. CovertypePrep (recovered StandardScaler + engineered features + one-hot) -> 50 model inputs
  5. baseline Logistic Regression vs Random Forest (100 trees, max_depth 11, min_samples_leaf 15)
  6. write models/model_bundle.joblib, models/metrics.json
  7. export the forest to backend-php/models/{meta,forest}.json for native PHP inference
"""
import json, sys, time
from pathlib import Path

import joblib
import numpy as np
import pandas as pd
from sklearn.ensemble import RandomForestClassifier
from sklearn.linear_model import LogisticRegression
from sklearn.metrics import accuracy_score, f1_score, precision_score, recall_score, roc_auc_score
from sklearn.model_selection import train_test_split
from sklearn.pipeline import Pipeline

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
import preprocessing as P  # noqa: E402

ROOT = HERE.parent
CSV = ROOT / "dataset" / "covtype.csv"
OUT = HERE / "models"

RANGES = {
    "Elevation": (1859, 3858), "Aspect": (0, 359), "Slope": (0, 66),
    "Horizontal_Distance_To_Hydrology": (0, 1397), "Vertical_Distance_To_Hydrology": (-173, 601),
    "Horizontal_Distance_To_Roadways": (0, 7117), "Hillshade_9am": (0, 255), "Hillshade_Noon": (0, 255),
    "Hillshade_3pm": (0, 255), "Horizontal_Distance_To_Fire_Points": (0, 7173),
}
CLASS_NAMES = {1: "Spruce/Fir", 2: "Lodgepole Pine", 3: "Ponderosa Pine", 4: "Cottonwood/Willow",
               5: "Aspen", 6: "Douglas-fir", 7: "Krummholz"}


def load_raw_inputs(path: Path) -> pd.DataFrame:
    """Raw UCI csv -> compact frame: 12 raw inputs + Cover_Type."""
    df = pd.read_csv(path)
    out = df[P.RAW_NUMERIC].copy()
    wild = [c for c in df.columns if c.startswith("Wilderness_Area")]
    soil = [c for c in df.columns if c.startswith("Soil_Type")]
    out["Wilderness_Area"] = np.argmax(df[wild].to_numpy(), axis=1) + 1
    out["Soil_Type"] = np.argmax(df[soil].to_numpy(), axis=1) + 1
    out["Cover_Type"] = df["Cover_Type"].astype(int)
    return out[~out["Soil_Type"].isin([7, 8, 15, 36])].reset_index(drop=True)


def scores(model, X, y, Xtr, ytr):
    pred, proba = model.predict(X), model.predict_proba(X)
    return {
        "train_accuracy": accuracy_score(ytr, model.predict(Xtr)),
        "test_accuracy": accuracy_score(y, pred),
        "precision": precision_score(y, pred, average="weighted", zero_division=0),
        "recall": recall_score(y, pred, average="weighted"),
        "f1": f1_score(y, pred, average="weighted"),
        "roc_auc": roc_auc_score(y, proba, multi_class="ovr", average="macro"),
    }


def main() -> None:
    df = load_raw_inputs(CSV)
    X, y = df[P.RAW_FEATURES], df["Cover_Type"]
    Xtr, Xte, ytr, yte = train_test_split(X, y, test_size=0.2, stratify=y, random_state=42)
    prep = P.CovertypePrep()
    Ztr, Zte = prep.transform(Xtr).astype(float), prep.transform(Xte).astype(float)

    models = {
        "Logistic Regression": LogisticRegression(max_iter=1000),
        "Random Forest": RandomForestClassifier(n_estimators=100, max_depth=11, min_samples_leaf=15,
                                                n_jobs=-1, random_state=42),
    }
    results = {}
    for name, m in models.items():
        t = time.time()
        m.fit(Ztr, ytr)
        results[name] = {k: round(float(v), 6) for k, v in scores(m, Zte, yte, Ztr, ytr).items()}
        results[name]["fit_seconds"] = round(time.time() - t, 1)
        print(name, results[name], flush=True)

    rf = models["Random Forest"]
    rf.feature_names_in_ = np.array(P.OUTPUT_COLUMNS)  # prep output is a DataFrame; keep names explicit
    schema = {n: {"kind": "number", "min": RANGES[n][0], "max": RANGES[n][1]} for n in P.RAW_NUMERIC}
    schema["Wilderness_Area"] = {"kind": "category", "options": [str(v) for v in P.WILDERNESS_VALUES]}
    schema["Soil_Type"] = {"kind": "category", "options": [str(v) for v in P.SOIL_VALUES]}
    bundle = {
        "pipeline": Pipeline([("prep", P.CovertypePrep()), ("model", rf)]),
        "features": P.RAW_FEATURES, "schema": schema,
        "class_names": {int(c): CLASS_NAMES[int(c)] for c in rf.classes_},
        "task": "classification", "model_version": "1.0",
    }
    OUT.mkdir(exist_ok=True)
    joblib.dump(bundle, OUT / "model_bundle.joblib", compress=3)
    meta = {"best_model": "Random Forest", "dataset": "UCI Covertype (covtype.csv)",
            "rows_total": int(len(df)), "train_rows": int(len(Xtr)), "test_rows": int(len(Xte)),
            "split": "stratified 80/20, random_state=42", "results": results}
    (OUT / "metrics.json").write_text(json.dumps(meta, indent=2))
    print(json.dumps(meta, indent=2))


if __name__ == "__main__":
    main()
