# Layanan AI modul Advisor (ADV): generator data sintetis, training, dan serving model.
# Tes dan training dijalankan di container ini; kode di-mount ke /srv saat pengembangan.
FROM python:3.12.16-slim

ENV PYTHONDONTWRITEBYTECODE=1 PYTHONUNBUFFERED=1
WORKDIR /srv

COPY requirements.txt requirements-dev.txt ./
RUN pip install --no-cache-dir -r requirements-dev.txt

COPY . .

# Bawaan: serving. Tes: docker compose run --rm ai-service pytest -v
EXPOSE 8000
CMD ["uvicorn", "app.main:app", "--host", "0.0.0.0", "--port", "8000"]
