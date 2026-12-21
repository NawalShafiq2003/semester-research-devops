"""Turn ml-service/models/metrics.json into paper/results_table.tex (run after: python ml-service/train.py)."""
import json, pathlib
here = pathlib.Path(__file__).parent
m = json.load(open(here.parent / "ml-service/models/metrics.json"))
rows = []
for name, r in m["results"].items():
    rows.append(f"{name} & {r['test_accuracy']*100:.2f} & {r['precision']*100:.2f} & {r['recall']*100:.2f} & {r['f1']*100:.2f} & {r['roc_auc']*100:.2f} \\\\")
(here / "results_table.tex").write_text("\n".join(rows) + "\n")
tr, te = (f"{m[k]:,}".replace(",", "{,}") for k in ("train_rows", "test_rows"))
(here / "results_note.tex").write_text(f"{tr} train / {te} test rows, {m['split']}".replace("_", "\\_") + "\n")
print("\n".join(rows))
