# syntax=docker/dockerfile:1

# Dutch voices that turn text into sound. Nothing leaves this container.
FROM python:3.13-slim-bookworm
# The library under it would tell its maker about every use.
ENV ORT_DISABLE_TELEMETRY=1
RUN pip install --no-cache-dir piper-tts==1.9.2

ARG VOICES=https://huggingface.co/rhasspy/piper-voices/resolve/6992629d6fdfcf57cbf19cae34e747a532a390f6/nl
ADD --chmod=644 --checksum=sha256:1e1ed370c3b60ca734e525bdcd1f05f71b42bfb0a15693f1e89c012d72052d2a ${VOICES}/nl_NL/pim/medium/nl_NL-pim-medium.onnx /voices/pim.onnx
ADD --chmod=644 --checksum=sha256:eaf09475a6b62191e2f3045202d63b9eb77d5f9769cf2de2f12d4d3c046bf3ac ${VOICES}/nl_NL/pim/medium/nl_NL-pim-medium.onnx.json /voices/pim.onnx.json
ADD --chmod=644 --checksum=sha256:2f12aea027806c24a0e9fb00080d2ee4cb0954604cc74e2fcdfe40b5d1015a09 ${VOICES}/nl_BE/nathalie/medium/nl_BE-nathalie-medium.onnx /voices/nathalie.onnx
ADD --chmod=644 --checksum=sha256:eb3acc456a61317d72c34a5ca97a047e60a6e7b8b31a9b9cb9318d5217374034 ${VOICES}/nl_BE/nathalie/medium/nl_BE-nathalie-medium.onnx.json /voices/nathalie.onnx.json

COPY --chmod=644 server.py /server.py
USER nobody
EXPOSE 5000
CMD ["python", "/server.py"]
HEALTHCHECK --interval=10s --start-period=30s CMD ["python", "-c", "import urllib.request; urllib.request.urlopen('http://localhost:5000/', timeout=3)"]
