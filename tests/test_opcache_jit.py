#!/usr/bin/env python3
"""Smoke-test OPcache status, tracing JIT, and preload trait constants on RestPHP."""

import argparse
import http.client
import json
import os
from pathlib import Path
import socket
import subprocess
import sys
import tempfile
import time

ROOT = Path(__file__).resolve().parents[1]


def free_port() -> int:
    with socket.socket() as sock:
        sock.bind(("127.0.0.1", 0))
        return sock.getsockname()[1]


def wait_ready(port: int, proc: subprocess.Popen, timeout: float = 10.0) -> None:
    deadline = time.monotonic() + timeout
    while time.monotonic() < deadline:
        if proc.poll() is not None:
            raise RuntimeError(f"RestPHP exited early with code {proc.returncode}")
        try:
            with socket.create_connection(("127.0.0.1", port), timeout=0.2):
                return
        except OSError:
            time.sleep(0.05)
    raise TimeoutError("RestPHP did not bind listener in time")


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--binary", type=Path, default=ROOT / "target/debug/restphp")
    parser.add_argument("--require-jit", action="store_true")
    parser.add_argument("--jit-buffer-size", default="128M")
    parser.add_argument("--recycle-requests", type=int, default=2)
    args = parser.parse_args()

    binary = args.binary.resolve()
    if not binary.is_file():
        raise FileNotFoundError(f"RestPHP binary not found: {binary}")

    probe = ROOT / "tests/fixtures/opcache_jit_probe.php"
    preload = ROOT / "tests/fixtures/opcache_preload_entry.php"

    with tempfile.TemporaryDirectory(prefix="restphp-opcache-jit-") as tmp:
        ini = Path(tmp) / "opcache-jit.ini"
        # PHP 8.5+ builds OPcache into core; never emit zend_extension=opcache.
        lines = [
            "opcache.enable=1",
            "opcache.enable_cli=1",
            "opcache.validate_timestamps=0",
            "opcache.jit=tracing",
            f"opcache.jit_buffer_size={args.jit_buffer_size}",
            f"opcache.preload={preload}",
        ]
        if hasattr(os, "geteuid") and os.geteuid() == 0:
            lines.append("opcache.preload_user=root")
        ini.write_text("\n".join(lines) + "\n")

        env = os.environ.copy()
        env["PHPRC"] = str(ini)

        for cycle in range(2):
            port = free_port()
            proc = subprocess.Popen(
                [
                    str(binary), "serve",
                    "--host", "127.0.0.1",
                    "--port", str(port),
                    "--entrypoint", str(probe),
                    "--max-requests", str(args.recycle_requests),
                ],
                env=env,
                stdout=subprocess.PIPE,
                stderr=subprocess.PIPE,
                text=True,
            )
            try:
                wait_ready(port, proc)
                for req in range(args.recycle_requests):
                    conn = http.client.HTTPConnection("127.0.0.1", port, timeout=5)
                    conn.request("GET", "/")
                    resp = conn.getresponse()
                    raw = resp.read().decode()
                    conn.close()
                    if resp.status != 200:
                        raise AssertionError(f"cycle={cycle} req={req} HTTP {resp.status}: {raw}")
                    payload = json.loads(raw)
                    print(f"cycle={cycle} req={req} -> {json.dumps(payload)}")
                    if not payload["opcache_status_is_array"] or not payload["opcache_enabled"]:
                        raise AssertionError(f"OPcache not active: {payload}")
                    if args.require_jit and not payload["jit_enabled"]:
                        raise AssertionError(f"JIT tracing not active: {payload}")
                    if payload["trait_constant"] != "preload-trait-ok":
                        raise AssertionError(f"Preload trait constant mismatch: {payload}")
                proc.wait(timeout=10)
                stderr = proc.stderr.read() if proc.stderr else ""
                if "Failed loading Zend extension" in stderr or "already loaded" in stderr:
                    raise AssertionError(f"Unexpected OPcache extension warning: {stderr}")
            finally:
                if proc.poll() is None:
                    proc.terminate()
                    proc.wait(timeout=5)
    return 0


if __name__ == "__main__":
    sys.exit(main())
