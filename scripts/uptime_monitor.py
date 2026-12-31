#!/usr/bin/env python3
"""
SENTRA SAGARA KLIMA CMS — Uptime monitor (Roadmap #78)
-------------------------------------------
Ping {BASE}/status.json tiap 15 menit (cron); bila gagal >= 2x berturut-turut
kirim alert Telegram (sekali, sampai pulih lalu kirim notifikasi pulih).

Cron cPanel/hosting (tiap 15 menit):
  */15 * * * * python3 /home/<user>/sagara/scripts/uptime_monitor.py >> data/logs/uptime.log 2>&1

Konfigurasi via env (atau isi langsung di bawah):
  UP_BASE        contoh: https://sagaraklima.web.id
  TG_BOT_TOKEN   token bot Telegram (BewlyBot/awal -)
  TG_CHAT_ID     chat/group ID tujuan
"""

import json
import os
import sys
import time
import urllib.parse
import urllib.request

BASE = os.environ.get("UP_BASE") or (sys.argv[1] if len(sys.argv) > 1 else "")
TG_TOKEN = os.environ.get("TG_BOT_TOKEN", "")
TG_CHAT = os.environ.get("TG_CHAT_ID", "")
FAIL_LIMIT = 2
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
STATE = os.path.join(ROOT, "data", "logs", "uptime-state.json")


def tg_send(text: str) -> bool:
    if not TG_TOKEN or not TG_CHAT:
        print("  (alert dilewati: TG_BOT_TOKEN/TG_CHAT_ID belum diset)")
        return False
    try:
        data = urllib.parse.urlencode({"chat_id": TG_CHAT, "text": text}).encode()
        req = urllib.request.Request(
            f"https://api.telegram.org/bot{TG_TOKEN}/sendMessage", data=data)
        with urllib.request.urlopen(req, timeout=10) as r:
            return r.status == 200
    except Exception as e:  # noqa: BLE001
        print(f"  ! alert gagal: {e}")
        return False


def check(base: str):
    try:
        req = urllib.request.Request(base + "/status.json",
                                     headers={"User-Agent": "SENTRA SAGARA KLIMA-Uptime/1.0"})
        with urllib.request.urlopen(req, timeout=12) as r:
            body = json.loads(r.read().decode())
            return bool(body.get("ok"))
    except Exception:  # noqa: BLE001
        return False


def main() -> int:
    if not BASE:
        print("UP_BASE belum diset — contoh: UP_BASE=https://sagaraklima.web.id")
        return 2
    ok = check(BASE)
    state = {"fails": 0, "alerted": False}
    try:
        with open(STATE) as f:
            state = json.load(f)
    except Exception:  # noqa: BLE001
        pass

    if ok:
        if state.get("alerted"):
            tg_send(f"🟢 {BASE} PULIH — status.json normal kembali ({time.strftime('%Y-%m-%d %H:%M')} WIB).")
        state = {"fails": 0, "alerted": False, "last": "ok"}
        print(f"  ✔ {BASE} OK")
    else:
        state["fails"] = int(state.get("fails", 0)) + 1
        state["last"] = "down"
        print(f"  ✘ {BASE} DOWN ({state['fails']}x)")
        if state["fails"] >= FAIL_LIMIT and not state.get("alerted"):
            tg_send(f"🔴 {BASE} DOWN — status.json gagal {state['fails']}x berturut-turut "
                    f"({time.strftime('%Y-%m-%d %H:%M')} WIB). Cek hosting/cPanel segera!")
            state["alerted"] = True

    os.makedirs(os.path.dirname(STATE), exist_ok=True)
    with open(STATE, "w") as f:
        json.dump(state, f)
    return 0


if __name__ == "__main__":
    sys.exit(main())
