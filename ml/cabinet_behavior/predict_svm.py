#!/usr/bin/env python3
import argparse
import csv
import json
from pathlib import Path

import joblib
import pandas as pd


FEATURE_COLUMNS = [
    "total_invoices",
    "paid_invoices",
    "overdue_invoices",
    "total_invoiced_amount",
    "total_paid_amount",
    "unpaid_amount",
    "on_time_payment_rate",
    "average_payment_delay_days",
    "max_payment_delay_days",
    "reminder_count",
    "overdue_rate",
    "payment_completion_rate",
]


def parse_args():
    parser = argparse.ArgumentParser(description="Predict cabinet behavior classes using a trained SVM model.")
    parser.add_argument("--features", required=True, help="CSV features path.")
    parser.add_argument("--model", required=True, help="Trained .joblib model path.")
    parser.add_argument("--output", required=True, help="Output predictions CSV path.")
    return parser.parse_args()


def main():
    args = parse_args()
    features_path = Path(args.features)
    model_path = Path(args.model)
    output_path = Path(args.output)

    df = pd.read_csv(features_path)
    missing = [column for column in ["cabinet_id"] + FEATURE_COLUMNS if column not in df.columns]
    if missing:
        raise ValueError(f"Missing required columns: {', '.join(missing)}")

    model = joblib.load(model_path)
    X = df[FEATURE_COLUMNS]
    predictions = model.predict(X)
    probabilities = model.predict_proba(X) if hasattr(model, "predict_proba") else None
    classes = model.classes_.tolist() if hasattr(model, "classes_") else []

    output_path.parent.mkdir(parents=True, exist_ok=True)
    with output_path.open("w", newline="", encoding="utf-8") as handle:
        writer = csv.writer(handle)
        writer.writerow(["cabinet_id", "predicted_class", "confidence_score", "probabilities"])

        for index, cabinet_id in enumerate(df["cabinet_id"].tolist()):
            probability_map = {}
            confidence = None

            if probabilities is not None:
                probability_map = {
                    label: float(probabilities[index][class_index])
                    for class_index, label in enumerate(classes)
                }
                confidence = max(probability_map.values()) if probability_map else None

            writer.writerow([
                cabinet_id,
                predictions[index],
                confidence if confidence is not None else "",
                json.dumps(probability_map),
            ])

    print(json.dumps({"status": "success", "predictions": len(df)}))


if __name__ == "__main__":
    main()
