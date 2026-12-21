"""Regenerate dataset/covertype_sample.csv (the catalog/CI sample) from the full dataset/covtype.csv.

    python dataset/make_sample.py [rows]        # default 20000, stratified by Cover_Type
Uses the same compact 12-input schema as the model (see ml-service/train.py).
"""
import sys
from pathlib import Path
sys.path.insert(0, str(Path(__file__).resolve().parent.parent / "ml-service"))
from train import load_raw_inputs, CSV  # noqa: E402

rows = int(sys.argv[1]) if len(sys.argv) > 1 else 20000
df = load_raw_inputs(CSV)
s = df.groupby("Cover_Type", group_keys=False).sample(frac=min(1, rows / len(df)), random_state=42)
s.sample(frac=1, random_state=42).to_csv(CSV.parent / "covertype_sample.csv", index=False)
print("wrote dataset/covertype_sample.csv", s.shape)
