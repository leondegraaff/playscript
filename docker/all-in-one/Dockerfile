# syntax=docker/dockerfile:1

# Everything in one container, for systems such as Unraid that install one
# image. Made from the two images of compose.yaml:
#
#   docker compose build app voices
#   docker build -t playscript-all-in-one docker/all-in-one
ARG APP_IMAGE=playscript
ARG VOICES_IMAGE=playscript-voices

FROM ${VOICES_IMAGE} AS voices

FROM ${APP_IMAGE}
RUN apt-get update \
    && apt-get install -y --no-install-recommends libffi8 supervisor \
    && rm -rf /var/lib/apt/lists/*

# Both stand on the same Debian, so its Python runs here too.
COPY --from=voices /usr/local /usr/local
COPY --from=voices /voices /voices
COPY --from=voices /server.py /server.py
RUN ldconfig

ENV APP_ROLE=app \
    APP_LOCALE=nl \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/app/storage/app/database.sqlite \
    DB_BUSY_TIMEOUT=10000 \
    DB_JOURNAL_MODE=wal \
    DB_SYNCHRONOUS=normal \
    DB_TRANSACTION_MODE=IMMEDIATE \
    SESSION_DRIVER=database \
    CACHE_STORE=database \
    QUEUE_CONNECTION=database \
    MAIL_MAILER=log \
    MAIL_FROM_ADDRESS=playscript@localhost \
    TTS_ENABLED=1 \
    TTS_URL=http://127.0.0.1:5000 \
    VOICE_HOST=127.0.0.1 \
    VOICE_THREADS=2 \
    ORT_DISABLE_TELEMETRY=1

COPY supervisord.conf /etc/supervisor/all-in-one.conf
COPY --chmod=755 entrypoint.sh /usr/local/bin/all-in-one
COPY --chmod=755 create-admin.sh /usr/local/bin/create-admin
ENTRYPOINT ["all-in-one"]
CMD ["supervisord", "-c", "/etc/supervisor/all-in-one.conf"]
# The one of Apache means nothing to supervisord.
STOPSIGNAL SIGTERM
HEALTHCHECK --interval=30s --start-period=90s CMD ["curl", "-fsS", "http://localhost/up"]
