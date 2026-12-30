#!/usr/bin/env python3
"""
Generador de voz para Reels de @elpinguinoconsombrero usando edge-tts.
Produce archivo MP3, subtítulos VTT y devuelve JSON por stdout con la duración exacta.
"""

import argparse
import asyncio
import json
import os
import re
import subprocess
import sys

import edge_tts

# Mapeo fonético para que voces es-MX pronuncien tecnicismos en inglés de forma natural.
TECH_PHONETICS: dict[str, str] = {
    r"\bidempotency-key\b": "aidempótensi ki",
    r"\bidempotency\b": "aidempótensi",
    r"\brequests\b": "ricuests",
    r"\brequest\b": "ricuest",
    r"\bresponse\b": "rispóns",
    r"\bheaders?\b": "jéder",
    r"\btimeout\b": "taimaut",
    r"\bretry\b": "ritrái",
    r"\bretries\b": "ritráis",
    r"\bbackend\b": "bákend",
    r"\bfrontend\b": "fróntend",
    r"\bfull\s?stack\b": "ful stak",
    r"\bdevops\b": "dévops",
    r"\bdeploy\b": "diploi",
    r"\bdocker\b": "dóker",
    r"\bkubernetes\b": "kubernétis",
    r"\bwebhook\b": "uébjuk",
    r"\bcache\b": "caché",
    r"\bcached\b": "cacheado",
    r"\buuid\b": "iu iu ai di",
    r"\bapis?\b": "ei pi ái",
    r"\bttl\b": "te te ele",
    r"\bredis\b": "rédis",
    r"\bmicroservices\b": "maicrosérvises",
    r"\bmiddleware\b": "mídeluer",
    r"\bpayload\b": "péiloud",
    r"\bendpoint\b": "éndpoint",
    r"\bserver\b": "sérver",
    r"\bcloud\b": "claud",
    r"\bcontainer\b": "contéiner",
    r"\bpipeline\b": "páip-lain",
    r"\bframework\b": "fréimwork",
    r"\bgraceful shutdown\b": "gréisful shátdaun",
    r"\bzero downtime\b": "síro dáuntaim",
    r"\bdowntime\b": "dáuntaim",
    r"\bhealth\s?checks?\b": "jélth chek",
    r"\bsigterm\b": "sigtérm",
    r"\bsigkill\b": "sigkíl",
    r"\bpods\b": "póds",
    r"\bpod\b": "pód",
    r"\bclusters?\b": "cláster",
    r"\brollout\b": "rólaut",
    r"\bbuild\b": "bíld",
    r"\bmulti-stage\b": "múlti stéich",
    r"\bregistry\b": "réyistri",
    r"\bdistroless\b": "dístroles",
    r"\balpine\b": "alpáin",
    r"\bjson-rpc\b": "yéison ar-pi-si",
    r"\bjson\b": "yéison",
    r"\bmcp\b": "em si pi",
    r"\bstdio\b": "es-ti-di-ai-ou",
    r"\bstderr\b": "es-ti-di-error",
    r"\bstdout\b": "es-ti-di-aut",
    r"\bconsole\.log\b": "cónsol punto log",
    r"\bconsole\.error\b": "cónsol punto error",
    r"\byaml\b": "yámel",
    r"\bjwt\b": "jota doble u te",
    r"\boauth\b": "óu-oth",
    r"\bci/cd\b": "ci ái ci di",
    r"\bcli\b": "ci el ái",
    r"\bsdk\b": "es di kéi",
    r"\brate limit\b": "réit límit",
    r"\bworker\b": "uórker",
    r"\bqueue\b": "kiú",
    r"\bpull request\b": "pul ricuest",
    r"\bgithub\b": "guitjob",
    r"\bgitlab\b": "guitlab",
    r"\bgit\b": "guit",
    r"\bcommits\b": "comíts",
    r"\bcommit\b": "comít",
    r"\byubikey\b": "yúbiki",
    r"\bhardware\b": "járdwer",
    r"\bpasskeys\b": "pás-kis",
    r"\bpasskey\b": "pás-ki",
    r"\bphishing\b": "físhing",
    r"\btokens\b": "tóukens",
    r"\btoken\b": "tóuken",
    r"\bssh\b": "ese ese hache",
    r"\bgpg\b": "ge pe ge",
}


def normalize_for_tts(text: str) -> str:
    result = text
    # Nunca leer indicaciones escénicas ni tiempos entre corchetes ([GANCHO | 0-3s], [CIERRE], etc.)
    result = re.sub(r"\[[^\]]{1,60}\]", " ", result)
    result = re.sub(
        r"(?im)^\s*(?:gancho|hook|intro|desarrollo|cuerpo|cierre|outro|cta)\s*(?:\([^)]*\))?\s*[:|-]\s*",
        "",
        result,
    )
    # Nunca leer hashtags, URLs, markdown ni emojis en voz alta
    result = re.sub(r"https?://\S+", " ", result)
    result = re.sub(r"(?:^|\s)#[A-Za-z0-9_áéíóúÁÉÍÓÚñÑ-]+", " ", result)
    result = re.sub(r"@elpinguinoconsombrero\b", "El Pingüino con Sombrero", result, flags=re.IGNORECASE)
    result = re.sub(r"@([A-Za-z0-9_.-]+)", r"\1", result)
    result = re.sub(r"[*_`~#|]+", " ", result)
    result = re.sub(r"[\U00010000-\U0010ffff\u2600-\u27bf]", " ", result)
    for pattern, phonetic in TECH_PHONETICS.items():
        result = re.sub(pattern, phonetic, result, flags=re.IGNORECASE)
    result = re.sub(r"\s+", " ", result).strip()
    return result


def probe_duration_ffprobe(mp3_path: str) -> float | None:
    try:
        out = subprocess.check_output(
            [
                "ffprobe",
                "-v",
                "error",
                "-show_entries",
                "format=duration",
                "-of",
                "default=noprint_wrappers=1:nokey=1",
                mp3_path,
            ],
            stderr=subprocess.DEVNULL,
            text=True,
        ).strip()
        return round(float(out), 2) if out else None
    except Exception:
        return None


def probe_duration_vtt(vtt_path: str) -> float | None:
    if not os.path.exists(vtt_path):
        return None
    last_end = 0.0
    pattern = re.compile(r"-->\s*(\d{2}):(\d{2}):(\d{2})[.,](\d{3})")
    with open(vtt_path, "r", encoding="utf-8") as f:
        for line in f:
            m = pattern.search(line)
            if m:
                h, mn, s, ms = map(int, m.groups())
                last_end = max(last_end, h * 3600 + mn * 60 + s + ms / 1000.0)
    return round(last_end + 0.4, 2) if last_end > 0 else None


async def synthesize(text: str, out_path: str, subs_path: str, voice: str, rate: str) -> None:
    os.makedirs(os.path.dirname(os.path.abspath(out_path)), exist_ok=True)
    os.makedirs(os.path.dirname(os.path.abspath(subs_path)), exist_ok=True)

    spoken_text = normalize_for_tts(text)
    communicate = edge_tts.Communicate(text=spoken_text, voice=voice, rate=rate)
    submaker = edge_tts.SubMaker()

    with open(out_path, "wb") as audio_file:
        async for chunk in communicate.stream():
            if chunk["type"] == "audio":
                audio_file.write(chunk["data"])
            elif chunk["type"] in ("WordBoundary", "SentenceBoundary"):
                submaker.feed(chunk)

    with open(subs_path, "w", encoding="utf-8") as sub_file:
        sub_file.write(submaker.get_srt())


def main() -> int:
    parser = argparse.ArgumentParser(description="Generar voz con edge-tts")
    parser.add_argument("--text", required=True, help="Guion narrado")
    parser.add_argument("--out", required=True, help="Ruta de salida .mp3")
    parser.add_argument("--subs", required=True, help="Ruta de salida .vtt/.srt")
    parser.add_argument("--voice", default="es-MX-JorgeNeural")
    parser.add_argument("--rate", default="+5%")
    args = parser.parse_args()

    asyncio.run(synthesize(args.text, args.out, args.subs, args.voice, args.rate))

    duration = probe_duration_ffprobe(args.out) or probe_duration_vtt(args.subs) or 30.0
    print(
        json.dumps(
            {
                "ok": True,
                "audio_path": args.out,
                "subs_path": args.subs,
                "duration_sec": duration,
                "voice": args.voice,
            }
        )
    )
    return 0


if __name__ == "__main__":
    sys.exit(main())
