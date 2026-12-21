# Build context = repository root (see compose.yaml).
# Python reference service: serves the SAME model that the PHP backend runs natively,
# so the E2E gate can check PHP <-> scikit-learn parity.
FROM python:3.12-slim
ENV PYTHONDONTWRITEBYTECODE=1 PYTHONUNBUFFERED=1 HOST=0.0.0.0
WORKDIR /app
COPY ml-service/requirements.txt .
RUN pip install --no-cache-dir $(grep -v pytest requirements.txt)
COPY ml-service/app.py ml-service/preprocessing.py ./
COPY ml-service/models/model_bundle.joblib ./models/model_bundle.joblib
EXPOSE 5000
HEALTHCHECK --interval=15s --timeout=5s --retries=5 CMD python -c "import urllib.request;urllib.request.urlopen('http://localhost:5000/health')"
CMD ["gunicorn", "-b", "0.0.0.0:5000", "-w", "2", "app:app"]
