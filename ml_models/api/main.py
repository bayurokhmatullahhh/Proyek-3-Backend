from fastapi import FastAPI
import joblib
import numpy as np
import json

app = FastAPI()

# ================================
# LOAD MODELS
# ================================
rf_model = joblib.load("../models/diagnosis_rf.pkl")
nb_model = joblib.load("../models/diagnosis_nb.pkl")
label_encoder = joblib.load("../models/diagnosis_label_encoder.pkl")

with open("../models/diagnosis_meta.json") as f:
    meta = json.load(f)

with open("../models/disease_info.json") as f:
    disease_info = json.load(f)

with open("../models/urgency_info.json") as f:
    urgency_info = json.load(f)

with open("../models/lifestyle_meta.json") as f:
    lifestyle_meta = json.load(f)

FEATURES = meta["feature_names"]

# ================================
# HELPER: convert symptoms → vector
# ================================
def symptoms_to_vector(symptoms):
    vector = [0] * len(FEATURES)

    for s in symptoms:
        s_clean = s.strip().lower().replace(" ", "_")
        if s_clean in FEATURES:
            idx = FEATURES.index(s_clean)
            vector[idx] = 1

    return np.array([vector])


# ================================
# API
# ================================
@app.get("/")
def home():
    return {"message": "Smart Urban Health ML API running 🚀"}


@app.post("/predict")
def predict(data: dict):
    symptoms = data.get("symptoms", [])
    age = data.get("age", 0)

    if not symptoms:
        return {"error": "Symptoms required"}

    # ================================
    # PREPROCESS
    # ================================
    X = symptoms_to_vector(symptoms)

    # ================================
    # PREDICT
    # ================================
    rf_probs = rf_model.predict_proba(X)[0]
    nb_probs = nb_model.predict_proba(X)[0]

    # ambil top 3
    top_indices = np.argsort(rf_probs)[::-1][:3]

    predictions = []
    for i, idx in enumerate(top_indices):
        disease = label_encoder.inverse_transform([idx])[0]

        info = disease_info.get(disease, {
            "description": "",
            "precautions": []
        })

        predictions.append({
            "rank": i + 1,
            "disease": disease,
            "probability_rf": float(round(rf_probs[idx], 4)),
            "probability_nb": float(round(nb_probs[idx], 4)),
            "description": info.get("description", ""),
            "precautions": info.get("precautions", [])
        })

    top_disease = predictions[0]["disease"]

    # ================================
    # URGENCY LOGIC (SMART VERSION)
    # ================================
    confidence = float(round(max(rf_probs), 2))

    if confidence > 0.8:
        urgency_level = "Urgent"
    elif confidence > 0.6:
        urgency_level = "Semi"
    else:
        urgency_level = "Normal"

    urgency_detail = urgency_info.get(urgency_level, {})

    # ================================
    # LIFESTYLE RECOMMENDATION
    # ================================
    if urgency_level == "Normal":
        lifestyle_level = "Low"
    elif urgency_level == "Semi":
        lifestyle_level = "Medium"
    else:
        lifestyle_level = "High"

    lifestyle = lifestyle_meta["recommendations"].get(lifestyle_level, [])

    # ================================
    # RESPONSE (FINAL)
    # ================================
    return {
        "diagnosis": {
            "predictions": predictions,
            "top_disease": top_disease,
            "symptoms_matched": symptoms,
            "lifestyle_recommendation": lifestyle
        },
        "urgency": {
            "level": urgency_level,
            "label": urgency_detail.get("label", urgency_level),
            "description": urgency_detail.get("description", ""),
            "emoji": urgency_detail.get("emoji", ""),
            "color": urgency_detail.get("color", "#34C759"),
            "confidence": confidence,
            "action": urgency_detail.get("action", "Monitor kondisi dan istirahat")
        }
    }


# ================================
  #KODE INI HANYA UNTUK TESTING, BUKAN UNTUK DEPLOYMENT
# ================================


# from fastapi import FastAPI
# import joblib
# import numpy as np
# import json

# app = FastAPI()

# # ================================
# # LOAD MODELS
# # ================================
# rf_model = joblib.load("../models/diagnosis_rf.pkl")
# nb_model = joblib.load("../models/diagnosis_nb.pkl")
# label_encoder = joblib.load("../models/diagnosis_label_encoder.pkl")

# with open("../models/diagnosis_meta.json") as f:
#     meta = json.load(f)

# with open("../models/disease_info.json") as f:
#     disease_info = json.load(f)

# with open("../models/urgency_meta.json") as f:
#     urgency_meta = json.load(f)

# with open("../models/lifestyle_meta.json") as f:
#     lifestyle_meta = json.load(f)

# with open("../models/urgency_info.json") as f:
#     urgency_info = json.load(f)

# FEATURES = meta["feature_names"]

# # ================================
# # HELPER: convert symptoms → vector
# # ================================
# def symptoms_to_vector(symptoms):
#     vector = [0] * len(FEATURES)

#     for s in symptoms:
#         s_clean = s.strip().lower().replace(" ", "_")
#         if s_clean in FEATURES:
#             idx = FEATURES.index(s_clean)
#             vector[idx] = 1

#     return np.array([vector])


# # ================================
# # API
# # ================================
# @app.get("/")
# def home():
#     return {"message": "Smart Urban Health ML API running 🚀"}


# @app.post("/predict")
# def predict(data: dict):
#     symptoms = data.get("symptoms", [])
#     age = data.get("age", 0)

#     if not symptoms:
#         return {"error": "Symptoms required"}

#     # ================================
#     # PREPROCESS
#     # ================================
#     X = symptoms_to_vector(symptoms)

#     # ================================
#     # PREDICT
#     # ================================
#     rf_probs = rf_model.predict_proba(X)[0]
#     nb_probs = nb_model.predict_proba(X)[0]

#     # ambil top 3
#     top_indices = np.argsort(rf_probs)[::-1][:3]

#     predictions = []
#     for i, idx in enumerate(top_indices):
#         disease = label_encoder.inverse_transform([idx])[0]

#         # kalau ada error bisa pake ini
# #         info = disease_info.get(disease) or disease_info.get(disease.lower(), {
# #     "description": "",
# #     "precautions": []
# # })

#         info = disease_info.get(disease, {
#         "description": "",
#         "precautions": []
#     })
#         lifestyle = lifestyle_meta.get(disease, [])
    
#         predictions.append({
#             "rank": i + 1,
#             "disease": disease,
#             "probability_rf": float(round(rf_probs[idx], 4)),
#             "probability_nb": float(round(nb_probs[idx], 4)),
#             "description": info.get("description", ""),
#             "precautions": info.get("precautions", []),
#             "lifestyle": lifestyle
#         })

#     top_disease = predictions[0]["disease"]

#     # ================================
#     # SIMPLE URGENCY (sementara)
#     # ================================
#     urgency_level = "Normal"
#     confidence = float(round(max(rf_probs), 2))

#     #urgency_detail = urgency_meta.get(urgency_level, {})
#     #mapping baru    if confidence >= 0.7:
#     urgency_detail = urgency_info.get(urgency_level, {})

#     #mapping baru
#     if urgency_level == "Normal": lifestyle_level = "Low"
#     elif urgency_level == "Semi": lifestyle_level = "Medium"
#     else: lifestyle_level = "High"

#     lifestyle = lifestyle_meta["recommendations"].get(lifestyle_level, [])

#     # ================================
#     # RESPONSE (FORMAT LARAVEL)
#     # ================================
#     return {
#         "diagnosis": {
#             "predictions": predictions,
#             "top_disease": top_disease,
#             "symptoms_matched": symptoms,
#             "lifestyle_recommendation": lifestyle
#         },
#         "urgency": {
#     "level": urgency_level,
#     "label": urgency_detail.get("label", urgency_level),
#     "description": urgency_detail.get("description", ""),
#     "emoji": urgency_detail.get("emoji", ""),
#     "color": urgency_detail.get("color", "#000000"),
#     "confidence": confidence,
#     "action": urgency_detail.get("action", "Monitor kondisi dan istirahat")
# }
#     }