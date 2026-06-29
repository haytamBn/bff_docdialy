#!/usr/bin/env python3
import argparse
import json
from pathlib import Path

import joblib
import pandas as pd
from sklearn.metrics import accuracy_score, confusion_matrix, precision_recall_fscore_support
from sklearn.model_selection import train_test_split
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import StandardScaler
from sklearn.svm import SVC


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
    parser = argparse.ArgumentParser(description="Train SVM model for cabinet behavior classification.")
    parser.add_argument("--dataset", required=True, help="CSV dataset path exported from Laravel.")
    parser.add_argument("--model-output", required=True, help="Output .joblib model path.")
    parser.add_argument("--metrics-output", required=True, help="Output metrics JSON path.")
    parser.add_argument("--kernel", default="rbf", help="SVM kernel.")
    parser.add_argument("--c", type=float, default=1.0, help="SVM C parameter.")
    parser.add_argument("--gamma", default="scale", help="SVM gamma parameter.")
    parser.add_argument("--test-size", type=float, default=0.25, help="Test split size.")
    parser.add_argument("--random-state", type=int, default=42, help="Random state.")
    return parser.parse_args()


def main():
    args = parse_args()
    dataset_path = Path(args.dataset)
    model_output = Path(args.model_output)
    metrics_output = Path(args.metrics_output)

    df = pd.read_csv(dataset_path)
    missing = [column for column in FEATURE_COLUMNS + ["label"] if column not in df.columns]
    if missing:
        raise ValueError(f"Missing required columns: {', '.join(missing)}")

    df = df.dropna(subset=FEATURE_COLUMNS + ["label"])
    if df.empty:
        raise ValueError("Dataset is empty after removing rows with missing values.")

    X = df[FEATURE_COLUMNS]
    y = df["label"]

    X_train, X_test, y_train, y_test = train_test_split(
        X,
        y,
        test_size=args.test_size,
        random_state=args.random_state,
        stratify=y,
    )

    pipeline = Pipeline(
        steps=[
            ("scaler", StandardScaler()),
            ("svm", SVC(kernel=args.kernel, C=args.c, gamma=args.gamma, probability=True)),
        ]
    )
    pipeline.fit(X_train, y_train)

    y_pred = pipeline.predict(X_test)
    labels = sorted(y.unique().tolist())
    precision, recall, f1, _ = precision_recall_fscore_support(
        y_test,
        y_pred,
        labels=labels,
        average="weighted",
        zero_division=0,
    )

    metrics = {
        "status": "success",
        "algorithm": "svm",
        "parameters": {
            "kernel": args.kernel,
            "C": args.c,
            "gamma": args.gamma,
            "test_size": args.test_size,
            "random_state": args.random_state,
        },
        "training_size": int(len(X_train)),
        "test_size": int(len(X_test)),
        "accuracy": float(accuracy_score(y_test, y_pred)),
        "precision_score": float(precision),
        "recall_score": float(recall),
        "f1_score": float(f1),
        "labels": labels,
        "confusion_matrix": confusion_matrix(y_test, y_pred, labels=labels).tolist(),
        "feature_columns": FEATURE_COLUMNS,
    }

    model_output.parent.mkdir(parents=True, exist_ok=True)
    metrics_output.parent.mkdir(parents=True, exist_ok=True)
    joblib.dump(pipeline, model_output)
    metrics_output.write_text(json.dumps(metrics, indent=2), encoding="utf-8")
    print(json.dumps(metrics))


if __name__ == "__main__":
    main()
