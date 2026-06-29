# Cabinet Behavior SVM

This folder contains the Python scripts used to train and run the SVM model for cabinet payment behavior classification.

## 1. System setup

The project needs a local Python virtual environment with `pip`.

On Ubuntu, install the required system packages:

```bash
sudo apt-get update
sudo apt-get install -y python3-venv python3-pip
```

## 2. Create the virtual environment

From the backend project root:

```bash
python3 -m venv storage/app/svm/venv
storage/app/svm/venv/bin/pip install -r ml/cabinet_behavior/requirements.txt
```

## 3. Prepare the dataset

```bash
php artisan db:seed --class=AddSvmTrainingCabinetsSeeder
php artisan cabinets:compute-behavior-features
php artisan cabinets:export-svm-dataset
```

The dataset is exported to:

```text
storage/app/svm/cabinet_behavior_dataset.csv
```

## 4. Train the SVM model

```bash
php artisan cabinets:train-svm-model --python=storage/app/svm/venv/bin/python
```

The command stores:

- the trained `.joblib` model in `storage/app/svm/models`;
- the training metrics in `model_training_runs`;
- the active model metadata in `ml_models`.

## 5. Classify cabinets

```bash
php artisan cabinets:classify-behavior --python=storage/app/svm/venv/bin/python
```

If no active SVM model is available, the command can use the rule-based fallback:

```bash
php artisan cabinets:classify-behavior --source=rule_based
```

## Current generated dataset

The current training dataset contains 100 labelled cabinets:

- 25 `client_fidele`;
- 25 `client_regulier`;
- 25 `client_a_surveiller`;
- 25 `risque_retard`.
