"""Says a text: POST / with {"model", "text", "length"} gives a wav file."""

import io
import json
import os
import wave
from http.server import BaseHTTPRequestHandler, HTTPServer
from pathlib import Path

import onnxruntime
from piper_tts import PiperVoice, SynthesisConfig

# Left alone it takes every core of the machine, and gets slower for it.
THREADS = int(os.environ.get('VOICE_THREADS') or 2)
MAX_BYTES = 200_000


def session(path, sess_options=None, **options):
    sess_options = onnxruntime.SessionOptions()
    sess_options.intra_op_num_threads = THREADS
    sess_options.inter_op_num_threads = 1

    return create(path, sess_options=sess_options, **options)


create, onnxruntime.InferenceSession = onnxruntime.InferenceSession, session
voices = {path.stem: PiperVoice.load(path) for path in Path('/voices').glob('*.onnx')}


class Handler(BaseHTTPRequestHandler):
    # Someone who connects and says nothing keeps nobody waiting.
    timeout = 10

    def do_GET(self):
        self.answer(200, 'application/json', json.dumps(sorted(voices)).encode())

    def do_POST(self):
        try:
            size = int(self.headers['Content-Length'])
            assert 0 < size <= MAX_BYTES
            data = json.loads(self.rfile.read(size))
            voice, text = voices[data['model']], str(data['text'])
            length = min(2.0, max(0.5, float(data.get('length', 1))))
        except (AssertionError, KeyError, TypeError, ValueError, AttributeError):
            self.answer(422, 'text/plain', b'')

            return

        sound = io.BytesIO()

        with wave.open(sound, 'wb') as file:
            voice.synthesize_wav(text, file, SynthesisConfig(length_scale=length, sentence_silence=0.25))

        self.answer(200, 'audio/wav', sound.getvalue())

    def answer(self, status, kind, body):
        self.send_response(status)
        self.send_header('Content-Type', kind)
        self.send_header('Content-Length', str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def log_message(self, *_):
        """The script is of the writers, and who practises when is of nobody."""


HTTPServer((os.environ.get('VOICE_HOST', ''), 5000), Handler).serve_forever()
